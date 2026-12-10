<?php

namespace App\Support;

use App\Services\Pharmacy\DispensingClaim;

trait HasDispensingClaim
{
    public $dispensingBlocked = true;
    public $dispensingClaimMessage = 'This patient is already being dispensed in another tab or by another user.';

    private function dispensingClaimId()
    {
        return method_exists($this, 'getId') ? $this->getId() : $this->id;
    }

    private function dispensingClaimIdentity()
    {
        $identity = session('dispensing-claims.' . $this->dispensingClaimId());
        if (!$identity || ($identity['actor'] ?? '') !== (string) auth()->id()
            || !hash_equals($identity['encounter'], hash('sha256', (string) $this->enccode))
            || (string) $identity['patient'] !== (string) $this->hpercode) {
            throw new \RuntimeException('Dispensing identity changed. Reload this page.');
        }
        return $identity;
    }

    protected function startDispensingClaim()
    {
        session(['dispensing-claims.' . $this->dispensingClaimId() => [
            'patient' => (string) $this->hpercode,
            'actor' => (string) auth()->id(),
            'encounter' => hash('sha256', (string) $this->enccode),
            'owner' => bin2hex(random_bytes(32)),
        ]]);
        $this->claimDispensing();
    }

    public function claimDispensing()
    {
        return $this->checkDispensingClaim(true);
    }

    public function resumeDispensingClaim($previousComponent)
    {
        try {
            $identity = $this->dispensingClaimIdentity();
            $previous = is_string($previousComponent) && preg_match('/^[a-zA-Z0-9_-]{1,128}$/D', $previousComponent)
                ? session('dispensing-claims.' . $previousComponent) : null;
            if ($previous && $previousComponent !== $this->dispensingClaimId()
                && ($previous['actor'] ?? '') === $identity['actor']
                && ($previous['patient'] ?? '') === $identity['patient']
                && ($previous['encounter'] ?? '') === $identity['encounter']) {
                // Retain the predecessor for an explicit retry if its last request is still running.
                $identity['resume_owner'] = $previous['resume_owner'] ?? $previous['owner'];
                session(['dispensing-claims.' . $this->dispensingClaimId() => $identity]);
            }
            return $this->claimDispensing();
        } catch (\Throwable $error) {
            report($error);
            $this->dispensingBlocked = true;
            return false;
        }
    }

    public function refreshDispensingClaim()
    {
        return $this->checkDispensingClaim(false);
    }

    private function checkDispensingClaim($acquire)
    {
        try {
            $identity = $this->dispensingClaimIdentity();
            $claims = app(DispensingClaim::class);
            $owned = $acquire && isset($identity['resume_owner'])
                ? $claims->resume($identity['patient'], $identity['resume_owner'], $identity['owner']) : false;
            if (!$owned) $owned = $claims->claim($identity['patient'], $identity['owner'], $acquire);
            if ($owned && isset($identity['resume_owner'])) {
                unset($identity['resume_owner']);
                session(['dispensing-claims.' . $this->dispensingClaimId() => $identity]);
            }
            $this->dispensingBlocked = !$owned;
            $this->dispensingClaimMessage = 'This patient is already being dispensed in another tab or by another user, or this tab\'s access has expired. Finish in the other tab, then retry.';
            return $owned;
        } catch (\Throwable $error) {
            report($error);
            $this->dispensingBlocked = true;
            $this->dispensingClaimMessage = 'Dispensing access could not be verified. Reload the page or contact support.';
            return false;
        }
    }

    protected function requireDispensingClaim(array $orderKeys = [])
    {
        // Never trust the public UI flag. Recheck ownership under a request-long
        // file guard before every mutation, including directly invoked methods.
        if (!$this->checkDispensingClaim(false)) return false;
        if ($orderKeys) {
            $keys = array_values(array_unique(array_map(function ($key) { return trim((string) $key, "'\""); }, $orderKeys)));
            $patients = \Illuminate\Support\Facades\DB::connection('hospital')->table('hospital.dbo.hrxo')->whereIn('docointkey', $keys)->pluck('hpercode')->all();
            if (count($patients) !== count($keys) || count(array_filter($patients, function ($patient) { return trim((string) $patient) !== trim((string) $this->hpercode); }))) {
                $this->dispensingBlocked = true;
                $this->dispensingClaimMessage = 'A selected order does not belong to this patient. Reload the page.';
                return false;
            }
        }
        return true;
    }

    public function finishDispensing()
    {
        try {
            $identity = $this->dispensingClaimIdentity();
            app(DispensingClaim::class)->release($identity['patient'], $identity['owner']);
        } finally {
            $this->dispensingBlocked = true;
            $this->dispensingClaimMessage = 'Dispensing access released. Choose Retry access to continue.';
        }
    }

    protected function requireDispensingPrescription($id)
    {
        if (!$this->requireDispensingClaim()) return false;
        $belongs = \Illuminate\Support\Facades\DB::connection('hospital')
            ->table('webapp.dbo.prescription_data as data')
            ->join('webapp.dbo.prescription as rx', 'rx.id', '=', 'data.presc_id')
            ->join('hospital.dbo.henctr as encounter', 'encounter.enccode', '=', 'rx.enccode')
            ->where('data.id', $id)->where('encounter.hpercode', $this->hpercode)->exists();
        if (!$belongs) {
            $this->dispensingBlocked = true;
            $this->dispensingClaimMessage = 'The prescription does not belong to this patient. Reload the page.';
        }
        return $belongs;
    }

    public function dehydrate()
    {
        app(DispensingClaim::class)->close();
    }
}


<?php

namespace App\Support;

use App\Services\Pharmacy\DispensingClaim;

trait HasDispensingClaim
{
    public $dispensingBlocked = true;
    public $dispensingContext = '';
    public $dispensingResumeTicket = '';
    public $dispensingForeignClaim = false;
    public $dispensingClaimPredecessors = [];
    public $dispensingClaimMessage = 'This patient is being dispensed by another user.';

    /** Clear form input without resetting the encounter or its ownership/UI context. */
    protected function resetDispensingFormExcept(...$properties)
    {
        $keep = count($properties) === 1 && is_array($properties[0]) ? $properties[0] : $properties;
        $context = [
            'dispensingBlocked', 'dispensingForeignClaim', 'dispensingClaimPredecessors', 'dispensingClaimMessage', 'dispensingResumeTicket', 'dispensingContext',
            'code', 'enccode', 'hpercode', 'location_id', 'encounter', 'toecode', 'mssikey', 'tacode',
            'encdate', 'diagtext', 'patlast', 'patfirst', 'patmiddle', 'wardname', 'rmname', 'billstat',
            'hasEncounter', 'can_add_items', 'is_walkin_linked_encounter', 'resolved_walkin_enccode',
            'take_home_mgh_label', 'uddds_ready', 'queueId', 'queueClinicFilter', 'queueDate', 'queueWindow',
            'currentQueueNumber', 'currentQueueStatus', 'queueChargeSlipNo', 'showQueuePanel',
            'queueList', 'chargedQueues', 'chargedEncounters',
        ];
        foreach ($context as $property) if (property_exists($this, $property)) $keep[] = $property;
        $this->resetExcept(array_values(array_unique($keep)));
    }

    private function dispensingClaimId()
    {
        return method_exists($this, 'getId') ? $this->getId() : $this->id;
    }

    private function dispensingClaimIdentity()
    {
        $identity = session('dispensing-claims.' . $this->dispensingClaimId());
        if (!$identity && $this->dispensingContext) {
            $identity = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($this->dispensingContext), true, 512, JSON_THROW_ON_ERROR);
        }
        if (!$identity || ($identity['actor'] ?? '') !== (string) auth()->id()
            || !hash_equals($identity['encounter'], hash('sha256', (string) $this->enccode))
            || (string) $identity['patient'] !== (string) $this->hpercode) {
            throw new \RuntimeException('Dispensing identity changed. Reload this page.');
        }
        return $identity;
    }

    protected function startDispensingClaim()
    {
        $identity = [
            'patient' => (string) $this->hpercode,
            'actor' => (string) auth()->id(),
            'encounter' => hash('sha256', (string) $this->enccode),
            // Both applications use hospital.dbo.pharm_users. Ownership is by
            // authenticated user, not by browser tab or component instance.
            'owner' => 'pharmacy-user:' . hash('sha256', (string) auth()->id()),
            'entered_at' => microtime(true),
            'ever_owned' => false,
        ];
        $this->dispensingContext = \Illuminate\Support\Facades\Crypt::encryptString(json_encode($identity, JSON_THROW_ON_ERROR));
        session(['dispensing-claims.' . $this->dispensingClaimId() => $identity]);
        $this->claimDispensing();
    }

    public function claimDispensing()
    {
        return $this->checkDispensingClaim(true);
    }

    // Compatibility for pages opened before ownership changed from tabs to users.
    public function resumeDispensingTicket($unused = null) { return $this->claimDispensing(); }
    public function resumeDispensingClaim($unused = null) { return $this->claimDispensing(); }
    public function autoRecoverDispensingClaim($unused = null) { return $this->claimDispensing(); }
    public function recoverDispensingClaim($automatic = false) { return $this->claimDispensing(); }

    public function refreshDispensingClaim()
    {
        $before = [$this->dispensingBlocked, $this->dispensingForeignClaim, $this->dispensingClaimMessage];
        $identity = session('dispensing-claims.' . $this->dispensingClaimId());
        if ($identity['released'] ?? false) {
            $this->dispensingBlocked = true;
            if (method_exists($this, 'skipRender')) $this->skipRender();
            return false;
        }
        // Rejected claims never extend another owner's expiry. Recover an idle
        // abandoned claim on polling, but never replay a dispensing operation.
        $owned = $this->checkDispensingClaim(true);
        if ($before === [$this->dispensingBlocked, $this->dispensingForeignClaim, $this->dispensingClaimMessage]
            && method_exists($this, 'skipRender')) $this->skipRender();
        return $owned;
    }

    private function checkDispensingClaim($acquire)
    {
        try {
            $identity = $this->dispensingClaimIdentity();
            $claims = app(DispensingClaim::class);
            $owned = $acquire && isset($identity['resume_owner'])
                ? $claims->resume($identity['patient'], $identity['resume_owner'], $identity['owner']) : false;
            if (!$owned) $owned = $claims->claim($identity['patient'], $identity['owner'], $acquire);
            if (!$owned && $acquire) {
                // One-time migration of an older per-tab claim belonging to this
                // user/session. Never take a different user's claim.
                foreach ((array) session('dispensing-claims') as $previous) {
                    if (!is_array($previous) || ($previous['actor'] ?? '') !== $identity['actor']
                        || ($previous['patient'] ?? '') !== $identity['patient']) continue;
                    foreach (array_filter([$previous['owner'] ?? null, $previous['resume_owner'] ?? null]) as $oldOwner) {
                        if ($claims->resume($identity['patient'], $oldOwner, $identity['owner'])) { $owned = true; break 2; }
                    }
                }
            }
            if ($owned && (isset($identity['resume_owner']) || isset($identity['released']))) {
                unset($identity['resume_owner'], $identity['released']);
                session(['dispensing-claims.' . $this->dispensingClaimId() => $identity]);
            }
            $this->dispensingBlocked = !$owned;
            $this->dispensingForeignClaim = false;
            if ($owned) {
                $identity['ever_owned'] = true;
                $identity['owned_at'] = $identity['owned_at'] ?? microtime(true);
                session(['dispensing-claims.' . $this->dispensingClaimId() => $identity]);
            } else {
                $known = [];
                foreach ((array) session('dispensing-claims') as $other) {
                    if (is_array($other) && ($other['actor'] ?? '') === $identity['actor']
                        && ($other['patient'] ?? '') === $identity['patient']) {
                        foreach (['owner', 'resume_owner'] as $field) if (isset($other[$field])) $known[] = $other[$field];
                    }
                }
                $this->dispensingForeignClaim = $claims->foreignClaim($identity['patient'], $known);
            }
            $this->dispensingClaimMessage = $this->dispensingForeignClaim
                ? 'Another user is dispensing this patient. You can continue when they finish or their access expires.'
                : 'A request is already processing. Wait for it to finish, then retry the action.';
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
        $saved = session('dispensing-claims.' . $this->dispensingClaimId());
        if ($saved['released'] ?? false) { $this->dispensingBlocked = true; return false; }
        // Never trust the public UI flag. Recheck ownership under a request-long
        // file guard before every mutation, including directly invoked methods.
        if (!$this->checkDispensingClaim(true)) return false;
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
            $identity['released'] = true;
            session(['dispensing-claims.' . $this->dispensingClaimId() => $identity]);
        } finally {
            $this->dispensingBlocked = true;
            $this->dispensingClaimMessage = 'Dispensing access released. Choose Recover my access to continue.';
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


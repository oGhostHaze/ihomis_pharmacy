<?php

// Pure PHP and temporary files only: no autoloader, Laravel, PDO or database.
namespace Illuminate\Validation {
    class ValidationException extends \RuntimeException {
        public static function withMessages($messages) { return new self(json_encode($messages)); }
    }
}
namespace Illuminate\Support\Facades {
    class Crypt {
        public static function encryptString($value) {
            $data = base64_encode($value);
            return $data . '.' . hash_hmac('sha256', $data, 'isolated-test-key');
        }
        public static function decryptString($value) {
            $parts = explode('.', $value, 2);
            if (count($parts) !== 2 || !hash_equals(hash_hmac('sha256', $parts[0], 'isolated-test-key'), $parts[1])) throw new \RuntimeException('Invalid test ticket');
            return base64_decode($parts[0], true);
        }
    }
    class DB {
        public static $orders = [], $prescriptions = [], $transactions = 0;
        public static function connection($name) { return new \ChargeConnectionDouble; }
    }
}
namespace {
    require dirname(__DIR__, 2) . '/app/Services/Pharmacy/DispensingClaim.php';
    require dirname(__DIR__, 2) . '/app/Support/HasDispensingClaim.php';
    require dirname(__DIR__, 2) . '/app/Services/Pharmacy/InventoryMutation.php';
    use App\Services\Pharmacy\DispensingClaim;

    function ownershipCheck($condition, $message) {
        if (!$condition) throw new \RuntimeException($message);
    }
    function ownershipFailure(callable $operation) {
        try { $operation(); } catch (\Throwable $error) { return; }
        throw new \RuntimeException('Expected failure');
    }
    $claimTestSession = [];
    $claimTestService = null;
    $claimTestActor = 'user-a';
    function auth() {
        return new class { public function id() { global $claimTestActor; return $claimTestActor; } };
    }
    function session($value) {
        global $claimTestSession;
        if (is_array($value)) { $claimTestSession = array_merge($claimTestSession, $value); return; }
        if ($value === 'dispensing-claims') {
            $claims = [];
            foreach ($claimTestSession as $key => $identity) {
                if (strpos($key, 'dispensing-claims.') === 0) $claims[substr($key, 18)] = $identity;
            }
            return $claims;
        }
        return $claimTestSession[$value] ?? null;
    }
    function app($class) {
        global $claimTestService;
        ownershipCheck($class === DispensingClaim::class, 'Unexpected application dependency');
        return $claimTestService;
    }
    function report($error) {}
    class ChargeConnectionDouble {
        private $keys = [];
        private $filters = [];
        public function table($name) { ownershipCheck(in_array($name, ['hospital.dbo.hrxo', 'webapp.dbo.prescription_data as data']), 'Unexpected table'); return $this; }
        public function join(...$arguments) { return $this; }
        public function where($key, $value) { $this->filters[$key] = $value; return $this; }
        public function exists() {
            return (\Illuminate\Support\Facades\DB::$prescriptions[$this->filters['data.id']] ?? null) === $this->filters['encounter.hpercode'];
        }
        public function whereIn($column, $keys) { $this->keys = $keys; return $this; }
        public function pluck($column) {
            ownershipCheck($column === 'hpercode', 'Expected patient lookup');
            $rows = array_values(array_intersect_key(\Illuminate\Support\Facades\DB::$orders, array_flip($this->keys)));
            return new class($rows) {
                private $rows;
                public function __construct($rows) { $this->rows = $rows; }
                public function all() { return $this->rows; }
            };
        }
        public function transaction($operation) { \Illuminate\Support\Facades\DB::$transactions++; return $operation(); }
        public function selectOne() { throw new \RuntimeException('Charging must not acquire an SQL application lock'); }
    }
    class ClaimScreenDouble {
        use \App\Support\HasDispensingClaim;
        public $id, $hpercode, $enccode, $writes = 0, $skippedRenders = 0;
        public $order_qty = null, $selected_items = [], $queueId = null, $currentQueueStatus = null;
        protected function resetExcept(...$properties) {
            $keep = count($properties) === 1 && is_array($properties[0]) ? $properties[0] : $properties;
            foreach ((new \ReflectionClass($this))->getDefaultProperties() as $property => $value) {
                if (!in_array($property, $keep, true)) $this->$property = $value;
            }
        }
        public function resetArrayForm() { $this->resetDispensingFormExcept(['id', 'selected_items']); }
        public function resetVariadicForm() { $this->resetDispensingFormExcept('id', 'selected_items'); }
        public function skipRender() { $this->skippedRenders++; }
        public function __construct($id, $patient) { $this->id = $id; $this->hpercode = $patient; $this->enccode = 'signed-encounter-' . $patient; }
        public function enter() { $this->startDispensingClaim(); }
        public function mutate() { if (!$this->requireDispensingClaim()) return; $this->writes++; }
        public function mutateOrder($key) { if (!$this->requireDispensingClaim([$key])) return; $this->writes++; }
        public function mutatePrescription($id) { if (!$this->requireDispensingPrescription($id)) return; $this->writes++; }
    }

    $directory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'dispensing-user-test-' . bin2hex(random_bytes(8));
    $now = 1000;
    $clock = function () use (&$now) { return $now; };
    $first = new DispensingClaim($directory, 120, $clock);
    $second = new DispensingClaim($directory, 120, $clock);
    try {
        $claimTestActor = 'user-a';
        $claimTestService = $first;
        $tabA = new ClaimScreenDouble('a-patient-one', 'patient-one');
        $tabA->enter();
        ownershipCheck(!$tabA->dispensingBlocked, 'First patient must be accessible');
        $tabA->dehydrate();
        $claimTestService = $second;
        $tabB = new ClaimScreenDouble('a-patient-two', 'patient-two');
        $tabB->enter();
        ownershipCheck(!$tabB->dispensingBlocked, 'Different patients in multiple tabs must not conflict');
        $tabB->dehydrate();
        $samePatient = new ClaimScreenDouble('a-patient-one-second-tab', 'patient-one');
        $samePatient->enter();
        ownershipCheck(!$samePatient->dispensingBlocked, 'Same user must be allowed multiple tabs for the same patient');
        $samePatient->dehydrate();
        $reloaded = new ClaimScreenDouble('a-refreshed-component', 'patient-one');
        $reloaded->enter();
        ownershipCheck(!$reloaded->dispensingBlocked, 'Refresh must work immediately without ticket or recovery calls');
        $reloaded->dehydrate();

        unset($claimTestSession['dispensing-claims.a-refreshed-component']);
        $reloaded->mutate();
        ownershipCheck($reloaded->writes === 1, 'Signed context must survive lost per-component session entries');
        $reloaded->dehydrate();
        foreach (['resetArrayForm', 'resetVariadicForm'] as $resetMethod) {
            $reloaded->queueId = 42; $reloaded->currentQueueStatus = 'ready';
            $reloaded->selected_items = ['selected']; $reloaded->order_qty = 7;
            $context = $reloaded->dispensingContext;
            $reloaded->$resetMethod();
            ownershipCheck(!$reloaded->dispensingBlocked && $reloaded->queueId === 42 && $reloaded->order_qty === null, 'Form reset must retain access/queue while clearing input');
            ownershipCheck($reloaded->dispensingContext === $context && $reloaded->selected_items === ['selected'], 'Form reset must preserve signed context and selection');
            $reloaded->mutate();
            ownershipCheck($reloaded->writes === 1, 'Reset owner must continue without recovery');
            $reloaded->dehydrate();
        }

        $claimTestActor = 'user-b';
        $claimTestService = $first;
        $foreign = new ClaimScreenDouble('b-same-patient', 'patient-one');
        $foreign->enter();
        ownershipCheck($foreign->dispensingBlocked && $foreign->dispensingForeignClaim, 'Different user on the same patient must be blocked');
        $foreign->dispensingBlocked = false;
        $foreign->mutate();
        ownershipCheck($foreign->writes === 0, 'UI tampering cannot authorize the other user');
        ownershipCheck(!$foreign->recoverDispensingClaim(), 'Recovery cannot override another user');
        $foreign->dehydrate();
        $independent = new ClaimScreenDouble('b-other-patient', 'patient-three');
        $independent->enter();
        ownershipCheck(!$independent->dispensingBlocked, 'Different users with different patients must remain independent');
        $independent->dehydrate();

        $claimTestActor = 'user-a';
        $claimTestService = $first;
        $tabA->mutate(); // Keep the request guard held.
        $claimTestService = $second;
        $busy = new ClaimScreenDouble('a-concurrent-request', 'patient-one');
        $busy->enter();
        ownershipCheck($busy->dispensingBlocked && !$busy->dispensingForeignClaim, 'An overlapping same-user request is busy, not another-user modal');
        $busy->dehydrate();
        $claimTestService = $first; $tabA->dehydrate();
        $claimTestService = $second; $busy->mutate();
        ownershipCheck($busy->writes === 1, 'Same user must continue once the running request finishes');
        $busy->dehydrate();

        unset($claimTestSession['dispensing-claims.a-refreshed-component']);
        $reloaded->hpercode = 'patient-three';
        $reloaded->mutate();
        ownershipCheck($reloaded->dispensingBlocked, 'Changing the public patient must fail signed context validation');
        $reloaded->hpercode = 'patient-one'; $reloaded->dehydrate();

        $claimTestService = $first;
        $first->claim('legacy-patient', 'legacy-random-token', true); $first->close();
        $claimTestSession['dispensing-claims.legacy-tab'] = ['actor' => 'user-a', 'patient' => 'legacy-patient', 'owner' => 'legacy-random-token'];
        $migrated = new ClaimScreenDouble('new-user-policy', 'legacy-patient');
        $migrated->enter();
        ownershipCheck(!$migrated->dispensingBlocked, 'Older same-login per-tab claims must migrate automatically');
        $migrated->dehydrate();

        $claimTestService = $second;
        $batchRuns = 0;
        $second->forPatients(['patient-one'], function () use (&$batchRuns) { $batchRuns++; });
        ownershipCheck($batchRuns === 1, 'Authenticated batch must share the same user ownership');
        $second->close();
        $claimTestActor = 'user-b';
        ownershipFailure(function () use ($second) { $second->forPatients(['patient-one'], function () {}); });
        $second->close();

        $now += 121;
        $foreign->dispensingBlocked = true;
        $foreign->mutate();
        ownershipCheck($foreign->writes === 1, 'After lease expiry a different user may acquire free access');
        $foreign->dehydrate();
        $claimTestActor = 'user-a';
        $tabA->mutate();
        ownershipCheck($tabA->dispensingBlocked && $tabA->dispensingForeignClaim, 'Expired old owner cannot overwrite a new user claim');
        $tabA->dehydrate();
        echo "PASS: user-scoped ownership, different-patient tabs, same-user tabs/refresh, lost-session context, form resets, cross-user exclusion, busy request fencing, legacy migration and batch ownership (no database).\n";
    } finally {
        $first->close(); $second->close();
        foreach (glob($directory . DIRECTORY_SEPARATOR . '*.json') ?: [] as $file) unlink($file);
        if (is_dir($directory)) rmdir($directory);
    }
}

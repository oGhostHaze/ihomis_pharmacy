<?php

namespace App\Http\Livewire\Pharmacy\Dispensing;

use Carbon\Carbon;
use Livewire\Component;
use App\Models\Pharmacy\Drug;
use App\Jobs\LogDrugStockIssue;
use Illuminate\Support\Facades\DB;
use App\Models\Hospital\Department;
use App\Models\References\ChargeCode;
use Illuminate\Support\Facades\Crypt;
use App\Models\Pharmacy\Drugs\DrugStock;
use App\Models\Pharmacy\Drugs\DrugStockLog;
use App\Models\Pharmacy\Drugs\DrugStockCard;
use App\Models\Pharmacy\Dispensing\DrugOrder;
use App\Models\Pharmacy\Drugs\DrugStockIssue;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use App\Models\Record\Encounters\EncounterLog;
use App\Models\Record\Prescriptions\Prescription;
use App\Models\Pharmacy\Dispensing\DrugOrderReturn;
use App\Models\Pharmacy\Dispensing\OrderChargeCode;
use App\Models\Record\Prescriptions\PrescriptionData;
use App\Models\Record\Prescriptions\PrescriptionDataIssued;
use App\Services\Pharmacy\UdddsService;

class EncounterTransactionView extends Component
{
    use LivewireAlert;
    use \App\Support\HasDispensingClaim;

    protected $listeners = ['charge_items', 'issue_order', 'add_item', 'return_issued', 'add_prescribed_item', 'delete_item', 'deactivate_rx', 'update_qty', 'remove_from_uddds', 'enroll_in_uddds'];

    public $generic, $charge_code = [];
    public $enccode, $location_id, $hpercode, $toecode, $mssikey, $tacode;

    public $order_qty, $unit_price, $return_qty, $docointkey;
    public $item_id;
    public $ems, $maip, $wholesale, $caf, $type, $konsulta, $pcso, $phic, $pay, $service, $doh_free, $gamot, $bnb = false;

    public $is_ris = false;
    public $remarks;

    public $charges;
    protected $encounter = [];

    public $selected_items = [];
    public $marked_items = false;
    public $selected_remarks, $new_remarks;

    public $patient;
    public $active_prescription = [], $extra_prescriptions = [];
    public $active_prescription_all = [], $extra_prescriptions_all = [];
    public $adm;
    public $rx_charge_code;

    public $patient_room, $wardname, $rmname;
    public $code;
    public $encdate;
    public $diagtext;
    public $patlast;
    public $patfirst;
    public $patmiddle, $billstat = null;
    public $adttl_remarks;

    public $rx_id, $rx_dmdcomb, $rx_dmdctr, $empid, $mss, $deptcode;
    public $rx_order_type = 'BASIC';
    public $uddds_start_date, $uddds_end_date;
    public $uddds_interval_days = 1;
    public $uddds_ready = false;

    public $stock_changes = false;
    public $is_walkin_linked_encounter = false;
    public $resolved_walkin_enccode;
    public $take_home_mgh_label = 'Take Home / MGH';


    public function hydrate()
    {
        $this->loadDispensingPrescriptionRelations();
    }

    /** Livewire restores model IDs; batch the relations needed by actions and rows. */
    protected function loadDispensingPrescriptionRelations(): void
    {
        $relations = [
            'active_prescription' => ['data_active.dm', 'data_active.employee'],
            'active_prescription_all' => ['data.dm', 'data.employee'],
            'extra_prescriptions' => ['data_active.dm', 'data_active.employee', 'employee'],
            'extra_prescriptions_all' => ['data.dm', 'data.employee', 'employee'],
        ];
        foreach ($relations as $property => $paths) {
            if ($this->{$property} instanceof \Illuminate\Database\Eloquent\Collection) {
                $this->{$property}->loadMissing($paths);
            }
        }
    }

    public function render()
    {
        $this->loadDispensingPrescriptionRelations();

        $enccode = str_replace('--', ' ', Crypt::decrypt($this->enccode));

        if ($this->toecode == 'WALKN') {
            $rxos = DB::connection('hospital')->select("SELECT docointkey, pcchrgcod, dodate, pchrgqty, estatus, qtyissued, pchrgup, pcchrgamt, drug_concat, chrgdesc, remarks, mssikey, tx_type, prescription_data_id, hrxo.original_enccode,
                                        " . UdddsService::hrxoSelectColumns() . ",
                                        pd.qty as rx_qty, pd.remark as rx_frequency, pd.frequency as rx_days, pd.addtl_remarks as rx_addtl_remarks,
                                        CASE WHEN hrxo.original_enccode IS NULL THEN 0 ELSE 1 END AS is_mgh_item
                                    FROM henctr enctr
                                    INNER JOIN hospital.dbo.hrxo ON enctr.enccode = hrxo.enccode
                                    INNER JOIN hdmhdr ON hdmhdr.dmdcomb = hrxo.dmdcomb AND hdmhdr.dmdctr = hrxo.dmdctr
                                    INNER JOIN hcharge ON orderfrom = chrgcode
                                    LEFT JOIN hpatmss ON hrxo.enccode = hpatmss.enccode
                                    LEFT JOIN webapp.dbo.prescription_data pd ON pd.id = hrxo.prescription_data_id
                                    WHERE hrxo.hpercode = '" . $this->hpercode . "' AND enctr.toecode = 'WALKN'
                                    ORDER BY is_uddds DESC, uddds_source_docointkey ASC, dodate DESC");
        } else {
            $rxos = DB::connection('hospital')->select("SELECT docointkey, pcchrgcod, dodate, pchrgqty, estatus, qtyissued, pchrgup, pcchrgamt, drug_concat, chrgdesc, remarks, mssikey, tx_type, prescription_data_id, hrxo.original_enccode,
                                        " . UdddsService::hrxoSelectColumns() . ",
                                        pd.qty as rx_qty, pd.remark as rx_frequency, pd.frequency as rx_days, pd.addtl_remarks as rx_addtl_remarks,
                                        CASE WHEN hrxo.original_enccode = '" . $enccode . "' THEN 1 ELSE 0 END AS is_mgh_item
                                    FROM hospital.dbo.hrxo
                                    INNER JOIN hdmhdr ON hdmhdr.dmdcomb = hrxo.dmdcomb AND hdmhdr.dmdctr = hrxo.dmdctr
                                    INNER JOIN hcharge ON orderfrom = chrgcode
                                    LEFT JOIN hpatmss ON hrxo.enccode = hpatmss.enccode
                                    LEFT JOIN webapp.dbo.prescription_data pd ON pd.id = hrxo.prescription_data_id
                                    WHERE hrxo.enccode = '" . $enccode . "'
                                        OR hrxo.original_enccode = '" . $enccode . "'
                                    ORDER BY is_uddds DESC, uddds_source_docointkey ASC, dodate DESC");
        }

        foreach ($rxos as $rxo) {
            $rxo->rx_drug_display = PrescriptionData::formatDrugDescription($rxo->drug_concat ?? '');
            $formatted = PrescriptionData::formatIssueRemarks(
                $rxo->rx_qty ?? null,
                $rxo->rx_frequency ?? null,
                $rxo->rx_days ?? null,
                $rxo->rx_addtl_remarks ?? null
            );
            $saved = trim((string) ($rxo->remarks ?? ''));
            $rxo->remarks_display = $saved !== '' ? $saved : $formatted;
        }

        $stocks = DB::connection('hospital')->select("SELECT pharm_drug_stocks.dmdcomb, pharm_drug_stocks.dmdctr, pharm_drug_stocks.drug_concat, hcharge.chrgdesc, pharm_drug_stocks.chrgcode, hdmhdrprice.retail_price, dmselprice, pharm_drug_stocks.loc_code, pharm_drug_stocks.dmdprdte as dmdprdte, SUM(stock_bal) as stock_bal, MAX(id) as id, MIN(exp_date) as exp_date, hdmhdrprice.acquisition_cost
                                FROM hospital.dbo.pharm_drug_stocks
                                INNER JOIN hcharge on hcharge.chrgcode = pharm_drug_stocks.chrgcode
                                INNER JOIN hdmhdrprice on hdmhdrprice.dmdprdte = pharm_drug_stocks.dmdprdte
                                WHERE loc_code = '" . $this->location_id . "'
                                AND pharm_drug_stocks.drug_concat LIKE '%" . implode("''", explode("'", $this->generic)) . "%'
                                AND stock_bal > 0
                                GROUP BY pharm_drug_stocks.dmdcomb, pharm_drug_stocks.dmdctr, pharm_drug_stocks.chrgcode, hdmhdrprice.retail_price, hdmhdrprice.acquisition_cost, dmselprice, pharm_drug_stocks.drug_concat, hcharge.chrgdesc, pharm_drug_stocks.loc_code, pharm_drug_stocks.dmdprdte
                                ORDER BY pharm_drug_stocks.drug_concat");


        $summaries = DB::connection('hospital')->select("
            SELECT drug_concat, SUM(qtyissued) qty_issued, MAX(dodtepost) last_issue
                FROM hrxo
            JOIN hdmhdr ON hrxo.dmdcomb = hdmhdr.dmdcomb AND hrxo.dmdctr = hdmhdr.dmdctr
                WHERE (enccode = '" . $enccode . "' OR original_enccode = '" . $enccode . "') AND estatus = 'S'
            GROUP BY drug_concat
        ");

        $departments = DB::connection('hospital')->select("SELECT * FROM hdept WHERE deptstat = 'A'");
        $this->uddds_ready = UdddsService::hasHrxoColumns();

        $this->dispatchBrowserEvent('issued');
        $encounter = $this->encounter;

        return view('livewire.pharmacy.dispensing.encounter-transaction-view', compact(
            'rxos',
            'stocks',
            'encounter',
            'departments',
            'summaries',
        ));
    }


    public function mount($enccode)
    {
        $this->enccode = $enccode;

        $this->location_id = session('pharm_location_id');

        $enccode = str_replace('--', ' ', Crypt::decrypt($this->enccode));

        $encounter = collect(DB::connection('hospital')->select("SELECT TOP 1 enctr.hpercode, enctr.toecode,
                                                COALESCE(NULLIF(LTRIM(RTRIM(CASE
                                                    WHEN enctr.toecode IN ('ADM', 'OPDAD', 'ERADM') THEN accommodation_adm.tacode
                                                    WHEN enctr.toecode = 'ER' THEN accommodation_er.tacode
                                                    WHEN enctr.toecode = 'OPD' THEN accommodation_opd.tacode
                                                END)), ''), enctr.tacode) AS tacode, enctr.enccode, enctr.encdate, diag.diagtext, pat.patlast, pat.patfirst, pat.patmiddle,
                                                mss.mssikey, ward.wardname, room.rmname, track.billstat
                                FROM henctr as enctr
                                LEFT JOIN hadmlog as accommodation_adm ON enctr.enccode = accommodation_adm.enccode
                                LEFT JOIN herlog as accommodation_er ON enctr.enccode = accommodation_er.enccode
                                LEFT JOIN hopdlog as accommodation_opd ON enctr.enccode = accommodation_opd.enccode
                                LEFT JOIN hactrack as track ON enctr.enccode = track.enccode
                                LEFT JOIN hencdiag as diag ON enctr.enccode = diag.enccode
                                INNER JOIN hperson as pat ON enctr.hpercode = pat.hpercode
                                LEFT JOIN hpatmss as mss ON enctr.enccode = mss.enccode
                                LEFT JOIN hpatroom as patroom ON enctr.enccode = patroom.enccode
                                LEFT JOIN hward as ward ON patroom.wardcode = ward.wardcode
                                LEFT JOIN hroom as room ON patroom.rmintkey = room.rmintkey
                                WHERE enctr.enccode = '" . $enccode . "'
                                ORDER BY patroom.hprdate DESC
                                "))->first();


        $this->active_prescription = Prescription::where('enccode', $enccode)->with('data_active')->has('data_active')->get();
        $this->active_prescription_all = Prescription::where('enccode', $enccode)->with('data')->get();
        $past_log = null;
        switch ($encounter->toecode) {
            case 'ADM':
                $past_log = EncounterLog::where('hpercode', $encounter->hpercode)
                    ->where(function ($query) {
                        $query->where('toecode', 'ERADM')
                            ->orWhere('toecode', 'OPDAD');
                    })
                    ->latest('encdate')
                    ->first();
                break;

            case 'OPDAD':
                $past_log = EncounterLog::where('hpercode', $encounter->hpercode)
                    ->where(function ($query) {
                        $query->where('toecode', 'OPD');
                    })
                    ->latest('encdate')
                    ->first();
                break;

            case 'ERADM':
                $past_log = EncounterLog::where('hpercode', $encounter->hpercode)
                    ->where(function ($query) {
                        $query->where('toecode', 'ER');
                    })
                    ->latest('encdate')
                    ->first();
                break;
        }

        if ($past_log) {
            $this->extra_prescriptions = Prescription::where('enccode', $past_log->enccode)->with('data_active')->has('data_active')->get();
            $this->extra_prescriptions_all = Prescription::where('enccode', $past_log->enccode)->with('data')->get();
        }

        if (!$this->hpercode) {
            $this->hpercode = $encounter->hpercode;
            $this->toecode = $encounter->toecode;
        }
        $this->mssikey = $encounter->mssikey;
        $this->tacode = $encounter->tacode;
        $this->encounter = $encounter;
        $this->code  = $encounter->enccode;
        $this->encdate = $encounter->encdate;
        $this->diagtext = $encounter->diagtext;
        $this->patlast = $encounter->patlast;
        $this->patfirst = $encounter->patfirst;
        $this->patmiddle = $encounter->patmiddle;
        $this->wardname = $encounter->wardname;
        $this->rmname = $encounter->rmname;
        $this->billstat = $encounter->billstat;
        $this->is_walkin_linked_encounter = $this->shouldUseWalkInLinkedProcess($enccode, $encounter->toecode, $encounter->billstat);
        $this->resolved_walkin_enccode = $this->is_walkin_linked_encounter ? $this->getLatestWalkInEncounter() : null;
        if (!$this->charges) {
            $this->charges = ChargeCode::where('bentypcod', 'DRUME')
                ->where('chrgstat', 'A')
                ->whereIn('chrgcode', app('chargetable'))
                ->get();
        }
        // $this->departments = Department::where('deptstat', 'A')->get();
        $this->startDispensingClaim();
    }

    protected function isDischargeEncounter($enccode)
    {
        return DB::connection('hospital')->table('hospital.dbo.henctr as enctr')
            ->join('hospital.dbo.hadmlog as adm', 'enctr.enccode', '=', 'adm.enccode')
            ->join('hospital.dbo.hdocord as ord', 'enctr.enccode', '=', 'ord.enccode')
            ->where('enctr.enccode', $enccode)
            ->whereIn('enctr.toecode', ['ADM', 'OPDAD', 'ERADM'])
            ->where('ord.orcode', 'DISCH')
            ->whereNull('adm.disdate')
            ->exists();
    }

    protected function shouldUseWalkInLinkedProcess($enccode, $toecode, $billstat)
    {
        if (!in_array($toecode, ['ADM', 'OPDAD', 'ERADM', 'ER'])) {
            return false;
        }

        return $billstat == '02' || $billstat == '03';
    }

    protected function getLatestWalkInEncounter()
    {
        $walkIn = EncounterLog::where('encstat', 'W')
            ->where('toecode', 'WALKN')
            ->where('hpercode', $this->hpercode)
            ->latest('encdate')
            ->first();

        if ($walkIn) {
            return $walkIn->enccode;
        }

        return null;
    }

    protected function resolveLatestWalkInEncounter()
    {
        $walkInEnccode = $this->getLatestWalkInEncounter();

        if ($walkInEnccode) {
            return $walkInEnccode;
        }

        $newEnccode = '0000040' . $this->hpercode . date('m/d/Yh:i:s', strtotime(now()));

        EncounterLog::create([
            'enccode' => $newEnccode,
            'fhud' => '0000040',
            'hpercode' => $this->hpercode,
            'encdate' => now(),
            'enctime' => now(),
            'toecode' => 'WALKN',
            'sopcode1' => 'SELPA',
            'encstat' => 'W',
            'confdl' => 'N',
        ]);

        return $newEnccode;
    }

    protected function mappedAccommodationType(): ?string
    {
        // Legacy encounter logs retain accommodation when henctr is reclassified for PHIC.
        switch (strtoupper(trim((string) $this->tacode))) {
            case 'ADPAY':
            case 'PAY':
            case 'MEDPY':
            case 'SECIT':
            case 'PHPAD':
            case 'NPHPA':
                return 'pay';
            case 'SERVI':
            case 'MEDCH':
            case 'PHSED':
            case 'PHICI':
            case 'NPHSE':
                return 'service';
            case 'EMS':
            case 'EMSME':
            case 'EMSDE':
                return 'ems';
            default:
                return null;
        }
    }

    public function getAccommodationLabel(): string
    {
        $type = $this->mappedAccommodationType();

        return $type === 'ems' ? 'EMS' : ($type ? ucfirst($type) : 'Unclassified');
    }

    protected function accommodationTransactionType(): string
    {
        $type = $this->mappedAccommodationType();
        if ($type !== null) {
            return $type;
        }

        throw \Illuminate\Validation\ValidationException::withMessages([
            'transaction' => 'The encounter accommodation is missing or unrecognized. Correct it in registration before dispensing.',
        ]);
    }

    protected function encounterStateProperties()
    {
        return [
            'code',
            'enccode',
            'location_id',
            'encounter',
            'hpercode',
            'toecode',
            'mssikey',
            'tacode',
            'encdate',
            'diagtext',
            'patlast',
            'patfirst',
            'patmiddle',
            'wardname',
            'rmname',
            'billstat',
            'is_walkin_linked_encounter',
            'resolved_walkin_enccode',
            'take_home_mgh_label',
            'uddds_ready',
        ];
    }

    public function charge_items()
    {
        if (!$this->requireDispensingClaim()) return;
        return app(\App\Services\Pharmacy\InventoryMutation::class)->runCharging($this->selected_items, $this->hpercode, function () {
            return $this->perform_charge_items();
        });
    }

    private function perform_charge_items()
    {
        if ($problem = app(UdddsService::class)->generatedOrderProblem($this->selected_items)) {
            $this->alert('error', $problem);
            return;
        }

        $charge_code = OrderChargeCode::create([
            'charge_desc' => 'a',
        ]);
        $cnt = 0;
        $pcchrgcod = 'P' . date('y') . '-' . sprintf('%07d', $charge_code->id);
        foreach ($this->selected_items as $docointkey) {
            $cnt += DB::connection('hospital')->update(
                "UPDATE hospital.dbo.hrxo SET pcchrgcod = ?, estatus = 'P' WHERE docointkey = ? AND ((estatus = 'U' OR orderfrom = 'DRUMK' OR pchrgup = 0) AND pcchrgcod IS NULL)",
                [$pcchrgcod, trim((string) $docointkey, "'\"")]
            );
        }
        if ($cnt and $cnt != 0) {
            // The caller receives this only after runCharging commits successfully.
            return ['status' => 'success', 'pcchrgcod' => $pcchrgcod];
        } else {
            $this->alert('error', 'No item to charge.');
            return ['status' => 'error'];
        }
    }

    public function issue_order($bnb = null)
    {
        if (!$this->requireDispensingClaim($this->selected_items)) return;
        return app(\App\Services\Pharmacy\InventoryMutation::class)->runForOrders($this->selected_items, function () use ($bnb) {
            return $this->perform_issue_order($bnb);
        });
    }

    private function perform_issue_order($bnb = null)
    {
        $keys = array_map(function ($key) { return trim((string) $key, "'\""); }, $this->selected_items);
        $orders = DrugOrder::whereIn('docointkey', $keys)->orderBy('docointkey')->get();
        if ($orders->isEmpty() || $orders->count() !== count($keys) || $orders->contains(function ($order) { return (float) $order->qtyissued > 0 || $order->estatus === 'S'; })) {
            throw \Illuminate\Validation\ValidationException::withMessages(['transaction' => 'Some selected orders are already issued or changed. Refresh the list.']);
        }
        if ($problem = app(UdddsService::class)->generatedOrderProblem($this->selected_items)) {
            $this->alert('error', $problem);
            return;
        }

        if ($bnb !== null) {
            $this->bnb = filter_var($bnb, FILTER_VALIDATE_BOOLEAN);
        }

        if (in_array($this->toecode, ['ADM', 'OPDAD', 'ERADM'])) {
            $this->type = $this->accommodationTransactionType();
        }

        app(\App\Services\Pharmacy\InventoryMutation::class)->reserveStock($orders, session('pharm_location_id'));

        $enccode = str_replace('--', ' ', Crypt::decrypt($this->enccode));
        $cnt = 0;

        $rxos = $orders->filter(function ($order) {
            return $order->estatus === 'P' || $order->orderfrom === 'DRUMK' || (float) $order->pchrgup === 0.0;
        })->all();
        if (count($rxos) !== count($keys)) throw \Illuminate\Validation\ValidationException::withMessages(['transaction' => 'Some selected orders are not ready to issue. Refresh the orders.']);

        $udddsService = app(UdddsService::class);

        if ($this->toecode == 'ADM' or $this->toecode == 'OPDAD' or $this->toecode == 'ERADM') {
            $this->type = $this->accommodationTransactionType();
        } else {
            if ($this->ems) {
                $this->type = 'ems';
            } else if ($this->maip) {
                $this->type = 'maip';
            } else if ($this->wholesale) {
                $this->type = 'wholesale';
            } else if ($this->service) {
                $this->type = 'service';
            } else if ($this->caf) {
                $this->type = 'caf';
            } else if ($this->is_ris) {
                $this->type = 'ris';
            } else if ($this->pcso) {
                $this->type = 'pcso';
            } else if ($this->phic) {
                $this->type = 'phic';
            } else if ($this->konsulta) {
                $this->type = 'konsulta';
            } else if ($this->doh_free) {
                $this->type = 'doh_free';
            } else if ($this->gamot) {
                $this->type = 'gamot';
            } else {
                $this->type = 'opdpay';
            }
            if ($this->toecode != 'ER') {
                $this->validate(['deptcode' => 'required'], ['deptcode.required' => 'Please select department.']);
            }
        }
        $temp_type = $this->type;

        foreach ($rxos as $rxo) {

            if ($rxo->orderfrom == 'DRUMK') {
                $this->type = 'service';
            }
            $this->type = $temp_type;

            $stocks = DB::connection('hospital')->select(
                "SELECT pharm_drug_stocks.*, hdmhdrprice.dmduprice
                    FROM pharm_drug_stocks
                    JOIN hdmhdrprice ON pharm_drug_stocks.dmdprdte = hdmhdrprice.dmdprdte
                WHERE pharm_drug_stocks.dmdcomb = ?
                    AND pharm_drug_stocks.dmdctr = ?
                    AND pharm_drug_stocks.chrgcode = ?
                    AND pharm_drug_stocks.loc_code = ?
                    AND pharm_drug_stocks.exp_date > ?
                    AND pharm_drug_stocks.stock_bal > 0
                ORDER BY pharm_drug_stocks.exp_date ASC, pharm_drug_stocks.id ASC",
                [$rxo->dmdcomb, $rxo->dmdctr, $rxo->orderfrom, session('pharm_location_id'), date('Y-m-d')]
            );
            if ($stocks) {
                $total_deduct = $rxo->pchrgqty;
                $dmdcomb = $rxo->dmdcomb;
                $dmdctr = $rxo->dmdctr;
                $docointkey = $rxo->docointkey;
                $loc_code = $rxo->loc_code;
                $chrgcode = $rxo->orderfrom;
                $unit_price = $rxo->pchrgup;
                $pcchrgamt = $rxo->pcchrgamt;
                $pcchrgcod = $rxo->pcchrgcod;
                $tag = $this->type;

                foreach ($stocks as $stock) {
                    $trans_qty = 0;
                    if ($total_deduct) {
                        if (!$rxo->ris) {
                            if ($total_deduct > $stock->stock_bal) {
                                $trans_qty = $stock->stock_bal;
                                $total_deduct -= $stock->stock_bal;
                                $stock_bal = 0;
                            } else {
                                $trans_qty = $total_deduct;
                                $stock_bal = $stock->stock_bal - $total_deduct;
                                $total_deduct = 0;
                            }
                            $cnt = app(\App\Services\Pharmacy\InventoryMutation::class)->deductStock($stock->id, $trans_qty);
                        } else {
                            $total_deduct = 0;
                            $cnt = 1;
                        }
                        $drug_concat = '';
                        $drug_concat = implode("", explode('_', $stock->drug_concat));

                        $this->log_stock_issue($stock->id, $docointkey, $dmdcomb, $dmdctr, $loc_code, $chrgcode, $stock->exp_date, $trans_qty, $unit_price, $pcchrgamt, session('user_id'), $rxo->hpercode, $rxo->enccode, $this->toecode, $pcchrgcod, $tag, $rxo->ris, $stock->dmdprdte, $stock->retail_price, $drug_concat, date('Y-m-d'), now(), session('active_consumption'), $stock->dmduprice);
                    }
                }
                if ($total_deduct > 0) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['stock' => 'Insufficient stock. Nothing was issued; refresh the orders.']);
                }
                if ($cnt == 1) {
                    $postedAt = now();
                    $cnt = DB::connection('hospital')->update(
                        "UPDATE hospital.dbo.hrxo SET estatus = 'S', qtyissued = ?, tx_type = ?, dodtepost = ?, dotmepost = ?, deptcode = ?
                         WHERE docointkey = ? AND (qtyissued IS NULL OR qtyissued = 0) AND estatus <> 'S' AND (estatus = 'P' OR orderfrom = 'DRUMK' OR pchrgup = 0)",
                        [$rxo->pchrgqty, $tag, $postedAt, $postedAt, (string) $this->deptcode, $rxo->docointkey]
                    );
                    if ($cnt !== 1) throw \Illuminate\Validation\ValidationException::withMessages(['transaction' => 'The order changed. Nothing was issued; refresh the orders.']);
                    $this->log_hrxoissue($rxo->docointkey, $rxo->enccode, $rxo->hpercode, $rxo->dmdcomb, $rxo->dmdctr, $rxo->pchrgqty, session('employeeid'), $rxo->orderfrom, $rxo->pcchrgcod, $rxo->pchrgup, $rxo->ris, $rxo->prescription_data_id, now(), $rxo->dmdprdte);
                    $this->fillEmptyRemarksFromPrescription($rxo->docointkey, $rxo->prescription_data_id, $rxo->remarks ?? null);
                }
            } else {
                throw \Illuminate\Validation\ValidationException::withMessages(['stock' => 'Insufficient stock. Nothing was issued; refresh the orders.']);
            }
        }

        if ($cnt == 1) {
            if ($this->isInpatientUdddsEncounter()) {
                $keys = array_map(function ($item) {
                    return trim($item, "'");
                }, $this->selected_items);
                $activation = $udddsService->activateOnIssued($keys);
                if (!$activation['ok']) {
                    $this->alert('warning', 'Order issued; UDDDS was not activated: ' . $activation['message']);
                    return;
                }
            }
            $this->alert('success', 'Order issued successfully.');
        } else {
            $this->alert('error', 'No item to issue.');
        }
    }

    private function log_hrxoissue($docointkey, $enccode, $hpercode, $dmdcomb, $dmdctr, $pchrgqty, $employeeid, $orderfrom, $pcchrgcod, $pchrgup, $ris, $prescription_data_id, $date, $dmdprdte)
    {
        if ($prescription_data_id) {
            PrescriptionDataIssued::on('hospital')->create([
                'presc_data_id' => $prescription_data_id,
                'docointkey' => $docointkey,
                'qtyissued' => $pchrgqty,
            ]);
        } else {
            $items = PrescriptionData::on('hospital')
                ->whereIn('presc_id', Prescription::on('hospital')->where('enccode', $enccode)->select('id'))
                ->where('stat', 'A')->whereNull('archive')
                ->where('dmdcomb', $dmdcomb)->where('dmdctr', $dmdctr)
                ->orderBy('id')->get()->unique('presc_id');
            foreach ($items as $rx_data) {
                PrescriptionDataIssued::on('hospital')->create([
                    'presc_data_id' => $rx_data->id,
                    'docointkey' => $docointkey,
                    'qtyissued' => $pchrgqty,
                ]);
                DB::connection('hospital')->update(
                    'UPDATE hospital.dbo.hrxo SET prescription_data_id = ?, prescribed_by = ? WHERE docointkey = ?',
                    [$rx_data->id, $rx_data->entry_by, $docointkey]
                );
                $rx_data->stat = 'I';
                $rx_data->save();
            }
        }

        // DrugOrderIssue::updateOrCreate([
        //     'docointkey' => $docointkey,
        //     'enccode' => $enccode,
        //     'hpercode' => $hpercode,
        //     'dmdcomb' => $dmdcomb,
        //     'dmdctr' => $dmdctr,
        // ], [
        //     'issuedte' => $date,
        //     'issuetme' => $date,
        //     'qty' => $pchrgqty,
        //     'issuedby' => $employeeid,
        //     'status' => 'A', //A
        //     'rxolock' => 'N', //N
        //     'updsw' => 'N', //N
        //     'confdl' => 'N', //N
        //     'entryby' => $employeeid,
        //     'locacode' => 'PHARM', //PHARM
        //     'dmdprdte' => $dmdprdte,
        //     'issuedfrom' => $orderfrom,
        //     'pcchrgcod' => $pcchrgcod,
        //     'chrgcode' => $orderfrom,
        //     'pchrgup' => $pchrgup,
        //     'issuetype' => 'c', //c
        //     'ris' =>  $ris ? true : false,
        // ]);
    }

    private function log_stock_issue($stock_id, $docointkey, $dmdcomb, $dmdctr, $loc_code, $chrgcode, $exp_date, $trans_qty, $unit_price, $pcchrgamt, $user_id, $hpercode, $enccode, $toecode, $pcchrgcod, $tag, $ris, $dmdprdte, $retail_price, $concat, $stock_date, $date, $active_consumption, $unit_cost)
    {
        $issued_drug = DrugStockIssue::create([
            'stock_id' => $stock_id,
            'docointkey' => $docointkey,
            'dmdcomb' => $dmdcomb,
            'dmdctr' => $dmdctr,
            'loc_code' => $loc_code,
            'chrgcode' => $chrgcode,
            'exp_date' => $exp_date,
            'qty' =>  $trans_qty,
            'pchrgup' =>  $unit_price,
            'pcchrgamt' =>  $pcchrgamt,
            'status' => 'Issued',
            'user_id' => $user_id,
            'hpercode' => $hpercode,
            'enccode' => $enccode,
            'toecode' => $toecode,
            'pcchrgcod' => $pcchrgcod,

            'ems' => $tag == 'ems' ? $trans_qty : false,
            'maip' => $tag == 'maip' ? $trans_qty : false,
            'wholesale' => $tag == 'wholesale' ? $trans_qty : false,
            'pay' => $tag == 'pay' ? $trans_qty : false,
            'opdpay' => $tag == 'opdpay' ? $trans_qty : false,
            'service' => $tag == 'service' ? $trans_qty : false,
            'caf' => $tag == 'caf' ? $trans_qty : false,
            'ris' =>  $ris ? true : false,

            'konsulta' => $tag == 'konsulta' ? $trans_qty : false,
            'pcso' => $tag == 'pcso' ? $trans_qty : false,
            'phic' => $tag == 'phic' ? $trans_qty : false,
            'doh_free' => $tag == 'doh_free' ? $trans_qty : false,
            'gamot' => $tag == 'gamot' ? $trans_qty : false,

            'dmdprdte' => $dmdprdte,
        ]);

        $date = Carbon::parse($date)->startOfMonth()->format('Y-m-d');

        $log = app(\App\Services\Pharmacy\InventoryMutation::class)->lockedRecord(DrugStockLog::class, [
            'loc_code' => $loc_code,
            'dmdcomb' => $dmdcomb,
            'dmdctr' => $dmdctr,
            'chrgcode' => $chrgcode,
            'unit_cost' => $unit_cost,
            'unit_price' => $retail_price,
            'consumption_id' => $active_consumption,
        ]);
        $log->issue_qty += $trans_qty;

        $log->wholesale += $issued_drug->wholesale;
        $log->ems += $issued_drug->ems;
        $log->maip += $issued_drug->maip;
        $log->caf += $issued_drug->caf;
        $log->ris += $issued_drug->ris ? 1 : 0;

        $log->pay += $issued_drug->pay;
        $log->service += $issued_drug->service;

        // added columns
        $log->konsulta += $issued_drug->konsulta;
        $log->pcso += $issued_drug->pcso;
        $log->phic += $issued_drug->phic;
        $log->opdpay += $issued_drug->opdpay;
        $log->doh_free += $issued_drug->doh_free;
        $log->gamot += $issued_drug->gamot;

        $log->save();

        $card = app(\App\Services\Pharmacy\InventoryMutation::class)->lockedRecord(DrugStockCard::class, [
            'chrgcode' => $chrgcode,
            'loc_code' => $loc_code,
            'dmdcomb' => $dmdcomb,
            'dmdctr' => $dmdctr,
            'exp_date' => $exp_date,
            'stock_date' => $stock_date,
            'drug_concat' => $concat,
            'dmdprdte' => $dmdprdte,
        ]);
        $card->iss += $trans_qty;
        $card->bal -= $trans_qty;

        $card->save();
        return;
    }

    public function add_item($dmdcomb, $dmdctr, $chrgcode, $loc_code, $dmdprdte, $id, $available, $exp_date, $orderType = null, $udddsStart = null, $udddsEnd = null, $qty = null, $price = null, $remarks = null, $intervalDays = 1)
    {
        if (!$this->requireDispensingClaim()) return;
        return app(\App\Services\Pharmacy\InventoryMutation::class)->runForOrders([], function () use ($dmdcomb, $dmdctr, $chrgcode, $loc_code, $dmdprdte, $id, $available, $exp_date, $orderType, $udddsStart, $udddsEnd, $qty, $price, $remarks, $intervalDays) {
            return $this->perform_add_item($dmdcomb, $dmdctr, $chrgcode, $loc_code, $dmdprdte, $id, $available, $exp_date, $orderType, $udddsStart, $udddsEnd, $qty, $price, $remarks, $intervalDays);
        });
    }

    private function perform_add_item($dmdcomb, $dmdctr, $chrgcode, $loc_code, $dmdprdte, $id, $available, $exp_date, $orderType = null, $udddsStart = null, $udddsEnd = null, $qty = null, $price = null, $remarks = null, $intervalDays = 1)
    {
        if ($this->isInpatientUdddsEncounter()) {
            $this->applyIncomingUdddsFields($orderType, $udddsStart, $udddsEnd, $intervalDays);
        } else {
            $this->clearUdddsFields();
        }

        if ($qty !== null && $qty !== '') {
            $this->order_qty = $qty;
        }

        if ($price !== null && $price !== '') {
            $this->unit_price = $price;
        }

        if ($remarks !== null) {
            $this->remarks = $remarks;
        }

        $with_rx = false;
        if ($dmdcomb == $this->rx_dmdcomb and $dmdctr == $this->rx_dmdctr) {
            $with_rx = true;
            $rx_id = $this->rx_id;
            $empid = $this->empid;
        }

        $total_deduct = $this->order_qty;

        if ($this->toecode == 'ADM' or $this->toecode == 'OPDAD' or $this->toecode == 'ERADM') {
            $this->type = $this->accommodationTransactionType();
        } else {
            if ($this->ems) {
                $this->type = 'ems';
            } else if ($this->maip) {
                $this->type = 'maip';
            } else if ($this->wholesale) {
                $this->type = 'wholesale';
            } else if ($this->service) {
                $this->type = 'service';
            } else if ($this->caf) {
                $this->type = 'caf';
            } else if ($this->is_ris) {
                $this->type = 'ris';
            } else if ($this->pcso) {
                $this->type = 'pcso';
            } else if ($this->phic) {
                $this->type = 'phic';
            } else if ($this->konsulta) {
                $this->type = 'konsulta';
            } else if ($this->doh_free) {
                $this->type = 'doh_free';
            } else if ($this->gamot) {
                $this->type = 'gamot';
            } else {
                $this->type = 'opdpay';
            }
        }

        if ($this->is_ris or $available >= $total_deduct) {
            $originalEnccode = str_replace('--', ' ', Crypt::decrypt($this->enccode));
            $targetEnccode = $this->is_walkin_linked_encounter ? ($this->resolved_walkin_enccode ?: $this->resolveLatestWalkInEncounter()) : $originalEnccode;
            $originalLinkEnccode = $targetEnccode !== $originalEnccode ? $originalEnccode : null;
            $docointkey = '0000040' . $this->hpercode . date('m/d/Yh:i:s', strtotime(now())) . $chrgcode . $dmdcomb . $dmdctr;

            $orderType = $this->resolvedOrderType($with_rx);
            if ($with_rx) {
                $this->remarks = $this->remarksFromPrescription($rx_id, $this->remarks);
            }
            $udddsSql = $this->hrxoUdddsInsertSql($orderType);
            $remarksSql = str_replace("'", "''", (string) ($this->remarks ?? ''));

            DB::connection('hospital')->insert("INSERT INTO hospital.dbo.hrxo(docointkey, enccode, hpercode, rxooccid, rxoref, dmdcomb, repdayno1, rxostatus,
                            rxolock, rxoupsw, rxoconfd, dmdctr, estatus, entryby, ordcon, orderupd, locacode, orderfrom, issuetype,
                            has_tag, tx_type, ris, pchrgqty, pchrgup, pcchrgamt, dodate, dotime, dodtepost, dotmepost, dmdprdte, exp_date, loc_code, item_id, remarks, prescription_data_id, prescribed_by, original_enccode{$udddsSql['columns']} )
                        VALUES ( '" . $docointkey . "', '" . $targetEnccode . "', '" . $this->hpercode . "', '1', '1', '" . $dmdcomb . "', '1', 'A',
                            'N', 'N', 'N', '" . $dmdctr . "', 'U', '" . session('employeeid') . "', 'NEWOR', 'ACTIV', 'PHARM', '" . $chrgcode . "', 'c',
                            '" . ($this->type ? true : false) . "', '" . $this->type . "', '" . ($this->is_ris ? true : false) . "', '" . $this->order_qty . "', '" . $this->unit_price . "',
                            '" . $this->order_qty * $this->unit_price . "', '" . now() . "', '" . now() . "', '" . now() . "', '" . now() . "', '" . $dmdprdte . "', '" . $exp_date . "',
                            '" . $loc_code . "', '" . $id . "', '" . $remarksSql . "', '" . ($with_rx ? $rx_id : null) . "', '" . ($with_rx ? $empid : null) . "', " . ($originalLinkEnccode ? "'" . $originalLinkEnccode . "'" : "NULL") . "{$udddsSql['values']} )");

            if ($with_rx) {
                DB::connection('webapp')->table('webapp.dbo.prescription_data')
                    ->where('id', $rx_id)
                    ->update(['stat' => 'I']);
            }

            $this->resetDispensingFormExcept(array_merge($this->encounterStateProperties(), [
                'generic',
                'rx_dmdcomb',
                'rx_dmdctr',
                'rx_id',
                'empid',
                'stocks',
                'charges',
                'selected_items',
                'patient',
                'active_prescription',
                'active_prescription_all',
                'extra_prescriptions',
                'extra_prescriptions_all',
                'adm',
                'mss',
                'summaries',
            ]));
            // $this->emit('refresh');
            $this->alert('success', 'Item added.');
            // return redirect(route('dispensing.view.enctr', $this->enccode));
        } else {
            $this->alert('error', 'Insufficient stock!');
        }
    }

    public function delete_item()
    {
        if (!$this->requireDispensingClaim($this->selected_items)) return;
        $selectedItems = implode(',', array_map(function ($item) {
            return $item;
        }, $this->selected_items));
        DB::connection('hospital')->delete("DELETE FROM hrxo WHERE docointkey IN(" . $selectedItems . ") AND (estatus = 'U' OR pcchrgcod IS NULL)");

        $this->reset('selected_items');

        $this->emit('refresh');
        $this->alert('success', 'Selected item/s deleted!');
    }

    public function return_issued(DrugOrder $item)
    {
        if (!$this->requireDispensingClaim([$item->docointkey])) return;
        return app(\App\Services\Pharmacy\InventoryMutation::class)->runForOrders([$item->docointkey], function () use ($item) {
            return $this->perform_return_issued($item);
        });
    }

    private function perform_return_issued(DrugOrder $item)
    {
        $item = DrugOrder::where('docointkey', $item->docointkey)->firstOrFail();
        $this->validate([
            'return_qty' => ['required', 'numeric', 'min:1', 'max:' . $item->qtyissued],
            'unit_price' => 'required',
            'docointkey' => 'required',
        ]);
        // $issued_items = DrugStockIssue::where('docointkey', $this->docointkey)->latest()->with('stock')->get();
        $isReturned = DrugOrderReturn::where('docointkey', $this->docointkey)
            ->where('returndate', Carbon::today())
            ->count();

        //RECORD RETURN ITEM TO hrxoreturn table
        if (!$isReturned) {
            $returnFields = array_merge([
                'docointkey' => $item->docointkey,
                'enccode' => $item->enccode,
                'hpercode' => $item->hpercode,
                'dmdcomb' => $item->dmdcomb,
                'returndate' => now(),
                'returntime' => now(),
                'qty' => $this->return_qty,
                'returnby' => session('employeeid'),
                'status' => 'A',
                'rxolock' => 'N',
                'updsw' => 'N',
                'confdl' => 'N',
                'entryby' => session('employeeid'),
                'locacode' => $item->locacode,
                'dmdctr' => $item->dmdctr,
                'dmdprdte' => $item->dmdprdte,
                'remarks' => $item->remarks,
                'returnfrom' => $item->orderfrom,
                'chrgcode' => $item->orderfrom,
                'pcchrgcod' => $item->pcchrgcod,
                'rcode' => '',
                'unitprice' => $item->pchrgup,
                'pchrgup' => $item->pchrgup,
                'loc_code' => $this->location_id,
            ], \App\Services\Pharmacy\UdddsTransactionMetadata::forReturn($item));
            $returnColumns = implode(', ', array_keys($returnFields));
            $returnPlaceholders = implode(', ', array_fill(0, count($returnFields), '?'));
            DB::connection('hospital')->insert("INSERT INTO hospital.dbo.hrxoreturn ({$returnColumns}) VALUES ({$returnPlaceholders})", array_values($returnFields));

            //DEDUCT QTYISSUED FROM hrxo and DrugStockIssue table
            $item->pcchrgamt = $item->pchrgup * ($item->qtyissued - $this->return_qty);
            $item->qtyissued -= $this->return_qty;
            $item->save();

            $issued_items = DrugStockIssue::where('docointkey', $this->docointkey)->with('stock')->latest()->get();
            $qty_to_return = $this->return_qty;
            foreach ($issued_items as $stock_issued) {
                if ($qty_to_return > $stock_issued->qty) {
                    $returned_qty = $stock_issued->qty;
                    $qty_to_return -= $stock_issued->qty;
                    $stock_issued->returned_qty = $stock_issued->qty;
                    $stock_issued->qty = 0;
                } else {
                    $returned_qty = $qty_to_return;
                    $stock_issued->qty -= $qty_to_return;
                    $stock_issued->returned_qty = $qty_to_return;
                    $qty_to_return = 0;
                    $stock_issued->qty = 0;
                }
                //Return QTY to DrugStock table
                $stock = app(\App\Services\Pharmacy\InventoryMutation::class)->lockedRecord(DrugStock::class, [
                    'dmdcomb' => $item->dmdcomb,
                    'dmdctr' => $item->dmdctr,
                    'loc_code' =>  $this->location_id,
                    'chrgcode' => $stock_issued->chrgcode,
                    'exp_date' => $stock_issued->exp_date,
                    'retail_price' => $item->pchrgup,
                    'drug_concat' => $stock_issued->stock->drug_concat,
                    'dmdnost' => $stock_issued->stock->dmdnost,
                    'strecode' => $stock_issued->stock->strecode,
                    'formcode' => $stock_issued->stock->formcode,
                    'rtecode' => $stock_issued->stock->rtecode,
                    'brandname' => $stock_issued->stock->brandname,
                    'dmdrem' => $stock_issued->stock->dmdrem,
                    'dmdrxot' => $stock_issued->stock->dmdrxot,
                    'gencode' => $stock_issued->stock->gencode,
                    'dmdprdte' => $stock_issued->stock->dmdprdte,
                ], true);
                $stock->stock_bal = $stock->stock_bal + $this->return_qty;
                $date = Carbon::parse(now())->format('Y-m-d');

                $log = app(\App\Services\Pharmacy\InventoryMutation::class)->lockedRecord(DrugStockLog::class, [
                    'loc_code' => $this->location_id,
                    'dmdcomb' => $stock_issued->stock->dmdcomb,
                    'dmdctr' => $stock_issued->stock->dmdctr,
                    'chrgcode' => $stock_issued->stock->chrgcode,
                    'unit_cost' => $stock_issued->stock->current_price ? $stock_issued->stock->current_price->acquisition_cost : 0,
                    'unit_price' => $stock_issued->stock->retail_price,
                    'consumption_id' => session('active_consumption'),
                ]);
                $log->return_qty += $returned_qty;


                $drug_concat = '';
                $drug_concat = implode("", explode('_', $stock_issued->stock->drug_concat));
                $card = app(\App\Services\Pharmacy\InventoryMutation::class)->lockedRecord(DrugStockCard::class, [
                    'chrgcode' => $log->chrgcode,
                    'loc_code' => $log->loc_code,
                    'dmdcomb' => $log->dmdcomb,
                    'dmdctr' => $log->dmdctr,
                    'exp_date' => $stock_issued->stock->exp_date,
                    'stock_date' => $date,
                    'drug_concat' => $drug_concat,
                    'dmdprdte' => $stock_issued->stock->dmdprdte,
                    'io_trans_ref_no' => $item->pcchrgcod,
                ]);
                $card->rec += $returned_qty;
                $card->bal += $returned_qty;


                $card->save();
                $log->save();
                $stock->save();
                $stock_issued->save();
            }

            $this->emit('refresh');
            $this->alert('success', 'Item returned.');
        } else {
            $this->alert('error', 'Item already returned.');
        }
    }

    public function add_prescribed_item($dmdcomb, $dmdctr)
    {
        if (!$this->requireDispensingPrescription($this->rx_id)) return;
        $rx_id = $this->rx_id;
        $empid = $this->empid;
        if (!$this->isInpatientUdddsEncounter()) {
            $this->clearUdddsFields();
        }
        $orderType = $this->resolvedOrderType(true);
        $this->remarks = $this->remarksFromPrescription($rx_id, $this->remarks);
        if (in_array($this->toecode, ['ADM', 'OPDAD', 'ERADM'])) {
            $this->type = $this->accommodationTransactionType();
        } else if ($this->ems) {
            $this->type = 'ems';
        } else if ($this->maip) {
            $this->type = 'maip';
        } else if ($this->wholesale) {
            $this->type = 'wholesale';
        } else if ($this->service) {
            $this->type = 'service';
        } else if ($this->caf) {
            $this->type = 'caf';
        } else if ($this->is_ris) {
            $this->type = 'ris';
        } else if ($this->pcso) {
            $this->type = 'pcso';
        } else if ($this->phic) {
            $this->type = 'phic';
        } else if ($this->konsulta) {
            $this->type = 'konsulta';
        } else {
            $this->type = 'pay';
        }

        $dm = DrugStock::where('dmdcomb', $dmdcomb)
            ->where('dmdctr', $dmdctr)
            ->where('chrgcode', $this->rx_charge_code)
            ->where('loc_code', $this->location_id)
            ->where('stock_bal', '>', '0')
            ->orderBy('exp_date', 'ASC')
            ->first();

        if ($dm) {
            $originalEnccode = str_replace('--', ' ', Crypt::decrypt($this->enccode));
            $targetEnccode = $this->is_walkin_linked_encounter ? ($this->resolved_walkin_enccode ?: $this->resolveLatestWalkInEncounter()) : $originalEnccode;
            $originalLinkEnccode = $targetEnccode !== $originalEnccode ? $originalEnccode : null;

            $order = [
                'docointkey' => '0000040' . $this->hpercode . date('m/d/Yh:i:s', strtotime(now())) . $dm->chrgcode . $dm->dmdcomb . $dm->dmdctr,
                'enccode' => $targetEnccode,
                'hpercode' => $this->hpercode,
                'rxooccid' => '1',
                'rxoref' => '1',
                'dmdcomb' => $dm->dmdcomb,
                'repdayno1' => '1',
                'rxostatus' => 'A',
                'rxolock' => 'N',
                'rxoupsw' => 'N',
                'rxoconfd' => 'N',
                'dmdctr' => $dm->dmdctr,
                'estatus' => 'U',
                'entryby' => session('employeeid'),
                'ordcon' => 'NEWOR',
                'orderupd' => 'ACTIV',
                'locacode' => 'PHARM',
                'orderfrom' => $dm->chrgcode,
                'issuetype' => 'c',
                'has_tag' => $this->type ? true : false, //added
                'tx_type' => $this->type, //added
                'ris' => $this->is_ris ? true : false,
                'pchrgqty' => $this->order_qty,
                'pchrgup' => $dm->current_price->dmselprice,
                'pcchrgamt' => $this->order_qty * $dm->current_price->dmselprice,
                'dodate' => now(),
                'dotime' => now(),
                'dodtepost' => now(),
                'dotmepost' => now(),
                'dmdprdte' => $dm->dmdprdte,
                'exp_date' => $dm->exp_date, //added
                'loc_code' => $dm->loc_code, //added
                'item_id' => $dm->id, //added
                'remarks' => $this->remarks, //added
                'prescription_data_id' => $rx_id,
                'prescribed_by' => $empid,
                'original_enccode' => $originalLinkEnccode,
            ];
            if (UdddsService::hasHrxoColumns() && $this->isInpatientUdddsEncounter()) {
                $order['order_type'] = $orderType;
                $order['uddds_start_date'] = $this->uddds_start_date ?: null;
                $order['uddds_end_date'] = $this->uddds_end_date ?: null;
                $order['is_uddds'] = false;
                if (UdddsService::hasIntervalColumn()) $order['uddds_interval_days'] = $this->uddds_interval_days;
            }
            DrugOrder::create($order);
            DB::connection('webapp')->table('webapp.dbo.prescription_data')
                ->where('id', $rx_id)
                ->update(['stat' => 'I']);

            $this->resetDispensingFormExcept(array_merge($this->encounterStateProperties(), [
                'generic',
                'stocks',
                'charges',
                'selected_items',
                'patient',
                'active_prescription',
                'active_prescription_all',
                'extra_prescriptions',
                'extra_prescriptions_all',
                'adm',
                'summaries',
            ]));
            $this->emit('refresh');
            $this->alert('success', 'Item added.');
        } else {
            $this->alert('error', 'Insufficient stock!');
        }
    }

    public function update_remarks()
    {
        if (!$this->requireDispensingClaim([$this->selected_remarks])) return;
        $this->validate(['selected_remarks' => ['required'], 'new_remarks' => ['nullable', 'string', 'max:255']]);
        $rxo = DrugOrder::find($this->selected_remarks);
        $rxo->remarks = $this->new_remarks;
        $rxo->save();
        $this->alert('success', 'Remarks updated');
        return redirect(route('dispensing.view.enctr', $this->enccode));
    }

    public function edit_remarks($docointkey)
    {
        $this->selected_remarks = $docointkey;
        $rxo = DrugOrder::find($docointkey);
        $this->new_remarks = $rxo ? trim((string) ($rxo->remarks ?? '')) : '';
        if ($this->new_remarks === '' && $rxo && $rxo->prescription_data_id) {
            $this->new_remarks = $this->remarksFromPrescription($rxo->prescription_data_id);
        }
    }

    public function deactivate_rx($rx_id)
    {
        if (!$this->requireDispensingPrescription($rx_id)) return;
        $data = PrescriptionData::find($rx_id);
        $data->stat = 'I';
        $data->addtl_remarks = $this->adttl_remarks;
        $data->save();
        $this->alert('success', 'Prescription updated!');
    }

    public function update_qty($docointkey)
    {
        if (!$this->requireDispensingClaim([$docointkey])) return;
        return app(\App\Services\Pharmacy\InventoryMutation::class)->runForOrders([$docointkey], function () use ($docointkey) {
            return $this->perform_update_qty($docointkey);
        });
    }

    private function perform_update_qty($docointkey)
    {
        $this->validate([
            'order_qty' => ['required', 'numeric', 'min:1'],
        ]);
        DrugOrder::where('docointkey', $docointkey)
            ->update([
                'pchrgqty' => $this->order_qty,
                'pchrgup' => $this->unit_price,
                'pcchrgamt' =>  $this->order_qty * $this->unit_price
            ]);
        $this->alert('success', 'Order updated!');
    }

    public function remove_from_uddds($docointkey)
    {
        if (!$this->requireDispensingClaim([$docointkey])) return;
        $result = app(UdddsService::class)->removeFromUddds($docointkey);
        $this->alert($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function enroll_in_uddds($docointkey, $orderType = 'BASIC', $startDate = null, $endDate = null, $intervalDays = 1)
    {
        if (!$this->requireDispensingClaim([$docointkey])) return;
        if (!$this->isInpatientUdddsEncounter()) {
            $this->alert('error', 'UDDDS is only available for inpatient (ADM) encounters.');
            return;
        }

        $result = app(UdddsService::class)->enrollSingleOrder($docointkey, $orderType, $startDate, $endDate, $intervalDays);
        if ($result['ok']) {
            $order = DrugOrder::find($docointkey);
            if ($order && $order->prescription_data_id) {
                $this->applyPrescriptionRemarks($order->docointkey, $order->prescription_data_id, true);
            }
        }
        $this->alert($result['ok'] ? 'success' : 'error', $result['message']);
    }

    protected function remarksFromPrescription($prescriptionDataId, $existing = null, $force = false)
    {
        if (!$force && trim((string) $existing) !== '') {
            return $existing;
        }

        if (!$prescriptionDataId) {
            return $existing;
        }

        $pd = PrescriptionData::with('dm')->find($prescriptionDataId);
        if (!$pd) {
            return $existing;
        }

        $formatted = $pd->issueRemarksText();

        return $formatted !== '' ? $formatted : $existing;
    }

    protected function fillEmptyRemarksFromPrescription($docointkey, $prescriptionDataId, $existing = null)
    {
        $this->applyPrescriptionRemarks($docointkey, $prescriptionDataId, false, $existing);
    }

    protected function applyPrescriptionRemarks($docointkey, $prescriptionDataId, $force = false, $existing = null)
    {
        $remarks = $this->remarksFromPrescription($prescriptionDataId, $existing, $force);
        if (trim((string) $remarks) === '') {
            return;
        }

        if ($force) {
            DB::connection('hospital')->update(
                'UPDATE hospital.dbo.hrxo SET remarks = ? WHERE docointkey = ?',
                [$remarks, $docointkey]
            );
            return;
        }

        DB::connection('hospital')->update(
            'UPDATE hospital.dbo.hrxo SET remarks = ? WHERE docointkey = ? AND (remarks IS NULL OR LTRIM(RTRIM(remarks)) = \'\')',
            [$remarks, $docointkey]
        );
    }

    protected function resolvedOrderType($withRx = false)
    {
        if (!$withRx && empty($this->rx_order_type)) {
            return 'BASIC';
        }

        return app(UdddsService::class)->normalizeOrderType($this->rx_order_type);
    }

    protected function isInpatientUdddsEncounter(): bool
    {
        return strtoupper(trim((string) $this->toecode)) === 'ADM';
    }

    protected function applyIncomingUdddsFields($orderType = null, $udddsStart = null, $udddsEnd = null, $intervalDays = 1)
    {
        $type = $orderType ?: $this->rx_order_type;
        $start = $udddsStart ?? $this->uddds_start_date;
        $end = $udddsEnd ?? $this->uddds_end_date;
        $result = app(UdddsService::class)->newOrderUdddsFields($type, $start, $end, $intervalDays);
        if (!$result['ok']) {
            throw \Illuminate\Validation\ValidationException::withMessages([$result['field'] ?? 'uddds_interval_days' => $result['message']]);
        }
        $this->rx_order_type = strtoupper(trim((string) $type));
        $this->uddds_start_date = $result['fields']['uddds_start_date'] ?? null;
        $this->uddds_end_date = $result['fields']['uddds_end_date'] ?? null;
        $this->uddds_interval_days = $result['fields']['uddds_interval_days'] ?? 1;
    }

    protected function clearUdddsFields()
    {
        $this->rx_order_type = 'BASIC';
        $this->uddds_interval_days = 1;
        $this->uddds_start_date = null;
        $this->uddds_end_date = null;
    }

    protected function hrxoUdddsInsertSql($orderType)
    {
        if (!UdddsService::hasHrxoColumns() || !$this->isInpatientUdddsEncounter()) {
            return ['columns' => '', 'values' => ''];
        }

        $esc = function ($value) {
            return str_replace("'", "''", (string) $value);
        };

        $start = $this->uddds_start_date ? "'" . $esc($this->uddds_start_date) . "'" : 'NULL';
        $end = $this->uddds_end_date ? "'" . $esc($this->uddds_end_date) . "'" : 'NULL';

        return [
            'columns' => ', order_type, uddds_start_date, uddds_end_date, is_uddds' . (UdddsService::hasIntervalColumn() ? ', uddds_interval_days' : ''),
            'values' => ", '" . $esc($orderType) . "', {$start}, {$end}, 0" . (UdddsService::hasIntervalColumn() ? ", " . \App\Services\Pharmacy\UdddsSchedule::interval($this->uddds_interval_days) : ''),
        ];
    }
}

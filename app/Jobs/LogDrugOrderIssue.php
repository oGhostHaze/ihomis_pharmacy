<?php

namespace App\Jobs;

use App\Models\Pharmacy\Dispensing\DrugOrder;
use App\Models\Pharmacy\Dispensing\DrugOrderIssue;
use App\Models\Record\Prescriptions\Prescription;
use App\Models\Record\Prescriptions\PrescriptionDataIssued;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LogDrugOrderIssue implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $submissionKey;

    public $docointkey, $enccode, $hpercode, $dmdcomb, $dmdctr, $pchrgqty, $employeeid, $orderfrom, $pcchrgcod, $pchrgup, $ris, $prescription_data_id, $date, $dmdprdte;


    public function middleware(): array
    {
        return [(new WithoutOverlapping(hash('sha256', strtoupper(trim((string) $this->docointkey)))))];
    }

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($docointkey, $enccode, $hpercode, $dmdcomb, $dmdctr, $pchrgqty, $employeeid, $orderfrom, $pcchrgcod, $pchrgup, $ris, $prescription_data_id, $date, $dmdprdte)
    {
        $this->submissionKey = bin2hex(random_bytes(16));
        $this->afterCommit();
        $this->onQueue('rxo_issue_logger');
        $this->docointkey = $docointkey;
        $this->enccode = $enccode;
        $this->hpercode = $hpercode;
        $this->dmdcomb = $dmdcomb;
        $this->dmdctr = $dmdctr;
        $this->pchrgqty = $pchrgqty;
        $this->employeeid = $employeeid;
        $this->orderfrom = $orderfrom;
        $this->pcchrgcod = $pcchrgcod;
        $this->pchrgup = $pchrgup;
        $this->ris = $ris;
        $this->prescription_data_id = $prescription_data_id;
        $this->date = $date;
        $this->dmdprdte = $dmdprdte;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        // Queue UUID is stable for retries of jobs dispatched before this deployment.
        $key = $this->submissionKey ?: ($this->job ? $this->job->uuid() : null);
        if (!$key) throw new \RuntimeException('Legacy inventory job needs an operation identity before it can be retried safely.');
        return app(\App\Services\Pharmacy\InventoryJob::class)->run(static::class, $key, function () {
            $this->performHandle();
        }, [$this->docointkey], [[$this->dmdcomb, $this->dmdctr]]);
    }

    private function performHandle()
    {

        if ($this->prescription_data_id) {
            PrescriptionDataIssued::on('hospital')->create([
                'presc_data_id' => $this->prescription_data_id,
                'docointkey' => $this->docointkey,
                'qtyissued' => $this->pchrgqty,
            ]);
        } else {
            $items = \App\Models\Record\Prescriptions\PrescriptionData::on('hospital')
                ->whereIn('presc_id', Prescription::on('hospital')->where('enccode', $this->enccode)->select('id'))
                ->where('stat', 'A')->where('dmdcomb', $this->dmdcomb)->where('dmdctr', $this->dmdctr)
                ->orderBy('id')->get()->unique('presc_id');
            foreach ($items as $rx_data) {
                PrescriptionDataIssued::on('hospital')->create([
                    'presc_data_id' => $rx_data->id,
                    'docointkey' => $this->docointkey,
                    'qtyissued' => $this->pchrgqty,
                ]);
                DB::connection('hospital')->update(
                    'UPDATE hospital.dbo.hrxo SET prescription_data_id = ?, prescribed_by = ? WHERE docointkey = ?',
                    [$rx_data->id, $rx_data->entry_by, $this->docointkey]
                );
                $rx_data->stat = 'I';
                $rx_data->save();
            }
        }

        DrugOrderIssue::updateOrCreate([
            'docointkey' => $this->docointkey,
            'enccode' => $this->enccode,
            'hpercode' => $this->hpercode,
            'dmdcomb' => $this->dmdcomb,
            'dmdctr' => $this->dmdctr,
        ], [
            'issuedte' => $this->date,
            'issuetme' => $this->date,
            'qty' => $this->pchrgqty,
            'issuedby' => $this->employeeid,
            'status' => 'A', //A
            'rxolock' => 'N', //N
            'updsw' => 'N', //N
            'confdl' => 'N', //N
            'entryby' => $this->employeeid,
            'locacode' => 'PHARM', //PHARM
            'dmdprdte' => $this->dmdprdte,
            'issuedfrom' => $this->orderfrom,
            'pcchrgcod' => $this->pcchrgcod,
            'chrgcode' => $this->orderfrom,
            'pchrgup' => $this->pchrgup,
            'issuetype' => 'c', //c
            'ris' =>  $this->ris ? true : false,
        ]);
    }
}

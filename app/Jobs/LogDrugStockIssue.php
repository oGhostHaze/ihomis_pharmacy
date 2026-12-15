<?php

namespace App\Jobs;

use App\Models\Pharmacy\Drugs\DrugStockCard;
use App\Models\Pharmacy\Drugs\DrugStockIssue;
use App\Models\Pharmacy\Drugs\DrugStockLog;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class LogDrugStockIssue implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $submissionKey;

    public $stock_id, $docointkey, $dmdcomb, $dmdctr, $loc_code, $chrgcode, $exp_date, $trans_qty, $unit_price, $pcchrgamt, $user_id, $hpercode, $enccode, $toecode, $pcchrgcod, $tag, $ris, $dmdprdte, $retail_price, $concat, $stock_date, $date, $active_consumption = null, $unit_cost;


    public function middleware(): array
    {
        return [(new WithoutOverlapping(hash('sha256', strtoupper(trim((string) $this->docointkey)))))];
    }

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($stock_id, $docointkey, $dmdcomb, $dmdctr, $loc_code, $chrgcode, $exp_date, $trans_qty, $unit_price, $pcchrgamt, $user_id, $hpercode, $enccode, $toecode, $pcchrgcod, $tag, $ris, $dmdprdte, $retail_price, $concat, $stock_date, $date, $active_consumption, $unit_cost)
    {
        $this->submissionKey = bin2hex(random_bytes(16));
        $this->afterCommit();
        $this->onQueue('rx_issue_logger');
        $this->stock_id = $stock_id;
        $this->docointkey = $docointkey;
        $this->dmdcomb = $dmdcomb;
        $this->dmdctr = $dmdctr;
        $this->loc_code = $loc_code;
        $this->chrgcode = $chrgcode;
        $this->exp_date = $exp_date;
        $this->trans_qty = $trans_qty;
        $this->unit_price = $unit_price;
        $this->pcchrgamt = $pcchrgamt;
        $this->user_id = $user_id;
        $this->hpercode = $hpercode;
        $this->enccode = $enccode;
        $this->toecode = $toecode;
        $this->pcchrgcod = $pcchrgcod;
        $this->tag = $tag;
        $this->ris = $ris;
        $this->dmdprdte = $dmdprdte;
        $this->retail_price = $retail_price;
        $this->concat = $concat;
        $this->stock_date = $stock_date;
        $this->date = $date;
        $this->active_consumption = $active_consumption;
        $this->unit_cost = $unit_cost;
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
        $issued_drug = DrugStockIssue::create([
            'stock_id' => $this->stock_id,
            'docointkey' => $this->docointkey,
            'dmdcomb' => $this->dmdcomb,
            'dmdctr' => $this->dmdctr,
            'loc_code' => $this->loc_code,
            'chrgcode' => $this->chrgcode,
            'exp_date' => $this->exp_date,
            'qty' =>  $this->trans_qty,
            'pchrgup' =>  $this->unit_price,
            'pcchrgamt' =>  $this->pcchrgamt,
            'status' => 'Issued',
            'user_id' => $this->user_id,
            'hpercode' => $this->hpercode,
            'enccode' => $this->enccode,
            'toecode' => $this->toecode,
            'pcchrgcod' => $this->pcchrgcod,

            'ems' => $this->tag == 'ems' ? $this->trans_qty : false,
            'maip' => $this->tag == 'maip' ? $this->trans_qty : false,
            'wholesale' => $this->tag == 'wholesale' ? $this->trans_qty : false,
            'pay' => $this->tag == 'pay' ? $this->trans_qty : false,
            'opdpay' => $this->tag == 'opdpay' ? $this->trans_qty : false,
            'service' => $this->tag == 'service' ? $this->trans_qty : false,
            'caf' => $this->tag == 'caf' ? $this->trans_qty : false,
            'ris' =>  $this->ris ? true : false,

            'konsulta' => $this->tag == 'konsulta' ? $this->trans_qty : false,
            'pcso' => $this->tag == 'pcso' ? $this->trans_qty : false,
            'phic' => $this->tag == 'phic' ? $this->trans_qty : false,
            'gamot' => $this->tag == 'gamot' ? $this->trans_qty : false,

            'dmdprdte' => $this->dmdprdte,
        ]);

        $date = Carbon::parse($this->date)->startOfMonth()->format('Y-m-d');

        $logIdentity = [
            'loc_code' => $this->loc_code,
            'dmdcomb' => $this->dmdcomb,
            'dmdctr' => $this->dmdctr,
            'chrgcode' => $this->chrgcode,
            'unit_cost' => $this->unit_cost,
            'unit_price' => $this->retail_price,
            'consumption_id' => $this->active_consumption,
        ];
        app(\App\Services\Pharmacy\InventoryMutation::class)->incrementRecord(DrugStockLog::class, $logIdentity, [
            'issue_qty' => ($this->trans_qty),
            'wholesale' => ($issued_drug->wholesale),
            'ems' => ($issued_drug->ems),
            'maip' => ($issued_drug->maip),
            'caf' => ($issued_drug->caf),
            'ris' => ($issued_drug->ris ? 1 : 0),
            'pay' => ($issued_drug->pay),
            'service' => ($issued_drug->service),
            'konsulta' => ($issued_drug->konsulta),
            'pcso' => ($issued_drug->pcso),
            'phic' => ($issued_drug->phic),
            'gamot' => ($issued_drug->gamot),
        ]);

        $cardIdentity = [
            'chrgcode' => $this->chrgcode,
            'loc_code' => $this->loc_code,
            'dmdcomb' => $this->dmdcomb,
            'dmdctr' => $this->dmdctr,
            'exp_date' => $this->exp_date,
            'stock_date' => $this->stock_date,
            'drug_concat' => $this->concat,
        ];
        app(\App\Services\Pharmacy\InventoryMutation::class)->incrementRecord(DrugStockCard::class, $cardIdentity, [
            'iss' => ($this->trans_qty),
            'bal' => -($this->trans_qty),
        ]);

    }
}

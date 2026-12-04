<?php

namespace App\Http\Livewire\Pharmacy\Reports;

use App\Models\Pharmacy\PharmLocation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Jantinnerezo\LivewireAlert\LivewireAlert;
use Livewire\Component;

class ConsumptionSummary extends Component
{

    use LivewireAlert;

    public $location_id, $date_from, $date_to, $tagging;

    public function render()
    {
        $validator = Validator::make([
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
        ], [
            'date_from' => ['required', 'date_format:Y-m-d\TH:i'],
            'date_to' => ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:date_from'],
        ], [
            'date_from.required' => 'Choose a start date and time.',
            'date_from.date_format' => 'Choose a valid start date and time.',
            'date_to.required' => 'Choose an end date and time.',
            'date_to.date_format' => 'Choose a valid end date and time.',
            'date_to.after_or_equal' => 'The end must be on or after the start.',
        ]);
        $this->setErrorBag($validator->errors());
        $locations = PharmLocation::all();
        $transactions = [];
        $tags = [];
        $rangeLabel = '';

        if ($validator->fails()) {
            return view('livewire.pharmacy.reports.consumption-summary', compact(
                'transactions', 'locations', 'tags', 'rangeLabel'
            ));
        }

        $from = Carbon::createFromFormat('Y-m-d\TH:i', $this->date_from)->startOfMinute();
        $to = Carbon::createFromFormat('Y-m-d\TH:i', $this->date_to)->startOfMinute();
        $rangeLabel = $from->format('M d, Y H:i') . ' to ' . $to->format('M d, Y H:i');

        $transactions = DB::select("
            SELECT loc.description location, MAX(dept.deptname) prescribing_department, MAX(dept2.deptname) walkn_dept, rxo.tx_type transaction_type, rxo.hpercode, pat.patlast, pat.patfirst, COUNT(rxo.docointkey) line_item, SUM(rxo.pchrgup * rxo.pchrgqty) amount, enctr.toecode, COUNT(DISTINCT(pcchrgcod)) 'rx', MAX(serv.tsdesc) tsdesc1, MAX(serv2.tsdesc) tsdesc2
            FROM hrxo rxo
                RIGHT JOIN hperson pat ON rxo.hpercode = pat.hpercode
                RIGHT JOIN henctr enctr ON rxo.enccode = enctr.enccode
                RIGHT JOIN pharm_locations loc ON rxo.loc_code = loc.id
                LEFT JOIN hpersonal emp ON rxo.prescribed_by = emp.employeeid
                LEFT JOIN hdept dept ON emp.deptcode = dept.deptcode
                LEFT JOIN hdept dept2 ON rxo.deptcode = dept2.deptcode
                LEFT JOIN hopdlog opdlog ON rxo.enccode = opdlog.enccode
                LEFT JOIN hadmlog admlog ON rxo.enccode = admlog.enccode
                LEFT JOIN htypser serv ON opdlog.tscode = serv.tscode
                LEFT JOIN htypser serv2 ON admlog.tscode = serv2.tscode
            WHERE rxo.loc_code = '" . $this->location_id . "'
                AND rxo.tx_type LIKE '%" . $this->tagging . "'
                AND rxo.estatus = 'S'
                AND rxo.dodtepost >= ? AND rxo.dodtepost < ?
                GROUP BY rxo.hpercode, pat.patlast, pat.patfirst, rxo.tx_type, loc.description, enctr.toecode
            ORDER BY pat.patlast ASC, pat.patfirst ASC
        ", [$from->format('Y-m-d H:i:s'), $to->copy()->addMinute()->format('Y-m-d H:i:s')]);

        $tags = DB::select("SELECT DISTINCT(tx_type) FROM hrxo rxo
            WHERE rxo.loc_code = '" . $this->location_id . "'
            AND rxo.estatus = 'S'
            AND rxo.dodtepost >= ? AND rxo.dodtepost < ?", [$from->format('Y-m-d H:i:s'), $to->copy()->addMinute()->format('Y-m-d H:i:s')]);

        return view('livewire.pharmacy.reports.consumption-summary', compact(
            'transactions',
            'locations',
            'tags',
            'rangeLabel',
        ));
    }

    public function mount()
    {
        $this->location_id = session('pharm_location_id');
        $this->date_from = Carbon::today()->format('Y-m-d\T00:00');
        $this->date_to = Carbon::today()->format('Y-m-d\T23:59');
    }
}
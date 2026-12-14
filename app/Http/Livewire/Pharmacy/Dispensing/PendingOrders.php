<?php

namespace App\Http\Livewire\Pharmacy\Dispensing;

use Carbon\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class PendingOrders extends Component
{
    use WithPagination;

    public $date_from, $date_to, $location_id;
    public $search = '';

    public function updatingDateFrom() { $this->resetPage(); }
    public function updatingSearch() { $this->resetPage(); }

    public function updatingFilterCharge()
    {
        $this->resetPage();
    }
    public function updatingMonth()
    {
        $this->resetPage();
    }

    public function render()
    {
        $day = Carbon::parse($this->date_from)->startOfDay();
        $query = DB::connection('hospital')->table('hospital.dbo.hrxo as rxo')
            ->join('hospital.dbo.hperson as pat', 'rxo.hpercode', '=', 'pat.hpercode')
            ->selectRaw('rxo.enccode, MIN(rxo.dodate) AS dodate, rxo.hpercode,
                pat.patlast, pat.patfirst, pat.patmiddle, COUNT(rxo.docointkey) AS total_order,
                SUM(rxo.pcchrgamt) AS total_amount, rxo.entryby');
        \App\Services\Pharmacy\PendingOrderScope::apply(
            $query, $day->copy()->subDay(), $day->copy()->addDay(), session('pharm_location_id')
        );
        if (trim($this->search) !== '') {
            $search = '%' . trim($this->search) . '%';
            $query->where(function ($patient) use ($search) {
                $patient->where('pat.patlast', 'like', $search)
                    ->orWhere('pat.patfirst', 'like', $search)
                    ->orWhere('pat.patmiddle', 'like', $search)
                    ->orWhere('rxo.hpercode', 'like', $search);
            });
        }
        $drugs_ordered = $query
            ->groupBy('pat.patlast', 'pat.patfirst', 'pat.patmiddle', 'rxo.hpercode', 'rxo.enccode', 'rxo.entryby')
            ->orderBy('pat.patlast')->orderBy('pat.patfirst')->orderBy('rxo.hpercode')
            ->orderBy('rxo.enccode')->orderBy('rxo.entryby')->simplePaginate(25);

        return view('livewire.pharmacy.dispensing.pending-orders', [
            'drugs_ordered' => $drugs_ordered,
        ]);
    }

    public function mount()
    {
        $this->location_id = session('pharm_location_id');
        $this->date_from = Carbon::parse(now())->startOfDay()->format('Y-m-d');
    }

    public function view_enctr($code = null)
    {
        $enccode = Crypt::encrypt(str_replace(' ', '--', $code));
        return redirect()->route('dispensing.view.enctr', ['enccode' => $enccode]);
    }
}

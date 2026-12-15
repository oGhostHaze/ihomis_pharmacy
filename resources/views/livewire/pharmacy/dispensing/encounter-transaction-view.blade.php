<x-slot name="header">
    <div class="text-xs breadcrumbs">
        <ul>
            <li class="font-bold">
                <i class="mr-1 las la-map-marked la-lg"></i> {{ session('pharm_location_name') }}
            </li>
            <li class="font-bold">
                <i class="mr-1 las la-truck la-lg"></i> Drugs and Medicine Dispensing
            </li>
            <li>
                <i class="mr-1 las la-file-prescription la-lg"></i> {{ $code }}
            </li>
        </ul>
    </div>
</x-slot>

<div class="p-3">
    @include('livewire.pharmacy.dispensing.ownership')
    <div class="grid grid-cols-12 gap-4">
        <div class="col-span-12 xl:col-span-8">
            <div class="flex flex-col max-h-screen p-1 overflow-scroll">
                @if ($errors->first())
                    <div class="mb-3 shadow-lg max-w-fit alert alert-error">
                        <i class="mr-2 las la-lg la-exclamation-triangle"></i> {{ $errors->first() }}
                    </div>
                @endif
                @if ($is_walkin_linked_encounter)
                    <div class="mb-3 border shadow-sm alert alert-warning">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge badge-sm badge-error">{{ $take_home_mgh_label }}</span>
                                <span class="font-bold">Items added in this transaction will be marked as MGH.</span>
                            </div>
                            <div class="text-xs">
                                These items will be recorded under Walk-IN and linked back to this encounter.
                                @if ($resolved_walkin_enccode)
                                    Walk-IN encounter: <span class="font-semibold">{{ $resolved_walkin_enccode }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif
                <div class="flex justify-between mb-3">
                    <div class="flex space-x-3">
                        <label for="prescription_lists" class="btn btn-sm">Prescription</label>
                        <label for="summary" class="btn btn-sm">Summary</label>
                        <a href="{{ route('dispensing.rxo.return.sum', $hpercode) }}" target="_blank"
                            class="btn btn-sm btn-outline">Issued with Return</a>
                    </div>
                    @if ($is_walkin_linked_encounter || ($billstat != '02' and $billstat != '03'))
                        @if (session('active_consumption'))
                            <div class="flex ml-auto">
                                <div class="flex flex-col text-center">
                                    <button id="delBtn" class="ml-2 btn btn-sm btn-error" onclick="delete_item()"
                                        wire:loading.attr="disabled" wire:loading.class="btn-secondary">
                                        Delete Item/s </button>
                                    <span class="text-xs text-info-content">Ctrl + x</span>
                                </div>
                                <div class="flex flex-col text-center">
                                    <button id="chrgBtn" class="ml-2 btn btn-sm btn-warning" onclick="charge_items()"
                                        wire:loading.attr="disabled" wire:loading.class="btn-secondary">Charge
                                        Slip</button>
                                    <span class="text-xs text-info-content">Ctrl + C</span>
                                </div>
                                <div class="flex flex-col text-center">
                                    <button id="issBtn" class="ml-2 btn btn-sm btn-primary" onclick="issue_order()"
                                        wire:loading.attr="disabled" wire:loading.class="btn-secondary">Issue</button>
                                    <span class="text-xs text-info-content">Ctrl + I</span>
                                </div>
                            </div>
                        @endif
                    @endif
                </div>
                <table class="w-full table-compact table-xs">
                    <thead class="sticky font-bold bg-gray-200" wire:ignore>
                        <tr>
                            <td colspan="3" class="text-xs border border-black"><span class="text-xs">Hospital #:
                                </span> <span class="fw-bold">{{ $hpercode }}</span></td>
                            <td colspan="4" class="text-xs border border-black">
                                <span>Diagnosis: </span>
                                <div class="text-xs font-light">
                                    <p class="text-xs break-words">{{ $diagtext ?? 'N/A' }}</p>
                                </div>
                            </td>
                            <td colspan="4" class="text-xs border border-black">Classification:
                                <span class="text-xs">{{ $this->getAccommodationLabel() }}</span>
                                @error('transaction')
                                    <div class="text-error" role="alert">{{ $message }}</div>
                                @enderror
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" class="w-1/3 text-xs border border-black"><span class="text-xs">Last
                                    Name: </span> <span class="text-xs fw-bold">{{ $patlast }}</span></td>
                            <td colspan="5" class="w-1/3 text-xs border border-black"><span class="text-xs">First
                                    Name: </span> <span class="text-xs fw-bold">{{ $patfirst }}</span></td>
                            <td colspan="3" class="w-1/3 text-xs border border-black"><span class="text-xs">Middle
                                    Name: </span>
                                <span class="text-xs fw-bold">{{ $patmiddle }}</span>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="5" class="w-1/3 text-xs border border-black">
                                <span class="fw-bold">
                                    <div class="flex space-x-2">
                                        <span>Room/Encounter Type: </span>
                                        @if ($toecode == 'ADM' or $toecode == 'OPDAD' or $toecode == 'ERADM')
                                            <div> {{ $wardname }}</div>
                                            <div class="text-xs">{{ $rmname }} /
                                            </div>
                                        @endif
                                        {{ $toecode }}
                                    </div>
                                </span>
                            </td>
                            <td colspan="6" class="text-xs border border-black"><span>Encounter Date/Time: </span>
                                <span
                                    class="fw-bold">{{ \Carbon\Carbon::create($encdate)->format('F j, Y / g:i A') }}</span>
                            </td>
                        </tr>
                        <tr class="border border-black">
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td colspan="3" class="text-xs text-right uppercase">Grand Total:
                                <span id="sum"></span>
                                {{-- {{ number_format($encounter->rxo->sum('pcchrgamt'), 2) }}</td> --}}
                            </td>
                        </tr>
                    </thead>
                </table>
                <div wire:ignore.self>
                    <table class="w-full table-compact table-xs" id="table">
                        <thead>
                            <tr class="border border-black">
                                <td class="text-center w-min"></td>
                                @if ($toecode === 'ADM')
                                    <td class="text-center w-min">UDDDS</td>
                                @endif
                                <td class="whitespace-nowrap w-min" onclick="sortTable(2)">Charge Slip <i
                                        class="las la-sort"></i></td>
                                <td class="whitespace-nowrap w-min" onclick="sortTable(3)">Date of Order <i
                                        class="las la-sort"></i></td>
                                <td class="w-max whitespace-nowrap" onclick="sortTable(4)">Description <i
                                        class="las la-sort"></i></td>
                                <td class="w-20 text-right">
                                    <div class="tooltip" data-tip="Quantity Ordered">Q.O.</div>
                                </td>
                                <td class="w-20 text-right">
                                    <div class="tooltip" data-tip="Quantity Issued">Q.I.</div>
                                </td>
                                <td class="text-right w-min">Price</td>
                                <td class="text-right w-min">Total</td>
                                <td>Remarks</td>
                                <td class="text-center w-min" onclick="sortTable(10)">Status</td>
                            </tr>
                        </thead>
                        <tbody class="bg-white">
                            @forelse ($rxos as $rxo)
                                @php
                                    $concat = array_pad(explode('_,', (string) $rxo->drug_concat), 2, '');
                                    $drug = implode('', $concat);
                                @endphp
                                <tr class="border">
                                    <td class="w-10 text-xs text-center">
                                        <input type="checkbox"
                                            class="checkbox{{ '-' . ($rxo->pcchrgcod ?? 'blank') }}{{ date('mdY', strtotime($rxo->dodate)) }}"
                                            wire:model.defer="selected_items" wire:key="item-{{ $rxo->docointkey }}"
                                            name="docointkey" value="'{{ $rxo->docointkey }}'" />
                                    </td>
                                    @if ($toecode === 'ADM')
                                        <td class="text-xs text-center w-min">
                                            @php
                                                $showUdddsToggle = $uddds_ready
                                                    && empty($rxo->uddds_source_docointkey)
                                                    && empty($rxo->is_mgh_item)
                                                    && trim((string) ($rxo->estatus ?? '')) === 'S';
                                                $udddsStartVal = $rxo->uddds_start_date ? date('Y-m-d', strtotime($rxo->uddds_start_date)) : '';
                                                $udddsEndVal = $rxo->uddds_end_date ? date('Y-m-d', strtotime($rxo->uddds_end_date)) : '';
                                                $udddsTypeVal = $rxo->order_type ?: 'BASIC';
                                                $rxDrugVal = $rxo->rx_drug_display ?? '';
                                                $rxQtyVal = $rxo->rx_qty ?? '';
                                                $rxFreqVal = $rxo->rx_frequency ?? '';
                                                $rxDaysVal = $rxo->rx_days ?? '';
                                            @endphp
                                            @if ($showUdddsToggle)
                                                <label class="flex flex-col items-center gap-0.5 cursor-pointer" title="{{ $rxo->is_uddds ? 'Remove from UDDDS' : 'Enable UDDDS' }}">
                                                    <input type="checkbox"
                                                        class="toggle toggle-sm toggle-info"
                                                        @if ($rxo->is_uddds) checked @endif
                                                        onchange="toggle_uddds(this, {{ json_encode($rxo->docointkey) }}, {{ json_encode($udddsStartVal) }}, {{ json_encode($udddsEndVal) }}, {{ json_encode($udddsTypeVal) }}, {{ json_encode($rxDrugVal) }}, {{ json_encode((string) $rxQtyVal) }}, {{ json_encode((string) $rxFreqVal) }}, {{ json_encode((string) $rxDaysVal) }})" />
                                                    @if ($rxo->is_uddds && $rxo->uddds_start_date)
                                                        @include('livewire.pharmacy.dispensing.uddds-schedule-summary')
                                                        <span class="text-[10px] whitespace-nowrap">{{ date('m/d', strtotime($rxo->uddds_start_date)) }}-{{ date('m/d', strtotime($rxo->uddds_end_date)) }}</span>
                                                    @endif
                                                </label>
                                            @elseif ($rxo->is_uddds)
                                                <span class="badge badge-xs badge-info" title="{{ $rxo->uddds_start_date }} to {{ $rxo->uddds_end_date }}">UDDDS</span>
                                            @endif
                                        </td>
                                    @endif
                                    <td class="text-xs whitespace-nowrap w-min" title="View Charge Slip">
                                        <div class="flex flex-col align-center">
                                            @if ($rxo->pcchrgcod)
                                                <a rel="noopener noreferrer" class="font-semibold text-blue-600"
                                                    href="{{ route('dispensing.rxo.chargeslip', $rxo->pcchrgcod) }}"
                                                    target="_blank">{{ $rxo->pcchrgcod }}</a>
                                            @endif
                                            <div class="flex flex-wrap items-center gap-1">
                                                <span>{{ $rxo->tx_type }} {!! $rxo->prescription_data_id ? '<i class="las la-prescription"></i>' : '' !!}</span>
                                                @if ($rxo->is_mgh_item)
                                                    <span class="badge badge-xs badge-error">MGH</span>
                                                @endif
                                                @if ($toecode === 'ADM' && $rxo->is_uddds && $rxo->uddds_start_date)
                                                    <span class="text-[10px] whitespace-nowrap" title="{{ $rxo->uddds_start_date }} to {{ $rxo->uddds_end_date }}">{{ date('m/d', strtotime($rxo->uddds_start_date)) }}-{{ date('m/d', strtotime($rxo->uddds_end_date)) }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-xs align-center whitespace-nowrap w-min">
                                        <div class="flex flex-col">
                                            <div>{{ date('m/d/Y', strtotime($rxo->dodate)) }}</div>
                                            <div>{{ date('h:i A', strtotime($rxo->dodate)) }}</div>
                                        </div>
                                    </td>
                                    <td class="w-6/12 text-xs">
                                        <span class="hidden">{{ $concat[0] }}</span>
                                        <div class="flex flex-col">
                                            <div class="text-xs text-slate-600">{{ $rxo->chrgdesc ?? '' }}</div>
                                        @if ($toecode === 'ADM')
                                            @include('livewire.pharmacy.dispensing.uddds-order-type', ['orderType' => $rxo->order_type ?? 'BASIC'])
                                        @endif
                                            <div class="text-xs font-bold">{{ $concat[0] }}</div>
                                            <div class="ml-10 text-xs text-slate-800">
                                                {{ $concat[1] }}</div>
                                        </div>
                                    </td>
                                    <td class="w-20 text-xs text-right whitespace-nowrap">
                                        @if (!$rxo->pcchrgcod)
                                            <span class="cursor-pointer tooltip" data-tip="Update"
                                                onclick="update_qty('{{ $rxo->docointkey }}', {{ $rxo->pchrgqty }}, {{ $rxo->pchrgup }}, {{ $rxo->pcchrgamt }}, `{{ $concat[0] }} <br>{{ $concat[1] }}`)">
                                                <i class="las la-lg la-edit"></i>
                                                {{ number_format($rxo->pchrgqty) }}
                                            </span>
                                        @else
                                            {{ number_format($rxo->pchrgqty) }}
                                        @endif
                                    </td>
                                    <td class="w-20 text-xs text-right whitespace-nowrap">
                                        @if ($rxo->estatus == 'S' and $rxo->qtyissued > 0)
                                            <span class="cursor-pointer tooltip" data-tip="Return"
                                                onclick="return_issued('{{ $rxo->docointkey }}', `{{ $concat[0] }} <br>{{ $concat[1] }}`, {{ $rxo->pchrgup }}, {{ $rxo->qtyissued }})">
                                                <i class="text-red-600 las la-lg la-undo-alt"></i>
                                                {{ number_format($rxo->qtyissued) }}
                                            </span>
                                        @else
                                            {{ number_format($rxo->qtyissued) }}
                                        @endif
                                    </td>
                                    <td class="text-xs text-right w-min">{{ number_format($rxo->pchrgup, 2) }}</td>
                                    <td class="text-xs text-right w-min total">{{ number_format($rxo->pcchrgamt, 2) }}
                                    </td>
                                    <td class="text-xs ">
                                        <div class="form-control">
                                            <label class="input-group input-group-xs">
                                                @if ($selected_remarks == $rxo->docointkey)
                                                    <textarea class="textarea textarea-bordered textarea-xs" wire:model.lazy="new_remarks"
                                                        wire:key="rem-input-{{ $rxo->docointkey }}"></textarea>
                                                    <button class="btn-primary btn btn-square"
                                                        wire:click="update_remarks()"
                                                        wire:key="update-rem-{{ $rxo->docointkey }}">
                                                        <i class="las la-lg la-save"></i>
                                                    </button>
                                                @else
                                                    <textarea class="textarea textarea-bordered textarea-xs" wire:key="rem-input-dis-{{ $rxo->docointkey }}" disabled>{{ $rxo->remarks_display ?? $rxo->remarks }}</textarea>
                                                    <button class="btn btn-square"
                                                        wire:click="edit_remarks('{{ $rxo->docointkey }}')"
                                                        wire:key="set-rem-id-dis-{{ $rxo->docointkey }}">
                                                        <i class="las la-lg la-edit"></i>
                                                    </button>
                                                @endif

                                            </label>
                                        </div>
                                    </td>
                                    @php
                                        if ($rxo->estatus == 'U' || !$rxo->pcchrgcod) {
                                            $badge = '<span class="badge badge-sm badge-warning">Pending</span>';
                                        } elseif ($rxo->estatus == 'P' && $rxo->pcchrgcod) {
                                            $badge = '<span class="badge badge-sm badge-secondary">Charged</span>';
                                        } elseif ($rxo->estatus == 'S' && $rxo->pcchrgcod) {
                                            $badge = '<span class="badge badge-sm badge-success">Issued</span>';
                                        }
                                    @endphp
                                    <td class="text-xs text-center w-min">
                                        <div class="flex flex-col items-center gap-1">
                                            {!! $badge !!}
                                            @if ($rxo->is_mgh_item)
                                                <span class="badge badge-xs badge-error">MGH</span>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13">EMPTY</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-span-12 xl:col-span-4">
            <div class="flex flex-col space-y-1">
                <div class="w-full" wire:ignore>
                    <select id="filter_charge_code" class="w-full select select-bordered select-sm select2" multiple>
                        {{-- wire:model="charge_code"> --}}
                        @foreach ($charges as $charge)
                            <option value="{{ $charge->chrgcode }}">{{ $charge->chrgdesc }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full">
                    <input type="text" placeholder="Type here" class="w-full input input-sm input-bordered"
                        id="generic" wire:model.lazy="generic" />
                </div>
            </div>
            <div class="mt-2 overflow-x-hidden overflow-y-auto max-h-96">
                <table class="table w-full table-fixed table-compact" id="stockTable">
                    <thead class="sticky top-0 border-b ">
                        <tr>
                            <td>Description</td>
                            <td class="!text-right">Stock And Price</td>
                        </tr>
                    </thead>
                    <tbody id="stockTableBody">
                        @foreach ($stocks as $key => $stock)
                            @php
                                $concat = array_pad(explode('_,', (string) $stock->drug_concat), 2, '');
                                $drug = implode('', $concat);
                            @endphp
                            <tr class="cursor-pointer hover content {{ $stock->chrgcode }}"
                                @if ($is_walkin_linked_encounter || ($billstat != '02' and $billstat != '03')) onclick="select_item('{{ $stock->id }}', `{{ $drug }}`, '{{ $stock->dmselprice }}', '{{ $stock->dmdcomb }}', '{{ $stock->dmdctr }}', '{{ $stock->chrgcode }}', '{{ $stock->loc_code }}', '{{ $stock->dmdprdte }}', '{{ $stock->id }}', {{ $stock->stock_bal }}, '{{ $stock->exp_date }}')" @else
                                    onclick="alert('Patient already billed! You cannot add any more item in this encounter.')" @endif>
                                <td class="break-words">
                                    <div>
                                        @if (str_contains($stock->chrgdesc, 'Consignment'))
                                            <span class="text-white badge badge-sm bg-pink"
                                                style="background: #db2777;">{{ $stock->chrgdesc }}</span>
                                        @else
                                            <span class="text-xs text-slate-600">{{ $stock->chrgdesc }}</span>
                                        @endif

                                        @if (Carbon\Carbon::parse($stock->exp_date)->diffInDays(now(), false) >= 1 && $stock->stock_bal > 0)
                                            <span class="badge badge-sm badge-danger">^
                                                {{ Carbon\Carbon::create($stock->exp_date)->format('F j, Y') }}</span>
                                        @elseif (Carbon\Carbon::parse($stock->exp_date)->diffInDays(now(), false) > -168 && $stock->stock_bal > 0)
                                            <span class="badge badge-sm badge-warning">^
                                                {{ Carbon\Carbon::create($stock->exp_date)->format('F j, Y') }}</span>
                                        @elseif ($stock->stock_bal < 1)
                                            <span class="badge badge-sm badge-ghost">^
                                                {{ Carbon\Carbon::create($stock->exp_date)->format('F j, Y') }}</span>
                                        @elseif (Carbon\Carbon::parse($stock->exp_date)->diffInDays(now(), false) <= -168)
                                            <span class="badge badge-sm badge-success">^
                                                {{ Carbon\Carbon::create($stock->exp_date)->format('F j, Y') }}</span>
                                        @endif

                                        <div class="text-xs font-bold text-slate-800">
                                            {{ $concat[0] }}</div>
                                        <div class="text-xs text-center text-slate-800">
                                            {{ $concat[1] }}</div>
                                    </div>
                                </td>
                                <td class="text-right">
                                    <div class="flex flex-col">
                                        <div class="ml-5 font-bold">
                                            {{ number_format($stock->stock_bal ?? 0, 0) }}
                                        </div>
                                        <div>{!! '&#8369; ' . $stock->dmselprice !!}</div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3 overflow-auto max-h-96">
                <table class="w-full rounded-lg shadow-md table-compact">
                    <thead class="sticky top-0 bg-gray-200 border-b">
                        <tr>
                            <td class="text-xs">Order at</td>
                            <td class="text-xs">Description</td>
                            <td class="text-xs">QTY</td>
                            <td class="text-xs">Remarks</td>
                            <td class="text-xs">Prescribed by</td>
                            <td class="text-xs">Deactivate</td>
                        </tr>
                    </thead>
                    <tbody class="bg-white">
                        @forelse($active_prescription as $presc)
                            @forelse($presc->data_active->all() as $presc_data)
                                <tr class="hover" wire:key="select-rx-item-{{ $loop->iteration }}">
                                    <td class="text-xs">
                                        {{ date('Y-m-d', strtotime($presc_data->updated_at)) }}
                                        {{ date('h:i A', strtotime($presc_data->updated_at)) }}
                                    </td>
                                    <td class="text-xs cursor-pointer"
                                        onclick="select_rx_item({{ $presc_data->id }}, `{{ $presc_data->dm->drug_concat() }}`, '{{ $presc_data->qty }}', '{{ $presc->empid }}', '{{ $presc_data->dmdcomb }}', '{{ $presc_data->dmdctr }}', {{ json_encode($presc_data->issueRemarksText()) }})">
                                        {{ $presc_data->dm->drug_concat() }}</td>
                                    <td class="text-xs">
                                        @switch($presc_data->order_type)
                                            @case('g24')
                                            @case('G24')
                                                <div class="flex tooltip" data-tip="Good For 24 Hrs"><i
                                                        class="las la-2g la-hourglass-start"></i>
                                                    <div class="badge badge-error badge-xs">{{ $presc_data->qty }}
                                                    </div>
                                                </div>
                                            @break

                                            @case('or')
                                            @case('Or')

                                            @case('OR')
                                                <div class="flex tooltip" data-tip="For Operating Use"><i
                                                        class="las la-2g la-syringe"></i>
                                                    <div class="badge badge-secondary badge-xs">
                                                        {{ $presc_data->qty }}</div>
                                                </div>
                                            @break

                                            @default
                                                <div class="flex tooltip" data-tip="BASIC"><i
                                                        class="las la-2g la-prescription"></i>
                                                    <div class="badge badge-accent badge-xs">{{ $presc_data->qty }}</div>
                                                </div>
                                        @endswitch
                                    </td>
                                    <td class="text-xs">{{ $presc_data->remark }}  {{ $presc_data->addtl_remarks ? ' - '.$presc_data->addtl_remarks : '' }}</td>
                                    <td class="text-xs">{{ $presc_data->employee->fullname() }}</td>
                                    <td class="text-xs cursor-pointer"><button class="btn btn-xs btn-error"
                                            onclick="select_rx_item_inactive({{ $presc_data->id }}, '{{ $presc_data->dm->drug_concat() }}', '{{ $presc_data->qty }}', '{{ $presc->empid }}', '{{ $presc_data->dmdcomb }}', '{{ $presc_data->dmdctr }}')"
                                            wire:loading.attr="disabled"><i class="las la-sliders-h"></i></button>
                                    </td>
                                </tr>
                                @empty
                                    <tr>
                                        <td colspan="5"><i class="las la-lg la-ban"></i> No record found!</td>
                                    </tr>
                                @endforelse
                                @empty
                                @endforelse
                                @foreach ($extra_prescriptions as $extra)
                                    @forelse($extra->data_active->all() as $extra_data)
                                        <tr class="hover" {{-- wire:click.prefetch="$set('generic', '{{ $extra_data->dm->generic->gendesc }}')" --}} {{-- wire:click.prefetch="add_item({{ $extra_data->dm->generic->gendesc }})" --}} {{-- ondblclick="select_rx_item_inactive({{ $extra_data->id }}, '{{ $extra_data->dm->drug_concat() }}', '{{ $extra_data->qty }}', '{{ $extra->empid }}', '{{ $extra_data->dmdcomb }}', '{{ $extra_data->dmdctr }}')" --}}
                                            wire:key="select-rx-item-{{ $loop->iteration }}">
                                            <td class="text-xs">
                                                {{ date('Y-m-d', strtotime($extra_data->updated_at)) }}
                                                {{ date('h:i A', strtotime($extra_data->updated_at)) }}
                                            </td>
                                            <td class="text-xs cursor-pointer"
                                                onclick="select_rx_item({{ $extra_data->id }}, `{{ $extra_data->dm->drug_concat() }}`, '{{ $extra_data->qty }}', '{{ $extra->empid }}', '{{ $extra_data->dmdcomb }}', '{{ $extra_data->dmdctr }}', {{ json_encode($extra_data->issueRemarksText()) }})">
                                                {{ $extra_data->dm->drug_concat() }}</td>
                                            <td class="text-xs">
                                                @switch($extra_data->order_type)
                                                    @case('g24')
                                                    @case('G24')
                                                        <div class="flex tooltip" data-tip="Good For 24 Hrs"><i
                                                                class="las la-2g la-hourglass-start"></i>
                                                            <div class="badge badge-error badge-xs">{{ $extra_data->qty }}
                                                            </div>
                                                        </div>
                                                    @break

                                                    @case('or')
                                                    @case('Or')

                                                    @case('OR')
                                                        <div class="flex tooltip" data-tip="For Operating Use"><i
                                                                class="las la-2g la-syringe"></i>
                                                            <div class="badge badge-secondary badge-xs">
                                                                {{ $extra_data->qty }}</div>
                                                        </div>
                                                    @break

                                                    @default
                                                        <div class="flex tooltip" data-tip="BASIC"><i
                                                                class="las la-2g la-prescription"></i>
                                                            <div class="badge badge-accent badge-xs">{{ $extra_data->qty }}</div>
                                                        </div>
                                                @endswitch
                                            </td>
                                            <td class="text-xs">{{ $extra_data->remark }} {{ $extra_data->addtl_remarks ? ' - '.$extra_data->addtl_remarks : '' }}</td>
                                            <td class="text-xs">{{ $extra->employee->fullname() }}</td>
                                            <td class="text-xs cursor-pointer"><button class="btn btn-xs btn-error"
                                                    onclick="select_rx_item_inactive({{ $extra_data->id }}, '{{ $extra_data->dm->drug_concat() }}', '{{ $extra_data->qty }}', '{{ $extra->empid }}', '{{ $extra_data->dmdcomb }}', '{{ $extra_data->dmdctr }}')"
                                                    wire:loading.attr="disabled"><i class="las la-sliders-h"></i></button>
                                            </td>
                                        </tr>
                                        @empty
                                        @endforelse
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                <input type="checkbox" id="prescription_lists" class="modal-toggle" />
                <div class="modal">
                    <div class="w-11/12 max-w-5xl modal-box">
                        <label for="prescription_lists" class="absolute btn btn-sm btn-circle right-2 top-2">✕</label>
                        <div class="flex justify-between mt-6 mb-2">
                            <h3 class="text-lg font-bold">Prescriptions</h3>
                        </div>
                        <table class="w-full rounded-lg shadow-md table-compact">
                            <thead class="sticky top-0 bg-gray-200 border-b">
                                <tr>
                                    <td class="text-xs">Order at</td>
                                    <td class="text-xs">Description</td>
                                    <td class="text-xs">QTY</td>
                                    <td class="text-xs">Remarks</td>
                                    <td class="text-xs">Prescribed by</td>
                                    <td class="text-xs">Status</td>
                                    <td class="text-xs">Deactivate</td>
                                </tr>
                            </thead>
                            <tbody class="bg-white">
                                @forelse($active_prescription_all as $presc_all)
                                    <tr>
                                        <td colspan="7">
                                            <a href="{{ route('rx.view', [urlencode($presc_all->id)]) }}" target="_blank"
                                                class="btn btn-primary btn-sm"><i class="las la-print"></i> VIEW
                                                {{ $presc_all->id }}</a>
                                        </td>
                                    </tr>
                                    @forelse($presc_all->data->all() as $presc_all_data)
                                        <tr class="hover" {{-- wire:click.prefetch="$set('generic', '{{ $presc_all_data->dm->generic->gendesc }}')" --}} {{-- wire:click.prefetch="add_item({{ $presc_all_data->dm->generic->gendesc }})" --}} {{-- ondblclick="select_rx_item_inactive({{ $presc_all_data->id }}, '{{ $presc_all_data->dm->drug_concat() }}', '{{ $presc_all_data->qty }}', '{{ $presc_all->empid }}', '{{ $presc_all_data->dmdcomb }}', '{{ $presc_all_data->dmdctr }}')" --}}
                                            wire:key="select-rx-item-{{ $loop->iteration }}">
                                            <td class="text-xs">
                                                {{ date('Y-m-d', strtotime($presc_all_data->updated_at)) }}
                                                {{ date('h:i A', strtotime($presc_all_data->updated_at)) }}
                                            </td>
                                            <td class="text-xs cursor-pointer"
                                                onclick="select_rx_item({{ $presc_all_data->id }}, `{{ $presc_all_data->dm->drug_concat() }}`, '{{ $presc_all_data->qty }}', '{{ $presc_all->empid }}', '{{ $presc_all_data->dmdcomb }}', '{{ $presc_all_data->dmdctr }}', {{ json_encode($presc_all_data->issueRemarksText()) }})">
                                                {{ $presc_all_data->dm->drug_concat() }}</td>
                                            <td class="text-xs">
                                                @switch($presc_all_data->order_type)
                                                    @case('g24')
                                                    @case('G24')
                                                        <div class="flex tooltip" data-tip="Good For 24 Hrs"><i
                                                                class="las la-2g la-hourglass-start"></i>
                                                            <div class="badge badge-error badge-xs">{{ $presc_all_data->qty }}
                                                            </div>
                                                        </div>
                                                    @break

                                                    @case('or')
                                                    @case('Or')

                                                    @case('OR')
                                                        <div class="flex tooltip" data-tip="For Operating Use"><i
                                                                class="las la-2g la-syringe"></i>
                                                            <div class="badge badge-secondary badge-xs">
                                                                {{ $presc_all_data->qty }}</div>
                                                        </div>
                                                    @break

                                                    @default
                                                        <div class="flex tooltip" data-tip="BASIC"><i
                                                                class="las la-2g la-prescription"></i>
                                                            <div class="badge badge-accent badge-xs">{{ $presc_all_data->qty }}</div>
                                                        </div>
                                                @endswitch
                                            </td>
                                            <td class="text-xs">{{ $presc_all_data->remark }}  {{ $presc_all_data->addtl_remarks ? ' - '.$presc_all_data->addtl_remarks : '' }}</td>
                                            <td class="text-xs">{{ $presc_all_data->employee->fullname() }}</td>
                                            <td class="text-xs">
                                                @if ($presc_all_data->stat == 'A')
                                                    <div class="badge badge-primary">{{ $presc_all_data->stat }}</div>
                                                @else
                                                    <div class="badge badge-error">{{ $presc_all_data->stat }}</div>
                                                @endif
                                            </td>
                                            <td class="text-xs cursor-pointer"><button class="btn btn-xs btn-error"
                                                    onclick="select_rx_item_inactive({{ $presc_all_data->id }}, `{{ $presc_all_data->dm->drug_concat() }}`, '{{ $presc_all_data->qty }}', '{{ $presc_all->empid }}', '{{ $presc_all_data->dmdcomb }}', '{{ $presc_all_data->dmdctr }}')"
                                                    wire:loading.attr="disabled"><i class="las la-sliders-h"></i></button></td>
                                        </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5"><i class="las la-lg la-ban"></i> No record found!</td>
                                            </tr>
                                        @endforelse
                                        @empty
                                        @endforelse
                                        @foreach ($extra_prescriptions_all as $extra_all)
                                            @forelse($extra_all->data->all() as $extra_all_data)
                                                <tr class="hover" {{-- wire:click.prefetch="$set('generic', '{{ $extra_all_data->dm->generic->gendesc }}')" --}} {{-- wire:click.prefetch="add_item({{ $extra_all_data->dm->generic->gendesc }})" --}} {{-- ondblclick="select_rx_item_inactive({{ $extra_all_data->id }}, '{{ $extra_all_data->dm->drug_concat() }}', '{{ $extra_all_data->qty }}', '{{ $extra_all->empid }}', '{{ $extra_all_data->dmdcomb }}', '{{ $extra_all_data->dmdctr }}')" --}}
                                                    wire:key="select-rx-item-{{ $loop->iteration }}">
                                                    <td class="text-xs">
                                                        {{ date('Y-m-d', strtotime($extra_all_data->updated_at)) }}
                                                        {{ date('h:i A', strtotime($extra_all_data->updated_at)) }}
                                                    </td>
                                                    <td class="text-xs cursor-pointer"
                                                        onclick="select_rx_item({{ $extra_all_data->id }}, `{{ $extra_all_data->dm->drug_concat() }}`, '{{ $extra_all_data->qty }}', '{{ $extra_all->empid }}', '{{ $extra_all_data->dmdcomb }}', '{{ $extra_all_data->dmdctr }}', {{ json_encode($extra_all_data->issueRemarksText()) }})">
                                                        {{ $extra_all_data->dm->drug_concat() }}</td>
                                                    <td class="text-xs">
                                                        @switch($extra_all_data->order_type)
                                                            @case('g24')
                                                            @case('G24')
                                                                <div class="flex tooltip" data-tip="Good For 24 Hrs"><i
                                                                        class="las la-2g la-hourglass-start"></i>
                                                                    <div class="badge badge-error badge-xs">{{ $extra_all_data->qty }}
                                                                    </div>
                                                                </div>
                                                            @break

                                                            @case('or')
                                                            @case('Or')

                                                            @case('OR')
                                                                <div class="flex tooltip" data-tip="For Operating Use"><i
                                                                        class="las la-2g la-syringe"></i>
                                                                    <div class="badge badge-secondary badge-xs">
                                                                        {{ $extra_all_data->qty }}</div>
                                                                </div>
                                                            @break

                                                            @default
                                                                <div class="flex tooltip" data-tip="BASIC"><i
                                                                        class="las la-2g la-prescription"></i>
                                                                    <div class="badge badge-accent badge-xs">{{ $extra_all_data->qty }}</div>
                                                                </div>
                                                        @endswitch
                                                    </td>
                                                    <td class="text-xs">{{ $extra_all_data->remark }}  {{ $extra_all_data->addtl_remarks ? ' - '.$extra_all_data->addtl_remarks : '' }}</td>
                                                    <td class="text-xs">{{ $extra_all->employee->fullname() }}</td>
                                                    <td class="text-xs cursor-pointer"><button class="btn btn-xs btn-error"
                                                            onclick="select_rx_item_inactive({{ $extra_all_data->id }}, `{{ $extra_all_data->dm->drug_concat() }}`, '{{ $extra_all_data->qty }}', '{{ $extra_all->empid }}', '{{ $extra_all_data->dmdcomb }}', '{{ $extra_all_data->dmdctr }}')"
                                                            wire:loading.attr="disabled"><i class="las la-sliders-h"></i></button></td>
                                                </tr>
                                                @empty
                                                @endforelse
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <input type="checkbox" id="summary" class="modal-toggle" />
                            <div class="modal" wire:ignore>
                                <div class="w-11/12 max-w-5xl modal-box">
                                    <label for="summary" class="absolute btn btn-sm btn-circle right-2 top-2">✕</label>
                                    <h3 class="text-lg font-bold">Summary of Issued Drugs and Meds</h3>
                                    <table class="w-full rounded-lg shadow-md table-compact" id="table">
                                        <thead class="sticky top-0 bg-gray-200 border-b">
                                            <tr>
                                                <td class="text-xs">Item Description</td>
                                                <td class="text-xs">Qty Issued</td>
                                                <td class="text-xs">Time of last issuance</td>
                                            </tr>
                                        </thead>
                                        <tbody class="bg-white">
                                            @forelse($summaries as $sum)
                                                <tr class="hover">
                                                    <td class="text-xs">{{ $sum->drug_concat }}</td>
                                                    <td class="text-xs">{{ $sum->qty_issued }}</td>
                                                    <td class="text-xs">{{ $sum->last_issue }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="5"><i class="las la-lg la-ban"></i> No record found!</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        @push('scripts')
                            <script>
                                function sortTable(n) {
                                    var table, rows, switching, i, x, y, shouldSwitch, dir, switchcount = 0;
                                    table = document.getElementById("table");
                                    switching = true;
                                    // Set the sorting direction to ascending:
                                    dir = "asc";
                                    /* Make a loop that will continue until
                                    no switching has been done: */
                                    while (switching) {
                                        // Start by saying: no switching is done:
                                        switching = false;
                                        rows = table.rows;
                                        /* Loop through all table rows (except the
                                        first, which contains table headers): */
                                        for (i = 1; i < (rows.length - 1); i++) {
                                            // Start by saying there should be no switching:
                                            shouldSwitch = false;
                                            /* Get the two elements you want to compare,
                                            one from current row and one from the next: */
                                            x = rows[i].getElementsByTagName("TD")[n];
                                            y = rows[i + 1].getElementsByTagName("TD")[n];
                                            /* Check if the two rows should switch place,
                                            based on the direction, asc or desc: */
                                            if (dir == "asc") {
                                                if (x.innerHTML.toLowerCase() > y.innerHTML.toLowerCase()) {
                                                    // If so, mark as a switch and break the loop:
                                                    shouldSwitch = true;
                                                    break;
                                                }
                                            } else if (dir == "desc") {
                                                if (x.innerHTML.toLowerCase() < y.innerHTML.toLowerCase()) {
                                                    // If so, mark as a switch and break the loop:
                                                    shouldSwitch = true;
                                                    break;
                                                }
                                            }
                                        }
                                        if (shouldSwitch) {
                                            /* If a switch has been marked, make the switch
                                            and mark that a switch has been done: */
                                            rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
                                            switching = true;
                                            // Each time a switch is done, increase this count by 1:
                                            switchcount++;
                                        } else {
                                            /* If no switching has been done AND the direction is "asc",
                                            set the direction to "desc" and run the while loop again. */
                                            if (switchcount == 0 && dir == "asc") {
                                                dir = "desc";
                                                switching = true;
                                            }
                                        }
                                    }
                                }

                                $('input[name="docointkey"]').change(function() {
                                    if ($(this).is(':checked')) {
                                        $('.' + this.className).prop('checked', true);
                                        var myArray = []
                                        var value = ''
                                        $('input[name="docointkey"]:checked').each(function() {
                                            value = $(this).val();
                                            myArray.push(value)
                                        })
                                        @this.set('selected_items', myArray);
                                    }
                                });

                                document.addEventListener('keydown', e => {
                                    if (e.ctrlKey && e.key == 'c') {
                                        e.preventDefault();
                                        $('#chrgBtn').click();
                                    }
                                });
                                document.addEventListener('keydown', e => {
                                    if (e.ctrlKey && e.key == 'x') {
                                        e.preventDefault();
                                        $('#delBtn').click();
                                    }
                                });
                                document.addEventListener('keydown', e => {
                                    if (e.ctrlKey && e.key == 'i') {
                                        e.preventDefault();
                                        $('#issBtn').click();
                                    }
                                });

                                var data;
                                $(document).ready(function() {
                                    $("#generic").trigger("change");

                                    $("#generic").on("keyup", function() {
                                        var value = $(this).val().toLowerCase();
                                        var value_select = $('#filter_charge_code').select2('val');

                                        var myArray = ['DRUMA', 'DRUMAA', 'DRUMAB', 'DRUMB', 'DRUMC', 'DRUME', 'DRUMK', 'DRUMR',
                                            'DRUMS'
                                        ];
                                        $.each(value_select, function(index, value_row) {
                                            const myArray_index = myArray.indexOf(value_row);
                                            const x = myArray.splice(myArray_index, 1);
                                        });

                                        $("#stockTableBody tr").filter(function() {
                                            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                                        });

                                        if (value_select.length === 0) {
                                            myArray = [];
                                        }

                                        $.each(myArray, function(index, value_row_2) {
                                            $('.' + value_row_2).hide();
                                        });
                                    });

                                    $("#generic").on("change", function() {
                                        if (@this.rx_id) {
                                            @this.rx_id = null;
                                            @this.empid = null;
                                        }
                                    })

                                    $('#filter_charge_code').on('change', function() {
                                        var value = $("#generic").val().toLowerCase();
                                        var value_select = $('#filter_charge_code').select2('val');

                                        data = $('#filter_charge_code').select2('data');

                                        var myArray = ['DRUMA', 'DRUMAA', 'DRUMAB', 'DRUMB', 'DRUMC', 'DRUME', 'DRUMK', 'DRUMR',
                                            'DRUMS'
                                        ];

                                        $.each(value_select, function(index, value_row) {
                                            const myArray_index = myArray.indexOf(value_row);
                                            const x = myArray.splice(myArray_index, 1);
                                        });

                                        $("#stockTableBody tr").filter(function() {
                                            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                                        });

                                        if (value_select.length === 0) {
                                            myArray = [];
                                        }

                                        $.each(myArray, function(index, value_row_2) {
                                            $('.' + value_row_2).hide();
                                        });
                                    });

                                    grand_total();
                                });

                                function grand_total() {
                                    var sum = 0;
                                    $(".total").each(function() {
                                        sum += parseFloat($(this).text().replace(',', '').replace(',', ''));
                                    });
                                    $('#sum').text(number_format(sum, 2, '.', ','));
                                }

                                $('.select2').select2({
                                    width: 'resolve',
                                    placeholder: 'Fund Source',
                                });

                                function charge_items() {
                                    Swal.fire({
                                        title: 'Are you sure?',
                                        showCancelButton: true,
                                        confirmButtonText: 'Continue',
                                        html: `
                        <i data-feather="x-circle" class="w-16 h-16 mx-auto mt-3 text-danger"></i>
                        <div class="mt-2 text-slate-500" id="inf">Create charge slip for all pending items. Continue?</div>
                    `,
                                    }).then(async (result) => {
                                        if (!result.isConfirmed) return;
                                        // Reserve a window during the confirmation click, before
                                        // the asynchronous request loses browser popup permission.
                                        const printWindow = window.open('about:blank', '_blank');
                                        if (printWindow) {
                                            printWindow.document.title = 'Preparing charge slip';
                                            printWindow.document.body.textContent = 'Charging items. Please wait…';
                                        }
                                        try {
                                            const outcome = await @this.call('charge_items');
                                            if (outcome?.status !== 'success' || !outcome.pcchrgcod) {
                                                if (printWindow && !printWindow.closed) printWindow.close();
                                                return;
                                            }
                                            const url = @json(route('dispensing.rxo.chargeslip', ['pcchrgcod' => '__slip__']))
                                                .replace('__slip__', encodeURIComponent(outcome.pcchrgcod));
                                            if (printWindow && !printWindow.closed) {
                                                printWindow.location.replace(url);
                                                printWindow.focus();
                                            } else {
                                                Swal.fire({
                                                    title: 'Items charged successfully',
                                                    html: '<a class="btn btn-primary" target="_blank" rel="noopener" href="' + url + '">Open charge slip</a>',
                                                    confirmButtonText: 'Done',
                                                });
                                            }
                                        } catch (error) {
                                            if (printWindow && !printWindow.closed) printWindow.close();
                                            Swal.fire({ icon: 'warning', title: 'Check charging result', text: 'The charge slip could not be opened. Refresh the orders to verify charging before trying again.' });
                                        }
                                    })
                                }

                                function delete_item(item_id) {
                                    Swal.fire({
                                        title: 'Are you sure?',
                                        showCancelButton: true,
                                        confirmButtonText: 'Continue',
                                        html: `
                <i data-feather="x-circle" class="w-16 h-16 mx-auto mt-3 text-error"></i>
                <div class="mt-2 text-slate-500" id="inf">You can only delete pending items. All deleted items cannot be recovered. Continue?</div>
            `,
                                    }).then((result) => {
                                        /* Read more about isConfirmed, isDenied below */
                                        if (result.isConfirmed) {
                                            Livewire.emit('delete_item')
                                        }
                                    })
                                }

                                @if ($toecode == 'OPD' or $toecode == 'WALKN')
                                    function issue_order() {
                                        Swal.fire({
                                            title: 'Are you sure?',
                                            showCancelButton: true,
                                            confirmButtonText: 'Continue',
                                            html: `
                        <i data-feather="x-circle" class="w-16 h-16 mx-auto mt-3 text-danger"></i>
                        <div class="mt-2 text-slate-500" id="inf">Issue all charged items. Continue?</div>
                        <div class="grid grid-cols-4 gap-2 px-2 text-left gap-y-2">
                            <div class="col-span-4 font-bold">TAG</div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="na" name="radio" checked>
                                <label class="cursor-pointer" for="na">
                                    <span class="label-text">PAY</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="ems" name="radio">
                                <label class="cursor-pointer" for="ems">
                                    <span class="label-text">EMS</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="konsulta" name="radio">
                                <label class="cursor-pointer" for="konsulta">
                                    <span class="label-text">Konsulta Package</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="wholesale" name="radio">
                                <label class="cursor-pointer" for="wholesale">
                                    <span class="label-text">WHOLESALE</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="caf" name="radio">
                                <label class="cursor-pointer" for="caf">
                                    <span class="label-text">CAF</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="maip" name="radio">
                                <label class="cursor-pointer" for="maip">
                                    <span class="label-text">MAIP</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="is_ris" name="radio">
                                <label class="cursor-pointer" for="is_ris">
                                    <span class="label-text">RIS</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="pcso" name="radio">
                                <label class="cursor-pointer" for="pcso">
                                    <span class="label-text">PCSO</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="phic" name="radio">
                                <label class="cursor-pointer" for="phic">
                                    <span class="label-text">PHIC</span>
                                </label>
                            </div>
                            <div class="col-span-2">
                                <input class="toggle toggle-success" type="radio" id="gamot" name="radio">
                                <label class="cursor-pointer" for="gamot">
                                    <span class="label-text">GAMOT</span>
                                </label>
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-2 px-2 text-left gap-y-2">
                            <div class="col-span-4 font-bold">Department</div>
                            <div class="col-span-4">
                                <select id="deptcode" class="w-full select select-bordered select-sm">
                                    <option value="" selected>N/A</option>
                                    @foreach ($departments as $department)
                                    <option value="{{ $department->deptcode }}">{{ $department->deptname }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        `,
                                            showCancelButton: true,
                                            confirmButtonText: `Confirm`,
                                            didOpen: () => {

                                                const ems = Swal.getHtmlContainer().querySelector('#ems')
                                                const maip = Swal.getHtmlContainer().querySelector('#maip')
                                                const wholesale = Swal.getHtmlContainer().querySelector('#wholesale')
                                                const caf = Swal.getHtmlContainer().querySelector('#caf')
                                                const is_ris = Swal.getHtmlContainer().querySelector('#is_ris')
                                                const remarks = Swal.getHtmlContainer().querySelector('#remarks')
                                                const konsulta = Swal.getHtmlContainer().querySelector('#konsulta')
                                                const pcso = Swal.getHtmlContainer().querySelector('#pcso')
                                                const phic = Swal.getHtmlContainer().querySelector('#phic')
                                                const gamot = Swal.getHtmlContainer().querySelector('#gamot')
                                                const deptcode = Swal.getHtmlContainer().querySelector('#deptcode')
                                            }
                                        }).then((result) => {
                                            /* Read more about isConfirmed, isDenied below */
                                            if (result.isConfirmed) {
                                                @this.set('ems', ems.checked);
                                                @this.set('maip', maip.checked);
                                                @this.set('wholesale', wholesale.checked);
                                                @this.set('konsulta', konsulta.checked);
                                                @this.set('pcso', pcso.checked);
                                                @this.set('caf', caf.checked);
                                                @this.set('is_ris', is_ris.checked);
                                                @this.set('phic', phic.checked);
                                                @this.set('gamot', gamot.checked);
                                                @this.set('deptcode', deptcode.value);
                                                Livewire.emit('issue_order')
                                            }
                                        })
                                    }

                                    function select_item(dm_id, drug, up, dmdcomb, dmdctr, chrgcode, loc_code, dmdprdte, id, available,
                                        exp_date) {
                                        Swal.fire({
                                            html: selectItemModalHtml(drug),
                                            showCancelButton: true,
                                            showCloseButton: true,
                                            confirmButtonText: `Confirm`,
                                            didOpen: () => bindSelectItemTotals(up),
                                            preConfirm: () => captureSelectItemForm()
                                        }).then((result) => {
                                            if (result.isConfirmed) {
                                                submitSelectItem(result.value, dmdcomb, dmdctr, chrgcode, loc_code, dmdprdte, id,
                                                    available, exp_date)
                                            }
                                        });
                                    }

                                    function select_rx_item(rx_id, drug, rx_qty, empid, rx_dmdcomb, rx_dmdctr, rxSig) {

                                        var search = drug.split(",");
                                        window.__pendingRxRemarks = rxSig || '';
                                        @this.set('rx_id', rx_id)
                                        @this.set('generic', search[0])
                                        @this.set('rx_dmdcomb', rx_dmdcomb);
                                        @this.set('rx_dmdctr', rx_dmdctr);
                                        @this.set('empid', empid);
                                        // $("#generic").val(search[0]);
                                        // $("#generic").trigger('keyup');

                                        Swal.fire({
                                            html: `
                        <div class="text-xl font-bold">` + drug + `</div>
                        <div class="flex w-full space-x-3">
                            <div class="w-full mb-3 form-control">
                                <label class="label">
                                    <span class="label-text">Quantity</span>
                                </label>
                                <input id="rx_order_qty" type="number" class="box-border w-64 h-32 p-4 text-7xl input input-bordered" />
                            </div>
                        </div>
                        <div class="grid grid-cols-4 gap-2 px-2 text-left gap-y-2">
                            <div class="col-span-4 font-bold">Fund Source</div>
                            <div class="col-span-4">
                                <select id="rx_charge_code" class="w-full select select-bordered select-sm">
                                </select>
                            </div>
                        </div>
                        <div class="px-2 mt-2">
                            <textarea id="rx_remarks" class="w-full textarea textarea-bordered" placeholder="Remarks"></textarea>
                        </div>
                    `,
                                            showCancelButton: true,
                                            confirmButtonText: `Confirm`,
                                            didOpen: () => {
                                                const rx_order_qty = Swal.getHtmlContainer().querySelector('#rx_order_qty')
                                                const rx_charge_code = Swal.getHtmlContainer().querySelector('#rx_charge_code')
                                                // const rx_sc = Swal.getHtmlContainer().querySelector('#rx_sc')
                                                // const rx_ems = Swal.getHtmlContainer().querySelector('#rx_ems')
                                                // const rx_maip = Swal.getHtmlContainer().querySelector('#rx_maip')
                                                // const rx_wholesale = Swal.getHtmlContainer().querySelector('#rx_wholesale')
                                                // const rx_pay = Swal.getHtmlContainer().querySelector('#rx_pay')
                                                // const rx_medicare = Swal.getHtmlContainer().querySelector('#rx_medicare')
                                                // const rx_service = Swal.getHtmlContainer().querySelector('#rx_service')
                                                // const rx_caf = Swal.getHtmlContainer().querySelector('#rx_caf')
                                                // const rx_govt = Swal.getHtmlContainer().querySelector('#rx_govt')
                                                // const rx_is_ris = Swal.getHtmlContainer().querySelector('#rx_is_ris')
                                                const rx_remarks = Swal.getHtmlContainer().querySelector('#rx_remarks')

                                                $.each(data, function(index, value) {
                                                    if (index == 0) {
                                                        rx_charge_code.options[rx_charge_code.options.length] = new Option(
                                                            value[
                                                                'text'], value['id'], true, true);
                                                    } else {
                                                        rx_charge_code.options[rx_charge_code.options.length] = new Option(
                                                            value[
                                                                'text'], value['id']);
                                                    }
                                                });
                                                rx_order_qty.focus();
                                                rx_order_qty.value = rx_qty;
                                                if (rx_remarks && rxSig) {
                                                    rx_remarks.value = rxSig;
                                                }

                                            }
                                        }).then((result) => {
                                            /* Read more about isConfirmed, isDenied below */
                                            if (result.isConfirmed) {
                                                @this.set('order_qty', rx_order_qty.value)

                                                @this.set('rx_charge_code', rx_charge_code.value);
                                                // @this.set('ems', rx_ems.checked);
                                                // @this.set('maip', rx_maip.checked);
                                                // @this.set('wholesale', rx_wholesale.checked);
                                                // @this.set('konsulta', rx_konsulta.checked);
                                                // @this.set('pcso', rx_pcso.checked);
                                                // @this.set('phic', rx_phic.checked);
                                                // @this.set('caf', rx_caf.checked);
                                                // @this.set('is_ris', rx_is_ris.checked);
                                                @this.set('remarks', rx_remarks.value);

                                                Livewire.emit('add_prescribed_item', rx_dmdcomb, rx_dmdctr);
                                            }
                                        });
                                    }
                                @else
                                    function issue_order() {
                                        Swal.fire({
                                            title: 'Are you sure?',
                                            showCancelButton: true,
                                            confirmButtonText: 'Continue',
                                            html: `
                        <i data-feather="x-circle" class="w-16 h-16 mx-auto mt-3 text-danger"></i>
                        <div class="mt-2 text-slate-500" id="inf">Issue all charged items. Continue?</div>
                        <div class="mt-3">Accommodation: {{ $this->getAccommodationLabel() }}</div>
                    `,
                                            showCancelButton: true,
                                            confirmButtonText: `Confirm`,
                                            preConfirm: () => {
                                                return {
                                                    bnb: false
                                                };
                                            }
                                        }).then((result) => {
                                            if (result.isConfirmed && result.value) {
                                                @this.set('bnb', result.value.bnb);
                                                Livewire.emit('issue_order', result.value.bnb)
                                            }
                                        })
                                    }

                                    function select_item(dm_id, drug, up, dmdcomb, dmdctr, chrgcode, loc_code, dmdprdte, id, available,
                                        exp_date) {
                                        Swal.fire({
                                            html: selectItemModalHtml(drug),
                                            showCancelButton: true,
                                            showCloseButton: true,
                                            confirmButtonText: `Confirm`,
                                            didOpen: () => bindSelectItemTotals(up),
                                            preConfirm: () => captureSelectItemForm()
                                        }).then((result) => {
                                            if (result.isConfirmed) {
                                                submitSelectItem(result.value, dmdcomb, dmdctr, chrgcode, loc_code, dmdprdte, id,
                                                    available, exp_date)
                                            }
                                        });
                                    }

                                    function select_rx_item(rx_id, drug, rx_qty, empid, rx_dmdcomb, rx_dmdctr, rxSig) {

                                        var search = drug.split(",");
                                        window.__pendingRxRemarks = rxSig || '';
                                        @this.set('rx_id', rx_id)
                                        @this.set('generic', search[0])
                                        @this.set('rx_dmdcomb', rx_dmdcomb);
                                        @this.set('rx_dmdctr', rx_dmdctr);
                                        @this.set('empid', empid);
                                        if (rxSig) {
                                            @this.set('remarks', rxSig);
                                        }
                                        // $("#generic").val(search[0]);
                                        // $("#generic").trigger('keyup');
                                    }
                                @endif

                                function selectItemModalHtml(drug) {
                                    const inpatientUddds = @json($toecode === 'ADM');
                                    const udddsBlock = inpatientUddds ? `
                    <div class="px-2 mt-3 text-left border rounded border-slate-300 p-2">
                        <div class="mb-1 text-sm font-bold">UDDDS <span class="font-normal text-xs text-slate-500">(optional)</span></div>
                        <p class="mb-2 text-xs text-slate-500">Inpatient unit-dose only. Leave blank to add a regular item.</p>
                        <div class="mb-1 text-xs font-semibold">Order type</div>
                        <div class="flex flex-wrap gap-3">
                            <label class="text-sm cursor-pointer"><input type="radio" name="item_order_type" value="BASIC" checked> Basic (standing)</label>
                            <label class="text-sm cursor-pointer"><input type="radio" name="item_order_type" value="G24"> G24</label>
                            <label class="text-sm cursor-pointer"><input type="radio" name="item_order_type" value="OR"> OR Use</label>
                        </div>
                        <div id="item_uddds_dates" class="grid grid-cols-2 gap-2 mt-2">
                            <div>
                                <label class="label py-1"><span class="label-text">UDDDS start</span></label>
                                <input type="date" id="item_uddds_start" class="w-full input input-bordered input-sm" />
                            </div>
                            <div>
                                <label class="label py-1"><span class="label-text">UDDDS end</span></label>
                                <input type="date" id="item_uddds_end" class="w-full input input-bordered input-sm" />
                            </div>
                            ${udddsRecurrenceFields('item_uddds')}
                        </div>
                    </div>
                ` : '';
                                    return `
                    <div class="text-xl font-bold">` + drug + `</div>
                    <div class="flex w-full space-x-3">
                        <div class="w-full mb-3 form-control">
                            <label class="label">
                                <span class="label-text">Quantity</span>
                            </label>
                            <input id="order_qty" type="number" class="box-border w-64 h-32 p-4 text-7xl input input-bordered" />
                        </div>
                        <div class="w-full">
                            <div class="w-full form-control">
                                <label class="label">
                                    <span class="label-text">Unit Price</span>
                                </label>
                                <input id="unit_price" type="number" step="0.01" class="w-full input input-bordered" />
                            </div>
                            <div class="w-full mb-3 form-control">
                                <label class="label">
                                    <span class="label-text">TOTAL</span>
                                </label>
                                <input id="total" type="number" step="0.01" class="w-full input input-bordered" readonly tabindex="-1" />
                            </div>
                        </div>
                    </div>
                    <div class="px-2 mt-2">
                        <textarea id="remarks" class="w-full textarea textarea-bordered" placeholder="Remarks"></textarea>
                    </div>
                    ${udddsBlock}
                `;
                                }

                                function udddsRecurrenceFields(prefix) {
                                    const ready = @json(\App\Services\Pharmacy\UdddsService::hasIntervalColumn());
                                    return `<div class="col-span-2 text-left">
                                        <label class="label py-1" for="${prefix}_interval"><span class="label-text">Supply recurrence</span></label>
                                        <select id="${prefix}_interval" class="select select-bordered select-sm w-full" onchange="document.getElementById('${prefix}_custom').hidden = this.value !== 'custom'">
                                            <option value="1">Daily</option>
                                            <option value="2" ${ready ? '' : 'disabled'}>Every 2 days (48h)</option>
                                            <option value="3" ${ready ? '' : 'disabled'}>Every 3 days (72h)</option>
                                            <option value="custom" ${ready ? '' : 'disabled'}>Custom: every N days</option>
                                        </select>
                                        <label id="${prefix}_custom" hidden class="block mt-2 text-sm">Every N days<input id="${prefix}_days" type="number" min="1" max="2147483647" step="1" value="1" class="input input-bordered input-sm w-full"></label>
                                        <p class="mt-1 text-xs">Calendar-day supply intervals anchored to the start date. Quantity is for one supply occurrence.</p>
                                        ${ready ? '' : '<p class="text-xs text-warning">Interval enrollment requires the UDDDS interval database update. Daily remains available.</p>'}
                                    </div>`;
                                }

                                function udddsInterval(box, prefix) {
                                    const choice = box.querySelector('#' + prefix + '_interval');
                                    const value = !choice ? '1' : choice.value === 'custom' ? box.querySelector('#' + prefix + '_days').value : choice.value;
                                    if (!/^[1-9][0-9]*$/.test(value) || Number(value) > 2147483647) {
                                        Swal.showValidationMessage('Supply interval must be a positive whole number of days.');
                                        return false;
                                    }
                                    return Number(value);
                                }

                                function captureSelectItemForm() {
                                    const box = Swal.getHtmlContainer();
                                    if (!box) {
                                        return null;
                                    }
                                    const qty = box.querySelector('#order_qty');
                                    const price = box.querySelector('#unit_price');
                                    const rem = box.querySelector('#remarks');
                                    const itemType = box.querySelector('input[name="item_order_type"]:checked');
                                    const startEl = box.querySelector('#item_uddds_start');
                                    const endEl = box.querySelector('#item_uddds_end');
                                    const intervalDays = udddsInterval(box, 'item_uddds');
                                    if (intervalDays === false) return false;
                                    const form = {
                                        intervalDays,
                                        qty: qty ? qty.value : '',
                                        price: price ? price.value : '',
                                        remarks: rem ? rem.value : '',
                                        orderType: itemType ? itemType.value : 'BASIC',
                                        start: startEl ? startEl.value : '',
                                        end: endEl ? endEl.value : '',
                                    };
                                    if (form.orderType !== 'BASIC') {
                                        form.start = '';
                                        form.end = '';
                                    } else if (form.start || form.end) {
                                        if (!form.start || !form.end) {
                                            Swal.showValidationMessage('Enter both UDDDS start and end dates, or leave both blank.');
                                            return false;
                                        }
                                        if (form.end < form.start) {
                                            Swal.showValidationMessage('End date must be on or after the start date.');
                                            return false;
                                        }
                                    }
                                    return form;
                                }

                                function bindUdddsTypeDates(box, typeName, datesSelector) {
                                    if (!box) {
                                        return;
                                    }
                                    const dates = box.querySelector(datesSelector);
                                    if (!dates) {
                                        return;
                                    }
                                    const sync = () => {
                                        const typeEl = box.querySelector('input[name="' + typeName + '"]:checked');
                                        const isBasic = !typeEl || typeEl.value === 'BASIC';
                                        dates.classList.toggle('hidden', !isBasic);
                                        if (!isBasic) {
                                            dates.querySelectorAll('input[type="date"]').forEach((el) => {
                                                el.value = '';
                                            });
                                        }
                                    };
                                    box.querySelectorAll('input[name="' + typeName + '"]').forEach((el) => {
                                        el.addEventListener('change', sync);
                                    });
                                    sync();
                                }

                                function bindSelectItemTotals(up) {
                                    const box = Swal.getHtmlContainer();
                                    bindUdddsTypeDates(box, 'item_order_type', '#item_uddds_dates');
                                    const order_qty = box.querySelector('#order_qty');
                                    const unit_price = box.querySelector('#unit_price');
                                    const total = box.querySelector('#total');
                                    const rem = box.querySelector('#remarks');
                                    if (!order_qty || !unit_price || !total) {
                                        return;
                                    }
                                    order_qty.focus();
                                    unit_price.value = up;
                                    if (rem && window.__pendingRxRemarks && !rem.value) {
                                        rem.value = window.__pendingRxRemarks;
                                    }
                                    const recalc = () => {
                                        total.value = (parseFloat(order_qty.value || 0) * parseFloat(unit_price.value || 0)).toFixed(2);
                                    };
                                    recalc();
                                    order_qty.addEventListener('input', recalc);
                                    unit_price.addEventListener('input', recalc);
                                    order_qty.addEventListener('keypress', function(event) {
                                        if (event.key === 'Enter') {
                                            event.preventDefault();
                                            Swal.clickConfirm();
                                        }
                                    });
                                }

                                function submitSelectItem(v, dmdcomb, dmdctr, chrgcode, loc_code, dmdprdte, id, available, exp_date) {
                                    const form = v || captureSelectItemForm() || {};
                                    @this.set('unit_price', form.price)
                                    @this.set('order_qty', form.qty)
                                    @this.set('remarks', form.remarks || '');
                                    Livewire.emit('add_item', dmdcomb, dmdctr, chrgcode, loc_code, dmdprdte, id, available, exp_date,
                                        form.orderType || 'BASIC', form.start || '', form.end || '', form.qty || '', form.price || '', form.remarks || '', form.intervalDays || 1)
                                }

                                function toggle_uddds(el, docointkey, start, end, orderType, drug, qty, freq, days) {
                                    if (el.checked) {
                                        const today = '{{ date('Y-m-d') }}';
                                        const startVal = start || today;
                                        const endVal = end || '';
                                        const typeVal = (orderType || 'BASIC').toUpperCase();
                                        const esc = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({
                                            '&': '&amp;',
                                            '<': '&lt;',
                                            '>': '&gt;',
                                            '"': '&quot;',
                                            "'": '&#39;'
                                        }[c]));
                                        const hasRx = Boolean(drug || qty || freq || days);
                                        const rxBlock = hasRx ? `
                            <div class="p-2 mb-3 text-left border rounded border-slate-300 bg-slate-50">
                                <div class="mb-1 text-xs font-semibold">From prescription</div>
                                <div class="text-sm font-bold">${esc(drug) || '—'}</div>
                                <div class="grid grid-cols-3 gap-2 mt-2 text-xs">
                                    <div><span class="opacity-70">Qty</span><div class="font-semibold">${esc(qty) || '—'}</div></div>
                                    <div><span class="opacity-70">Frequency</span><div class="font-semibold">${esc(freq) || '—'}</div></div>
                                    <div><span class="opacity-70">Days</span><div class="font-semibold">${esc(days) || '—'}</div></div>
                                </div>
                            </div>
                        ` : '';
                                        Swal.fire({
                                            title: 'Enable UDDDS',
                                            html: `
                        <div class="px-2 mt-2 text-left">
                                            <p class="mb-2 text-sm text-slate-500">Optional for inpatient (ADM) standing orders. Set the unit-dose window and calendar-day supply recurrence.</p>
                            ${rxBlock}
                            <div class="mb-1 text-xs font-semibold">Order type</div>
                            <div class="flex flex-wrap gap-3">
                                <label class="text-sm cursor-pointer"><input type="radio" name="row_order_type" value="BASIC" ${typeVal === 'BASIC' ? 'checked' : ''}> Basic (standing)</label>
                                <label class="text-sm cursor-pointer"><input type="radio" name="row_order_type" value="G24" ${typeVal === 'G24' ? 'checked' : ''}> G24</label>
                                <label class="text-sm cursor-pointer"><input type="radio" name="row_order_type" value="OR" ${typeVal === 'OR' ? 'checked' : ''}> OR Use</label>
                            </div>
                            <div id="row_uddds_dates" class="grid grid-cols-2 gap-2 mt-2${typeVal === 'BASIC' ? '' : ' hidden'}">
                                <div>
                                    <label class="label py-1"><span class="label-text">UDDDS start</span></label>
                                    <input type="date" id="row_uddds_start" class="w-full input input-bordered input-sm" value="${typeVal === 'BASIC' ? startVal : ''}" />
                                </div>
                                <div>
                                    <label class="label py-1"><span class="label-text">UDDDS end</span></label>
                                    <input type="date" id="row_uddds_end" class="w-full input input-bordered input-sm" value="${typeVal === 'BASIC' ? endVal : ''}" />
                                </div>
                            ${udddsRecurrenceFields('row_uddds')}
                            </div>
                        </div>
                    `,
                                            showCancelButton: true,
                                            confirmButtonText: 'Enable',
                                            didOpen: () => {
                                                bindUdddsTypeDates(Swal.getHtmlContainer(), 'row_order_type', '#row_uddds_dates');
                                            },
                                            preConfirm: () => {
                                                const box = Swal.getHtmlContainer();
                                                const typeEl = box.querySelector('input[name="row_order_type"]:checked');
                                                const startEl = box.querySelector('#row_uddds_start');
                                                const endEl = box.querySelector('#row_uddds_end');
                                                const type = typeEl ? typeEl.value : 'BASIC';
                                                const startDate = startEl ? startEl.value : '';
                                                const endDate = endEl ? endEl.value : '';
                                                if (type !== 'BASIC') {
                                                    Swal.showValidationMessage('UDDDS applies to Basic (standing) orders only.');
                                                    return false;
                                                }
                                                if (!startDate || !endDate) {
                                                    Swal.showValidationMessage('UDDDS start and end dates are required.');
                                                    return false;
                                                }
                                                if (endDate < startDate) {
                                                    Swal.showValidationMessage('End date must be on or after the start date.');
                                                    return false;
                                                }
                                                const intervalDays = udddsInterval(box, 'row_uddds');
                                                if (intervalDays === false) return false;
                                                return { type, startDate, endDate, intervalDays };
                                            }
                                        }).then((result) => {
                                            if (result.isConfirmed && result.value) {
                                                Livewire.emit('enroll_in_uddds', docointkey, result.value.type, result.value.startDate, result.value.endDate, result.value.intervalDays);
                                            } else {
                                                el.checked = false;
                                            }
                                        });
                                        return;
                                    }

                                    Swal.fire({
                                        title: 'Remove from UDDDS?',
                                        text: 'Future daily unit-dose orders will stop. Already charged or issued rows stay.',
                                        showCancelButton: true,
                                        confirmButtonText: 'Remove',
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            Livewire.emit('remove_from_uddds', docointkey);
                                        } else {
                                            el.checked = true;
                                        }
                                    });
                                }

                                function remove_uddds(docointkey) {
                                    Swal.fire({
                                        title: 'Remove from UDDDS?',
                                        text: 'Future daily unit-dose orders will stop. Already charged or issued rows stay.',
                                        showCancelButton: true,
                                        confirmButtonText: 'Remove',
                                    }).then((result) => {
                                        if (result.isConfirmed) {
                                            Livewire.emit('remove_from_uddds', docointkey);
                                        }
                                    });
                                }

                                function select_rx_item_inactive(rx_id, drug, rx_qty, empid, rx_dmdcomb, rx_dmdctr) {
                                    var search = drug.split(",");
                                    @this.set('rx_id', rx_id)
                                    @this.set('generic', search[0])
                                    @this.set('rx_dmdcomb', rx_dmdcomb);
                                    @this.set('rx_dmdctr', rx_dmdctr);
                                    @this.set('empid', empid);
                                    // $("#generic").val(search[0]);
                                    // $("#generic").trigger('keyup');

                                    Swal.fire({
                                        html: `
        <div class="text-xl font-bold"> Deactivate ` + drug + `</div>
        <div class="flex w-full space-x-3 bg-slate-300 p=6 px-2 mt-2 form-control">
            <input type="text" class="w-full input-bordered bg-slate-300 input" id="adttl_remarks" />
        </div>
        `,
                                        showCancelButton: true,
                                        confirmButtonText: `Confirm`,
                                        didOpen: () => {
                                            const adttl_remarks = Swal.getHtmlContainer().querySelector('#adttl_remarks')
                                        }
                                    }).then((result) => {
                                        /* Read more about isConfirmed, isDenied below */
                                        if (result.isConfirmed) {
                                            const remarks = document.getElementById('adttl_remarks').value;
                                            @this.set('adttl_remarks', remarks)
                                            Livewire.emit('deactivate_rx', rx_id);
                                        }
                                    });
                                }

                                function return_issued(docointkey, drug, up, or_qty) {
                                    Swal.fire({
                                        html: `
                        <div class="text-xl font-bold">` + drug + `</div>

                        <div class="w-full px-2 mb-3 form-control">
                            <label class="label">
                                <span class="label-text">Issued Qty</span>
                            </label>
                            <input id="order_qty" type="number" class="w-full input input-bordered disabled bg-slate-200" readonly tabindex='-1' />
                        </div>

                        <div class="w-full px-2 mb-3 form-control">
                            <label class="label">
                                <span class="label-text">Return Qty</span>
                            </label>
                            <input id="return_qty" type="number" max="` + or_qty + `" class="w-full input input-bordered" autofocus/>
                        </div>

                        <div class="w-full px-2 mb-3 form-control">
                            <label class="label">
                                <span class="label-text">Unit Price</span>
                            </label>
                            <input id="unit_price" type="number" step="0.01" class="w-full input input-bordered disabled bg-slate-200" readonly tabindex='-1' />
                        </div>

                        <div class="w-full px-2 mb-3 form-control">
                            <label class="label">
                                <span class="label-text">TOTAL</span>
                            </label>
                            <input id="total" type="number" step="0.01" class="w-full input input-bordered disabled bg-slate-200" readonly tabindex='-1' />
                        </div>
                            `,
                                        showCancelButton: true,
                                        confirmButtonColor: '#d33',
                                        confirmButtonText: `Confirm`,
                                        showLoaderOnConfirm: true,
                                        allowOutsideClick: () => !Swal.isLoading(),
                                        allowEscapeKey: () => !Swal.isLoading(),
                                        preConfirm: async () => {
                                            const form = Swal.getHtmlContainer();
                                            const quantity = Number(form.querySelector('#return_qty').value);
                                            if (!Number.isFinite(quantity) || quantity < 1 || quantity > Number(or_qty)) {
                                                Swal.showValidationMessage('Enter a return quantity between 1 and ' + or_qty + '.');
                                                return false;
                                            }
                                            @this.set('unit_price', up, true);
                                            @this.set('order_qty', or_qty, true);
                                            @this.set('docointkey', docointkey, true);
                                            @this.set('return_qty', quantity, true);
                                            Swal.update({ title: 'Returning item…' });
                                            try {
                                                return await @this.call('return_issued', docointkey);
                                            } catch (error) {
                                                return { status: 'uncertain', message: 'The return result could not be confirmed. Refresh the orders before trying again.' };
                                            }
                                        },
                                        didOpen: () => {
                                            const order_qty = Swal.getHtmlContainer().querySelector('#order_qty');
                                            const return_qty = Swal.getHtmlContainer().querySelector('#return_qty');
                                            const unit_price = Swal.getHtmlContainer().querySelector('#unit_price');
                                            const total = Swal.getHtmlContainer().querySelector('#total');
                                            order_qty.value = or_qty;
                                            unit_price.value = up;
                                            return_qty.focus();

                                            return_qty.addEventListener('input', () => {
                                                total.value = parseFloat(return_qty.value) * parseFloat(
                                                    unit_price
                                                    .value);
                                            })

                                            unit_price.addEventListener('input', () => {
                                                total.value = parseFloat(return_qty.value) * parseFloat(
                                                    unit_price
                                                    .value);
                                            })
                                        }
                                    }).then((result) => {
                                        if (!result.isConfirmed) return;
                                        const outcome = result.value?.status ? result.value : { status: 'uncertain', message: 'The return result could not be confirmed. Refresh the orders before trying again.' };
                                        Swal.fire({
                                            icon: outcome.status === 'success' ? 'success' : (outcome.status === 'error' ? 'error' : 'warning'),
                                            title: outcome.status === 'success' ? 'Item returned' : (outcome.status === 'error' ? 'Could not return item' : 'Check return result'),
                                            text: outcome.message,
                                        });
                                    });
                                }

                                function update_qty(docointkey, or_qty, up, tot, drug) {
                                    Swal.fire({
                                        input: 'number',
                                        html: `
                    <div class="text-xl font-bold">` + drug + `</div>
                    <div class="flex w-full space-x-3">
                        <div class="w-full mb-3 form-control">
                            <label class="label">
                                <span class="label-text">Quantity</span>
                            </label>
                            <input id="up_order_qty" type="number" value="` + or_qty + `" class="box-border w-64 h-32 p-4 text-7xl input input-bordered" />
                        </div>
                        <div class="w-full">
                            <div class="w-full form-control">
                                <label class="label">
                                    <span class="label-text">Unit Price</span>
                                </label>
                                <input id="up_unit_price" type="number" value="` + up + `" step="0.01" class="w-full input input-bordered" readonly tabindex="-1" />
                            </div>

                            <div class="w-full mb-3 form-control">
                                <label class="label">
                                    <span class="label-text">TOTAL</span>
                                </label>
                                <input id="up_total" type="number" step="0.01" value="` + tot + `" class="w-full input input-bordered" readonly tabindex="-1" />
                            </div>
                        </div>
                    </div>
                `,
                                        showCancelButton: true,
                                        showCloseButton: true,
                                        confirmButtonText: `Confirm`,
                                        didOpen: () => {
                                            const up_order_qty = Swal.getHtmlContainer().querySelector('#up_order_qty')
                                            const up_unit_price = Swal.getHtmlContainer().querySelector(
                                                '#up_unit_price')
                                            const total = Swal.getHtmlContainer().querySelector('#up_total')

                                            up_order_qty.focus();
                                            up_unit_price.value = up;
                                            total.value = parseFloat(up_order_qty.value) * parseFloat(up_unit_price
                                                .value)

                                            up_order_qty.addEventListener('input', () => {
                                                total.value = parseFloat(up_order_qty.value) * parseFloat(
                                                    up_unit_price
                                                    .value)
                                            })

                                            up_unit_price.addEventListener('input', () => {
                                                total.value = parseFloat(up_order_qty.value) * parseFloat(
                                                    up_unit_price
                                                    .value)
                                            })

                                            up_order_qty.addEventListener("keypress", function(event) {
                                                if (event.key === "Enter") {
                                                    event.preventDefault();
                                                    @this.set('unit_price', up_unit_price.value)
                                                    @this.set('order_qty', up_order_qty.value)

                                                    Livewire.emit('update_qty', docointkey)

                                                    Swal.close()

                                                }
                                            });
                                        }
                                    }).then((result) => {
                                        /* Read more about isConfirmed, isDenied below */
                                        if (result.isConfirmed) {
                                            @this.set('unit_price', up_unit_price.value)
                                            @this.set('order_qty', up_order_qty.value)

                                            Livewire.emit('update_qty', docointkey)
                                        }
                                    });
                                }

                            </script>
                        @endpush

<nav aria-label="Mobile pharmacy navigation" x-on:click="if ($event.target.closest('a')) open = false">
<ul style="list-style:none;padding:0;margin:0;">
                <li>
                    <a href="{{ route('dashboard') }}" aria-current="{{ request()->routeIs('dashboard') ? 'page' : 'false' }}" class="{{ request()->routeIs('dashboard') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;gap:8px;padding:10px 12px;border-radius:8px;">
                        <svg aria-hidden="true" width="20" height="20" style="flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z" /></svg> {{ __('Dashboard') }}
                    </a>
                </li>
                @can('view-patients')
                    <li><details>
                        <summary style="min-height:48px;display:flex;align-items:center;gap:8px;padding:12px;cursor:pointer;font-weight:600;">
                            <svg aria-hidden="true" width="20" height="20" style="flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M16 3a4 4 0 0 1 0 8M22 21v-2a4 4 0 0 0-3-3.87M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0" /></svg> {{ __('Patients') }}
                            <svg style="margin-left:auto;" class="fill-current" xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                viewBox="0 0 24 24">
                                <path d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" />
                            </svg>
                        </summary>
                        <ul style="list-style:none;padding:0 0 8px 12px;">
                            <li><a href="{{ route('patients.list') }}" aria-current="{{ request()->routeIs('patients.list') ? 'page' : 'false' }}" class="{{ request()->routeIs('patients.list') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Patient Search</a></li>
                            <li><a href="{{ route('patients.fordisc') }}" aria-current="{{ request()->routeIs('patients.fordisc') ? 'page' : 'false' }}" class="{{ request()->routeIs('patients.fordisc') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">May Go Home</a></li>
                            <li><a href="{{ route('patients.discharged') }}" aria-current="{{ request()->routeIs('patients.discharged') ? 'page' : 'false' }}" class="{{ request()->routeIs('patients.discharged') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Discharged Patients</a></li>
                        </ul></details></li>
                @endcan
                @can('view-prescriptions')
                    <li><details>
                        <summary style="min-height:48px;display:flex;align-items:center;gap:8px;padding:12px;cursor:pointer;font-weight:600;">
                            <svg aria-hidden="true" width="20" height="20" style="flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h5" /></svg> Rx/Orders
                            <svg style="margin-left:auto;" class="fill-current" xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                viewBox="0 0 24 24">
                                <path d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" />
                            </svg>
                        </summary>
                        <ul style="list-style:none;padding:0 0 8px 12px;">
                            <li><a href="{{ route('rx.opd') }}" aria-current="{{ request()->routeIs('rx.opd') ? 'page' : 'false' }}" class="{{ request()->routeIs('rx.opd') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">OPD Rx</a></li>
                            <li><a href="{{ route('rx.ward') }}" aria-current="{{ request()->routeIs('rx.ward') ? 'page' : 'false' }}" class="{{ request()->routeIs('rx.ward') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Ward Rx</a></li>
                            <li><a href="{{ route('rx.uddds') }}" aria-current="{{ request()->routeIs('rx.uddds') ? 'page' : 'false' }}" class="{{ request()->routeIs('rx.uddds') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">UDDDS (Wards)</a></li>
                            <li><a href="{{ route('rx.er') }}" aria-current="{{ request()->routeIs('rx.er') ? 'page' : 'false' }}" class="{{ request()->routeIs('rx.er') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">ER Rx</a></li>
                            <li>
                                <a href="{{ route('dispensing.rxo.pending') }}" aria-current="{{ request()->routeIs('dispensing.rxo.pending') ? 'page' : 'false' }}" class="{{ request()->routeIs('dispensing.rxo.pending') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Pending Orders</a>
                            </li>
                        </ul></details></li>
                @endcan
                <li><details>
                    <summary style="min-height:48px;display:flex;align-items:center;gap:8px;padding:12px;cursor:pointer;font-weight:600;">
                        <svg aria-hidden="true" width="20" height="20" style="flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="m9 15 6-6M5 19a5 5 0 0 1 0-7l7-7a5 5 0 0 1 7 7l-7 7a5 5 0 0 1-7 0" /></svg> Drugs & Meds
                        <svg style="margin-left:auto;" class="fill-current" xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                            viewBox="0 0 24 24">
                            <path d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" />
                        </svg>
                    </summary>
                    <ul style="list-style:none;padding:0 0 8px 12px;">
                        @can('inventory-viewer')
                            <li><a href="{{ route('dmd.stk') }}" aria-current="{{ request()->routeIs('dmd.stk') ? 'page' : 'false' }}" class="{{ request()->routeIs('dmd.stk') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Stocks</a></li>
                            <li><a href="{{ route('dmd.stk.sum') }}" aria-current="{{ request()->routeIs('dmd.stk.sum') ? 'page' : 'false' }}" class="{{ request()->routeIs('dmd.stk.sum') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Stocks Summary</a></li>
                            <li><a href="{{ route('reports.stkcrd') }}" aria-current="{{ request()->routeIs('reports.stkcrd') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.stkcrd') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Stock Card</a></li>
                        @endcan
                        @can('manage-reorder-levels')
                            <li><a href="{{ route('dmd.stk.reorder') }}" aria-current="{{ request()->routeIs('dmd.stk.reorder') ? 'page' : 'false' }}" class="{{ request()->routeIs('dmd.stk.reorder') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Reorder Levels</a></li>
                            <li><a href="{{ route('dmd.stk.reorder2') }}" aria-current="{{ request()->routeIs('dmd.stk.reorder2') ? 'page' : 'false' }}" class="{{ request()->routeIs('dmd.stk.reorder2') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Reorder Levels (Computed)</a></li>
                        @endcan
                        @can('adjust-stock-qty')
                            <li><a href="{{ route('dmd.stk.reclassify') }}" aria-current="{{ request()->routeIs('dmd.stk.reclassify') ? 'page' : 'false' }}" class="{{ request()->routeIs('dmd.stk.reclassify') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Reclassify Fund Source</a></li>
                        @endcan
                        @can('view-iotrans')
                            <li><a href="{{ route('iotrans.list') }}" aria-current="{{ request()->routeIs('iotrans.list') ? 'page' : 'false' }}" class="{{ request()->routeIs('iotrans.list') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">IO Trans</a></li>
                        @endcan
                        @can('view-iotrans-limited')
                            <li><a href="{{ route('iotrans.requests') }}" aria-current="{{ request()->routeIs('iotrans.requests') ? 'page' : 'false' }}" class="{{ request()->routeIs('iotrans.requests') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">IO Trans Requests</a></li>
                        @endcan
                        @can('view-ris')
                            <li><a href="{{ route('dmd.stk.ris') }}" aria-current="{{ request()->routeIs('dmd.stk.ris') ? 'page' : 'false' }}" class="{{ request()->routeIs('dmd.stk.ris') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Ward RIS</a></li>
                        @endcan
                    </ul></details></li>
                @canany(['view-deliveries', 'view-eps'])
                    <li><details>
                        <summary style="min-height:48px;display:flex;align-items:center;gap:8px;padding:12px;cursor:pointer;font-weight:600;">
                            <svg aria-hidden="true" width="20" height="20" style="flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1 3h14v12H1zM15 8h4l3 4v3h-7M5.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5M18.5 21a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5" /></svg> Purchases
                            <svg style="margin-left:auto;" class="fill-current" xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                viewBox="0 0 24 24">
                                <path d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" />
                            </svg>
                        </summary>
                        <ul style="list-style:none;padding:0 0 8px 12px;">
                            @can('view-deliveries')
                                <li><a href="{{ route('ris.index') }}" aria-current="{{ request()->routeIs('ris.index') ? 'page' : 'false' }}" class="{{ request()->routeIs('ris.index') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">PIMS RIS</a></li>
                                <li><a href="{{ route('delivery.list') }}" aria-current="{{ request()->routeIs('delivery.list') ? 'page' : 'false' }}" class="{{ request()->routeIs('delivery.list') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Deliveries</a></li>
                                <li><a href="{{ route('delivery.donations') }}" aria-current="{{ request()->routeIs('delivery.donations') ? 'page' : 'false' }}" class="{{ request()->routeIs('delivery.donations') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Donations</a></li>
                            @endcan
                            @can('view-eps')
                                <li><a href="{{ route('delivery.ep') }}" aria-current="{{ request()->routeIs('delivery.ep') ? 'page' : 'false' }}" class="{{ request()->routeIs('delivery.ep') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Emergency Purchase</a></li>
                            @endcan
                        </ul></details></li>
                @endcanany
                @can('view-tickets')
                    <li><details>
                        <summary style="min-height:48px;display:flex;align-items:center;gap:8px;padding:12px;cursor:pointer;font-weight:600;">
                            <svg aria-hidden="true" width="20" height="20" style="flex-shrink:0;" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h18v4a2 2 0 0 0 0 4v4H3v-4a2 2 0 0 0 0-4zM15 7v3M15 14v5" /></svg> {{ __('Tickets') }}
                            <svg style="margin-left:auto;" class="fill-current" xmlns="http://www.w3.org/2000/svg" width="20" height="20"
                                viewBox="0 0 24 24">
                                <path d="M7.41,8.58L12,13.17L16.59,8.58L18,10L12,16L6,10L7.41,8.58Z" />
                            </svg>
                        </summary>
                        <ul style="list-style:none;padding:0 0 8px 12px;">
                            <li><a href="{{ route('tickets.index') }}" aria-current="{{ request()->routeIs('tickets.index') ? 'page' : 'false' }}" class="{{ request()->routeIs('tickets.index') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">List View</a></li>
                            <li><a href="{{ route('tickets.kanban') }}" aria-current="{{ request()->routeIs('tickets.kanban') ? 'page' : 'false' }}" class="{{ request()->routeIs('tickets.kanban') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Kanban Board</a></li>
                            @can('create-tickets')
                                <li><a href="{{ route('tickets.create') }}" aria-current="{{ request()->routeIs('tickets.create') ? 'page' : 'false' }}" class="{{ request()->routeIs('tickets.create') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;border-radius:8px;">Create New Ticket</a></li>
                            @endcan
                        </ul></details></li>
                @endcan

</ul>
@can('view-reports')
<details><summary style="min-height:48px;display:flex;align-items:center;justify-content:space-between;padding:12px;cursor:pointer;font-weight:600;">Reports<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6" /></svg></summary><div style="padding-left:12px;">

                        <a href="{{ route('reports.stkcrd') }}" aria-current="{{ request()->routeIs('reports.stkcrd') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.stkcrd') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Stock Card') }}
                        </a>
                        <a href="{{ route('reports.consumption.manual-range') }}" aria-current="{{ request()->routeIs('reports.consumption.manual-range') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.consumption.manual-range') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Consumption Report') }}
                        </a>
                        <a href="{{ route('reports.consumption.depts') }}" aria-current="{{ request()->routeIs('reports.consumption.depts') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.consumption.depts') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Consumption Department') }}
                        </a>
                        @if (session('pharm_location_id') == 1)
                            <a href="{{ route('reports.consumption.warehouse') }}" aria-current="{{ request()->routeIs('reports.consumption.warehouse') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.consumption.warehouse') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                                {{ __('Consumption Warehouse') }}
                            </a>
                            <div class="border-t border-gray-100"></div>
                            <a href="{{ route('reports.issuance.consol.loc') }}" aria-current="{{ request()->routeIs('reports.issuance.consol.loc') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.issuance.consol.loc') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                                {{ __('Consolidated Drug Issuances') }}
                            </a>
                        @endif
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.issuance.all') }}" aria-current="{{ request()->routeIs('reports.issuance.all') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.issuance.all') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Drug Issuance') }}
                        </a>
                        <a href="{{ route('reports.issuance.prescriptions') }}" aria-current="{{ request()->routeIs('reports.issuance.prescriptions') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.issuance.prescriptions') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Prescription Issuance') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.issuance.total') }}" aria-current="{{ request()->routeIs('reports.issuance.total') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.issuance.total') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Total Drugs Issued') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.issuance.returns') }}" aria-current="{{ request()->routeIs('reports.issuance.returns') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.issuance.returns') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Returned Log') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.issuance.returns.summary') }}" aria-current="{{ request()->routeIs('reports.issuance.returns.summary') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.issuance.returns.summary') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Returned Log Summary') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.issuance.charges') }}" aria-current="{{ request()->routeIs('reports.issuance.charges') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.issuance.charges') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Summary of Charge Slip') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.consumption.wards') }}" aria-current="{{ request()->routeIs('reports.consumption.wards') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.consumption.wards') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Ward Consumption') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.iotrans.issued') }}" aria-current="{{ request()->routeIs('reports.iotrans.issued') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.iotrans.issued') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('IO Trans Issued') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.iotrans.received') }}" aria-current="{{ request()->routeIs('reports.iotrans.received') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.iotrans.received') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('IO Trans Received') }}
                        </a>
                        <div class="border-t border-gray-100"></div>
                        <a href="{{ route('reports.delivery.sum') }}" aria-current="{{ request()->routeIs('reports.delivery.sum') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.delivery.sum') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Deliveries Summary') }}
                        </a>
                        <a href="{{ route('reports.cons.sum') }}" aria-current="{{ request()->routeIs('reports.cons.sum') ? 'page' : 'false' }}" class="{{ request()->routeIs('reports.cons.sum') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Consumption Summary') }}
                        </a>

                    </div></details>
@endcan

@can('view-settings')
<details><summary style="min-height:48px;display:flex;align-items:center;justify-content:space-between;padding:12px;cursor:pointer;font-weight:600;">Settings<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 9 6 6 6-6" /></svg></summary><div style="padding-left:12px;">

                        <a href="{{ route('ref.location') }}" aria-current="{{ request()->routeIs('ref.location') ? 'page' : 'false' }}" class="{{ request()->routeIs('ref.location') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Location') }}
                        </a>

                        <div class="border-t border-gray-100"></div>

                        <a href="{{ route('ref.dmd') }}" aria-current="{{ request()->routeIs('ref.dmd') ? 'page' : 'false' }}" class="{{ request()->routeIs('ref.dmd') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Drugs and Meds (Homis)') }}
                        </a>

                        <a href="{{ route('ref.pndf') }}" aria-current="{{ request()->routeIs('ref.pndf') ? 'page' : 'false' }}" class="{{ request()->routeIs('ref.pndf') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('PNDF Generics (Homis)') }}
                        </a>

                        <div class="border-t border-gray-100"></div>

                        <a href="{{ route('ref.permissions') }}" aria-current="{{ request()->routeIs('ref.permissions') ? 'page' : 'false' }}" class="{{ request()->routeIs('ref.permissions') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Permissions') }}
                        </a>


                        <a href="{{ route('ref.users') }}" aria-current="{{ request()->routeIs('ref.users') ? 'page' : 'false' }}" class="{{ request()->routeIs('ref.users') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Manage Users') }}
                        </a>

                        <div class="border-t border-gray-100"></div>

                        <a href="{{ route('ref.wards') }}" aria-current="{{ request()->routeIs('ref.wards') ? 'page' : 'false' }}" class="{{ request()->routeIs('ref.wards') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Manage RIS Wards') }}
                        </a>
                        <a href="{{ route('non-pnf-drugs.index') }}" aria-current="{{ request()->routeIs('non-pnf-drugs.index') ? 'page' : 'false' }}" class="{{ request()->routeIs('non-pnf-drugs.index') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                            {{ __('Non-PNF Drugs') }}
                        </a>

                        @role('Super Admin')
                            <div class="border-t border-gray-100"></div>
                            <a href="{{ route('dmd.stk.missing-prices') }}" aria-current="{{ request()->routeIs('dmd.stk.missing-prices') ? 'page' : 'false' }}" class="{{ request()->routeIs('dmd.stk.missing-prices') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">
                                {{ __('Missing Drug Prices') }}
                            </a>
                        @endrole

                    </div></details>
@endcan

<div class="border-t border-base-300" style="margin-top:12px;padding-top:12px;">
    <p style="padding:0 12px;font-size:13px;">{{ auth()->user()->name }}</p>
    <a href="{{ route('profile.show') }}" aria-current="{{ request()->routeIs('profile.show') ? 'page' : 'false' }}" class="{{ request()->routeIs('profile.show') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">My profile</a>
    @if (Laravel\Jetstream\Jetstream::hasApiFeatures())
        <a href="{{ route('api-tokens.index') }}" aria-current="{{ request()->routeIs('api-tokens.index') ? 'page' : 'false' }}" class="{{ request()->routeIs('api-tokens.index') ? 'bg-base-200 font-semibold text-primary' : '' }}" style="min-height:44px;display:flex;align-items:center;padding:10px 12px;">API tokens</a>
    @endif
    <form method="POST" action="{{ route('logout') }}">@csrf
        <button type="submit" class="btn btn-ghost" style="width:100%;min-height:44px;justify-content:flex-start;text-transform:none;">Log out</button>
    </form>
</div>
</nav>

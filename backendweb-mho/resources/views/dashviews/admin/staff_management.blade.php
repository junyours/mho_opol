@php
    // Same design tokens as the dashboard and User Management
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $sInput = 'h-10 rounded-lg border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    // Toolbar controls use rounded-xl at h-10, like the dashboard's pill.
    $sToolbarInput = 'h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-700 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $sLabel = 'block text-[0.75rem] font-medium text-slate-600 mb-1';
    $sBtnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $sBtnGhost = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 hover:bg-slate-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed';
    $sBtnDanger = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-[0.8rem] font-semibold hover:bg-rose-100 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500/30 disabled:opacity-50 disabled:cursor-not-allowed';
    // Same as the dashboard's pill: white surface, hairline outline, ink text.
    $sIconBtn = 'w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $sOverlay = 'hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4';
    $sModal = 'w-full rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)]';
    $sClose = 'w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    // Clickable KPI card: same hover as the dashboard's navCard.
    $sStat = $cardBase . ' admin-staff-stat-card text-left p-5 cursor-pointer transition-all hover:border-green-300 hover:shadow-[0_8px_24px_rgba(22,163,74,0.10)] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $sStatLabel = 'flex items-center gap-2.5 text-[0.82rem] font-medium text-mute';
    $sSmallBtn = 'h-8 px-3 rounded-lg border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $dashUsersUrl = route('dashboard', ['role' => 'admin', 'section' => 'user-management']);
@endphp

<style>
    /* The schedule modal sits outside #adminStaffRoot, so the selected-day style
       has to be scoped to the modal or it never applies. Soft green = "selected". */
    #adminDoctorScheduleModal .sm-day-btn.is-on { background-color: #f0fdf4; color: #15803d; border-color: #86efac; }
    #adminDoctorScheduleModal .sm-days { scrollbar-width: none; }
    #adminDoctorScheduleModal .sm-days::-webkit-scrollbar { display: none; }
</style>

<div id="adminStaffRoot" class="space-y-5">

    {{-- Role overview: each card doubles as a filter.
         Color lives only on the role dot; numbers stay slate-900 like the dashboard KPIs. --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
        <button type="button" data-staff-role="" class="{{ $sStat }}" title="Show all staff">
            <div class="{{ $sStatLabel }}"><span class="w-2 h-2 rounded-full bg-slate-400"></span>All staff</div>
            <div id="admin_staff_stat_total" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Show all</div>
        </button>
        <button type="button" data-staff-role="doctor" class="{{ $sStat }}" title="Show doctors only">
            <div class="{{ $sStatLabel }}"><span class="w-2 h-2 rounded-full bg-green-500"></span>Doctors</div>
            <div id="admin_staff_stat_doctor" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Have schedules</div>
        </button>
        <button type="button" data-staff-role="receptionist" class="{{ $sStat }}" title="Show receptionists only">
            <div class="{{ $sStatLabel }}"><span class="w-2 h-2 rounded-full bg-sky-500"></span>Receptionists</div>
            <div id="admin_staff_stat_receptionist" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Front desk</div>
        </button>
        <button type="button" data-staff-role="triage_staff" class="{{ $sStat }}" title="Show triage staff only">
            <div class="{{ $sStatLabel }}"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Triage staff</div>
            <div id="admin_staff_stat_triage" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Patient intake</div>
        </button>
        <button type="button" data-staff-role="laboratory_personnel" class="{{ $sStat }}" title="Show lab personnel only">
            <div class="{{ $sStatLabel }}"><span class="w-2 h-2 rounded-full bg-violet-500"></span>Lab personnel</div>
            <div id="admin_staff_stat_lab" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Laboratory</div>
        </button>
    </div>

    <div class="{{ $cardBase }} overflow-hidden">

        {{-- Toolbar --}}
        <div class="p-4 sm:p-5 border-b border-line space-y-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input id="admin_doctor_search" type="text" autocomplete="off" aria-label="Search staff" class="{{ $sToolbarInput }} w-full pl-9 pr-9" placeholder="Search by name, email or employee number">
                    <button type="button" id="adminStaffSearchClear" aria-label="Clear search" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-md items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <x-lucide-x class="w-[14px] h-[14px]" />
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <select id="admin_doctor_sort" aria-label="Sort staff" class="{{ $sToolbarInput }}">
                        <option value="created_desc">Newest first</option>
                        <option value="created_asc">Oldest first</option>
                        <option value="name_asc">Name A–Z</option>
                        <option value="name_desc">Name Z–A</option>
                    </select>
                    <button type="button" id="adminStaffRefreshBtn" title="Refresh list" aria-label="Refresh list" class="{{ $sIconBtn }}">
                        <x-lucide-refresh-cw class="w-[16px] h-[16px]" />
                    </button>
                    {{-- The only green button on the page --}}
                    <button type="button" data-nav-url="{{ $dashUsersUrl }}" title="New staff accounts are created from User Management" class="{{ $sBtnPrimary }} whitespace-nowrap">
                        <x-lucide-user-plus class="w-[16px] h-[16px]" />
                        Invite staff
                    </button>
                </div>
            </div>
            <div id="adminStaffActiveFilters" class="hidden flex-wrap items-center gap-2 text-[0.75rem]"></div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto scrollbar-hidden min-h-[420px]">
            <table class="min-w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-4 sm:px-5 font-semibold">Staff</th>
                        <th class="py-2.5 px-4 font-semibold">Role</th>
                        <th class="py-2.5 px-4 font-semibold hidden md:table-cell">Designation</th>
                        <th class="py-2.5 px-4 font-semibold hidden lg:table-cell">Employee # / PRC #</th>
                        <th class="py-2.5 px-4 font-semibold hidden xl:table-cell">Service</th>
                        <th class="py-2.5 px-4 sm:px-5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="admin_doctor_table_body">
                    @for ($i = 0; $i < 5; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3.5 px-4 sm:px-5"><div class="flex items-center gap-3"><span class="skeleton w-10 h-10 rounded-full"></span><div class="space-y-1.5"><span class="skeleton h-3 w-32"></span><span class="skeleton h-3 w-40"></span></div></div></td>
                        <td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td>
                        <td class="py-3.5 px-4 hidden md:table-cell"><span class="skeleton h-3 w-24"></span></td>
                        <td class="py-3.5 px-4 hidden lg:table-cell"><span class="skeleton h-3 w-28"></span></td>
                        <td class="py-3.5 px-4 hidden xl:table-cell"><span class="skeleton h-5 w-20"></span></td>
                        <td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-28 ml-auto"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <span id="adminStaffResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="adminStaffPagination" class="flex items-center gap-1.5"></div>
        </div>
    </div>
</div>

{{-- ══════════ Schedule modal ══════════ --}}
<div id="adminDoctorScheduleModal" class="{{ $sOverlay }} z-50">
    <div role="dialog" aria-modal="true" aria-labelledby="adminDoctorScheduleTitle" class="{{ $sModal }} max-w-5xl max-h-[90vh] overflow-hidden flex flex-col">
        <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-3 min-w-0">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-brand-soft text-brand flex items-center justify-center"><x-lucide-calendar-clock class="w-[18px] h-[18px]" /></span>
                <div class="min-w-0">
                    <div class="text-sm font-semibold text-slate-900 truncate" id="adminDoctorScheduleTitle">Manage schedule</div>
                    <div class="text-[0.75rem] text-slate-500">Add time slots and manage existing ones.</div>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="adminScheduleRefreshBtn" title="Refresh schedules" aria-label="Refresh schedules" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 hover:border-brand-bright hover:text-brand transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright"><x-lucide-refresh-cw class="w-[15px] h-[15px]" /></button>
                <button type="button" id="adminDoctorScheduleClose" aria-label="Close" class="{{ $sClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
        </div>

        <div class="p-5 overflow-y-auto flex-1 space-y-5">
            <div id="adminDoctorScheduleMsg" class="hidden rounded-lg border px-3 py-2 text-[0.75rem]" role="status"></div>

            <div>
                <button type="button" id="adminDoctorScheduleAddToggle" class="{{ $sBtnPrimary }}" aria-expanded="false">
                    <x-lucide-plus class="w-[16px] h-[16px]" /><span>Add schedule</span>
                </button>
            </div>

            <div id="adminDoctorScheduleFormWrap" class="hidden rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                <div id="adminScheduleEditBanner" class="hidden mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[0.75rem] text-amber-800">Editing an existing slot. Save to apply, or cancel to add a new schedule instead.</div>
                <form id="adminDoctorScheduleForm" class="grid gap-4 grid-cols-1 md:grid-cols-6">
                    <div class="md:col-span-3">
                        <span class="{{ $sLabel }}">Day</span>
                        <div id="admin_schedule_from_day_roller" class="sm-days flex gap-1.5 overflow-x-auto pb-0.5" role="group" aria-label="Day"></div>
                    </div>
                    <div class="md:col-span-3">
                        <span class="{{ $sLabel }}">Until day <span class="text-slate-500 font-normal">(optional, to add a range like Mon to Fri)</span></span>
                        <div id="admin_schedule_to_day_roller" class="sm-days flex gap-1.5 overflow-x-auto pb-0.5" role="group" aria-label="Until day"></div>
                    </div>
                    <div class="md:col-span-2">
                        <span class="{{ $sLabel }}">Start time</span>
                        <div class="flex gap-1.5 items-center">
                            <select id="admin_schedule_start_hour" aria-label="Start hour" class="{{ $sInput }} w-[4.25rem] px-2"></select>
                            <span class="text-slate-500">:</span>
                            <select id="admin_schedule_start_minute" aria-label="Start minute" class="{{ $sInput }} w-[4.25rem] px-2"></select>
                            <select id="admin_schedule_start_ampm" aria-label="Start AM or PM" class="{{ $sInput }} w-[4.25rem] px-2"><option>AM</option><option>PM</option></select>
                        </div>
                    </div>
                    <div class="md:col-span-2">
                        <span class="{{ $sLabel }}">End time</span>
                        <div class="flex gap-1.5 items-center">
                            <select id="admin_schedule_end_hour" aria-label="End hour" class="{{ $sInput }} w-[4.25rem] px-2"></select>
                            <span class="text-slate-500">:</span>
                            <select id="admin_schedule_end_minute" aria-label="End minute" class="{{ $sInput }} w-[4.25rem] px-2"></select>
                            <select id="admin_schedule_end_ampm" aria-label="End AM or PM" class="{{ $sInput }} w-[4.25rem] px-2"><option>AM</option><option>PM</option></select>
                        </div>
                    </div>
                    <div class="md:col-span-1">
                        <label for="admin_schedule_max" class="{{ $sLabel }}">Max patients</label>
                        <input id="admin_schedule_max" type="number" min="1" class="{{ $sInput }} w-full" placeholder="Optional">
                    </div>
                    <div class="md:col-span-1">
                        <label for="admin_schedule_room" class="{{ $sLabel }}">Room</label>
                        <input id="admin_schedule_room" type="text" maxlength="255" class="{{ $sInput }} w-full" placeholder="e.g. 101">
                    </div>
                    <div class="md:col-span-6 flex items-center justify-between gap-3 pt-1">
                        <p id="adminScheduleHint" class="text-[0.75rem] text-slate-500">The time range is split into 30-minute appointment slots.</p>
                        <div class="flex items-center gap-2">
                            <button type="button" id="adminDoctorScheduleCancel" class="{{ $sBtnGhost }}">Cancel</button>
                            <button type="submit" id="adminDoctorScheduleSubmit" class="{{ $sBtnPrimary }}">
                                <span id="adminDoctorScheduleSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                                <span id="adminDoctorScheduleSubmitLabel">Generate slots</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <div>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-3">
                    <h4 class="text-[0.85rem] font-semibold text-slate-900">Existing schedules</h4>
                    <div class="inline-flex rounded-xl border border-slate-200 bg-white p-0.5" role="group" aria-label="View">
                        <button type="button" id="adminScheduleViewList" class="h-8 px-3 rounded-lg text-[0.75rem] font-semibold bg-green-50 text-green-700">By day</button>
                        <button type="button" id="adminScheduleViewTable" class="h-8 px-3 rounded-lg text-[0.75rem] font-semibold text-slate-600 hover:bg-slate-50">Timetable</button>
                    </div>
                </div>

                <div id="adminScheduleBulkBar" class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" id="adminScheduleSelectAll" class="{{ $sSmallBtn }} border-slate-200 bg-white text-slate-700 hover:bg-slate-50">Select all</button>
                        <button type="button" id="adminScheduleClearAll" class="{{ $sSmallBtn }} border-slate-200 bg-white text-slate-700 hover:bg-slate-50">Clear</button>
                        <button type="button" id="adminScheduleDeleteSelected" class="{{ $sSmallBtn }} border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100">Delete selected</button>
                    </div>
                    <select id="adminScheduleDayFilter" aria-label="Filter by day" class="h-8 rounded-lg border border-slate-200 bg-white px-3 text-[0.75rem] text-slate-700 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none sm:w-44">
                        <option value="">All days</option>
                        <option value="mon">Monday</option><option value="tue">Tuesday</option><option value="wed">Wednesday</option>
                        <option value="thu">Thursday</option><option value="fri">Friday</option><option value="sat">Saturday</option><option value="sun">Sunday</option>
                    </select>
                </div>

                <div id="adminDoctorScheduleList" class="space-y-3 max-h-[320px] overflow-y-auto"></div>
                <div id="adminDoctorTimeTableView" class="hidden"></div>
            </div>
        </div>
    </div>
</div>

{{-- ══════════ Confirm dialog ══════════ --}}
<div id="adminConfirmOverlay" class="{{ $sOverlay }} z-[60]">
    <div role="dialog" aria-modal="true" aria-labelledby="adminConfirmTitle" class="{{ $sModal }} max-w-sm p-5">
        <div class="flex items-start gap-3">
            <div id="adminConfirmIcon" class="w-9 h-9 shrink-0 rounded-xl bg-amber-50 ring-1 ring-amber-100 flex items-center justify-center text-amber-700"><x-lucide-info class="w-[18px] h-[18px]" /></div>
            <div class="flex-1">
                <div id="adminConfirmTitle" class="text-sm font-semibold text-slate-900">Confirm</div>
                <div id="adminConfirmMessage" class="text-[0.8rem] text-slate-600 mt-0.5">Are you sure?</div>
            </div>
        </div>
        <div class="mt-5 flex items-center justify-end gap-2">
            <button type="button" id="adminConfirmCancel" class="{{ $sBtnGhost }}">Cancel</button>
            <button type="button" id="adminConfirmOk" class="{{ $sBtnPrimary }}">
                <span id="adminConfirmOkSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                <span id="adminConfirmOkLabel">Confirm</span>
            </button>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function $(id) { return document.getElementById(id) }

        var ROLE_LABELS = { doctor: 'Doctor', receptionist: 'Receptionist', triage_staff: 'Triage Staff', laboratory_personnel: 'Lab Personnel' }
        var ROLE_TITLES = { doctor: 'Doctors', receptionist: 'Receptionists', triage_staff: 'Triage staff', laboratory_personnel: 'Lab personnel' }
        var DAYS = [['mon', 'Mon'], ['tue', 'Tue'], ['wed', 'Wed'], ['thu', 'Thu'], ['fri', 'Fri'], ['sat', 'Sat'], ['sun', 'Sun']]
        var DAY_NAMES = { mon: 'Monday', tue: 'Tuesday', wed: 'Wednesday', thu: 'Thursday', fri: 'Friday', sat: 'Saturday', sun: 'Sunday' }
        var STAT_ON = ['ring-2', 'ring-green-500/40', 'border-green-300']
        var SLOT_MINUTES = 30

        var state = { page: 1, role: '', q: '', sort: 'created_desc', rows: null, meta: { current_page: 1, last_page: 1, total: 0 }, error: false, reqId: 0 }
        var searchTimer = null

        var rootEl = $('adminStaffRoot')
        var tableBody = $('admin_doctor_table_body')
        var searchInput = $('admin_doctor_search')
        var searchClear = $('adminStaffSearchClear')
        var sortSelect = $('admin_doctor_sort')
        var refreshBtn = $('adminStaffRefreshBtn')

        var scheduleModal = $('adminDoctorScheduleModal')
        var scheduleTitle = $('adminDoctorScheduleTitle')
        var scheduleClose = $('adminDoctorScheduleClose')
        var scheduleMsg = $('adminDoctorScheduleMsg')
        var scheduleForm = $('adminDoctorScheduleForm')
        var scheduleFormWrap = $('adminDoctorScheduleFormWrap')
        var scheduleAddToggle = $('adminDoctorScheduleAddToggle')
        var scheduleCancel = $('adminDoctorScheduleCancel')
        var scheduleMax = $('admin_schedule_max')
        var scheduleRoom = $('admin_schedule_room')
        var scheduleSubmit = $('adminDoctorScheduleSubmit')
        var scheduleSpinner = $('adminDoctorScheduleSpinner')
        var scheduleSubmitLabel = $('adminDoctorScheduleSubmitLabel')
        var editBanner = $('adminScheduleEditBanner')
        var scheduleList = $('adminDoctorScheduleList')
        var timeTable = $('adminDoctorTimeTableView')
        var bulkBar = $('adminScheduleBulkBar')
        var dayFilter = $('adminScheduleDayFilter')
        var viewListBtn = $('adminScheduleViewList')
        var viewTableBtn = $('adminScheduleViewTable')

        var confirmOverlay = $('adminConfirmOverlay')
        var confirmTitle = $('adminConfirmTitle')
        var confirmMessage = $('adminConfirmMessage')
        var confirmIcon = $('adminConfirmIcon')
        var confirmOk = $('adminConfirmOk')
        var confirmOkLabel = $('adminConfirmOkLabel')
        var confirmOkSpinner = $('adminConfirmOkSpinner')
        var confirmCancel = $('adminConfirmCancel')
        var confirmResolver = null
        var confirmTimer = null
        var confirmLabel = 'Confirm'
        var okPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed'
        var okDanger = okPrimary.replace(/bg-green-600/, 'bg-rose-600').replace(/hover:bg-green-700/, 'hover:bg-rose-700').replace(/ring-green-500\/40/, 'ring-rose-500/40')

        var sched = { doctorId: null, editingId: null, from: '', to: '', slots: [], view: 'list' }

        var apiBasePath = "{{ request()->getBasePath() }}"
        function apiUrl(path) { return String(apiBasePath || '') + String(path || '') }

        // ───────────── Helpers ─────────────
        function esc(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#039;')
        }
        function cap(s) { var v = String(s == null ? '' : s); return v.charAt(0).toUpperCase() + v.slice(1) }
        function roleLabel(r) { return ROLE_LABELS[r] || (r ? cap(String(r).replace(/_/g, ' ')) : '-') }
        function toastError(m) { if (m && typeof showToast === 'function') showToast(m, 'error') }
        function toastOk(m) { if (m && typeof showToast === 'function') showToast(m, 'success') }
        function openOverlay(el) { if (el) { el.classList.remove('hidden'); el.classList.add('flex') } }
        function closeOverlay(el) { if (el) { el.classList.add('hidden'); el.classList.remove('flex') } }
        function isOpen(el) { return !!el && !el.classList.contains('hidden') }
        function profileLink(user, role, label) {
            if (user && typeof window.userProfileLink === 'function') return window.userProfileLink(user, role, label) || esc(label)
            return esc(label)
        }
        function readResponse(response) {
            return response.text().then(function (text) {
                var data = null
                try { data = text ? JSON.parse(text) : null } catch (e) { data = null }
                return { ok: response.ok, status: response.status, data: data, raw: text }
            })
        }
        function fullNameOf(s) {
            var n = ((s.firstname || '') + ' ' + (s.lastname || '')).trim()
            return n || s.email || ('Staff #' + s.user_id)
        }
        function initialsOf(label) {
            var w = String(label || '').split(/[\s@._-]+/).filter(Boolean)
            return (w.slice(0, 2).map(function (x) { return x.charAt(0) }).join('') || '?').toUpperCase()
        }
        function errorFromResult(result, fallback) {
            var d = result && result.data
            if (d && d.errors) {
                var all = []
                Object.keys(d.errors).forEach(function (k) {
                    var v = d.errors[k]
                    if (Array.isArray(v)) v.forEach(function (x) { all.push(String(x)) })
                    else if (v != null) all.push(String(v))
                })
                if (all.length) return all.join(' ')
            }
            if (d && d.message) return String(d.message)
            if (result && result.status === 401) return 'Your session expired. Please sign in again.'
            if (result && result.status === 403) return 'You do not have permission to do this.'
            return fallback
        }

        // ───────────── Confirm dialog ─────────────
        function stopCountdown() {
            if (confirmTimer) { clearInterval(confirmTimer); confirmTimer = null }
            if (confirmOk) { confirmOk.disabled = false }
            if (confirmOkSpinner) confirmOkSpinner.classList.add('hidden')
            if (confirmOkLabel) confirmOkLabel.textContent = confirmLabel
        }
        function confirmAction(message, options) {
            options = options || {}
            return new Promise(function (resolve) {
                stopCountdown()
                confirmLabel = options.confirmText || 'Confirm'
                confirmTitle.textContent = options.title || 'Confirm'
                confirmMessage.textContent = message || 'Are you sure?'
                confirmOk.className = options.danger ? okDanger : okPrimary
                confirmIcon.className = 'w-9 h-9 shrink-0 rounded-xl ring-1 flex items-center justify-center ' + (options.danger ? 'bg-rose-50 ring-rose-100 text-rose-700' : 'bg-amber-50 ring-amber-100 text-amber-700')
                confirmOkLabel.textContent = confirmLabel
                confirmResolver = resolve
                openOverlay(confirmOverlay)

                var secs = parseInt(options.countdownSeconds, 10)
                if (!secs || secs < 1) return
                confirmOk.disabled = true
                confirmOkSpinner.classList.remove('hidden')
                confirmOkLabel.textContent = confirmLabel + ' (' + secs + ')'
                confirmTimer = setInterval(function () {
                    secs--
                    if (secs <= 0) { stopCountdown(); return }
                    confirmOkLabel.textContent = confirmLabel + ' (' + secs + ')'
                }, 1000)
            })
        }
        function closeConfirm(result) {
            closeOverlay(confirmOverlay)
            stopCountdown()
            var r = confirmResolver
            confirmResolver = null
            if (typeof r === 'function') r(!!result)
        }
        if (confirmOk) confirmOk.addEventListener('click', function () { closeConfirm(true) })
        if (confirmCancel) confirmCancel.addEventListener('click', function () { closeConfirm(false) })
        if (confirmOverlay) confirmOverlay.addEventListener('click', function (e) { if (e.target === confirmOverlay) closeConfirm(false) })

        // ───────────── Staff list ─────────────
        function skeletonRows() {
            var row = '<tr class="border-b border-line"><td class="py-3.5 px-4 sm:px-5"><div class="flex items-center gap-3"><span class="skeleton w-10 h-10 rounded-full"></span><div class="space-y-1.5"><span class="skeleton h-3 w-32"></span><span class="skeleton h-3 w-40"></span></div></div></td><td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td><td class="py-3.5 px-4 hidden md:table-cell"><span class="skeleton h-3 w-24"></span></td><td class="py-3.5 px-4 hidden lg:table-cell"><span class="skeleton h-3 w-28"></span></td><td class="py-3.5 px-4 hidden xl:table-cell"><span class="skeleton h-5 w-20"></span></td><td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-28 ml-auto"></span></td></tr>'
            return row + row + row + row + row
        }
        function messageRow(title, body, btn) {
            return '<tr><td colspan="6" class="py-16 text-center"><div class="flex flex-col items-center justify-center gap-2.5 px-4">' +
                '<div class="w-12 h-12 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>' +
                '<div class="text-sm font-semibold text-slate-700">' + title + '</div><div class="text-[0.78rem] text-slate-500 max-w-xs">' + body + '</div>' + (btn || '') + '</div></td></tr>'
        }
        function hasFilters() { return !!(state.q.trim() || state.role) }

        function loadStaff(page) {
            state.page = page || 1
            state.error = false
            var myReq = ++state.reqId
            if (tableBody) tableBody.innerHTML = skeletonRows()
            var count = $('adminStaffResultCount'); if (count) count.textContent = 'Loading staff…'
            var pag = $('adminStaffPagination'); if (pag) pag.innerHTML = ''
            var spin = refreshBtn && refreshBtn.querySelector('svg'); if (spin) spin.classList.add('animate-spin')

            // Role, search and sort go to the server so every page reflects them,
            // not just the ten rows in view.
            var q = '?per_page=10&page=' + state.page + '&sort=' + encodeURIComponent(state.sort)
            if (state.role) q += '&role=' + encodeURIComponent(state.role)
            if (state.q.trim()) q += '&search=' + encodeURIComponent(state.q.trim())

            apiFetch(apiUrl('/api/staff' + q), { method: 'GET' })
                .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d } }).catch(function () { return { ok: r.ok, data: null } }) })
                .then(function (result) {
                    if (myReq !== state.reqId) return
                    if (!result.ok || !result.data) { state.error = true; render(); return }
                    var d = result.data
                    state.rows = Array.isArray(d.data) ? d.data : (Array.isArray(d) ? d : [])
                    state.meta = { current_page: d.current_page || 1, last_page: d.last_page || 1, total: d.total || state.rows.length, from: d.from, to: d.to, per_page: d.per_page || 10 }
                    render()
                })
                .catch(function () { if (myReq === state.reqId) { state.error = true; render() } })
                .finally(function () { if (myReq === state.reqId && spin) spin.classList.remove('animate-spin') })
        }

        // Role totals cover the whole roster, so they are fetched separately - and only
        // on load and refresh, not on every page change.
        function loadRoleCounts() {
            var roles = ['doctor', 'receptionist', 'triage_staff', 'laboratory_personnel']
            Promise.all(roles.map(function (role) {
                return apiFetch(apiUrl('/api/staff?per_page=1&page=1&role=' + encodeURIComponent(role)), { method: 'GET' })
                    .then(function (r) { return r.json().catch(function () { return null }) })
                    .then(function (d) { return (d && typeof d.total === 'number') ? d.total : 0 })
                    .catch(function () { return 0 })
            })).then(function (c) {
                function set(id, v) { var el = $(id); if (el) el.textContent = String(v) }
                set('admin_staff_stat_doctor', c[0]); set('admin_staff_stat_receptionist', c[1])
                set('admin_staff_stat_triage', c[2]); set('admin_staff_stat_lab', c[3])
                set('admin_staff_stat_total', c[0] + c[1] + c[2] + c[3])
            })
        }

        function rowHtml(s) {
            var name = fullNameOf(s)
            var designation = (s.designation || '').trim()
            var emp = (s.employee_number || '').trim()
            var prc = (s.prc_license || '').trim()
            var inService = s.active_in_service === true || s.active_in_service === 1
            var avatar = s.prof_path
                ? '<img src="' + esc(s.prof_path) + '" alt="" class="w-10 h-10 shrink-0 rounded-full object-cover ring-1 ring-slate-200">'
                : '<span class="w-10 h-10 shrink-0 rounded-full bg-brand-soft text-brand ring-1 ring-green-100 text-[0.75rem] font-semibold flex items-center justify-center">' + esc(initialsOf(name)) + '</span>'
            var service = inService
                ? '<span class="inline-flex items-center gap-1.5 rounded-full border border-green-100 bg-green-50 px-2.5 py-0.5 text-[0.72rem] font-semibold text-green-700"><span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>In service</span>'
                : '<span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 text-[0.72rem] font-semibold text-slate-600"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Not in service</span>'
            var id = esc(s.user_id)
            return '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                '<td class="py-3 px-4 sm:px-5"><div class="flex items-center gap-3 min-w-0">' + avatar +
                    '<div class="min-w-0"><div class="text-[0.82rem] font-semibold text-ink truncate max-w-[220px]">' + profileLink(s, s.role, name) + '</div>' +
                    '<div class="text-[0.72rem] text-slate-500 truncate max-w-[220px]">' + (s.email ? esc(s.email) : '&nbsp;') + '</div></div></div></td>' +
                '<td class="py-3 px-4"><span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[0.72rem] font-medium text-slate-700 whitespace-nowrap">' + esc(roleLabel(s.role)) + '</span></td>' +
                '<td class="py-3 px-4 text-[0.78rem] text-slate-600 hidden md:table-cell">' + (designation ? esc(designation) : (s.role === 'receptionist' ? 'N/A' : '<span class="text-slate-400">-</span>')) + '</td>' +
                '<td class="py-3 px-4 text-[0.78rem] text-slate-600 hidden lg:table-cell"><div>' + (emp ? esc(emp) : '<span class="text-slate-400">-</span>') + '</div><div class="text-[0.72rem] text-slate-500">' + (prc ? 'PRC ' + esc(prc) : '') + '</div></td>' +
                '<td class="py-3 px-4 hidden xl:table-cell">' + service + '</td>' +
                '<td class="py-3 px-4 sm:px-5"><div class="flex items-center justify-end gap-1.5">' +
                    (s.role === 'doctor' ? '<button type="button" data-staff-schedule="' + id + '" class="' + 'h-8 px-3 rounded-lg border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700' + '">Schedule</button>' : '') +
                    '<button type="button" data-staff-profile="' + id + '" class="h-8 px-3 rounded-lg border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700">View &amp; edit</button>' +
                '</div></td></tr>'
        }

        function render() {
            renderStatCards(); renderFilterTags()
            if (searchClear) { searchClear.classList.toggle('hidden', !state.q); searchClear.classList.toggle('inline-flex', !!state.q) }
            if (!tableBody) return
            var count = $('adminStaffResultCount'), pag = $('adminStaffPagination')

            if (state.error) {
                tableBody.innerHTML = messageRow('Could not load staff', 'Check your connection and try again.',
                    '<button type="button" data-staff-retry class="mt-2 inline-flex items-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors">Try again</button>')
                if (count) count.textContent = ''; if (pag) pag.innerHTML = ''
                return
            }
            var rows = (state.rows || []).slice()
            if (!rows.length) {
                tableBody.innerHTML = hasFilters()
                    ? messageRow('No staff match your filters', 'Try a different search, or clear the filters to see everyone.',
                        '<button type="button" data-clear-filter="all" class="mt-2 inline-flex items-center justify-center h-9 px-4 rounded-lg border border-slate-200 bg-white text-slate-700 text-[0.78rem] font-semibold hover:bg-slate-50 transition-colors">Clear filters</button>')
                    : messageRow('No staff yet', 'Invite a doctor, receptionist, triage or lab account from User Management.',
                        '<button type="button" data-nav-url="{{ $dashUsersUrl }}" class="mt-2 inline-flex items-center justify-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors">Invite staff</button>')
                if (count) count.textContent = 'No staff'; if (pag) pag.innerHTML = ''
                return
            }

            // Safety net in case the server ignores the sort parameter: order this page.
            rows.sort(function (a, b) {
                if (state.sort === 'name_asc' || state.sort === 'name_desc') {
                    var na = fullNameOf(a).toLowerCase(), nb = fullNameOf(b).toLowerCase()
                    if (na === nb) return 0
                    return (na < nb ? -1 : 1) * (state.sort === 'name_asc' ? 1 : -1)
                }
                var da = a.created_at || '', db = b.created_at || ''
                if (da === db) return 0
                return (da < db ? -1 : 1) * (state.sort === 'created_asc' ? 1 : -1)
            })
            tableBody.innerHTML = rows.map(rowHtml).join('')
            renderFooter()
        }

        function renderFooter() {
            var count = $('adminStaffResultCount'), pag = $('adminStaffPagination')
            var m = state.meta, total = m.total || 0, last = m.last_page || 1, cur = m.current_page || 1
            var per = m.per_page || 10
            var from = m.from || ((cur - 1) * per + 1), to = m.to || Math.min(cur * per, total)
            if (count) count.textContent = 'Showing ' + from + '–' + to + ' of ' + total
            if (!pag) return
            if (last <= 1) { pag.innerHTML = ''; return }
            var base = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var on = base + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var off = base + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var act = base + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'
            var first = Math.max(1, cur - 2), lastShown = Math.min(last, first + 4)
            first = Math.max(1, lastShown - 4)
            var html = '<button type="button" class="' + (cur === 1 ? off : on) + '" data-page="prev"' + (cur === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) { html += '<button type="button" class="' + on + '" data-page="1">1</button>'; if (first > 2) html += '<span class="px-1 text-slate-400">…</span>' }
            for (var i = first; i <= lastShown; i++) html += '<button type="button" class="' + (i === cur ? act : on) + '" data-page="' + i + '"' + (i === cur ? ' aria-current="page"' : '') + '>' + i + '</button>'
            if (lastShown < last) { if (lastShown < last - 1) html += '<span class="px-1 text-slate-400">…</span>'; html += '<button type="button" class="' + on + '" data-page="' + last + '">' + last + '</button>' }
            html += '<button type="button" class="' + (cur === last ? off : on) + '" data-page="next"' + (cur === last ? ' disabled' : '') + '>Next ›</button>'
            pag.innerHTML = html
        }

        function renderStatCards() {
            Array.prototype.forEach.call(document.querySelectorAll('.admin-staff-stat-card'), function (c) {
                var on = (c.getAttribute('data-staff-role') || '') === state.role && state.role !== ''
                STAT_ON.forEach(function (k) { c.classList.toggle(k, on) })
                c.setAttribute('aria-pressed', on ? 'true' : 'false')
            })
        }
        function renderFilterTags() {
            var box = $('adminStaffActiveFilters'); if (!box) return
            var cls = 'inline-flex items-center gap-1 rounded-full bg-green-50 border border-green-100 pl-2.5 pr-1 py-0.5 text-green-800 font-medium'
            function tag(label, key) { return '<span class="' + cls + '">' + esc(label) + '<button type="button" data-clear-filter="' + key + '" aria-label="Remove filter" class="w-4 h-4 rounded-full inline-flex items-center justify-center text-green-700 hover:bg-green-100">×</button></span>' }
            var tags = []
            if (state.q.trim()) tags.push(tag('Search: “' + state.q.trim() + '”', 'q'))
            if (state.role) tags.push(tag('Role: ' + (ROLE_TITLES[state.role] || cap(state.role)), 'role'))
            if (!tags.length) { box.classList.add('hidden'); box.classList.remove('flex'); box.innerHTML = ''; return }
            box.innerHTML = '<span class="text-slate-500">Filtered by</span>' + tags.join('') + '<button type="button" data-clear-filter="all" class="ml-1 font-semibold text-slate-500 hover:text-green-700 underline-offset-2 hover:underline">Clear all</button>'
            box.classList.remove('hidden'); box.classList.add('flex')
        }
        function clearFilter(key) {
            if (key === 'all' || key === 'q') { state.q = ''; if (searchInput) searchInput.value = '' }
            if (key === 'all' || key === 'role') state.role = ''
            loadStaff(1)
        }

        function openProfile(id) {
            var row = (state.rows || []).filter(function (s) { return String(s.user_id) === String(id) })[0]
            if (!row) return
            // The full profile page has its own Edit toggle and back button.
            if (typeof window.openUserProfilePage === 'function') window.openUserProfilePage(row.role || 'doctor', row)
            else toastError('The profile page is not available right now.')
        }

        // ───────────── Schedule: messages + form state ─────────────
        function schedMessage(kind, text) {
            if (!scheduleMsg) return
            var tones = { error: 'border-red-200 bg-red-50 text-red-700', success: 'border-green-200 bg-green-50 text-green-700' }
            scheduleMsg.className = 'rounded-lg border px-3 py-2 text-[0.75rem] ' + (tones[kind] || tones.error)
            scheduleMsg.textContent = text || ''
            scheduleMsg.classList.toggle('hidden', !text)
            if (kind === 'success' && text) toastOk(text)
        }

        function renderDayRollers() {
            function build(id, current, allowNone) {
                var el = $(id); if (!el) return
                var html = ''
                if (allowNone) html += '<button type="button" data-day="" aria-pressed="' + (current === '') + '" class="sm-day-btn shrink-0 h-9 px-3 rounded-lg border border-slate-200 bg-white text-[0.78rem] font-medium text-slate-700 hover:bg-slate-50 transition-colors ' + (current === '' ? 'is-on' : '') + '">None</button>'
                DAYS.forEach(function (d) {
                    html += '<button type="button" data-day="' + d[0] + '" aria-pressed="' + (current === d[0]) + '" class="sm-day-btn shrink-0 h-9 px-3 rounded-lg border border-slate-200 bg-white text-[0.78rem] font-medium text-slate-700 hover:bg-slate-50 transition-colors ' + (current === d[0] ? 'is-on' : '') + '">' + d[1] + '</button>'
                })
                el.innerHTML = html
            }
            build('admin_schedule_from_day_roller', sched.from, false)
            build('admin_schedule_to_day_roller', sched.to, true)
        }
        ;['from', 'to'].forEach(function (which) {
            var el = $('admin_schedule_' + which + '_day_roller')
            if (el) el.addEventListener('click', function (e) {
                var b = e.target.closest ? e.target.closest('button[data-day]') : null
                if (!b) return
                sched[which] = b.getAttribute('data-day') || ''
                renderDayRollers()
            })
        })

        function pad2(n) { return String(n).padStart(2, '0') }
        function to24Hour(h12, min, ap) {
            var h = parseInt(h12, 10)
            if (isNaN(h) || h < 1 || h > 12) return ''
            var base = h % 12
            if (String(ap).toUpperCase() === 'PM') base += 12
            return pad2(base) + ':' + min
        }
        function readTime(prefix) {
            return to24Hour($('admin_schedule_' + prefix + '_hour').value, $('admin_schedule_' + prefix + '_minute').value, $('admin_schedule_' + prefix + '_ampm').value)
        }
        function setTime(prefix, hhmm) {
            var m = String(hhmm || '').match(/^(\d{1,2}):(\d{2})/)
            var h24 = m ? parseInt(m[1], 10) : 8, min = m ? m[2] : '00'
            var hEl = $('admin_schedule_' + prefix + '_hour'), mEl = $('admin_schedule_' + prefix + '_minute'), aEl = $('admin_schedule_' + prefix + '_ampm')
            var h12 = h24 % 12 || 12
            hEl.value = String(h12)
            // A slot saved with an unusual minute (e.g. :15) must still show correctly.
            if (!Array.prototype.some.call(mEl.options, function (o) { return o.value === min })) {
                var o = document.createElement('option'); o.value = min; o.textContent = min; mEl.appendChild(o)
            }
            mEl.value = min
            aEl.value = h24 >= 12 ? 'PM' : 'AM'
        }
        function minutesFromHHMM(t) {
            var m = String(t || '').match(/^(\d{2}):(\d{2})/)
            return m ? parseInt(m[1], 10) * 60 + parseInt(m[2], 10) : NaN
        }
        function timeLabel(hhmm) {
            var m = String(hhmm || '').match(/^(\d{2}):(\d{2})/)
            if (!m) return ''
            var h = parseInt(m[1], 10)
            return (h % 12 || 12) + ':' + m[2] + ' ' + (h >= 12 ? 'PM' : 'AM')
        }
        function timeCompact(hhmm) {
            var l = timeLabel(hhmm); if (!l) return ''
            return l.replace(':00', '').replace(' ', '')
        }
        ;['start', 'end'].forEach(function (p) {
            var h = $('admin_schedule_' + p + '_hour'), m = $('admin_schedule_' + p + '_minute')
            for (var i = 1; i <= 12; i++) { var o = document.createElement('option'); o.value = i; o.textContent = i; h.appendChild(o) }
            ;['00', '30'].forEach(function (v) { var o = document.createElement('option'); o.value = v; o.textContent = v; m.appendChild(o) })
        })

        function resetScheduleForm() {
            sched.editingId = null; sched.from = ''; sched.to = ''
            setTime('start', '08:00'); setTime('end', '17:00')
            if (scheduleMax) scheduleMax.value = ''
            if (scheduleRoom) scheduleRoom.value = ''
            if (editBanner) editBanner.classList.add('hidden')
            if (scheduleSubmitLabel) scheduleSubmitLabel.textContent = 'Generate slots'
            renderDayRollers()
        }
        function setFormOpen(open) {
            if (scheduleFormWrap) scheduleFormWrap.classList.toggle('hidden', !open)
            if (scheduleAddToggle) {
                scheduleAddToggle.setAttribute('aria-expanded', open ? 'true' : 'false')
                if (open) scheduleAddToggle.classList.add('hidden'); else scheduleAddToggle.classList.remove('hidden')
            }
        }
        function setScheduleSubmitting(on) {
            if (scheduleSubmit) scheduleSubmit.disabled = !!on
            if (scheduleSpinner) scheduleSpinner.classList.toggle('hidden', !on)
            if (scheduleSubmitLabel) scheduleSubmitLabel.textContent = on ? 'Saving...' : (sched.editingId ? 'Save changes' : 'Generate slots')
        }

        // ───────────── Schedule: loading + rendering ─────────────
        function fetchAllDoctorSchedules(doctorId, onSuccess, onFailure) {
            var page = 1, all = []
            function fail(m) { if (onFailure) onFailure(m || 'Failed to load schedules.') }
            function next() {
                apiFetch(apiUrl('/api/doctor-schedules') + '?doctor_id=' + encodeURIComponent(doctorId) + '&per_page=200&page=' + page, { method: 'GET' })
                    .then(readResponse)
                    .then(function (r) {
                        if (!r.ok || !r.data) { fail(errorFromResult(r, 'Failed to load schedules.')); return }
                        all = all.concat(Array.isArray(r.data.data) ? r.data.data : [])
                        var last = parseInt(r.data.last_page || 1, 10) || 1
                        if (page < last) { page++; next(); return }
                        onSuccess(all)
                    })
                    .catch(function () { fail('Network error while loading schedules.') })
            }
            next()
        }

        function loadSchedules(doctorId, done) {
            if (!doctorId) return
            scheduleList.innerHTML = '<div class="text-[0.78rem] text-slate-500 py-6 text-center">Loading schedules…</div>'
            fetchAllDoctorSchedules(doctorId, function (all) {
                sched.slots = all
                renderScheduleViews()
                if (done) done()
            }, function (msg) {
                sched.slots = []
                scheduleList.innerHTML = '<div class="rounded-xl border border-red-200 bg-red-50 px-3 py-3 text-[0.78rem] text-red-700">' + esc(msg) + '</div>'
                timeTable.innerHTML = ''
            })
        }

        function renderScheduleViews() { renderGrouped(); renderTimeTable(sched.slots) }

        function renderGrouped() {
            var filter = dayFilter ? String(dayFilter.value || '') : ''
            var slots = sched.slots || []
            if (!slots.length) {
                scheduleList.innerHTML = '<div class="rounded-xl border border-dashed border-slate-200 py-10 text-center text-[0.8rem] text-slate-500">No schedules yet. Use “Add schedule” to create time slots.</div>'
                return
            }
            var grouped = {}
            DAYS.forEach(function (d) { grouped[d[0]] = [] })
            slots.forEach(function (s) {
                var k = String(s && s.day_of_week || '').toLowerCase().slice(0, 3)
                if (!grouped[k] || (filter && filter !== k)) return
                grouped[k].push(s)
            })
            var html = ''
            DAYS.forEach(function (d) {
                var rows = grouped[d[0]]
                if (!rows.length) return
                rows.sort(function (a, b) { return String(a.start_time).slice(0, 5) < String(b.start_time).slice(0, 5) ? -1 : 1 })
                html += '<div class="rounded-xl border border-slate-200/70 bg-white p-3" data-day-card="' + d[0] + '">' +
                    '<div class="flex items-center justify-between mb-2"><div class="text-[0.8rem] font-semibold text-slate-900">' + DAY_NAMES[d[0]] + '</div>' +
                    '<div class="flex items-center gap-3"><span class="text-[0.72rem] text-slate-500">' + rows.length + ' slot' + (rows.length === 1 ? '' : 's') + '</span>' +
                    (rows.length > 1 ? '<button type="button" data-toggle-day="' + d[0] + '" class="text-[0.72rem] font-semibold text-green-700 hover:underline">Show all</button>' : '') + '</div></div><div>'
                rows.forEach(function (s, idx) {
                    var id = esc(s.schedule_id)
                    var unavailable = s.is_available === false
                    var label = timeLabel(s.start_time) + ' – ' + timeLabel(s.end_time)
                    var meta = []
                    if (s.room_number != null && s.room_number !== '') meta.push('Room ' + esc(s.room_number))
                    if (s.max_patients != null) meta.push('Max ' + esc(s.max_patients))
                    html += '<div class="' + (idx > 0 ? 'hidden sm-extra ' : '') + 'flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line bg-slate-50/60 px-3 py-2 mb-1.5">' +
                        '<label class="flex items-center gap-2.5 min-w-0"><input type="checkbox" class="admin-schedule-check rounded border-slate-300 text-green-600 focus:ring-green-200" data-schedule-id="' + id + '" aria-label="Select ' + esc(label) + '">' +
                        '<span class="text-[0.8rem] font-semibold text-slate-800">' + esc(label) + '</span>' +
                        (meta.length ? '<span class="text-[0.72rem] text-slate-500">' + meta.join(' · ') + '</span>' : '') + '</label>' +
                        '<div class="flex items-center gap-1.5 shrink-0">' +
                        '<select class="admin-schedule-availability h-8 rounded-lg border px-2 text-[0.72rem] font-semibold outline-none cursor-pointer ' + (unavailable ? 'text-rose-700 bg-rose-50 border-rose-200' : 'text-green-700 bg-green-50 border-green-200') + '" data-schedule-id="' + id + '" aria-label="Availability"><option value="1"' + (unavailable ? '' : ' selected') + '>Available</option><option value="0"' + (unavailable ? ' selected' : '') + '>Unavailable</option></select>' +
                        '<button type="button" data-sched-edit="' + id + '" class="h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:bg-slate-50">Edit</button>' +
                        '<button type="button" data-sched-delete="' + id + '" class="h-8 px-3 rounded-lg border border-rose-200 bg-rose-50 text-[0.72rem] font-semibold text-rose-700 hover:bg-rose-100">Delete</button>' +
                        '</div></div>'
                })
                html += '</div></div>'
            })
            scheduleList.innerHTML = html || '<div class="py-8 text-center text-[0.78rem] text-slate-500">No schedules for the selected day.</div>'
        }

        function renderTimeTable(schedules) {
            if (!timeTable) return
            if (!schedules || !schedules.length) { timeTable.innerHTML = '<div class="rounded-xl border border-dashed border-slate-200 py-10 text-center text-[0.8rem] text-slate-500">No schedules to display.</div>'; return }
            function tm(t) { var m = String(t || '').match(/^(\d{1,2}):(\d{2})/); return m ? parseInt(m[1], 10) * 60 + parseInt(m[2], 10) : null }
            function hm(n) { var h = Math.floor(n / 60), m = n % 60; return pad2(h) + ':' + pad2(m) }
            var byDay = {}, earliest = null, latest = null, minInt = Infinity
            schedules.forEach(function (s) {
                var k = String(s.day_of_week || '').toLowerCase().slice(0, 3)
                ;(byDay[k] = byDay[k] || []).push(s)
                var a = tm(s.start_time), b = tm(s.end_time)
                if (a === null || b === null) return
                if (earliest === null || a < earliest) earliest = a
                if (latest === null || b > latest) latest = b
                if (b - a > 0 && b - a < minInt) minInt = b - a
            })
            if (earliest === null || minInt === Infinity) { timeTable.innerHTML = '<div class="py-8 text-center text-[0.78rem] text-slate-500">No schedules to display.</div>'; return }
            var html = '<div class="overflow-x-auto rounded-xl border border-slate-200"><table class="w-full text-[0.72rem] border-collapse"><thead><tr class="bg-slate-50 text-slate-500"><th class="p-2 font-semibold text-center border-b border-slate-200 min-w-[90px]">Time</th>'
            DAYS.forEach(function (d) { html += '<th class="p-2 font-semibold text-center border-b border-l border-slate-200 min-w-[100px]">' + DAY_NAMES[d[0]] + '</th>' })
            html += '</tr></thead><tbody>'
            for (var t = earliest; t < latest; t += minInt) {
                var end = Math.min(t + minInt, latest)
                html += '<tr><td class="p-2 text-center font-medium text-slate-600 border-b border-line bg-slate-50/50">' + timeCompact(hm(t)) + '–' + timeCompact(hm(end)) + '</td>'
                DAYS.forEach(function (d) {
                    var hit = (byDay[d[0]] || []).filter(function (s) { return tm(s.start_time) <= t && tm(s.end_time) >= end })[0]
                    if (!hit) { html += '<td class="p-2 text-center border-b border-l border-line text-slate-300">-</td>'; return }
                    var un = hit.is_available === false
                    var txt = []
                    if (hit.room_number != null && hit.room_number !== '') txt.push('Room ' + esc(hit.room_number))
                    if (hit.max_patients != null) txt.push('Max ' + esc(hit.max_patients))
                    html += '<td class="p-2 text-center border-b border-l border-line ' + (un ? 'bg-rose-50' : 'bg-green-50/70') + '"><div class="font-semibold ' + (un ? 'text-rose-700' : 'text-green-700') + '"><span class="inline-block w-1.5 h-1.5 rounded-full mr-1 ' + (un ? 'bg-rose-500' : 'bg-green-500') + '"></span>' + (un ? 'Unavailable' : 'Available') + '</div>' + (txt.length ? '<div class="text-[0.68rem] text-slate-500 mt-0.5">' + txt.join(' · ') + '</div>' : '') + '</td>'
                })
                html += '</tr>'
            }
            timeTable.innerHTML = html + '</tbody></table></div>'
        }

        function setView(view) {
            sched.view = view
            var list = view === 'list'
            scheduleList.classList.toggle('hidden', !list)
            timeTable.classList.toggle('hidden', list)
            if (bulkBar) bulkBar.classList.toggle('hidden', !list)
            // Selected segment is soft green, like the filter chips.
            var onCls = 'h-8 px-3 rounded-lg text-[0.75rem] font-semibold bg-green-50 text-green-700'
            var offCls = 'h-8 px-3 rounded-lg text-[0.75rem] font-semibold text-slate-600 hover:bg-slate-50'
            viewListBtn.className = list ? onCls : offCls
            viewTableBtn.className = list ? offCls : onCls
        }

        // ───────────── Schedule: actions ─────────────
        function checkedIds() {
            var ids = []
            Array.prototype.forEach.call(scheduleList.querySelectorAll('.admin-schedule-check'), function (c) {
                if (c.checked) { var n = parseInt(c.getAttribute('data-schedule-id'), 10); if (!isNaN(n)) ids.push(n) }
            })
            return ids
        }
        function bulkDelete(ids, okMessage) {
            if (!sched.doctorId || !ids.length) return
            apiFetch(apiUrl('/api/doctor-schedules/bulk-delete'), {
                method: 'DELETE', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ doctor_id: parseInt(String(sched.doctorId), 10), schedule_ids: ids })
            }).then(readResponse).then(function (r) {
                if (!r.ok) { schedMessage('error', errorFromResult(r, 'Could not delete the schedules.')); return }
                schedMessage('success', okMessage)
                loadSchedules(sched.doctorId)
            }).catch(function () { schedMessage('error', 'Network error while deleting schedules.') })
        }

        function startEdit(id) {
            var slot = sched.slots.filter(function (s) { return String(s.schedule_id) === String(id) })[0]
            if (!slot) return
            sched.editingId = String(slot.schedule_id)
            sched.from = String(slot.day_of_week || '').toLowerCase().slice(0, 3)
            sched.to = ''
            setTime('start', slot.start_time); setTime('end', slot.end_time)
            scheduleMax.value = slot.max_patients != null ? String(slot.max_patients) : ''
            scheduleRoom.value = slot.room_number != null ? String(slot.room_number) : ''
            if (editBanner) editBanner.classList.remove('hidden')
            scheduleSubmitLabel.textContent = 'Save changes'
            renderDayRollers()
            // The form is collapsed by default, so open it and bring it into view.
            setFormOpen(true)
            scheduleFormWrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' })
        }

        if (scheduleList) {
            scheduleList.addEventListener('click', function (e) {
                var t = e.target; if (!t || !t.closest) return
                var tog = t.closest('button[data-toggle-day]')
                if (tog) {
                    var card = scheduleList.querySelector('[data-day-card="' + tog.getAttribute('data-toggle-day') + '"]')
                    if (!card) return
                    var extras = card.querySelectorAll('.sm-extra')
                    var hidden = extras.length && extras[0].classList.contains('hidden')
                    Array.prototype.forEach.call(extras, function (x) { x.classList.toggle('hidden', !hidden) })
                    tog.textContent = hidden ? 'Show less' : 'Show all'
                    return
                }
                var ed = t.closest('button[data-sched-edit]')
                if (ed) { startEdit(ed.getAttribute('data-sched-edit')); return }
                var del = t.closest('button[data-sched-delete]')
                if (del) {
                    var sid = parseInt(del.getAttribute('data-sched-delete'), 10)
                    confirmAction('Delete this schedule slot? Patients can no longer book it.', { title: 'Delete slot', confirmText: 'Delete', danger: true, countdownSeconds: 3 })
                        .then(function (ok) { if (ok) bulkDelete([sid], 'Schedule deleted.') })
                }
            })
            scheduleList.addEventListener('change', function (e) {
                var sel = e.target && e.target.closest ? e.target.closest('select.admin-schedule-availability') : null
                if (!sel || !sched.doctorId) return
                var newVal = sel.value === '1', label = newVal ? 'available' : 'unavailable'
                confirmAction('Set this slot to ' + label + '?', { title: 'Change availability', confirmText: 'Set ' + label })
                    .then(function (ok) {
                        if (!ok) { sel.value = newVal ? '0' : '1'; return }
                        apiFetch(apiUrl('/api/doctor-schedules/bulk-availability'), {
                            method: 'PATCH', headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ schedule_ids: [parseInt(sel.getAttribute('data-schedule-id'), 10)], is_available: newVal })
                        }).then(readResponse).then(function (r) {
                            if (!r.ok) { schedMessage('error', errorFromResult(r, 'Could not update availability.')); sel.value = newVal ? '0' : '1'; return }
                            schedMessage('success', 'Slot set to ' + label + '.')
                            loadSchedules(sched.doctorId)
                        }).catch(function () { schedMessage('error', 'Network error.'); sel.value = newVal ? '0' : '1' })
                    })
            })
        }
        if ($('adminScheduleSelectAll')) $('adminScheduleSelectAll').addEventListener('click', function () { Array.prototype.forEach.call(scheduleList.querySelectorAll('.admin-schedule-check'), function (c) { c.checked = true }) })
        if ($('adminScheduleClearAll')) $('adminScheduleClearAll').addEventListener('click', function () { Array.prototype.forEach.call(scheduleList.querySelectorAll('.admin-schedule-check'), function (c) { c.checked = false }) })
        if ($('adminScheduleDeleteSelected')) $('adminScheduleDeleteSelected').addEventListener('click', function () {
            var ids = checkedIds()
            if (!ids.length) { schedMessage('error', 'Select at least one slot first.'); return }
            confirmAction('Delete ' + ids.length + ' selected slot' + (ids.length === 1 ? '' : 's') + '?', { title: 'Delete slots', confirmText: 'Delete', danger: true, countdownSeconds: 3 })
                .then(function (ok) { if (ok) bulkDelete(ids, 'Selected schedules deleted.') })
        })
        if (dayFilter) dayFilter.addEventListener('change', renderGrouped)
        if (viewListBtn) viewListBtn.addEventListener('click', function () { setView('list') })
        if (viewTableBtn) viewTableBtn.addEventListener('click', function () { setView('table') })
        if ($('adminScheduleRefreshBtn')) $('adminScheduleRefreshBtn').addEventListener('click', function () { loadSchedules(sched.doctorId) })

        if (scheduleAddToggle) scheduleAddToggle.addEventListener('click', function () { resetScheduleForm(); setFormOpen(true) })
        if (scheduleCancel) scheduleCancel.addEventListener('click', function () { resetScheduleForm(); setFormOpen(false) })

        if (scheduleForm) scheduleForm.addEventListener('submit', function (e) {
            e.preventDefault()
            if (!sched.doctorId) return
            schedMessage('', '')
            var start = readTime('start'), end = readTime('end')
            if (!sched.from) { schedMessage('error', 'Choose a day.'); return }
            var a = minutesFromHHMM(start), b = minutesFromHHMM(end)
            if (isNaN(a) || isNaN(b) || b <= a) { schedMessage('error', 'The end time must be after the start time.'); return }
            if (!sched.editingId && (b - a) % SLOT_MINUTES !== 0) { schedMessage('error', 'The time range must fit whole ' + SLOT_MINUTES + '-minute slots.'); return }

            var body = {}
            if (scheduleMax.value) body.max_patients = parseInt(scheduleMax.value, 10)
            // Free text - a room may be "101" or "Lab A".
            body.room_number = String(scheduleRoom.value || '').trim() || null
            var url = apiUrl('/api/doctor-schedules'), method = 'POST'
            if (sched.editingId) {
                url += '/' + sched.editingId; method = 'PUT'
                body.day_of_week = sched.from; body.start_time = start; body.end_time = end
            } else {
                body.doctor_id = sched.doctorId; body.from_day = sched.from; body.to_day = sched.to
                body.start_time = start; body.end_time = end; body.slot_minutes = SLOT_MINUTES
            }
            var wasEditing = !!sched.editingId
            setScheduleSubmitting(true)
            apiFetch(url, { method: method, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
                .then(readResponse)
                .then(function (r) {
                    if (!r.ok) { schedMessage('error', errorFromResult(r, 'Could not save the schedule.')); return }
                    var msg = wasEditing ? 'Slot updated.' : 'Slots generated.'
                    if (!wasEditing && r.data && (r.data.created != null || r.data.updated != null)) {
                        msg = 'Slots generated: ' + (parseInt(r.data.created || 0, 10) || 0) + ' new, ' + (parseInt(r.data.updated || 0, 10) || 0) + ' updated.'
                    }
                    resetScheduleForm(); setFormOpen(false)
                    schedMessage('success', msg)
                    loadSchedules(sched.doctorId)
                })
                .catch(function () { schedMessage('error', 'Network error while saving the schedule.') })
                .finally(function () { setScheduleSubmitting(false) })
        })

        function openScheduleModal(id) {
            var row = (state.rows || []).filter(function (s) { return String(s.user_id) === String(id) })[0]
            if (!row) return
            sched.doctorId = String(id); sched.slots = []
            scheduleTitle.textContent = 'Schedule · ' + fullNameOf(row)
            schedMessage('', '')
            resetScheduleForm(); setFormOpen(false)
            if (dayFilter) dayFilter.value = ''
            setView('list')
            openOverlay(scheduleModal)
            loadSchedules(id)
        }
        function closeScheduleModal() {
            closeOverlay(scheduleModal)
            sched.doctorId = null
            resetScheduleForm(); setFormOpen(false); schedMessage('', '')
        }
        if (scheduleClose) scheduleClose.addEventListener('click', closeScheduleModal)
        if (scheduleModal) scheduleModal.addEventListener('click', function (e) { if (e.target === scheduleModal) closeScheduleModal() })

        // ───────────── List events ─────────────
        if (rootEl) rootEl.addEventListener('click', function (e) {
            var t = e.target; if (!t || !t.closest) return
            var card = t.closest('button[data-staff-role]')
            if (card) { var r = card.getAttribute('data-staff-role') || ''; state.role = (r === state.role ? '' : r); loadStaff(1); return }
            var clr = t.closest('button[data-clear-filter]'); if (clr) { clearFilter(clr.getAttribute('data-clear-filter')); return }
            if (t.closest('button[data-staff-retry]')) { loadStaff(state.page); return }
            var prof = t.closest('button[data-staff-profile]'); if (prof) { openProfile(prof.getAttribute('data-staff-profile')); return }
            var sc = t.closest('button[data-staff-schedule]'); if (sc) { openScheduleModal(sc.getAttribute('data-staff-schedule')); return }
            var pg = t.closest('#adminStaffPagination button[data-page]')
            if (pg && !pg.disabled) {
                var p = pg.getAttribute('data-page'), cur = state.meta.current_page || 1, last = state.meta.last_page || 1
                loadStaff(p === 'prev' ? Math.max(1, cur - 1) : p === 'next' ? Math.min(last, cur + 1) : (parseInt(p, 10) || 1))
                return
            }
            var nav = t.closest('[data-nav-url]')
            if (nav) {
                var url = nav.getAttribute('data-nav-url')
                if (typeof window.navigateSpa === 'function') window.navigateSpa(url); else window.location.href = url
            }
        })
        // The empty-state "Invite staff" button and the toolbar one live inside the root; the modal-free
        // toolbar button is handled by the same delegated listener above.

        if (searchInput) searchInput.addEventListener('input', function () {
            state.q = searchInput.value
            clearTimeout(searchTimer)
            searchTimer = setTimeout(function () { loadStaff(1) }, 300)
            if (searchClear) { searchClear.classList.toggle('hidden', !state.q); searchClear.classList.toggle('inline-flex', !!state.q) }
        })
        if (searchClear) searchClear.addEventListener('click', function () { clearFilter('q'); if (searchInput) searchInput.focus() })
        if (sortSelect) sortSelect.addEventListener('change', function () { state.sort = sortSelect.value; loadStaff(1) })
        if (refreshBtn) refreshBtn.addEventListener('click', function () { loadRoleCounts(); loadStaff(state.page) })

        // Global listener: replaced (never stacked) each time this view is shown
        if (window.__adminStaffOnKey) document.removeEventListener('keydown', window.__adminStaffOnKey)
        window.__adminStaffOnKey = function (e) {
            if (e.key !== 'Escape') return
            if (isOpen(confirmOverlay)) { closeConfirm(false); return }
            if (isOpen(scheduleModal)) closeScheduleModal()
        }
        document.addEventListener('keydown', window.__adminStaffOnKey)

        // ───────────── Go ─────────────
        resetScheduleForm()
        renderStatCards()
        loadRoleCounts()
        loadStaff(1)
    })()
</script>
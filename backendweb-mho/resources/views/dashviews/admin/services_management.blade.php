@php
    // Same design tokens as the dashboard, User Management and Staff Management
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $svcField = 'h-10 rounded-lg border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    // Toolbar controls use rounded-xl at h-10, like the dashboard's pill.
    $svcToolbar = 'h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-700 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $svcLabel = 'block text-[0.75rem] font-medium text-slate-600 mb-1';
    // Read-only value shown beside a "Choose ..." button
    $svcDisplay = 'flex-1 min-w-0 block h-10 truncate rounded-lg border border-slate-200 bg-slate-50 px-3 text-[0.8rem] leading-[2.35rem] text-slate-800';
    $svcChoose = 'shrink-0 inline-flex items-center h-10 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 whitespace-nowrap transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $svcSoftBtn = 'inline-flex items-center gap-1 h-8 px-2.5 rounded-lg border border-slate-200 bg-white text-[0.72rem] font-semibold text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $svcBtnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $svcBtnGhost = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 hover:bg-slate-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed';
    $svcOverlay = 'hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4';
    $svcModal = 'w-full rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)] overflow-hidden';
    $svcClose = 'w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $svcRadio = 'rounded-full border-slate-300 text-green-600 focus:ring-green-500';
@endphp

<div id="adminServicesRoot" class="space-y-5">

    <div id="adminServiceError" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
    <div id="adminServiceSuccess" class="hidden rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-[0.75rem] text-emerald-700"></div>

    {{-- ── Add service (collapsed until needed; the whole card opens it) ── --}}
    <div id="adminServiceFormCard" class="{{ $cardBase }} p-4 sm:p-5 cursor-pointer">
        <div class="flex items-center justify-between gap-3">
            <button type="button" id="admin_service_form_toggle" class="flex items-center gap-3 text-left">
                <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-lucide-plus class="w-[18px] h-[18px]" /></span>
                <span>
                    <span class="block text-[0.9rem] font-semibold text-slate-900">Add service</span>
                    <span class="block text-[0.75rem] text-slate-500">Create a consultation or laboratory service and set its fee.</span>
                </span>
            </button>
            <button type="button" id="admin_service_form_toggle_btn" class="inline-flex items-center h-8 px-3 rounded-lg border border-slate-200 bg-white text-[0.75rem] font-semibold text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 transition-colors">Show</button>
        </div>

        <div id="admin_service_form_body" class="hidden">
            <form id="adminAddServiceForm" class="grid grid-cols-1 gap-4 pt-5 mt-5 border-t border-line md:grid-cols-4">
                <div>
                    <label class="{{ $svcLabel }}">Category</label>
                    <div class="flex items-center gap-2">
                        <input id="admin_service_category" type="hidden" value="consultation">
                        <span id="admin_service_category_display" class="{{ $svcDisplay }}">Consultation</span>
                        <button type="button" id="adminServiceChooseCategoryBtn" class="{{ $svcChoose }}">Choose category</button>
                    </div>
                </div>
                <div>
                    <label class="{{ $svcLabel }}">Department</label>
                    <div class="flex items-center gap-2">
                        <input id="admin_service_dept" type="hidden" value="">
                        <span id="admin_service_dept_display" class="{{ $svcDisplay }}">-</span>
                        <button type="button" id="adminServiceChooseDeptBtn" class="{{ $svcChoose }}">Choose department</button>
                    </div>
                </div>
                <div>
                    <label for="admin_service_name" class="{{ $svcLabel }}">Service name</label>
                    <input id="admin_service_name" type="text" class="{{ $svcField }} w-full" required placeholder="Required">
                </div>
                <div>
                    <label for="admin_service_duration" class="{{ $svcLabel }}">Duration (minutes)</label>
                    <input id="admin_service_duration" type="number" min="1" class="{{ $svcField }} w-full" placeholder="e.g. 30">
                </div>
                <div>
                    <label class="{{ $svcLabel }}">Requires Consultation?</label>
                    <div id="admin_service_requires_consultation_block" class="flex items-center h-10 gap-4">
                        <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                            <input type="radio" name="admin_service_requires_consultation" id="admin_service_requires_consultation_yes" value="1" checked class="{{ $svcRadio }}">
                            Yes
                        </label>
                        <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                            <input type="radio" name="admin_service_requires_consultation" id="admin_service_requires_consultation_no" value="0" class="{{ $svcRadio }}">
                            No
                        </label>
                    </div>
                </div>
                <div>
                    <label for="admin_service_type" class="{{ $svcLabel }}">Service type</label>
                    <select id="admin_service_type" class="{{ $svcField }} w-full">
                        <option value="both" selected>Walk-in & scheduled</option>
                        <option value="walk_in">Walk-in only</option>
                        <option value="scheduled">Scheduled only</option>
                    </select>
                </div>
                <div>
                    <label for="admin_service_price" class="{{ $svcLabel }}">Fee</label>
                    <input id="admin_service_price" type="number" step="0.01" min="0" class="{{ $svcField }} w-full" placeholder="0.00">
                </div>
                <div>
                    <label for="admin_service_description" class="{{ $svcLabel }}">Description (optional)</label>
                    <input id="admin_service_description" type="text" class="{{ $svcField }} w-full">
                </div>

                {{-- Room - only shown for Laboratory, whose queue board reads its
                     room from the service since lab personnel have no schedule. --}}
                <div class="hidden md:col-span-2" id="admin_service_room_block">
                    <label for="admin_service_room" class="{{ $svcLabel }}">Room (optional)</label>
                    <input id="admin_service_room" type="text" maxlength="255" class="{{ $svcField }} w-full" placeholder="e.g. 101 or Lab A">
                </div>

                {{-- Default Supplies Used - only shown for Laboratory --}}
                <div class="hidden md:col-span-4" id="admin_service_supplies_block">
                    <div class="rounded-xl border border-line bg-slate-50 p-3.5">
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[0.78rem] font-semibold text-slate-800">Default Supplies Used</label>
                            <button type="button" id="adminServiceSelectSuppliesBtn" class="{{ $svcSoftBtn }}">
                                <x-lucide-plus class="w-3.5 h-3.5" />
                                Select supplies
                            </button>
                        </div>
                        <p class="text-[0.72rem] text-slate-500 mb-2">Optional. These items/quantities will be suggested by default whenever this service is used.</p>
                        <div id="adminServiceSelectedSuppliesList" class="space-y-1.5"></div>
                        <div id="adminServiceSelectedSuppliesEmpty" class="text-[0.75rem] text-slate-500 py-1">No supplies selected.</div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1 md:col-span-4">
                    <button type="submit" id="adminAddServiceBtn" class="{{ $svcBtnPrimary }}">
                        <span id="adminAddServiceSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span>Add Service</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ── Main card: filters + table ── --}}
    <div class="{{ $cardBase }} overflow-hidden">

        <div class="p-4 border-b sm:p-5 border-line">
            <div class="flex flex-col gap-3 md:flex-row md:items-end">
                <div class="flex-1">
                    <label for="admin_service_search" class="{{ $svcLabel }}">Search services</label>
                    <div class="relative">
                        <x-lucide-search class="absolute w-4 h-4 -translate-y-1/2 pointer-events-none text-slate-400 left-3 top-1/2" />
                        <input id="admin_service_search" type="text" autocomplete="off" class="{{ $svcToolbar }} w-full pl-9" placeholder="Search by name or description">
                    </div>
                </div>
                <div class="w-full md:w-44">
                    <label for="admin_service_category_filter" class="{{ $svcLabel }}">Category</label>
                    <select id="admin_service_category_filter" class="{{ $svcToolbar }} w-full">
                        <option value="">All</option>
                        <option value="Consultation">Consultation</option>
                        <option value="Laboratory">Laboratory</option>
                    </select>
                </div>
                <div class="w-full md:w-44">
                    <label for="admin_service_dept_filter" class="{{ $svcLabel }}">Department</label>
                    <select id="admin_service_dept_filter" class="{{ $svcToolbar }} w-full">
                        <option value="">All</option>
                    </select>
                </div>
                <div class="w-full md:w-40">
                    <label for="admin_service_status_filter" class="{{ $svcLabel }}">Status</label>
                    <select id="admin_service_status_filter" class="{{ $svcToolbar }} w-full">
                        <option value="">All</option>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="w-full md:w-44">
                    <label for="admin_service_sort" class="{{ $svcLabel }}">Sort</label>
                    <select id="admin_service_sort" class="{{ $svcToolbar }} w-full">
                        <option value="name_asc">Name A–Z</option>
                        <option value="name_desc">Name Z–A</option>
                        <option value="price_asc">Price low–high</option>
                        <option value="price_desc">Price high–low</option>
                        <option value="created_desc" selected>Newest first</option>
                        <option value="created_asc">Oldest first</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto scrollbar-hidden min-h-[450px]">
            <table class="min-w-full text-xs text-left text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-4 sm:px-5 font-semibold">Category</th>
                        <th class="py-2.5 px-4 font-semibold">Department</th>
                        <th class="py-2.5 px-4 font-semibold">Room</th>
                        <th class="py-2.5 px-4 font-semibold">Service</th>
                        <th class="py-2.5 px-4 font-semibold">Description</th>
                        <th class="py-2.5 px-4 font-semibold">Duration</th>
                        <th class="py-2.5 px-4 font-semibold">Fees</th>
                        <th class="py-2.5 px-4 font-semibold">Status</th>
                        <th class="py-2.5 px-4 sm:px-5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="admin_service_table_body">
                    @for ($i = 0; $i < 5; $i++)
                    <tr class="border-b border-line">
                        <td class="py-3.5 px-4 sm:px-5"><span class="w-20 h-5 skeleton"></span></td>
                        <td class="py-3.5 px-4"><span class="w-20 h-3 skeleton"></span></td>
                        <td class="py-3.5 px-4"><span class="w-12 h-3 skeleton"></span></td>
                        <td class="py-3.5 px-4"><span class="w-32 h-3 skeleton"></span></td>
                        <td class="py-3.5 px-4"><span class="w-40 h-3 skeleton"></span></td>
                        <td class="py-3.5 px-4"><span class="h-3 skeleton w-14"></span></td>
                        <td class="py-3.5 px-4"><span class="h-3 skeleton w-14"></span></td>
                        <td class="py-3.5 px-4"><span class="w-16 h-5 skeleton"></span></td>
                        <td class="py-3.5 px-4 sm:px-5"><span class="h-8 ml-auto skeleton w-28"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <span id="adminServiceResultCount" class="text-[0.75rem] text-slate-500">&nbsp;</span>
            <div id="adminServicePagination" class="flex items-center gap-1.5"></div>
        </div>
    </div>
</div>

{{-- ══════════ Confirm dialog ══════════ --}}
<div id="adminServiceConfirmOverlay" class="{{ $svcOverlay }} z-[90]" role="dialog" aria-modal="true" aria-labelledby="adminServiceConfirmMessage">
    <div class="{{ $svcModal }} max-w-md">
        <div class="px-5 py-4 border-b border-line">
            <div class="flex items-start gap-3">
                <div id="adminServiceConfirmIcon" class="flex items-center justify-center w-9 h-9 shrink-0 rounded-xl bg-amber-50 ring-1 ring-amber-100 text-amber-700">
                    <x-lucide-info class="w-[18px] h-[18px]" />
                </div>
                <div class="flex-1">
                    <h3 id="adminServiceConfirmMessage" class="text-sm font-semibold text-slate-900">Confirm action</h3>
                    <p class="text-[0.75rem] text-slate-500 mt-0.5">Please review before confirming</p>
                </div>
            </div>
        </div>
        <div class="px-5 py-4">
            <div id="adminServiceConfirmDetails" class="bg-slate-50 rounded-xl border border-line p-4 text-[0.8rem] text-slate-700 leading-relaxed space-y-2">
                <div class="flex items-start gap-2 text-slate-600">
                    <x-lucide-alert-circle class="w-3.5 h-3.5 mt-0.5 text-slate-400 flex-shrink-0" />
                    <span class="text-slate-700">Are you sure you want to perform this action?</span>
                </div>
                <div class="mt-3 pt-2 border-t border-slate-200 text-xs text-amber-700 bg-amber-50/60 -mx-2 px-2 py-1.5 rounded-md flex items-center gap-2">
                    <x-lucide-info class="w-3.5 h-3.5" />
                    <span>This action cannot be undone</span>
                </div>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2 px-5 py-4 border-t border-line">
            <button type="button" id="adminServiceConfirmCancel" class="{{ $svcBtnGhost }}">Cancel</button>
            <button type="button" id="adminServiceConfirmOk" class="{{ $svcBtnPrimary }}">Confirm</button>
        </div>
    </div>
</div>

{{-- ══════════ Row "more actions" menu ══════════ --}}
<div id="adminServiceRowMenu" class="hidden fixed z-[70] w-40 rounded-xl border border-slate-200 bg-white p-1 shadow-[0_12px_32px_rgba(15,23,42,0.16)]" role="menu"></div>

{{-- ══════════ Edit service modal ══════════ --}}
<div id="adminServiceEditOverlay" class="{{ $svcOverlay }} z-50" role="dialog" aria-modal="true" aria-labelledby="adminServiceEditTitle">
    <div class="{{ $svcModal }} max-w-lg">
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-line">
            <div class="min-w-0">
                <div id="adminServiceEditTitle" class="text-sm font-semibold text-slate-900">Edit service</div>
                <div id="adminServiceEditSubtitle" class="text-[0.75rem] text-slate-500 truncate">Update service details.</div>
            </div>
            <button type="button" id="adminServiceEditClose" aria-label="Close" class="{{ $svcClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="p-5 max-h-[75vh] overflow-y-auto">
            <div id="adminServiceEditError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
            <form id="adminServiceEditForm" class="grid grid-cols-1 gap-4">
                <div>
                    <label class="{{ $svcLabel }}">Category</label>
                    <div class="flex items-center gap-2">
                        <input id="adminServiceEditCategory" type="hidden" value="consultation">
                        <span id="adminServiceEditCategoryDisplay" class="{{ $svcDisplay }}">Consultation</span>
                        <button type="button" id="adminServiceEditChooseCategoryBtn" class="{{ $svcChoose }}">Choose category</button>
                    </div>
                </div>
                <div>
                    <label for="adminServiceEditName" class="{{ $svcLabel }}">Service name</label>
                    <input id="adminServiceEditName" type="text" class="{{ $svcField }} w-full" required>
                </div>
                <div>
                    <label class="{{ $svcLabel }}">Department</label>
                    <div class="flex items-center gap-2">
                        <input id="adminServiceEditDept" type="hidden" value="">
                        <span id="adminServiceEditDeptDisplay" class="{{ $svcDisplay }}">-</span>
                        <button type="button" id="adminServiceEditChooseDeptBtn" class="{{ $svcChoose }}">Choose department</button>
                    </div>
                </div>
                <div>
                    <label for="adminServiceEditType" class="{{ $svcLabel }}">Service type</label>
                    <select id="adminServiceEditType" class="{{ $svcField }} w-full">
                        <option value="both">Walk-in & scheduled</option>
                        <option value="walk_in">Walk-in only</option>
                        <option value="scheduled">Scheduled only</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $svcLabel }}">Requires Consultation?</label>
                    <div id="adminServiceEditRequiresConsultationBlock" class="flex items-center h-10 gap-4">
                        <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                            <input type="radio" name="admin_service_edit_requires_consultation" id="adminServiceEditRequiresConsultationYes" value="1" class="{{ $svcRadio }}">
                            Yes
                        </label>
                        <label class="flex items-center gap-1.5 text-[0.8rem] text-slate-700 cursor-pointer">
                            <input type="radio" name="admin_service_edit_requires_consultation" id="adminServiceEditRequiresConsultationNo" value="0" class="{{ $svcRadio }}">
                            No
                        </label>
                    </div>
                </div>
                <div>
                    <label for="adminServiceEditDescription" class="{{ $svcLabel }}">Description (optional)</label>
                    <input id="adminServiceEditDescription" type="text" class="{{ $svcField }} w-full">
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="adminServiceEditDuration" class="{{ $svcLabel }}">Duration (minutes)</label>
                        <input id="adminServiceEditDuration" type="number" min="1" class="{{ $svcField }} w-full">
                    </div>
                    <div>
                        <label for="adminServiceEditPrice" class="{{ $svcLabel }}">Price (optional)</label>
                        <input id="adminServiceEditPrice" type="number" step="0.01" min="0" class="{{ $svcField }} w-full">
                    </div>
                </div>

                {{-- Room (Edit) - only shown for Laboratory --}}
                <div class="hidden" id="adminServiceEditRoomBlock">
                    <label for="adminServiceEditRoom" class="{{ $svcLabel }}">Room (optional)</label>
                    <input id="adminServiceEditRoom" type="text" maxlength="255" class="{{ $svcField }} w-full" placeholder="e.g. 101 or Lab A">
                </div>

                {{-- Default Supplies Used (Edit) - only shown for Laboratory --}}
                <div class="hidden" id="adminServiceEditSuppliesBlock">
                    <div class="rounded-xl border border-line bg-slate-50 p-3.5">
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-[0.78rem] font-semibold text-slate-800">Default Supplies Used</label>
                            <button type="button" id="adminServiceEditSelectSuppliesBtn" class="{{ $svcSoftBtn }}">
                                <x-lucide-plus class="w-3.5 h-3.5" />
                                Select supplies
                            </button>
                        </div>
                        <p class="text-[0.72rem] text-slate-500 mb-2">Optional. These items/quantities will be suggested by default whenever this service is used.</p>
                        <div id="adminServiceEditSelectedSuppliesList" class="space-y-1.5"></div>
                        <div id="adminServiceEditSelectedSuppliesEmpty" class="text-[0.75rem] text-slate-500 py-1">No supplies selected.</div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" id="adminServiceEditCancel" class="{{ $svcBtnGhost }}">Cancel</button>
                    <button type="submit" id="adminServiceEditSave" class="{{ $svcBtnPrimary }}">
                        <span id="adminServiceEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span>Save changes</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ══════════ Category picker ══════════ --}}
<div id="adminServiceCategoryOverlay" class="{{ $svcOverlay }} z-[80]" role="dialog" aria-modal="true" aria-labelledby="adminServiceCategoryTitle">
    <div class="{{ $svcModal }} max-w-md h-[85vh] flex flex-col">
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-line">
            <div>
                <div id="adminServiceCategoryTitle" class="text-sm font-semibold text-slate-900">Choose category</div>
                <div class="text-[0.75rem] text-slate-500">Select one category for this service.</div>
            </div>
            <button type="button" id="adminServiceCategoryClose" aria-label="Close" class="{{ $svcClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="flex-1 p-5 space-y-4 overflow-y-auto">
            <div>
                <div class="{{ $svcLabel }}">Select a category</div>
                <div id="adminServiceCategoryList" class="space-y-1.5"></div>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2 px-5 py-4 border-t border-line">
            <button type="button" id="adminServiceCategoryCancel" class="{{ $svcBtnGhost }}">Cancel</button>
            <button type="button" id="adminServiceCategorySelect" class="{{ $svcBtnPrimary }}" disabled>Select category</button>
        </div>
    </div>
</div>

{{-- ══════════ Department picker ══════════ --}}
<div id="adminServiceDeptOverlay" class="{{ $svcOverlay }} z-[80]" role="dialog" aria-modal="true" aria-labelledby="adminServiceDeptTitle">
    <div class="{{ $svcModal }} max-w-md h-[85vh] flex flex-col">
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-line">
            <div>
                <div id="adminServiceDeptTitle" class="text-sm font-semibold text-slate-900">Choose department</div>
                <div class="text-[0.75rem] text-slate-500">Select one department for this service.</div>
            </div>
            <button type="button" id="adminServiceDeptClose" aria-label="Close" class="{{ $svcClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="flex-1 p-5 space-y-4 overflow-y-auto">
            <div>
                <label for="adminServiceDeptNew" class="{{ $svcLabel }}">Add a new department</label>
                <div class="flex items-center gap-2">
                    <input id="adminServiceDeptNew" type="text" class="{{ $svcField }} flex-1" placeholder="e.g. Pediatrics">
                    <button type="button" id="adminServiceDeptAddBtn" class="{{ $svcChoose }}">Add</button>
                </div>
            </div>
            <div>
                <div class="{{ $svcLabel }}">Existing departments</div>
                <div id="adminServiceDeptList" class="space-y-1.5"></div>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2 px-5 py-4 border-t border-line">
            <button type="button" id="adminServiceDeptCancel" class="{{ $svcBtnGhost }}">Cancel</button>
            <button type="button" id="adminServiceDeptSelect" class="{{ $svcBtnPrimary }}" disabled>Select department</button>
        </div>
    </div>
</div>

{{-- ══════════ Select supplies modal ══════════ --}}
<div id="adminServiceSuppliesOverlay" class="{{ $svcOverlay }} z-[85]" role="dialog" aria-modal="true" aria-labelledby="adminServiceSuppliesTitle">
    <div class="{{ $svcModal }} max-w-2xl h-[85vh] flex flex-col">
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-line">
            <div>
                <div id="adminServiceSuppliesTitle" class="text-sm font-semibold text-slate-900">Select supplies</div>
                <div class="text-[0.75rem] text-slate-500">Check items and set the default quantity and unit for this service.</div>
            </div>
            <button type="button" id="adminServiceSuppliesClose" aria-label="Close" class="{{ $svcClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
        </div>

        <div class="px-5 py-3 border-b border-line bg-slate-50">
            <div class="relative">
                <x-lucide-search class="absolute w-4 h-4 -translate-y-1/2 pointer-events-none text-slate-400 left-3 top-1/2" />
                <input id="adminServiceSuppliesSearch" type="text" class="{{ $svcField }} w-full pl-9" placeholder="Search supplies…">
            </div>
        </div>

        <div class="flex-1 p-5 overflow-y-auto">
            <div id="adminServiceSuppliesLoading" class="text-center py-8 text-[0.78rem] text-slate-500">Loading supplies…</div>
            <div id="adminServiceSuppliesList" class="hidden space-y-4"></div>
            <div id="adminServiceSuppliesNoResults" class="hidden text-center py-8 text-[0.78rem] text-slate-500">No supplies found.</div>
        </div>

        <div class="flex items-center justify-between gap-3 px-5 py-4 border-t border-line">
            <div class="text-[0.75rem] text-slate-500">
                <span id="adminServiceSuppliesCount">0</span> item(s) selected
            </div>
            <div class="flex items-center gap-2">
                <button type="button" id="adminServiceSuppliesClearBtn" class="{{ $svcBtnGhost }}">Clear all</button>
                <button type="button" id="adminServiceSuppliesCancel" class="{{ $svcBtnGhost }}">Cancel</button>
                <button type="button" id="adminServiceSuppliesApply" class="{{ $svcBtnPrimary }}">Apply selection</button>
            </div>
        </div>
    </div>
</div>

<script>
    ;(function () {
        function onReady() {
        var errorBox = document.getElementById('adminServiceError')
        var successBox = document.getElementById('adminServiceSuccess')
        var addForm = document.getElementById('adminAddServiceForm')
        var nameInput = document.getElementById('admin_service_name')
        var categoryInput = document.getElementById('admin_service_category')
        var categoryDisplay = document.getElementById('admin_service_category_display')
        var categoryChooseBtn = document.getElementById('adminServiceChooseCategoryBtn')
        var deptInput = document.getElementById('admin_service_dept')
        var typeInput = document.getElementById('admin_service_type')
        var descInput = document.getElementById('admin_service_description')
        var durationInput = document.getElementById('admin_service_duration')
        var priceInput = document.getElementById('admin_service_price')
        var roomInput = document.getElementById('admin_service_room')
        var searchInput = document.getElementById('admin_service_search')
        var categoryFilter = document.getElementById('admin_service_category_filter')
        var deptFilter = document.getElementById('admin_service_dept_filter')
        var statusFilter = document.getElementById('admin_service_status_filter')
        var sortSelect = document.getElementById('admin_service_sort')
        var tableBody = document.getElementById('admin_service_table_body')

        var serviceFormCard = document.getElementById('adminServiceFormCard')
        var serviceFormBody = document.getElementById('admin_service_form_body')
        var serviceFormToggleBtn = document.getElementById('admin_service_form_toggle_btn')

        var addServiceBtn = document.getElementById('adminAddServiceBtn')
        var addServiceSpinner = document.getElementById('adminAddServiceSpinner')

        var services = []
        var editingServiceId = null
        var serviceCurrentPage = 1
        var serviceMeta = { current_page: 1, last_page: 1, total: 0, per_page: 10 }

        function titleCase(str) {
            var s = String(str || '').trim()
            if (!s) return ''
            return s.charAt(0).toUpperCase() + s.slice(1)
        }

        function categoryLabel(value) {
            var v = String(value || '').trim()
            if (!v) return ''
            return titleCase(v)
        }

        var categoryOptions = [
            { value: 'consultation', label: 'Consultation' },
            { value: 'laboratory', label: 'Laboratory' }
        ]
        var categorySelected = null
        var categoryPickCallback = null
        var categoryOverlay = document.getElementById('adminServiceCategoryOverlay')
        var categoryClose = document.getElementById('adminServiceCategoryClose')
        var categoryCancel = document.getElementById('adminServiceCategoryCancel')
        var categorySelectBtn = document.getElementById('adminServiceCategorySelect')
        var categoryList = document.getElementById('adminServiceCategoryList')

        function buildCategoryOptions() {
            categoryOptions = [
                { value: 'consultation', label: 'Consultation' },
                { value: 'laboratory', label: 'Laboratory' }
            ]
        }

        function renderCategoryList() {
            if (!categoryList) return
            if (!categoryOptions.length) {
                categoryList.innerHTML = '<div class="text-[0.75rem] text-slate-500">No categories yet.</div>'
                return
            }
            var html = ''
            categoryOptions.forEach(function (opt) {
                var isSel = categorySelected && categorySelected.value === opt.value
                html += '<div class="flex items-center gap-2 rounded-xl border px-3 py-2.5 cursor-pointer transition-colors admin-category-option ' +
                    (isSel ? 'border-green-400 bg-green-50 ring-1 ring-green-200' : 'border-slate-200 bg-white hover:border-green-300 hover:bg-green-50/40') +
                    '" data-value="' + escapeHtml(opt.value) + '">' +
                    '<input type="radio" class="text-green-600 rounded-full border-slate-300 focus:ring-green-500" ' + (isSel ? 'checked' : '') + '>' +
                    '<span class="text-[0.8rem] text-slate-700">' + escapeHtml(opt.label) + '</span>' +
                '</div>'
            })
            categoryList.innerHTML = html
            categoryList.querySelectorAll('.admin-category-option').forEach(function (row) {
                row.addEventListener('click', function () {
                    var value = this.getAttribute('data-value')
                    var opt = categoryOptions.find(function (o) { return o.value === value })
                    if (!opt) return
                    categorySelected = opt
                    renderCategoryList()
                    if (categorySelectBtn) categorySelectBtn.disabled = false
                })
            })
        }

        function openCategoryModal(callback, currentValue) {
            categoryPickCallback = callback
            categorySelected = null
            var cur = String(currentValue || '').trim().toLowerCase()
            buildCategoryOptions()
            if (cur) {
                var found = categoryOptions.find(function (o) { return o.value === cur })
                if (found) categorySelected = found
            }
            renderCategoryList()
            if (categorySelectBtn) categorySelectBtn.disabled = !categorySelected
            if (categoryOverlay) {
                categoryOverlay.classList.remove('hidden')
                categoryOverlay.classList.add('flex')
            }
        }

        function closeCategoryModal() {
            if (categoryOverlay) {
                categoryOverlay.classList.add('hidden')
                categoryOverlay.classList.remove('flex')
            }
            categoryPickCallback = null
            categorySelected = null
        }

        function applyCategoryPick() {
            if (!categorySelected || !categoryPickCallback) return
            categoryPickCallback(categorySelected)
            closeCategoryModal()
        }

        var suppliesBlock = document.getElementById('admin_service_supplies_block')
        var roomBlock = document.getElementById('admin_service_room_block')
        var editSuppliesBlock = document.getElementById('adminServiceEditSuppliesBlock')
        var editRoomBlock = document.getElementById('adminServiceEditRoomBlock')

        if (categoryChooseBtn) {
            categoryChooseBtn.addEventListener('click', function () {
                openCategoryModal(function (opt) {
                    if (categoryInput) categoryInput.value = opt.value
                    if (categoryDisplay) categoryDisplay.textContent = opt.label
                    applyAdminRequiresConsultationLock(opt.value)
                }, categoryInput ? categoryInput.value : '')
            })
        }

        function applyAdminRequiresConsultationLock(category) {
            var cat = String(category || 'consultation').trim().toLowerCase()
            var isLaboratory = cat === 'laboratory'

            // Requires Consultation lock: only laboratory services can toggle it
            var locked = !isLaboratory
            var block = document.getElementById('admin_service_requires_consultation_block')
            var yesRadio = document.getElementById('admin_service_requires_consultation_yes')
            var noRadio = document.getElementById('admin_service_requires_consultation_no')
            if (yesRadio) {
                yesRadio.disabled = locked
                if (locked) yesRadio.checked = true
            }
            if (noRadio) noRadio.disabled = locked
            if (block) {
                block.classList.toggle('opacity-50', locked)
                block.classList.toggle('pointer-events-none', locked)
            }

            // Supplies and room blocks: only visible for Laboratory
            if (suppliesBlock) {
                suppliesBlock.classList.toggle('hidden', !isLaboratory)
            }
            if (roomBlock) {
                roomBlock.classList.toggle('hidden', !isLaboratory)
            }
            if (!isLaboratory) {
                addAppliedSupplies = {}
                renderAddAppliedSuppliesList()
                if (roomInput) roomInput.value = ''
            }
        }
        applyAdminRequiresConsultationLock(categoryInput ? categoryInput.value : 'consultation')

        if (categoryClose) categoryClose.addEventListener('click', closeCategoryModal)
        if (categoryCancel) categoryCancel.addEventListener('click', closeCategoryModal)
        if (categorySelectBtn) categorySelectBtn.addEventListener('click', applyCategoryPick)
        if (categoryOverlay) {
            categoryOverlay.addEventListener('click', function (e) {
                if (e.target === categoryOverlay) closeCategoryModal()
            })
        }

        function setServiceFormExpanded(expanded) {
            if (!serviceFormBody || !serviceFormToggleBtn) return
            serviceFormBody.classList.toggle('hidden', !expanded)
            serviceFormToggleBtn.textContent = expanded ? 'Hide' : 'Show'
            // The whole card is the target while it is collapsed; once open, the
            // pointer belongs to the fields inside it.
            if (serviceFormCard) serviceFormCard.classList.toggle('cursor-pointer', !expanded)
        }

        // The entire card opens the form, not just the title or the Show link.
        // Clicks inside the open form are left alone so its own controls work.
        if (serviceFormCard) {
            serviceFormCard.addEventListener('click', function (e) {
                if (serviceFormBody && serviceFormBody.contains(e.target)) return
                setServiceFormExpanded(!!serviceFormBody && serviceFormBody.classList.contains('hidden'))
            })
        }

        function populateCategoryFilter() {
            if (!categoryFilter) return
            var current = String(categoryFilter.value || '')
            var html = '<option value="">All</option>'
            categoryOptions.forEach(function (opt) {
                html += '<option value="' + escapeHtml(opt.value) + '"' + (current === opt.value ? ' selected' : '') + '>' + escapeHtml(opt.label) + '</option>'
            })
            categoryFilter.innerHTML = html
            categoryFilter.value = current
        }

        // The department filter is fed by the catalogue as a whole (server side)
        // so it stays populated even while other filters narrow the result set.
        function populateDeptFilter(departments) {
            if (!deptFilter) return
            var current = String(deptFilter.value || '')
            var list = Array.isArray(departments) ? departments : []
            if (!list.length) {
                list = (services || []).map(function (s) { return String(s.service_dept || '').trim() })
            }

            var seen = {}
            var html = '<option value="">All</option>'
            list.forEach(function (raw) {
                var dept = String(raw || '').trim()
                if (!dept) return
                var key = dept.toLowerCase()
                if (seen[key]) return
                seen[key] = true
                html += '<option value="' + escapeHtml(dept) + '">' + escapeHtml(dept) + '</option>'
            })

            deptFilter.innerHTML = html
            deptFilter.value = current
        }

        var deptOptions = []
        var deptSelected = null
        var deptPickCallback = null
        var deptRequestId = 0
        var deptDisplay = document.getElementById('admin_service_dept_display')
        var deptChooseBtn = document.getElementById('adminServiceChooseDeptBtn')
        var serviceEditDeptDisplay = document.getElementById('adminServiceEditDeptDisplay')
        var serviceEditChooseDeptBtn = document.getElementById('adminServiceEditChooseDeptBtn')
        var deptOverlay = document.getElementById('adminServiceDeptOverlay')
        var deptClose = document.getElementById('adminServiceDeptClose')
        var deptCancel = document.getElementById('adminServiceDeptCancel')
        var deptSelectBtn = document.getElementById('adminServiceDeptSelect')
        var deptList = document.getElementById('adminServiceDeptList')
        var deptNew = document.getElementById('adminServiceDeptNew')
        var deptAddBtn = document.getElementById('adminServiceDeptAddBtn')

        var DEPT_ICON_TRASH = '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg>'

        function buildDeptOptions(list) {
            var merged = {}
            ;(list || []).forEach(function (raw) {
                var d = String(raw || '').trim()
                if (!d) return
                merged[d.toLowerCase()] = d
            })
            deptOptions = Object.keys(merged).map(function (k) {
                return { value: merged[k], label: merged[k] }
            }).sort(function (a, b) { return a.label.localeCompare(b.label) })
        }

        // Existing departments must come from the whole catalogue in the
        // database, not from the single page of services rendered in the table.
        function fetchAllDepartments() {
            return apiFetch("{{ url('/api/services') }}?per_page=1&with_departments=1", { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return response.ok && data && Array.isArray(data.departments) ? data.departments : null
                    }).catch(function () { return null })
                })
                .catch(function () { return null })
        }

        function loadDeptOptions() {
            return fetchAllDepartments().then(function (list) {
                if (list) {
                    buildDeptOptions(list)
                    return
                }
                // Fall back to whatever is on screen if the request fails.
                buildDeptOptions((services || []).map(function (s) { return s.service_dept }))
            })
        }

        function renderDeptList() {
            if (!deptList) return
            if (!deptOptions.length) {
                deptList.innerHTML = '<div class="text-[0.75rem] text-slate-500">No departments yet - add one above.</div>'
                return
            }
            var html = ''
            deptOptions.forEach(function (opt) {
                var isSel = deptSelected && deptSelected.value === opt.value
                html += '<div class="flex items-center gap-2 px-3 py-2 transition-colors border cursor-pointer rounded-xl admin-dept-option ' +
                    (isSel ? 'border-green-400 bg-green-50 ring-1 ring-green-200' : 'border-slate-200 bg-white hover:border-green-300 hover:bg-green-50/40') +
                    '" data-value="' + escapeHtml(opt.value) + '">' +
                    '<input type="radio" class="text-green-600 rounded-full border-slate-300 focus:ring-green-500" ' + (isSel ? 'checked' : '') + '>' +
                    '<span class="flex-1 min-w-0 truncate text-[0.8rem] text-slate-700">' + escapeHtml(opt.label) + '</span>' +
                    '<button type="button" class="admin-dept-delete shrink-0 p-1.5 rounded-lg text-slate-400 hover:bg-rose-50 hover:text-rose-600" title="Delete department" aria-label="Delete department">' + DEPT_ICON_TRASH + '</button>' +
                '</div>'
            })
            deptList.innerHTML = html
            deptList.querySelectorAll('.admin-dept-option').forEach(function (row) {
                row.addEventListener('click', function () {
                    var value = this.getAttribute('data-value')
                    var opt = deptOptions.find(function (o) { return o.value === value })
                    if (!opt) return
                    deptSelected = opt
                    renderDeptList()
                    if (deptSelectBtn) deptSelectBtn.disabled = false
                })
            })
            deptList.querySelectorAll('.admin-dept-delete').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.stopPropagation()
                    var value = this.closest('.admin-dept-option').getAttribute('data-value')
                    deleteDept(value)
                })
            })
        }

        function openDeptModal(callback, currentValue) {
            deptPickCallback = callback
            deptSelected = null
            var cur = String(currentValue || '').trim()
            deptRequestId++
            var requestId = deptRequestId
            if (deptNew) deptNew.value = ''
            if (deptSelectBtn) deptSelectBtn.disabled = true
            if (deptList) {
                deptList.innerHTML = '<div class="text-[0.75rem] text-slate-500 py-1">Loading departments…</div>'
            }
            if (deptOverlay) {
                deptOverlay.classList.remove('hidden')
                deptOverlay.classList.add('flex')
            }

            loadDeptOptions().then(function () {
                if (requestId !== deptRequestId) return
                if (cur) {
                    var found = deptOptions.find(function (o) { return o.value.toLowerCase() === cur.toLowerCase() })
                    if (found) deptSelected = found
                }
                renderDeptList()
                if (deptSelectBtn) deptSelectBtn.disabled = !deptSelected
            })
        }

        function closeDeptModal() {
            deptRequestId++
            if (deptOverlay) {
                deptOverlay.classList.add('hidden')
                deptOverlay.classList.remove('flex')
            }
            deptPickCallback = null
            deptSelected = null
        }

        function applyDeptPick() {
            if (!deptSelected || !deptPickCallback) return
            deptPickCallback(deptSelected)
            closeDeptModal()
        }

        if (deptChooseBtn) {
            deptChooseBtn.addEventListener('click', function () {
                openDeptModal(function (opt) {
                    if (deptInput) deptInput.value = opt.value
                    if (deptDisplay) deptDisplay.textContent = opt.label
                }, deptInput ? deptInput.value : '')
            })
        }

        if (serviceEditChooseDeptBtn) {
            serviceEditChooseDeptBtn.addEventListener('click', function () {
                openDeptModal(function (opt) {
                    if (serviceEditDept) serviceEditDept.value = opt.value
                    if (serviceEditDeptDisplay) serviceEditDeptDisplay.textContent = opt.label
                }, serviceEditDept ? serviceEditDept.value : '')
            })
        }

        if (deptClose) deptClose.addEventListener('click', closeDeptModal)
        if (deptCancel) deptCancel.addEventListener('click', closeDeptModal)
        if (deptSelectBtn) deptSelectBtn.addEventListener('click', applyDeptPick)
        if (deptOverlay) {
            deptOverlay.addEventListener('click', function (e) {
                if (e.target === deptOverlay) closeDeptModal()
            })
        }

        if (deptAddBtn) {
            deptAddBtn.addEventListener('click', function () {
                var raw = deptNew ? String(deptNew.value || '').trim() : ''
                if (!raw) return
                var existing = deptOptions.find(function (o) { return o.value.toLowerCase() === raw.toLowerCase() })
                if (!existing) {
                    deptOptions.push({ value: raw, label: raw })
                    deptOptions.sort(function (a, b) { return a.label.localeCompare(b.label) })
                }
                deptSelected = deptOptions.find(function (o) { return o.value.toLowerCase() === raw.toLowerCase() })
                if (deptNew) deptNew.value = ''
                renderDeptList()
                if (deptSelectBtn) deptSelectBtn.disabled = false
            })
        }
        if (deptNew) {
            deptNew.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault()
                    if (deptAddBtn) deptAddBtn.click()
                }
            })
        }

        function readApiResult(response) {
            return response.json().then(function (data) {
                return { ok: response.ok, status: response.status, data: data }
            }).catch(function () {
                return { ok: response.ok, status: response.status, data: null }
            })
        }

        function deleteDept(value) {
            var opt = deptOptions.find(function (o) { return o.value === value })
            if (!opt) return
            var deptLabel = opt.label
            confirmAction('Delete department "' + deptLabel + '"?', {
                confirmText: 'Delete',
                danger: true,
                details: '<div class="text-xs leading-relaxed text-slate-500">This removes "' + escapeHtml(deptLabel) + '" from all services tagged with it. The services themselves are kept.</div>'
            }).then(function (confirmed) {
                if (!confirmed) return
                apiFetch("{{ url('/api/services/departments') }}/" + encodeURIComponent(value), {
                    method: 'DELETE'
                })
                    .then(readApiResult)
                    .then(function (result) {
                        if (!result.ok) {
                            showServiceError(readApiMessage(result, 'Failed to delete department.'))
                            return
                        }
                        services.forEach(function (s) {
                            if (String(s.service_dept || '').trim() === value) s.service_dept = null
                        })
                        if (deptSelected && deptSelected.value === value) deptSelected = null
                        if (deptSelectBtn) deptSelectBtn.disabled = !deptSelected
                        showServiceSuccess(result.data && result.data.message ? result.data.message : 'Department deleted.')
                        loadDeptOptions().then(renderDeptList)
                        loadServices()
                    })
                    .catch(function () {
                        showServiceError('Network error while deleting department.')
                    })
            })
        }

        // Footer: "Showing X–Y of Z" on the left, page buttons on the right
        // (same layout as the other admin tables).
        function renderServicePagination() {
            var pagination = document.getElementById('adminServicePagination')
            var countEl = document.getElementById('adminServiceResultCount')
            if (!pagination) return
            var total = serviceMeta.total
            if (total === 0) {
                if (countEl) countEl.textContent = 'No services'
                pagination.innerHTML = ''
                return
            }
            var totalPages = serviceMeta.last_page
            var currentPage = serviceMeta.current_page
            var perPage = serviceMeta.per_page || 10
            var from = (currentPage - 1) * perPage + 1
            var to = Math.min(currentPage * perPage, total)
            if (countEl) countEl.textContent = 'Showing ' + from + '–' + to + ' of ' + total

            if (totalPages <= 1) {
                pagination.innerHTML = ''
                return
            }

            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'

            var first = Math.max(1, currentPage - 2)
            var last = Math.min(totalPages, first + 4)
            first = Math.max(1, last - 4)

            var html = '<button type="button" class="' + (currentPage === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (currentPage === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) {
                html += '<button type="button" class="' + btnInactive + '" data-page="1">1</button>'
                if (first > 2) html += '<span class="px-1 text-slate-400">…</span>'
            }
            for (var i = first; i <= last; i++) {
                html += '<button type="button" class="' + (i === currentPage ? btnActive : btnInactive) + '" data-page="' + i + '"' + (i === currentPage ? ' aria-current="page"' : '') + '>' + i + '</button>'
            }
            if (last < totalPages) {
                if (last < totalPages - 1) html += '<span class="px-1 text-slate-400">…</span>'
                html += '<button type="button" class="' + btnInactive + '" data-page="' + totalPages + '">' + totalPages + '</button>'
            }
            html += '<button type="button" class="' + (currentPage === totalPages ? btnDisabled : btnInactive) + '" data-page="next"' + (currentPage === totalPages ? ' disabled' : '') + '>Next ›</button>'
            pagination.innerHTML = html

            pagination.querySelectorAll('button[data-page]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (btn.disabled) return
                    var p = btn.getAttribute('data-page')
                    if (p === 'prev') serviceCurrentPage = Math.max(1, currentPage - 1)
                    else if (p === 'next') serviceCurrentPage = Math.min(totalPages, currentPage + 1)
                    else serviceCurrentPage = parseInt(p, 10) || 1
                    loadServices()
                })
            })
        }

        var serviceEditOverlay = document.getElementById('adminServiceEditOverlay')
        var serviceEditClose = document.getElementById('adminServiceEditClose')
        var serviceEditCancel = document.getElementById('adminServiceEditCancel')
        var serviceEditForm = document.getElementById('adminServiceEditForm')
        var serviceEditSubtitle = document.getElementById('adminServiceEditSubtitle')
        var serviceEditError = document.getElementById('adminServiceEditError')
        var serviceEditName = document.getElementById('adminServiceEditName')
        var serviceEditCategory = document.getElementById('adminServiceEditCategory')
        var serviceEditCategoryDisplay = document.getElementById('adminServiceEditCategoryDisplay')
        var serviceEditChooseCategoryBtn = document.getElementById('adminServiceEditChooseCategoryBtn')
        var serviceEditDept = document.getElementById('adminServiceEditDept')
        var serviceEditType = document.getElementById('adminServiceEditType')
        var serviceEditDescription = document.getElementById('adminServiceEditDescription')
        var serviceEditDuration = document.getElementById('adminServiceEditDuration')
        var serviceEditPrice = document.getElementById('adminServiceEditPrice')
        var serviceEditRoom = document.getElementById('adminServiceEditRoom')
        var serviceEditSave = document.getElementById('adminServiceEditSave')
        var serviceEditSpinner = document.getElementById('adminServiceEditSpinner')
        var serviceEditReqConsultBlock = document.getElementById('adminServiceEditRequiresConsultationBlock')
        var serviceEditReqConsultYes = document.getElementById('adminServiceEditRequiresConsultationYes')
        var serviceEditReqConsultNo = document.getElementById('adminServiceEditRequiresConsultationNo')

        var confirmOverlay = document.getElementById('adminServiceConfirmOverlay')
        var confirmMessage = document.getElementById('adminServiceConfirmMessage')
        var confirmDetails = document.getElementById('adminServiceConfirmDetails')
        var confirmIcon = document.getElementById('adminServiceConfirmIcon')
        var confirmOk = document.getElementById('adminServiceConfirmOk')
        var confirmCancel = document.getElementById('adminServiceConfirmCancel')
        var confirmResolver = null
        var confirmCountdownTimer = null
        var confirmOkOriginalText = null
        var serviceErrorTimer = null
        var serviceSuccessTimer = null

        // Destructive confirms (disable, delete department) use the rose variant
        // so "Confirm" never reads as a safe, green action.
        var CONFIRM_OK_NORMAL = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed'
        var CONFIRM_OK_DANGER = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-rose-600 text-white text-[0.8rem] font-semibold hover:bg-rose-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/50 disabled:opacity-50 disabled:cursor-not-allowed'

        function escapeHtml(text) {
            return String(text || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function stopBoxTimer(type) {
            if (type === 'error' && serviceErrorTimer) {
                clearTimeout(serviceErrorTimer)
                serviceErrorTimer = null
            }
            if (type === 'success' && serviceSuccessTimer) {
                clearTimeout(serviceSuccessTimer)
                serviceSuccessTimer = null
            }
        }

        function readApiMessage(result, fallback) {
            if (!result) return fallback
            if (result.data && result.data.errors) {
                var all = []
                Object.keys(result.data.errors).forEach(function (key) {
                    var val = result.data.errors[key]
                    if (Array.isArray(val)) {
                        val.forEach(function (item) { all.push(String(item)) })
                    } else if (val != null) {
                        all.push(String(val))
                    }
                })
                if (all.length) return all.join(' ')
            }
            if (result.data && result.data.message) return String(result.data.message)
            return fallback
        }

        function showServiceError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function showServiceSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function showInlineBox(el, message) {
            if (!el) return
            el.textContent = message || ''
            el.classList.toggle('hidden', !message)
        }

        function setServiceAddSubmitting(isSubmitting) {
            if (addServiceBtn) addServiceBtn.disabled = !!isSubmitting
            if (addServiceSpinner) addServiceSpinner.classList.toggle('hidden', !isSubmitting)
        }

        function setServiceEditSubmitting(isSubmitting) {
            if (serviceEditSave) serviceEditSave.disabled = !!isSubmitting
            if (serviceEditSpinner) serviceEditSpinner.classList.toggle('hidden', !isSubmitting)
        }

        function stopConfirmCountdown() {
            if (confirmCountdownTimer) {
                clearInterval(confirmCountdownTimer)
                confirmCountdownTimer = null
            }
            if (confirmOk) {
                confirmOk.disabled = false
                confirmOk.classList.remove('opacity-60', 'cursor-not-allowed')
                if (confirmOkOriginalText != null) {
                    confirmOk.textContent = confirmOkOriginalText
                }
            }
            confirmOkOriginalText = null
        }

        function closeConfirm(result) {
            if (confirmOverlay) {
                confirmOverlay.classList.add('hidden')
                confirmOverlay.classList.remove('flex')
            }
            if (confirmDetails) {
                confirmDetails.innerHTML = ''
                confirmDetails.classList.add('hidden')
            }
            stopConfirmCountdown()
            var resolver = confirmResolver
            confirmResolver = null
            if (typeof resolver === 'function') resolver(!!result)
        }

        function confirmAction(message, options) {
            return new Promise(function (resolve) {
                if (!confirmOverlay || !confirmMessage || !confirmOk || !confirmCancel) {
                    resolve(window.confirm(message || 'Are you sure?'))
                    return
                }
                stopConfirmCountdown()
                var danger = !!(options && options.danger)
                confirmMessage.textContent = message || 'Are you sure?'
                var confirmText = options && options.confirmText ? String(options.confirmText) : 'Confirm'
                confirmOk.textContent = confirmText
                confirmOk.className = danger ? CONFIRM_OK_DANGER : CONFIRM_OK_NORMAL
                confirmOkOriginalText = confirmText

                if (confirmIcon) {
                    confirmIcon.classList.toggle('bg-rose-50', danger)
                    confirmIcon.classList.toggle('ring-rose-100', danger)
                    confirmIcon.classList.toggle('text-rose-700', danger)
                    confirmIcon.classList.toggle('bg-amber-50', !danger)
                    confirmIcon.classList.toggle('ring-amber-100', !danger)
                    confirmIcon.classList.toggle('text-amber-700', !danger)
                }

                if (confirmDetails) {
                    var details = options && options.details ? options.details : ''
                    if (details) {
                        confirmDetails.innerHTML = details
                        confirmDetails.classList.remove('hidden')
                    } else {
                        confirmDetails.innerHTML = ''
                        confirmDetails.classList.add('hidden')
                    }
                }

                confirmResolver = resolve
                confirmOverlay.classList.remove('hidden')
                confirmOverlay.classList.add('flex')

                var countdownSeconds = options && options.countdownSeconds ? parseInt(String(options.countdownSeconds), 10) : 0
                if (!countdownSeconds || isNaN(countdownSeconds) || countdownSeconds < 1) {
                    return
                }

                confirmOk.disabled = true
                confirmOk.classList.add('opacity-60', 'cursor-not-allowed')

                var remaining = countdownSeconds
                confirmOk.textContent = confirmText + ' (' + remaining + ')'

                confirmCountdownTimer = setInterval(function () {
                    remaining -= 1
                    if (remaining <= 0) {
                        stopConfirmCountdown()
                        return
                    }
                    if (confirmOk) {
                        confirmOk.textContent = confirmText + ' (' + remaining + ')'
                    }
                }, 1000)
            })
        }

        if (confirmOk) confirmOk.addEventListener('click', function () { closeConfirm(true) })
        if (confirmCancel) confirmCancel.addEventListener('click', function () { closeConfirm(false) })
        if (confirmOverlay) {
            confirmOverlay.addEventListener('click', function (e) {
                if (e.target === confirmOverlay) closeConfirm(false)
            })
        }

        // =====================================================================
        // Select Supplies Modal (Laboratory only)
        // =====================================================================
        var suppliesOverlay = document.getElementById('adminServiceSuppliesOverlay')
        var suppliesClose = document.getElementById('adminServiceSuppliesClose')
        var suppliesCancel = document.getElementById('adminServiceSuppliesCancel')
        var suppliesApply = document.getElementById('adminServiceSuppliesApply')
        var suppliesClearBtn = document.getElementById('adminServiceSuppliesClearBtn')
        var suppliesSearch = document.getElementById('adminServiceSuppliesSearch')
        var suppliesListEl = document.getElementById('adminServiceSuppliesList')
        var suppliesLoading = document.getElementById('adminServiceSuppliesLoading')
        var suppliesNoResults = document.getElementById('adminServiceSuppliesNoResults')
        var suppliesCount = document.getElementById('adminServiceSuppliesCount')

        var selectSuppliesBtn = document.getElementById('adminServiceSelectSuppliesBtn')
        var editSelectSuppliesBtn = document.getElementById('adminServiceEditSelectSuppliesBtn')

        var addSelectedList = document.getElementById('adminServiceSelectedSuppliesList')
        var addSelectedEmpty = document.getElementById('adminServiceSelectedSuppliesEmpty')
        var editSelectedList = document.getElementById('adminServiceEditSelectedSuppliesList')
        var editSelectedEmpty = document.getElementById('adminServiceEditSelectedSuppliesEmpty')

        var suppliesDraft = {}           // working state inside modal
        var addAppliedSupplies = {}      // applied for Add form
        var editAppliedSupplies = {}     // applied for Edit modal
        var suppliesTarget = 'add'       // 'add' or 'edit'

        var GROUP_LABELS = {
            xray_equipment: 'X-ray',
            xray_supplies: 'X-ray',
            lab_equipment: 'Laboratory',
            lab_supplies: 'Laboratory',
            ultrasound_equipment: 'Ultrasound',
            ultrasound_supplies: 'Ultrasound'
        }
        var GROUP_ORDER = ['X-ray', 'Laboratory', 'Ultrasound']

        // Units a supply can be used in. The item's own stock unit is always
        // added to the list too, so it can never be missing from the dropdown.
        var SUPPLY_UNITS = ['Piece', 'Box', 'Pack', 'Bottle', 'Kit', 'Roll']

        function supplyUnitOptionsHtml(selected, itemUnit) {
            var list = SUPPLY_UNITS.slice()
            ;[selected, itemUnit].forEach(function (u) {
                var val = String(u || '').trim()
                if (val && list.findIndex(function (x) { return x.toLowerCase() === val.toLowerCase() }) === -1) {
                    list.push(val)
                }
            })
            var sel = String(selected || '').trim().toLowerCase()
            return list.map(function (u) {
                return '<option value="' + escapeHtml(u) + '"' + (u.toLowerCase() === sel ? ' selected' : '') + '>' + escapeHtml(u) + '</option>'
            }).join('')
        }

        var invItemsUrl = "{{ url('/laboratory/inventory-items') }}"
        var invItemsCache = null
        var invItemsLoading = null

        function loadInventoryItems() {
            if (invItemsCache) return Promise.resolve(invItemsCache)
            if (invItemsLoading) return invItemsLoading
            invItemsLoading = apiFetch(invItemsUrl + '?per_page=500&page=1&sort=name_asc', { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) { return { ok: response.ok, data: data } })
                })
                .then(function (result) {
                    var payload = (result && result.ok && result.data) ? result.data : {}
                    invItemsCache = Array.isArray(payload.data) ? payload.data : []
                    return invItemsCache
                })
                .catch(function () {
                    invItemsCache = []
                    return invItemsCache
                })
            return invItemsLoading
        }

        function renderSuppliesModal() {
            if (!suppliesListEl) return
            var items = invItemsCache || []
            var q = suppliesSearch ? String(suppliesSearch.value || '').trim().toLowerCase() : ''

            var filtered = items.filter(function (item) {
                if (!q) return true
                return String(item.name || '').toLowerCase().indexOf(q) !== -1
            })

            if (!filtered.length) {
                suppliesListEl.classList.add('hidden')
                if (suppliesNoResults) suppliesNoResults.classList.remove('hidden')
                return
            }
            if (suppliesNoResults) suppliesNoResults.classList.add('hidden')
            suppliesListEl.classList.remove('hidden')

            var groups = {}
            filtered.forEach(function (item) {
                var group = GROUP_LABELS[item.category] || 'Other'
                if (!groups[group]) groups[group] = []
                groups[group].push(item)
            })
            var orderedGroupNames = GROUP_ORDER.filter(function (g) { return groups[g] }).concat(
                Object.keys(groups).filter(function (g) { return GROUP_ORDER.indexOf(g) === -1 })
            )

            var qtyClass = 'admin-supply-qty w-20 h-8 rounded-lg border border-slate-200 bg-white px-2 text-[0.75rem] text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none disabled:opacity-50 disabled:bg-slate-50'
            var unitClass = 'admin-supply-unit w-24 h-8 rounded-lg border border-slate-200 bg-white px-2 text-[0.75rem] text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none disabled:opacity-50 disabled:bg-slate-50'

            var html = ''
            orderedGroupNames.forEach(function (groupName) {
                html += '<div>'
                html += '<div class="text-[0.68rem] font-semibold text-slate-500 uppercase tracking-widest mb-1.5">' + escapeHtml(groupName) + '</div>'
                html += '<div class="space-y-1.5">'
                groups[groupName].forEach(function (item) {
                    var id = item.item_id ?? item.id
                    var isChecked = !!suppliesDraft[id]
                    var qty = isChecked ? suppliesDraft[id].quantity : 1
                    var itemUnit = item.unit || 'Piece'
                    var unitValue = isChecked ? (suppliesDraft[id].unit || itemUnit) : itemUnit
                    html += '<div class="flex items-center gap-3 px-3 py-2 transition-colors border rounded-xl ' +
                        (isChecked ? 'border-green-400 bg-green-50' : 'border-slate-200 bg-white hover:border-green-200') + '" data-item-row="' + escapeHtml(id) + '">' +
                        '<input type="checkbox" class="text-green-600 rounded admin-supply-checkbox border-slate-300 focus:ring-green-500" ' + (isChecked ? 'checked' : '') + ' data-item-id="' + escapeHtml(id) + '">' +
                        '<span class="flex-1 min-w-0 truncate text-[0.8rem] text-slate-700">' + escapeHtml(item.name || '') + '</span>' +
                        '<input type="number" min="1" step="1" value="' + qty + '" ' + (isChecked ? '' : 'disabled') +
                            ' aria-label="Quantity" class="' + qtyClass + '" data-item-id="' + escapeHtml(id) + '">' +
                        '<select ' + (isChecked ? '' : 'disabled') + ' aria-label="Unit" class="' + unitClass + '" data-item-id="' + escapeHtml(id) + '">' +
                            supplyUnitOptionsHtml(unitValue, itemUnit) +
                        '</select>' +
                    '</div>'
                })
                html += '</div></div>'
            })

            suppliesListEl.innerHTML = html

            suppliesListEl.querySelectorAll('.admin-supply-checkbox').forEach(function (cb) {
                cb.addEventListener('change', function () {
                    var id = this.getAttribute('data-item-id')
                    var item = items.find(function (i) { return String(i.item_id ?? i.id) === String(id) })
                    if (!item) return
                    if (this.checked) {
                        suppliesDraft[id] = {
                            name: item.name || '',
                            unit: item.unit || 'Piece',
                            quantity: 1
                        }
                    } else {
                        delete suppliesDraft[id]
                    }
                    renderSuppliesModal()
                    updateSuppliesCount()
                })
            })

            suppliesListEl.querySelectorAll('.admin-supply-qty').forEach(function (input) {
                input.addEventListener('input', function () {
                    var id = this.getAttribute('data-item-id')
                    var qty = parseInt(this.value, 10)
                    if (isNaN(qty) || qty < 1) qty = 1
                    if (suppliesDraft[id]) {
                        suppliesDraft[id].quantity = qty
                    }
                })
            })

            suppliesListEl.querySelectorAll('.admin-supply-unit').forEach(function (select) {
                select.addEventListener('change', function () {
                    var id = this.getAttribute('data-item-id')
                    if (suppliesDraft[id]) {
                        suppliesDraft[id].unit = this.value
                    }
                })
            })
        }

        function updateSuppliesCount() {
            if (suppliesCount) suppliesCount.textContent = String(Object.keys(suppliesDraft).length)
        }

        function renderAppliedSuppliesList(target, listEl, emptyEl, source) {
            if (!listEl) return
            var ids = Object.keys(source)
            if (!ids.length) {
                listEl.innerHTML = ''
                if (emptyEl) emptyEl.classList.remove('hidden')
                return
            }
            if (emptyEl) emptyEl.classList.add('hidden')
            var html = ''
            ids.forEach(function (id) {
                var s = source[id]
                var unitText = s.unit ? ' ' + escapeHtml(s.unit) : ''
                html += '<div class="flex items-center gap-2 rounded-lg border border-line bg-white px-2.5 py-1.5">' +
                    '<span class="flex-1 min-w-0 truncate text-[0.78rem] text-slate-700">' + escapeHtml(s.name) + '</span>' +
                    '<span class="text-[0.72rem] font-semibold text-slate-600 tabular-nums whitespace-nowrap">x' + escapeHtml(s.quantity) + unitText + '</span>' +
                    '<button type="button" class="p-1 rounded-md admin-applied-remove shrink-0 text-slate-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Remove supply" data-item-id="' + escapeHtml(id) + '" data-target="' + target + '">' + DEPT_ICON_TRASH + '</button>' +
                '</div>'
            })
            listEl.innerHTML = html
            listEl.querySelectorAll('.admin-applied-remove').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var id = this.getAttribute('data-item-id')
                    var t = this.getAttribute('data-target')
                    if (t === 'edit') {
                        delete editAppliedSupplies[id]
                        renderEditAppliedSuppliesList()
                    } else {
                        delete addAppliedSupplies[id]
                        renderAddAppliedSuppliesList()
                    }
                })
            })
        }

        function renderAddAppliedSuppliesList() {
            renderAppliedSuppliesList('add', addSelectedList, addSelectedEmpty, addAppliedSupplies)
        }
        function renderEditAppliedSuppliesList() {
            renderAppliedSuppliesList('edit', editSelectedList, editSelectedEmpty, editAppliedSupplies)
        }

        function openSuppliesModal(target) {
            suppliesTarget = target || 'add'
            suppliesDraft = {}

            var source = suppliesTarget === 'edit' ? editAppliedSupplies : addAppliedSupplies
            Object.keys(source).forEach(function (id) {
                suppliesDraft[id] = {
                    name: source[id].name,
                    unit: source[id].unit,
                    quantity: source[id].quantity
                }
            })

            if (suppliesSearch) suppliesSearch.value = ''
            if (suppliesLoading) suppliesLoading.classList.remove('hidden')
            if (suppliesListEl) suppliesListEl.classList.add('hidden')
            if (suppliesNoResults) suppliesNoResults.classList.add('hidden')

            if (suppliesOverlay) {
                suppliesOverlay.classList.remove('hidden')
                suppliesOverlay.classList.add('flex')
            }

            loadInventoryItems().then(function () {
                if (suppliesLoading) suppliesLoading.classList.add('hidden')
                renderSuppliesModal()
                updateSuppliesCount()
            })
        }

        function closeSuppliesModal() {
            if (suppliesOverlay) {
                suppliesOverlay.classList.add('hidden')
                suppliesOverlay.classList.remove('flex')
            }
        }

        function applySuppliesSelection() {
            var newState = {}
            Object.keys(suppliesDraft).forEach(function (id) {
                newState[id] = {
                    name: suppliesDraft[id].name,
                    unit: suppliesDraft[id].unit,
                    quantity: suppliesDraft[id].quantity
                }
            })
            if (suppliesTarget === 'edit') {
                editAppliedSupplies = newState
                renderEditAppliedSuppliesList()
            } else {
                addAppliedSupplies = newState
                renderAddAppliedSuppliesList()
            }
            closeSuppliesModal()
        }

        if (selectSuppliesBtn) {
            selectSuppliesBtn.addEventListener('click', function () { openSuppliesModal('add') })
        }
        if (editSelectSuppliesBtn) {
            editSelectSuppliesBtn.addEventListener('click', function () { openSuppliesModal('edit') })
        }
        if (suppliesClose) suppliesClose.addEventListener('click', closeSuppliesModal)
        if (suppliesCancel) suppliesCancel.addEventListener('click', closeSuppliesModal)
        if (suppliesApply) suppliesApply.addEventListener('click', applySuppliesSelection)
        if (suppliesOverlay) {
            suppliesOverlay.addEventListener('click', function (e) {
                if (e.target === suppliesOverlay) closeSuppliesModal()
            })
        }
        if (suppliesSearch) {
            suppliesSearch.addEventListener('input', renderSuppliesModal)
        }
        if (suppliesClearBtn) {
            suppliesClearBtn.addEventListener('click', function () {
                suppliesDraft = {}
                renderSuppliesModal()
                updateSuppliesCount()
            })
        }

        // Sent to the API: inventory item, quantity and the unit picked in the modal.
        function collectSupplies(source) {
            var out = []
            Object.keys(source).forEach(function (id) {
                out.push({
                    inventory_id: Number(id),
                    quantity: source[id].quantity,
                    unit: source[id].unit || null
                })
            })
            return out
        }

        // Restores saved supplies into the Edit modal. A saved unit wins; the
        // inventory item's own unit is only the fallback for older records.
        function setEditAppliedSupplies(list) {
            editAppliedSupplies = {}
            ;(list || []).forEach(function (entry) {
                var id = entry.inventory_id ?? entry.item_id ?? entry.id
                if (!id) return
                var item = (invItemsCache || []).find(function (i) {
                    return String(i.item_id ?? i.id) === String(id)
                })
                editAppliedSupplies[id] = {
                    name: item ? (item.name || '') : ('Item #' + id),
                    unit: entry.unit || (item ? (item.unit || '') : ''),
                    quantity: entry.quantity || 1
                }
            })
            renderEditAppliedSuppliesList()
        }

        // Preload inventory once
        loadInventoryItems()

        // =====================================================================
        // END Select Supplies Modal
        // =====================================================================

        // Same rule as the add form: only laboratory services get to decide this.
        // A consultation always requires one, so it is pinned to Yes and the
        // radios are dimmed and untouchable instead of silently ignored.
        function applyEditRequiresConsultationLock(category) {
            var locked = String(category || '').trim().toLowerCase() !== 'laboratory'

            if (serviceEditReqConsultYes) {
                serviceEditReqConsultYes.disabled = locked
                if (locked) serviceEditReqConsultYes.checked = true
            }
            if (serviceEditReqConsultNo) serviceEditReqConsultNo.disabled = locked
            if (serviceEditReqConsultBlock) {
                serviceEditReqConsultBlock.classList.toggle('opacity-50', locked)
                serviceEditReqConsultBlock.classList.toggle('pointer-events-none', locked)
            }
        }

        function openServiceEditModal(service) {
            if (!serviceEditOverlay) return
            editingServiceId = service && service.service_id ? String(service.service_id) : null
            showInlineBox(serviceEditError, '')
            setServiceEditSubmitting(false)

            var subtitle = service && service.service_name ? String(service.service_name) : ('Service #' + (service && service.service_id ? service.service_id : ''))
            if (serviceEditSubtitle) {
                serviceEditSubtitle.textContent = 'Editing - ' + subtitle
            }
            if (serviceEditName) serviceEditName.value = service.service_name || ''
            var editCat = String(service.service_category || '').trim().toLowerCase()
            if (serviceEditCategory) serviceEditCategory.value = editCat || 'consultation'
            if (serviceEditCategoryDisplay) serviceEditCategoryDisplay.textContent = categoryLabel(editCat || 'consultation')
            if (serviceEditDept) serviceEditDept.value = service.service_dept || ''
            if (serviceEditDeptDisplay) serviceEditDeptDisplay.textContent = service.service_dept || '-'
            if (serviceEditType) serviceEditType.value = service.service_type || 'both'
            var rcRaw = service.requires_consultation
            var requiresConsultation = (rcRaw === undefined || rcRaw === null)
                ? true
                : (rcRaw === true || rcRaw === 1 || rcRaw === '1')
            if (serviceEditReqConsultYes) serviceEditReqConsultYes.checked = requiresConsultation
            if (serviceEditReqConsultNo) serviceEditReqConsultNo.checked = !requiresConsultation
            applyEditRequiresConsultationLock(editCat || 'consultation')
            if (serviceEditDescription) serviceEditDescription.value = service.description || ''
            if (serviceEditDuration) serviceEditDuration.value = service.duration_minutes != null ? String(service.duration_minutes) : ''
            if (serviceEditPrice) serviceEditPrice.value = service.price != null ? String(service.price) : ''
            if (serviceEditRoom) serviceEditRoom.value = service.room_number != null ? String(service.room_number) : ''

            // Supplies and room only for Laboratory
            var isLab = editCat === 'laboratory'
            if (editSuppliesBlock) {
                editSuppliesBlock.classList.toggle('hidden', !isLab)
            }
            if (editRoomBlock) {
                editRoomBlock.classList.toggle('hidden', !isLab)
            }

            loadInventoryItems().then(function () {
                var suppliesList = isLab ? (service.default_supplies || service.defaultSupplies || []) : []
                setEditAppliedSupplies(suppliesList)
            })

            serviceEditOverlay.classList.remove('hidden')
            serviceEditOverlay.classList.add('flex')
        }

        function closeServiceEditModal() {
            if (!serviceEditOverlay) return
            serviceEditOverlay.classList.add('hidden')
            serviceEditOverlay.classList.remove('flex')
            editingServiceId = null
            showInlineBox(serviceEditError, '')
            setServiceEditSubmitting(false)
            editAppliedSupplies = {}
            renderEditAppliedSuppliesList()
        }

        if (serviceEditClose) serviceEditClose.addEventListener('click', closeServiceEditModal)
        if (serviceEditCancel) serviceEditCancel.addEventListener('click', closeServiceEditModal)
        if (serviceEditOverlay) {
            serviceEditOverlay.addEventListener('click', function (e) {
                if (e.target === serviceEditOverlay) closeServiceEditModal()
            })
        }
        if (serviceEditChooseCategoryBtn) {
            serviceEditChooseCategoryBtn.addEventListener('click', function () {
                openCategoryModal(function (opt) {
                    if (serviceEditCategory) serviceEditCategory.value = opt.value
                    if (serviceEditCategoryDisplay) serviceEditCategoryDisplay.textContent = opt.label
                    var isLab = String(opt.value || '').trim().toLowerCase() === 'laboratory'
                    if (editSuppliesBlock) editSuppliesBlock.classList.toggle('hidden', !isLab)
                    if (editRoomBlock) editRoomBlock.classList.toggle('hidden', !isLab)
                    applyEditRequiresConsultationLock(opt.value)
                    if (!isLab) {
                        editAppliedSupplies = {}
                        renderEditAppliedSuppliesList()
                        if (serviceEditRoom) serviceEditRoom.value = ''
                    }
                }, serviceEditCategory ? serviceEditCategory.value : '')
            })
        }

        // One empty/error row for the whole table: icon, title, short
        // explanation and an optional button (same pattern as the other pages).
        function serviceMessageRow(title, body, buttonHtml) {
            return '<tr><td colspan="9" class="py-16 text-center"><div class="flex flex-col items-center justify-center gap-2.5 px-4">' +
                '<div class="flex items-center justify-center w-12 h-12 rounded-full bg-brand-soft text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg></div>' +
                '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
                '<div class="text-[0.78rem] text-slate-500 max-w-xs">' + body + '</div>' +
                (buttonHtml || '') +
                '</div></td></tr>'
        }

        function serviceSkeletonRows() {
            var row = '<tr class="border-b border-line">' +
                '<td class="py-3.5 px-4 sm:px-5"><span class="w-20 h-5 skeleton"></span></td>' +
                '<td class="py-3.5 px-4"><span class="w-20 h-3 skeleton"></span></td>' +
                '<td class="py-3.5 px-4"><span class="w-12 h-3 skeleton"></span></td>' +
                '<td class="py-3.5 px-4"><span class="w-32 h-3 skeleton"></span></td>' +
                '<td class="py-3.5 px-4"><span class="w-40 h-3 skeleton"></span></td>' +
                '<td class="py-3.5 px-4"><span class="h-3 skeleton w-14"></span></td>' +
                '<td class="py-3.5 px-4"><span class="h-3 skeleton w-14"></span></td>' +
                '<td class="py-3.5 px-4"><span class="w-16 h-5 skeleton"></span></td>' +
                '<td class="py-3.5 px-4 sm:px-5"><span class="h-8 ml-auto skeleton w-28"></span></td>' +
                '</tr>'
            return row + row + row + row + row
        }

        function hasServiceFilters() {
            return !!((searchInput && searchInput.value.trim()) ||
                (categoryFilter && categoryFilter.value) ||
                (deptFilter && deptFilter.value) ||
                (statusFilter && statusFilter.value))
        }

        function clearServiceFilters() {
            if (searchInput) searchInput.value = ''
            if (categoryFilter) categoryFilter.value = ''
            if (deptFilter) deptFilter.value = ''
            if (statusFilter) statusFilter.value = ''
            serviceCurrentPage = 1
            loadServices()
        }

        // Retry / clear-filters buttons live inside rows that are re-rendered, so
        // one delegated listener on the tbody (bound once) handles them.
        if (tableBody) {
            tableBody.addEventListener('click', function (e) {
                var t = e.target
                if (!t || !t.closest) return
                if (t.closest('[data-service-retry]')) { loadServices(); return }
                if (t.closest('[data-service-clear]')) { clearServiceFilters() }
            })
        }

        // ── Row "more actions" menu ──────────────────────────────────────────
        var rowMenu = document.getElementById('adminServiceRowMenu')
        var rowMenuAnchor = null

        var ICON_MORE = '<svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/></svg>'
        var ICON_POWER = '<svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>'

        function closeRowMenu() {
            if (rowMenu) rowMenu.classList.add('hidden')
            rowMenuAnchor = null
        }

        function openRowMenu(anchor, service) {
            if (!rowMenu) return
            var isActive = service.is_active !== false
            var itemClass = 'w-full flex items-center gap-2 rounded-lg px-2.5 py-2 text-left text-[0.78rem] font-medium transition-colors '
            rowMenu.innerHTML = isActive
                ? '<button type="button" role="menuitem" data-action="disable" class="' + itemClass + 'text-rose-700 hover:bg-rose-50">' + ICON_POWER + 'Disable service</button>'
                : '<button type="button" role="menuitem" data-action="enable" class="' + itemClass + 'text-green-700 hover:bg-green-50">' + ICON_POWER + 'Re-enable service</button>'

            rowMenu.querySelector('[data-action]').addEventListener('click', function () {
                var action = this.getAttribute('data-action')
                closeRowMenu()
                changeServiceStatus(service.service_id, action === 'enable')
            })

            // Show first so it can be measured, then place it under the button
            // (or above it when there is no room below).
            rowMenu.classList.remove('hidden')
            var rect = anchor.getBoundingClientRect()
            var menuW = rowMenu.offsetWidth
            var menuH = rowMenu.offsetHeight
            var left = Math.max(8, Math.min(rect.right - menuW, window.innerWidth - menuW - 8))
            var top = rect.bottom + 4
            if (top + menuH > window.innerHeight - 8) top = Math.max(8, rect.top - menuH - 4)
            rowMenu.style.left = left + 'px'
            rowMenu.style.top = top + 'px'
            rowMenuAnchor = anchor
        }

        document.addEventListener('click', function (e) {
            if (!rowMenu || rowMenu.classList.contains('hidden')) return
            if (rowMenu.contains(e.target)) return
            closeRowMenu()
        })
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeRowMenu() })
        window.addEventListener('resize', closeRowMenu)
        window.addEventListener('scroll', closeRowMenu, true)

        function changeServiceStatus(id, makeActive) {
            var service = services.find(function (s) { return String(s.service_id) === String(id) })
            if (!service) return
            if (makeActive === (service.is_active !== false)) return

            var verb = makeActive ? 're-enable' : 'disable'
            confirmAction('Are you sure you want to ' + verb + ' this service?', {
                countdownSeconds: 3,
                confirmText: makeActive ? 'Re-enable' : 'Disable',
                danger: !makeActive
            }).then(function (confirmed) {
                if (!confirmed) return
                apiFetch("{{ url('/api/services') }}/" + id, {
                    method: 'PUT',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ is_active: makeActive })
                })
                    .then(readApiResult)
                    .then(function (result) {
                        if (!result.ok) {
                            showServiceError(readApiMessage(result, 'Failed to ' + verb + ' service.'))
                            return
                        }
                        showServiceSuccess(makeActive ? 'Service re-enabled.' : 'Service disabled.')
                        loadServices()
                    })
                    .catch(function () {
                        showServiceError('Network error while trying to ' + verb + ' the service.')
                    })
            })
        }

        function loadServices() {
            closeRowMenu()
            if (!tableBody) return
            tableBody.innerHTML = serviceSkeletonRows()
            var countEl = document.getElementById('adminServiceResultCount')
            var pagEl = document.getElementById('adminServicePagination')
            if (countEl) countEl.textContent = 'Loading services…'
            if (pagEl) pagEl.innerHTML = ''

            var sort = sortSelect ? String(sortSelect.value || 'created_desc') : 'created_desc'
            var query = searchInput ? searchInput.value.trim() : ''
            var category = categoryFilter ? String(categoryFilter.value || '') : ''
            var dept = deptFilter ? String(deptFilter.value || '') : ''
            var status = statusFilter ? String(statusFilter.value || '') : ''
            var params = 'per_page=10&page=' + serviceCurrentPage + '&sort=' + encodeURIComponent(sort) + '&with_departments=1'
            if (query) params += '&search=' + encodeURIComponent(query)
            if (category) params += '&category=' + encodeURIComponent(category)
            if (dept) params += '&dept=' + encodeURIComponent(dept)
            if (status) params += '&status=' + encodeURIComponent(status)

            function showLoadError() {
                tableBody.innerHTML = serviceMessageRow(
                    'Could not load services',
                    'Check your connection and try again.',
                    '<button type="button" data-service-retry class="mt-2 inline-flex items-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors">Try again</button>'
                )
                if (countEl) countEl.textContent = ''
                if (pagEl) pagEl.innerHTML = ''
            }

            apiFetch("{{ url('/api/services') }}?" + params, {
                method: 'GET'
            })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    })
                })
                .then(function (result) {
                    if (!result.ok) {
                        showLoadError()
                        return
                    }
                    var payload = result.data
                    services = Array.isArray(payload.data) ? payload.data : []
                    serviceMeta = {
                        current_page: payload.current_page || 1,
                        last_page: payload.last_page || 1,
                        total: payload.total || 0,
                        per_page: payload.per_page || 10
                    }
                    buildCategoryOptions()
                    populateCategoryFilter()
                    populateDeptFilter(payload.departments)
                    renderServices()
                })
                .catch(function () {
                    showLoadError()
                })
        }

        function renderServices() {
            if (!tableBody) return

            if (!services.length) {
                tableBody.innerHTML = hasServiceFilters()
                    ? serviceMessageRow('No services match your filters', 'Try a different search, or clear the filters to see everything.',
                        '<button type="button" data-service-clear class="mt-2 inline-flex items-center justify-center h-9 px-4 rounded-lg border border-slate-200 bg-white text-slate-700 text-[0.78rem] font-semibold hover:bg-slate-50 transition-colors">Clear filters</button>')
                    : serviceMessageRow('No services yet', 'Use “Add service” above to create the first consultation or laboratory service.', '')
                renderServicePagination()
                return
            }

            tableBody.innerHTML = ''

            services.forEach(function (service) {
                var tr = document.createElement('tr')
                tr.className = 'border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors'

                var price = service.price != null ? '₱' + parseFloat(service.price).toFixed(2) : '-'
                var duration = service.duration_minutes != null ? String(service.duration_minutes) + ' min' : '-'
                var isActive = service && service.is_active !== false
                var statusText = isActive ? 'Active' : 'Inactive'
                var statusClass = isActive ? 'bg-green-50 text-green-700 border-green-100' : 'bg-slate-50 text-slate-600 border-slate-200'
                var statusDot = isActive ? 'bg-green-500' : 'bg-slate-400'
                var cat = String(service.service_category || '').trim().toLowerCase()
                var catLabel = categoryLabel(cat)
                var catBadge = cat === 'laboratory'
                    ? 'bg-violet-50 text-violet-700 border-violet-100'
                    : (cat === 'consultation' ? 'bg-sky-50 text-sky-700 border-sky-100' : 'bg-slate-50 text-slate-600 border-slate-200')
                var actionBtn = 'h-8 px-3 rounded-lg border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 '

                tr.innerHTML =
                    '<td class="py-3 px-4 sm:px-5 text-[0.78rem]">' +
                        '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.72rem] font-semibold border ' + catBadge + '">' + escapeHtml(catLabel || '-') + '</span>' +
                    '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-500">' + (service.service_dept ? escapeHtml(service.service_dept) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-700">' + (service.room_number ? escapeHtml(service.room_number) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-4 text-[0.82rem] font-semibold text-ink">' + escapeHtml(service.service_name || '') + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-500 max-w-[260px] truncate" title="' + escapeHtml(service.description || '') + '">' + (service.description ? escapeHtml(service.description) : '<span class="text-slate-400">-</span>') + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] text-slate-700 whitespace-nowrap">' + duration + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem] font-medium text-slate-800 tabular-nums whitespace-nowrap">' + price + '</td>' +
                    '<td class="py-3 px-4 text-[0.78rem]">' +
                        '<span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[0.72rem] font-semibold ' + statusClass + '"><span class="w-1.5 h-1.5 rounded-full ' + statusDot + '"></span>' + statusText + '</span>' +
                    '</td>' +
                    '<td class="py-3 px-4 sm:px-5 text-[0.78rem]">' +
                        '<div class="flex items-center justify-end gap-1.5">' +
                            '<button type="button" class="' + actionBtn + 'border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700 admin-service-edit" data-service-id="' + service.service_id + '">Edit</button>' +
                            '<button type="button" class="flex items-center justify-center w-8 h-8 transition-colors bg-white border rounded-lg admin-service-more shrink-0 border-slate-200 text-slate-500 hover:border-green-300 hover:bg-green-50 hover:text-green-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40" data-service-id="' + service.service_id + '" aria-haspopup="menu" aria-label="More actions">' + ICON_MORE + '</button>' +
                        '</div>' +
                    '</td>'

                tableBody.appendChild(tr)
            })

            var editButtons = tableBody.querySelectorAll('.admin-service-edit')
            editButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    var id = this.getAttribute('data-service-id')
                    var cachedService = services.find(function (s) { return String(s.service_id) === String(id) })
                    if (!cachedService) return
                    showServiceError('')
                    showServiceSuccess('')

                    var self = this
                    self.disabled = true

                    apiFetch("{{ url('/api/services') }}/" + id, { method: 'GET' })
                        .then(function (response) {
                            return response.json().then(function (data) {
                                return { ok: response.ok, data: data }
                            }).catch(function () {
                                return { ok: response.ok, data: null }
                            })
                        })
                        .then(function (result) {
                            var freshService = cachedService
                            if (result.ok && result.data) {
                                freshService = result.data.data || result.data
                            }
                            openServiceEditModal(freshService)
                        })
                        .catch(function () {
                            openServiceEditModal(cachedService)
                        })
                        .finally(function () {
                            self.disabled = false
                        })
                })
            })

            tableBody.querySelectorAll('.admin-service-more').forEach(function (button) {
                button.addEventListener('click', function (e) {
                    e.stopPropagation()
                    var id = this.getAttribute('data-service-id')
                    var service = services.find(function (s) { return String(s.service_id) === String(id) })
                    if (!service) return
                    // Clicking the same dots again closes the menu
                    if (rowMenuAnchor === this && rowMenu && !rowMenu.classList.contains('hidden')) {
                        closeRowMenu()
                        return
                    }
                    openRowMenu(this, service)
                })
            })

            renderServicePagination()
        }

        if (serviceEditForm) {
            serviceEditForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!editingServiceId) return
                if (serviceEditSave && serviceEditSave.disabled) return

                showInlineBox(serviceEditError, '')
                showServiceError('')

                var name = serviceEditName ? String(serviceEditName.value || '').trim() : ''
                var description = serviceEditDescription ? String(serviceEditDescription.value || '').trim() : ''
                var durationRaw = serviceEditDuration ? String(serviceEditDuration.value || '').trim() : ''
                var priceRaw = serviceEditPrice ? String(serviceEditPrice.value || '').trim() : ''

                if (!name) {
                    showInlineBox(serviceEditError, 'Service name is required.')
                    return
                }

                var price = null
                if (priceRaw !== '') {
                    price = parseFloat(priceRaw)
                    if (isNaN(price) || price < 0) {
                        showInlineBox(serviceEditError, 'Price must be a valid number (0 or higher).')
                        return
                    }
                }

                var durationMinutes = null
                if (durationRaw !== '') {
                    durationMinutes = parseInt(durationRaw, 10)
                    if (isNaN(durationMinutes) || durationMinutes < 1) {
                        showInlineBox(serviceEditError, 'Duration must be a valid number (1 minute or higher).')
                        return
                    }
                }

                confirmAction('Are you sure you want to save these changes?')
                    .then(function (confirmed) {
                        if (!confirmed) return

                        setServiceEditSubmitting(true)

                        var selectedCategory = serviceEditCategory ? String(serviceEditCategory.value || 'consultation').trim().toLowerCase() : 'consultation'

                        // Everything but a laboratory service is pinned to Yes, so
                        // the stored value cannot drift from the locked radios.
                        var editRequiresConsultation = selectedCategory === 'laboratory'
                            ? !!(serviceEditReqConsultYes && serviceEditReqConsultYes.checked)
                            : true

                        var body = {
                            service_name: name,
                            service_category: selectedCategory || 'consultation',
                            service_dept: serviceEditDept ? String(serviceEditDept.value || '').trim() || null : null,
                            service_type: serviceEditType ? String(serviceEditType.value || 'both') : 'both',
                            requires_consultation: editRequiresConsultation,
                            description: description || null,
                            duration_minutes: durationRaw === '' ? null : durationMinutes,
                            price: priceRaw === '' ? null : price
                        }

                        // Only attach supplies and room if laboratory
                        if (selectedCategory === 'laboratory') {
                            body.default_supplies = collectSupplies(editAppliedSupplies)
                            body.room_number = serviceEditRoom ? (String(serviceEditRoom.value || '').trim() || null) : null
                        } else {
                            body.default_supplies = []
                            body.room_number = null
                        }

                        apiFetch("{{ url('/api/services') }}/" + editingServiceId, {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(body)
                        })
                            .then(function (response) {
                                return response.json().then(function (data) {
                                    return { ok: response.ok, status: response.status, data: data }
                                }).catch(function () {
                                    return { ok: response.ok, status: response.status, data: null }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok) {
                                    if (result.status === 422 && result.data && result.data.errors) {
                                        var firstKey = Object.keys(result.data.errors)[0]
                                        var msg = firstKey && result.data.errors[firstKey] && result.data.errors[firstKey][0]
                                            ? result.data.errors[firstKey][0]
                                            : 'Validation error.'
                                        showInlineBox(serviceEditError, String(msg))
                                    } else {
                                        var msg2 = (result.data && result.data.message) ? result.data.message : 'Failed to update service.'
                                        showInlineBox(serviceEditError, String(msg2))
                                    }
                                    return
                                }

                                closeServiceEditModal()
                                showServiceSuccess('Service updated.')
                                loadServices()
                            })
                            .catch(function () {
                                showInlineBox(serviceEditError, 'Network error while updating service.')
                            })
                            .finally(function () {
                                setServiceEditSubmitting(false)
                            })
                    })
            })
        }

        if (addForm) {
            addForm.addEventListener('submit', function (e) {
                e.preventDefault()
                showServiceError('')
                showServiceSuccess('')

                var name = nameInput ? nameInput.value.trim() : ''
                var description = descInput ? descInput.value.trim() : ''
                var durationRaw = durationInput ? durationInput.value.trim() : ''
                var priceRaw = priceInput ? priceInput.value.trim() : ''
                var dept = deptInput ? deptInput.value.trim() : ''
                var type = typeInput ? (typeInput.value || 'both') : 'both'

                if (!name) {
                    showServiceError('Service name is required.')
                    return
                }

                var selectedCategory = categoryInput ? (categoryInput.value || 'consultation') : 'consultation'

                var body = {
                    service_name: name,
                    service_category: selectedCategory,
                    service_dept: dept || null,
                    service_type: type,
                    requires_consultation: (document.querySelector('input[name="admin_service_requires_consultation"]:checked') || {}).value === '1'
                }
                if (description) {
                    body.description = description
                }
                if (durationRaw !== '') {
                    var durationMinutes = parseInt(durationRaw, 10)
                    if (isNaN(durationMinutes) || durationMinutes < 1) {
                        showServiceError('Duration must be a valid number (1 minute or higher).')
                        return
                    }
                    body.duration_minutes = durationMinutes
                }
                if (priceRaw !== '') {
                    body.price = parseFloat(priceRaw)
                }
                // Only attach supplies and room for laboratory
                if (String(selectedCategory).trim().toLowerCase() === 'laboratory') {
                    body.default_supplies = collectSupplies(addAppliedSupplies)
                    body.room_number = roomInput ? (String(roomInput.value || '').trim() || null) : null
                }

                var typeLabelMap = { walk_in: 'Walk-in only', scheduled: 'Scheduled only', both: 'Walk-in & scheduled' }
                var suppliesSummary = (body.default_supplies && body.default_supplies.length)
                    ? body.default_supplies.length + ' item(s) preset'
                    : '<span class="text-slate-400">None</span>'

                var detailsHtml = '<div class="grid grid-cols-2 gap-x-4 gap-y-1">' +
                    '<div class="text-slate-500">Name:</div><div class="font-medium text-slate-800">' + escapeHtml(body.service_name) + '</div>' +
                    '<div class="text-slate-500">Category:</div><div class="font-medium text-slate-800">' + escapeHtml(categoryLabel(body.service_category)) + '</div>' +
                    '<div class="text-slate-500">Department:</div><div class="font-medium text-slate-800">' + (body.service_dept ? escapeHtml(body.service_dept) : '<span class="text-slate-400">-</span>') + '</div>' +
                    '<div class="text-slate-500">Service type:</div><div class="font-medium text-slate-800">' + escapeHtml(typeLabelMap[body.service_type] || body.service_type) + '</div>' +
                    '<div class="text-slate-500">Requires Consultation:</div><div class="font-medium text-slate-800">' + (body.requires_consultation ? 'Yes' : 'No') + '</div>' +
                    (body.description ? '<div class="text-slate-500">Description:</div><div class="font-medium text-slate-800">' + escapeHtml(body.description) + '</div>' : '') +
                    (body.duration_minutes ? '<div class="text-slate-500">Duration:</div><div class="font-medium text-slate-800">' + escapeHtml(body.duration_minutes) + ' minutes</div>' : '') +
                    (body.price ? '<div class="text-slate-500">Price:</div><div class="font-medium text-slate-800">₱' + escapeHtml(body.price) + '</div>' : '') +
                    (String(selectedCategory).trim().toLowerCase() === 'laboratory'
                        ? '<div class="text-slate-500">Room:</div><div class="font-medium text-slate-800">' + (body.room_number ? escapeHtml(body.room_number) : '<span class="text-slate-400">-</span>') + '</div>' +
                          '<div class="text-slate-500">Default supplies:</div><div class="font-medium text-slate-800">' + suppliesSummary + '</div>'
                        : '') +
                '</div>'

                confirmAction('Are you sure you want to add this service?', { confirmText: 'Add', details: detailsHtml })
                    .then(function (confirmed) {
                        if (!confirmed) return

                        setServiceAddSubmitting(true)

                        apiFetch("{{ url('/api/services') }}", {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(body)
                        })
                            .then(function (response) {
                                return response.json().then(function (data) {
                                    return { ok: response.ok, data: data }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok) {
                                    showServiceError(readApiMessage(result, 'Failed to add service.'))
                                    return
                                }
                                if (nameInput) nameInput.value = ''
                                if (categoryInput) categoryInput.value = 'consultation'
                                if (categoryDisplay) categoryDisplay.textContent = 'Consultation'
                                if (deptInput) deptInput.value = ''
                                if (deptDisplay) deptDisplay.textContent = '-'
                                if (typeInput) typeInput.value = 'both'
                                var requiresYes = document.getElementById('admin_service_requires_consultation_yes')
                                if (requiresYes) requiresYes.checked = true
                                applyAdminRequiresConsultationLock('consultation')
                                if (descInput) descInput.value = ''
                                if (durationInput) durationInput.value = ''
                                if (priceInput) priceInput.value = ''
                                if (roomInput) roomInput.value = ''
                                // reset supplies
                                addAppliedSupplies = {}
                                renderAddAppliedSuppliesList()
                                showServiceSuccess('Service added.')
                                loadServices()
                            })
                            .catch(function () {
                                showServiceError('Network error while adding service.')
                            })
                            .finally(function () {
                                setServiceAddSubmitting(false)
                            })
                    })
            })
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                serviceCurrentPage = 1
                loadServices()
            })
        }
        if (categoryFilter) {
            categoryFilter.addEventListener('change', function () {
                serviceCurrentPage = 1
                loadServices()
            })
        }
        if (deptFilter) {
            deptFilter.addEventListener('change', function () {
                serviceCurrentPage = 1
                loadServices()
            })
        }
        if (statusFilter) {
            statusFilter.addEventListener('change', function () {
                serviceCurrentPage = 1
                loadServices()
            })
        }
        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                serviceCurrentPage = 1
                loadServices()
            })
        }

        loadServices()
        }
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', onReady)
        } else {
            onReady()
        }
    })()
</script>
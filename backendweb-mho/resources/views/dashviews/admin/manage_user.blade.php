@php
    // Shared control styles for this view
    // Same card surface as the dashboard: flat white, hairline border, rounded-2xl
    $cardBase = 'bg-white border border-slate-200/70 rounded-2xl';
    $umInput = 'w-full h-10 rounded-lg border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-800 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    // Toolbar controls use rounded-xl at h-10, like the dashboard's pill.
    $umToolbarInput = 'h-10 rounded-xl border border-slate-200 bg-white px-3 text-[0.8rem] text-slate-700 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none';
    $umLabel = 'block text-[0.75rem] font-medium text-slate-600 mb-1';
    $umBtnPrimary = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-green-600 text-white text-[0.8rem] font-semibold hover:bg-green-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-green-600';
    $umBtnGhost = 'inline-flex items-center justify-center h-10 px-4 rounded-lg border border-slate-200 bg-white text-[0.8rem] font-semibold text-slate-700 hover:bg-slate-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    // Destructive confirms (suspend, replace password, change role) use the rose
    // variant so "Confirm" never reads as a safe, green action.
    $umBtnDanger = 'inline-flex items-center justify-center gap-2 h-10 px-4 rounded-lg bg-rose-600 text-white text-[0.8rem] font-semibold hover:bg-rose-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400/50 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-rose-600';
    // Same as the dashboard's pill: white surface, hairline outline, ink text.
    $umIconBtn = 'w-10 h-10 shrink-0 inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-500 transition-colors hover:border-brand-bright hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright';
    $umOverlay = 'hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm items-center justify-center p-4';
    $umModal = 'w-full rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)]';
    $umClose = 'w-8 h-8 shrink-0 rounded-lg flex items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    // Clickable KPI card: same hover as the dashboard's navCard.
    $umStat = $cardBase . ' admin-user-stat-card text-left p-5 cursor-pointer transition-all hover:border-green-300 hover:shadow-[0_8px_24px_rgba(22,163,74,0.10)] focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $umStatLabel = 'flex items-center gap-2.5 text-[0.82rem] font-medium text-mute';
    $umChip = 'admin-user-role-chip shrink-0 h-8 px-3 rounded-full border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40';
    $umStatusCard = 'flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-3.5 cursor-pointer transition-colors hover:bg-slate-50';
@endphp

<style>
    #adminUsersRoot summary { list-style: none; }
    #adminUsersRoot summary::-webkit-details-marker { display: none; }
    #adminUsersRoot .um-chips { scrollbar-width: none; }
    #adminUsersRoot .um-chips::-webkit-scrollbar { display: none; }
</style>

<div id="adminUsersRoot" class="space-y-5">

    {{-- ── Status overview: each card doubles as a filter ──
         Color lives only on the status dot; numbers stay slate-900 like the dashboard KPIs. --}}
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-4">
        <button type="button" data-status-filter="" class="{{ $umStat }}" title="Show all users">
            <div class="{{ $umStatLabel }}"><span class="w-2 h-2 rounded-full bg-slate-400"></span>Total users</div>
            <div id="admin_user_stat_total" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Show all</div>
        </button>
        <button type="button" data-status-filter="active" class="{{ $umStat }}" title="Show active users only">
            <div class="{{ $umStatLabel }}"><span class="w-2 h-2 rounded-full bg-green-500"></span>Active</div>
            <div id="admin_user_stat_active" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Can sign in</div>
        </button>
        <button type="button" data-status-filter="inactive" class="{{ $umStat }}" title="Show inactive users only">
            <div class="{{ $umStatLabel }}"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Inactive</div>
            <div id="admin_user_stat_inactive" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Not yet in use</div>
        </button>
        <button type="button" data-status-filter="suspended" class="{{ $umStat }}" title="Show suspended users only">
            <div class="{{ $umStatLabel }}"><span class="w-2 h-2 rounded-full bg-rose-500"></span>Suspended</div>
            <div id="admin_user_stat_suspended" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Blocked from signing in</div>
        </button>
        {{-- Not a filter, so not clickable: flat card with the dashboard's icon chip --}}
        <div class="{{ $cardBase }} p-5">
            <div class="{{ $umStatLabel }}">
                <span class="w-8 h-8 shrink-0 rounded-[9px] flex items-center justify-center bg-brand-soft text-brand"><x-lucide-user-plus class="w-[18px] h-[18px]" /></span>New today
            </div>
            <div id="admin_user_stat_new_today" class="mt-4 text-[1.9rem] leading-none font-bold tracking-tight text-slate-900 tabular-nums">-</div>
            <div class="mt-3 text-[0.72rem] font-medium text-slate-500">Registered today</div>
        </div>
    </div>

    {{-- ── Main card: toolbar + table ── --}}
    <div class="{{ $cardBase }} overflow-hidden">

        {{-- Toolbar --}}
        <div class="p-4 sm:p-5 border-b border-line space-y-4">
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <x-lucide-search class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input id="admin_user_search" type="text" autocomplete="off" class="w-full h-10 rounded-xl border border-slate-200 bg-white pl-9 pr-9 text-[0.8rem] text-slate-800 placeholder:text-slate-500 transition-colors focus:border-green-500 focus:ring-2 focus:ring-green-500/20 outline-none" placeholder="Search by name, email, phone or ID">
                    <button type="button" id="adminUserSearchClear" aria-label="Clear search" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-md items-center justify-center text-slate-400 hover:bg-slate-100 hover:text-slate-700">
                        <x-lucide-x class="w-[14px] h-[14px]" />
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    <select id="admin_user_sort" aria-label="Sort users" class="{{ $umToolbarInput }}">
                        <option value="created_desc">Newest first</option>
                        <option value="created_asc">Oldest first</option>
                        <option value="name_asc">Name A–Z</option>
                        <option value="name_desc">Name Z–A</option>
                        <option value="email_asc">Email A–Z</option>
                        <option value="email_desc">Email Z–A</option>
                        <option value="role_asc">Role A–Z</option>
                        <option value="status_asc">Status</option>
                    </select>
                    <button type="button" id="adminUserRefreshBtn" title="Refresh list" aria-label="Refresh list" class="{{ $umIconBtn }}">
                        <x-lucide-refresh-cw class="w-[16px] h-[16px]" />
                    </button>
                    {{-- The only green button on the page --}}
                    <button type="button" id="adminUserInviteOpen" class="{{ $umBtnPrimary }} whitespace-nowrap">
                        <x-lucide-user-plus class="w-[16px] h-[16px]" />
                        Invite user
                    </button>
                </div>
            </div>

            {{-- Role chips --}}
            <div class="um-chips flex items-center gap-2 overflow-x-auto pb-0.5" id="admin_user_role_chips" role="group" aria-label="Filter by role">
                <button type="button" data-role-filter="" class="{{ $umChip }}">All roles</button>
                <button type="button" data-role-filter="admin" class="{{ $umChip }}">Admin</button>
                <button type="button" data-role-filter="doctor" class="{{ $umChip }}">Doctor</button>
                <button type="button" data-role-filter="receptionist" class="{{ $umChip }}">Receptionist</button>
                <button type="button" data-role-filter="triage_staff" class="{{ $umChip }}">Triage Staff</button>
                <button type="button" data-role-filter="laboratory_personnel" class="{{ $umChip }}">Lab Personnel</button>
                <button type="button" data-role-filter="patient" class="{{ $umChip }}">Patient</button>
            </div>

            {{-- Applied filters --}}
            <div id="adminUserActiveFilters" class="hidden flex-wrap items-center gap-2 text-[0.75rem]"></div>

            {{-- Shown only when the capped list cannot hold every account --}}
            <div id="adminUserCapNotice" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[0.75rem] text-amber-800"></div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto scrollbar-hidden min-h-[420px]">
            <table id="adminUserTable" class="min-w-full text-left text-xs text-slate-600">
                <thead>
                    <tr class="bg-slate-50 text-[0.72rem] text-slate-500 border-b border-slate-200">
                        <th class="py-2.5 px-4 sm:px-5 font-semibold">User</th>
                        <th class="py-2.5 px-4 font-semibold">Role</th>
                        <th class="py-2.5 px-4 font-semibold">Status</th>
                        <th class="py-2.5 px-4 font-semibold hidden lg:table-cell">Contact</th>
                        <th class="py-2.5 px-4 font-semibold hidden xl:table-cell">Created</th>
                        <th class="py-2.5 px-4 sm:px-5 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="adminUserTableBody">
                    @for ($i = 0; $i < 5; $i++)
                    <tr class="admin-user-skeleton border-b border-line">
                        <td class="py-3.5 px-4 sm:px-5">
                            <div class="flex items-center gap-3">
                                <span class="skeleton w-9 h-9 rounded-full"></span>
                                <div class="space-y-1.5"><span class="skeleton h-3 w-32"></span><span class="skeleton h-3 w-40"></span></div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td>
                        <td class="py-3.5 px-4"><span class="skeleton h-5 w-16"></span></td>
                        <td class="py-3.5 px-4 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>
                        <td class="py-3.5 px-4 hidden xl:table-cell"><span class="skeleton h-3 w-24"></span></td>
                        <td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-24 ml-auto"></span></td>
                    </tr>
                    @endfor
                </tbody>
            </table>
        </div>

        {{-- Footer: count, page size, pagination --}}
        <div class="flex flex-col gap-3 border-t border-line px-4 sm:px-5 py-3.5 md:flex-row md:items-center md:justify-between">
            <div class="flex items-center gap-3 text-[0.75rem] text-slate-500">
                <span id="adminUserResultCount">&nbsp;</span>
                <label class="hidden sm:flex items-center gap-1.5">
                    <span>Rows</span>
                    <select id="adminUserPerPage" class="h-8 rounded-xl border border-slate-200 bg-white px-2 text-[0.75rem] text-slate-700 focus:border-green-500 outline-none">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </label>
            </div>
            <div id="adminUserPagination" class="flex items-center gap-1.5"></div>
        </div>
    </div>

    {{-- ══════════ Invite user modal ══════════ --}}
    <div id="adminUserInviteOverlay" class="{{ $umOverlay }} z-50" role="dialog" aria-modal="true" aria-labelledby="adminUserInviteTitle">
        <div class="{{ $umModal }} max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span class="w-9 h-9 shrink-0 rounded-xl bg-brand-soft text-brand flex items-center justify-center"><x-lucide-user-plus class="w-[18px] h-[18px]" /></span>
                    <div>
                        <div id="adminUserInviteTitle" class="text-sm font-semibold text-slate-900">Invite a new user</div>
                        <div class="text-[0.75rem] text-slate-500">They get an email with a temporary password.</div>
                    </div>
                </div>
                <button type="button" id="adminUserInviteClose" aria-label="Close" class="{{ $umClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <form id="adminCreateUserForm" class="p-5 space-y-4">
                <div id="adminUserInviteError" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
                <div>
                    <label for="admin_new_email" class="{{ $umLabel }}">Email address</label>
                    <input id="admin_new_email" type="email" class="{{ $umInput }}" placeholder="name@example.com" required>
                </div>
                <div>
                    <label for="admin_new_role" class="{{ $umLabel }}">Role</label>
                    {{-- Least privilege first: the select must not open on Admin. --}}
                    <select id="admin_new_role" class="{{ $umInput }}">
                        <option value="patient">Patient</option>
                        <option value="doctor">Doctor</option>
                        <option value="receptionist">Receptionist</option>
                        <option value="triage_staff">Triage Staff</option>
                        <option value="laboratory_personnel">Lab Personnel</option>
                        <option value="admin">Admin</option>
                    </select>
                    <p id="adminNewRoleHint" class="mt-1.5 text-[0.75rem] text-slate-500"></p>
                </div>
                {{-- Revealed only for the Admin role: creating an administrator is
                     privilege escalation and has to be re-authenticated. --}}
                <div id="adminNewRolePasswordGroup" class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3">
                    <div class="flex items-center gap-2 mb-1">
                        <x-lucide-shield-alert class="w-[15px] h-[15px] text-amber-700 flex-shrink-0" />
                        <span class="text-[0.75rem] font-semibold text-amber-800">Confirm it's you to create an admin</span>
                    </div>
                    <label for="admin_new_role_password" class="block text-[0.72rem] text-amber-700 mb-1 mt-1">Your current password</label>
                    <input id="admin_new_role_password" type="password" autocomplete="current-password" class="w-full h-9 rounded-lg border border-amber-300 bg-white px-3 text-[0.8rem] text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 outline-none" placeholder="Enter your password">
                </div>
                <div class="flex items-center justify-end gap-2 pt-1">
                    <button type="button" id="adminUserInviteCancel" class="{{ $umBtnGhost }}">Cancel</button>
                    <button type="submit" id="adminCreateUserSubmit" class="{{ $umBtnPrimary }}">
                        <span id="adminCreateUserSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                        <span id="adminCreateUserSubmitLabel">Create user</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- ══════════ Confirm dialog ══════════ --}}
    <div id="adminUserConfirmOverlay" class="{{ $umOverlay }} z-[70]" role="dialog" aria-modal="true" aria-labelledby="adminUserConfirmTitle">
        <div class="{{ $umModal }} max-w-sm p-5">
            <div class="flex items-start gap-3">
                <div id="adminUserConfirmIconWrap" class="w-9 h-9 shrink-0 rounded-xl bg-amber-50 ring-1 ring-amber-100 flex items-center justify-center text-amber-700">
                    <x-lucide-info class="w-[18px] h-[18px]" />
                </div>
                <div class="flex-1">
                    <div id="adminUserConfirmTitle" class="text-sm font-semibold text-slate-900">Confirm</div>
                    <div id="adminUserConfirmMessage" class="text-[0.8rem] text-slate-600 mt-0.5">Are you sure?</div>
                </div>
            </div>
            {{-- WHO the action lands on. Populated by confirmAction(message, user);
                 hidden for confirms that are not about a specific account. --}}
            <div id="adminUserConfirmUserCard" class="hidden flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 mt-3">
                <div id="adminUserConfirmUserInitials" class="w-9 h-9 rounded-full bg-brand-soft ring-1 ring-green-100 flex items-center justify-center text-[0.75rem] font-semibold text-brand flex-shrink-0"></div>
                <div class="min-w-0 flex-1">
                    <div id="adminUserConfirmUserName" class="text-[0.82rem] font-semibold text-slate-800 truncate"></div>
                    <div id="adminUserConfirmUserMeta" class="text-[0.7rem] text-slate-500 truncate"></div>
                </div>
            </div>
            <div class="mt-5 flex items-center justify-end gap-2">
                <button type="button" id="adminUserConfirmCancel" class="{{ $umBtnGhost }}">Cancel</button>
                <button type="button" id="adminUserConfirmOk" class="{{ $umBtnPrimary }}">Confirm</button>
            </div>
        </div>
    </div>

    {{-- ══════════ Edit user modal ══════════ --}}
    <div id="adminUserEditOverlay" class="{{ $umOverlay }} z-50" role="dialog" aria-modal="true" aria-labelledby="adminUserEditTitle">
        <div class="{{ $umModal }} max-w-lg max-h-[90vh] overflow-hidden flex flex-col">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3 flex-shrink-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span id="adminUserEditAvatar" class="w-10 h-10 shrink-0 rounded-full bg-brand-soft ring-1 ring-green-100 text-brand text-[0.8rem] font-semibold flex items-center justify-center">?</span>
                    <div class="min-w-0">
                        <div id="adminUserEditTitle" class="text-sm font-semibold text-slate-900">Manage user</div>
                        <div id="adminUserEditSubtitle" class="text-[0.75rem] text-slate-500 truncate">Update account information.</div>
                    </div>
                </div>
                <button type="button" id="adminUserEditClose" aria-label="Close" class="{{ $umClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>

            <form id="adminUserEditForm" class="flex-1 min-h-0 flex flex-col">
                <div class="p-5 flex-1 overflow-y-auto space-y-3">
                    <div id="adminUserEditError" class="hidden rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>

                    {{-- Role --}}
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <label for="adminUserEditRole" class="{{ $umLabel }}">Role</label>
                        <select id="adminUserEditRole" class="{{ $umInput }}">
                            <option value="patient">Patient</option>
                            <option value="doctor">Doctor</option>
                            <option value="receptionist">Receptionist</option>
                            <option value="triage_staff">Triage Staff</option>
                            <option value="laboratory_personnel">Lab Personnel</option>
                            <option value="admin">Admin</option>
                        </select>
                        <div id="adminUserEditPasswordGroup" class="hidden mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3">
                            <div class="flex items-center gap-2 mb-1">
                                <x-lucide-shield-alert class="w-[15px] h-[15px] text-amber-700 flex-shrink-0" />
                                <span class="text-[0.75rem] font-semibold text-amber-800">Confirm it's you to change the role</span>
                            </div>
                            <label for="adminUserEditPassword" class="block text-[0.72rem] text-amber-700 mb-1 mt-1">Your current password</label>
                            <input id="adminUserEditPassword" type="password" class="w-full h-9 rounded-lg border border-amber-300 bg-white px-3 text-[0.8rem] text-slate-800 focus:border-amber-500 focus:ring-2 focus:ring-amber-200 outline-none" placeholder="Enter your password">
                        </div>
                    </div>

                    {{-- Force Password Change (collapsed until needed) --}}
                    <details id="adminUserForcePassCard" class="group rounded-xl border border-slate-200 bg-white">
                        <summary class="flex cursor-pointer items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-50">
                            <span class="w-8 h-8 shrink-0 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center"><x-lucide-shield-alert class="w-[16px] h-[16px]" /></span>
                            <span class="flex-1 min-w-0">
                                <span class="block text-[0.8rem] font-semibold text-slate-900">Set a new password</span>
                                <span class="block text-[0.72rem] text-slate-500">Replace their password. They are signed out of other devices.</span>
                            </span>
                            <x-lucide-chevron-down class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" />
                        </summary>
                        <div class="px-4 pb-4 pt-1 space-y-2.5">
                            <div>
                                <label for="adminUserForceNewPassword" class="{{ $umLabel }}">New password</label>
                                <div class="relative">
                                    <input id="adminUserForceNewPassword" type="password" autocomplete="new-password" class="{{ $umInput }} pr-14" placeholder="At least 8 characters">
                                    <button type="button" data-pw-toggle="adminUserForceNewPassword" class="absolute right-2 top-1/2 -translate-y-1/2 px-1.5 py-1 text-[0.68rem] font-semibold text-slate-500 hover:text-green-700">Show</button>
                                </div>
                            </div>
                            <div>
                                <label for="adminUserForceConfirmPassword" class="{{ $umLabel }}">Confirm new password</label>
                                <div class="relative">
                                    <input id="adminUserForceConfirmPassword" type="password" autocomplete="new-password" class="{{ $umInput }} pr-14" placeholder="Re-type new password">
                                    <button type="button" data-pw-toggle="adminUserForceConfirmPassword" class="absolute right-2 top-1/2 -translate-y-1/2 px-1.5 py-1 text-[0.68rem] font-semibold text-slate-500 hover:text-green-700">Show</button>
                                </div>
                            </div>
                            <x-password-checklist for="adminUserForceNewPassword" />
                            <label class="flex items-start gap-2 text-[0.75rem] text-slate-700">
                                <input id="adminUserForceRequireChange" type="checkbox" checked class="mt-0.5 rounded border-slate-300 text-green-600 focus:ring-green-200">
                                <span>Ask them to change it at next login</span>
                            </label>
                            <div id="adminUserForceHint" class="hidden rounded-lg border px-3 py-2 text-[0.72rem]"></div>
                            <button type="button" id="adminUserForceSubmit" class="w-full h-10 px-4 rounded-lg bg-rose-600 text-white text-[0.8rem] font-semibold hover:bg-rose-700 transition-colors disabled:opacity-60 disabled:hover:bg-rose-600">Update password</button>
                        </div>
                    </details>

                    {{-- Resend Credentials (collapsed until needed) --}}
                    <details id="adminUserResendCard" class="group rounded-xl border border-slate-200 bg-white">
                        <summary class="flex cursor-pointer items-center gap-3 px-4 py-3 rounded-xl hover:bg-slate-50">
                            <span class="w-8 h-8 shrink-0 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center"><x-lucide-send class="w-[16px] h-[16px]" /></span>
                            <span class="flex-1 min-w-0">
                                <span class="block text-[0.8rem] font-semibold text-slate-900">Resend credentials</span>
                                <span class="block text-[0.72rem] text-slate-500">Email a fresh temporary password.</span>
                            </span>
                            <x-lucide-chevron-down class="w-4 h-4 text-slate-400 transition-transform group-open:rotate-180" />
                        </summary>
                        <div class="px-4 pb-4 pt-1 space-y-2.5">
                            <p class="text-[0.72rem] text-slate-500">Their current password stops working right away.</p>
                            <div>
                                <label for="adminUserResendEmail" class="{{ $umLabel }}">Send to</label>
                                <input id="adminUserResendEmail" type="email" class="{{ $umInput }}" placeholder="name@example.com">
                            </div>
                            <div id="adminUserResendHint" class="hidden rounded-lg border px-3 py-2 text-[0.72rem]"></div>
                            <button type="button" id="adminUserResendSubmit" class="w-full h-10 px-4 rounded-lg bg-amber-600 text-white text-[0.8rem] font-semibold hover:bg-amber-700 transition-colors disabled:opacity-60 disabled:hover:bg-amber-600">Resend credentials</button>
                        </div>
                    </details>
                </div>
                <div class="px-5 py-4 bg-slate-50/70 border-t border-line flex items-center justify-between gap-3 flex-shrink-0">
                    <span class="text-[0.72rem] text-slate-500">Save applies to the role only.</span>
                    <div class="flex items-center gap-2">
                        <button type="button" id="adminUserEditCancel" class="{{ $umBtnGhost }}">Close</button>
                        <button type="submit" id="adminUserEditSave" class="{{ $umBtnPrimary }}" disabled>
                            <span id="adminUserEditSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                            <span>Save role</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    {{-- ══════════ Account status modal ══════════ --}}
    <div id="adminUserStatusOverlay" class="{{ $umOverlay }} z-50" role="dialog" aria-modal="true" aria-labelledby="adminUserStatusTitle">
        <div class="{{ $umModal }} max-w-md overflow-hidden">
            <div class="px-5 py-4 border-b border-line flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <div id="adminUserStatusTitle" class="text-sm font-semibold text-slate-900">Account status</div>
                    <div id="adminUserStatusSubtitle" class="text-[0.75rem] text-slate-500 truncate">Choose what this account can do.</div>
                </div>
                <button type="button" id="adminUserStatusClose" aria-label="Close" class="{{ $umClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div class="p-5">
                <div id="adminUserStatusError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700"></div>
                <form id="adminUserStatusForm" class="space-y-4">
                    <div class="space-y-2" role="radiogroup" aria-label="Account status">
                        <label class="{{ $umStatusCard }} has-[:checked]:border-green-500 has-[:checked]:bg-green-50">
                            <input type="radio" name="adminUserStatusChoice" value="active" class="mt-1 text-green-600 focus:ring-green-300">
                            <span><span class="block text-[0.82rem] font-semibold text-slate-900">Active</span><span class="block text-[0.72rem] text-slate-500">Can sign in and use the system normally.</span></span>
                        </label>
                        <label class="{{ $umStatusCard }} has-[:checked]:border-rose-400 has-[:checked]:bg-rose-50">
                            <input type="radio" name="adminUserStatusChoice" value="suspended" class="mt-1 text-rose-600 focus:ring-rose-300">
                            <span><span class="block text-[0.82rem] font-semibold text-slate-900">Suspended</span><span class="block text-[0.72rem] text-slate-500">Blocked from signing in until you restore them.</span></span>
                        </label>
                        <label class="{{ $umStatusCard }} has-[:checked]:border-amber-400 has-[:checked]:bg-amber-50">
                            <input type="radio" name="adminUserStatusChoice" value="inactive" class="mt-1 text-amber-600 focus:ring-amber-300">
                            <span><span class="block text-[0.82rem] font-semibold text-slate-900">Inactive</span><span class="block text-[0.72rem] text-slate-500">Not yet in use. Can be activated at any time.</span></span>
                        </label>
                    </div>
                    <div class="flex items-center justify-end gap-2">
                        <button type="button" id="adminUserStatusCancel" class="{{ $umBtnGhost }}">Cancel</button>
                        <button type="submit" id="adminUserStatusSave" class="{{ $umBtnPrimary }}">
                            <span id="adminUserStatusSpinner" class="hidden w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                            <span>Update status</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- ══════════ Dependents drawer ══════════ --}}
    <div id="adminDependentsOverlay" class="hidden fixed inset-0 z-[80] bg-slate-900/50 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="adminDependentsTitle">
        <div id="adminDependentsDrawer" class="absolute inset-y-0 right-0 w-full max-w-lg bg-white border-l border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)] transform translate-x-full transition-transform duration-200 ease-out">
            <div class="px-5 py-4 border-b border-line flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <div id="adminDependentsTitle" class="text-sm font-semibold text-slate-900 truncate">Dependents</div>
                    <div id="adminDependentsSubtitle" class="text-[0.75rem] text-slate-500 truncate">Loading…</div>
                </div>
                <button type="button" id="adminDependentsClose" aria-label="Close" class="{{ $umClose }}"><x-lucide-x class="w-[18px] h-[18px]" /></button>
            </div>
            <div id="adminDependentsBody" class="p-5">
                <div id="adminDependentsListView"></div>
                <div id="adminDependentsDetailView" class="hidden"></div>
            </div>
        </div>
    </div>
</div>

<template id="adminManageUserIconArrowLeft">
    <x-lucide-arrow-left class="w-[18px] h-[18px]" />
</template>

<script>
    ;(function () {
        var iconArrowLeft = (function () {
            var tpl = document.getElementById('adminManageUserIconArrowLeft')
            return tpl ? String(tpl.innerHTML || '').trim() : ''
        })()

        // ───────────── State ─────────────
        // users === null means "not loaded yet" (skeleton rows); [] means loaded but empty.
        // loadError is the third outcome - the fetch itself failed - and must never
        // leave the skeleton rows on screen forever.
        var state = { users: null, q: '', role: '', status: '', sort: 'created_desc', page: 1, perPage: 10, loading: false, loadError: false }

        var ROLE_LABELS = {
            admin: 'Admin',
            doctor: 'Doctor',
            receptionist: 'Receptionist',
            triage_staff: 'Triage Staff',
            laboratory_personnel: 'Lab Personnel',
            patient: 'Patient'
        }
        var ROLE_HINTS = {
            admin: 'Full access to system management.',
            doctor: 'Consultations, schedules and patient records.',
            receptionist: 'Patient registration, appointments, queue and payments.',
            triage_staff: 'Registers patients and manages patient records.',
            laboratory_personnel: 'Laboratory, ultrasound and X-ray records.',
            patient: 'Patient portal account.'
        }
        var STATUS_STYLES = {
            active: { pill: 'bg-green-50 text-green-700 border-green-100', dot: 'bg-green-500', label: 'Active' },
            inactive: { pill: 'bg-amber-50 text-amber-700 border-amber-100', dot: 'bg-amber-500', label: 'Inactive' },
            suspended: { pill: 'bg-rose-50 text-rose-700 border-rose-100', dot: 'bg-rose-500', label: 'Suspended' }
        }

        // Selected chip is soft green so solid green stays reserved for the primary action.
        var CHIP_ON = ['bg-green-50', 'text-green-700', 'border-green-300']
        var CHIP_OFF = ['bg-white', 'text-slate-600', 'border-slate-200', 'hover:bg-slate-50']
        var STAT_ON = ['ring-2', 'ring-green-500/40', 'border-green-300']

        // ───────────── Element refs ─────────────
        var form = document.getElementById('adminCreateUserForm')
        var submitBtn = document.getElementById('adminCreateUserSubmit')
        var submitSpinner = document.getElementById('adminCreateUserSpinner')
        var submitLabel = document.getElementById('adminCreateUserSubmitLabel')
        var inviteOverlay = document.getElementById('adminUserInviteOverlay')
        var inviteOpen = document.getElementById('adminUserInviteOpen')
        var inviteClose = document.getElementById('adminUserInviteClose')
        var inviteCancel = document.getElementById('adminUserInviteCancel')
        var newEmail = document.getElementById('admin_new_email')
        var newRole = document.getElementById('admin_new_role')
        var newRoleHint = document.getElementById('adminNewRoleHint')
        var inviteError = document.getElementById('adminUserInviteError')
        var newRolePasswordGroup = document.getElementById('adminNewRolePasswordGroup')
        var newRolePassword = document.getElementById('admin_new_role_password')

        var confirmOverlay = document.getElementById('adminUserConfirmOverlay')
        var confirmMessage = document.getElementById('adminUserConfirmMessage')
        var confirmOk = document.getElementById('adminUserConfirmOk')
        var confirmCancel = document.getElementById('adminUserConfirmCancel')
        var confirmResolver = null

        var searchInput = document.getElementById('admin_user_search')
        var searchClear = document.getElementById('adminUserSearchClear')
        var sortSelect = document.getElementById('admin_user_sort')
        var perPageSelect = document.getElementById('adminUserPerPage')
        var refreshBtn = document.getElementById('adminUserRefreshBtn')

        var dependentsOverlay = document.getElementById('adminDependentsOverlay')
        var dependentsDrawer = document.getElementById('adminDependentsDrawer')
        var dependentsClose = document.getElementById('adminDependentsClose')
        var dependentsTitle = document.getElementById('adminDependentsTitle')
        var dependentsSubtitle = document.getElementById('adminDependentsSubtitle')
        var dependentsListView = document.getElementById('adminDependentsListView')
        var dependentsDetailView = document.getElementById('adminDependentsDetailView')
        var dependentsParentUserId = null
        var dependentsCache = []

        var userEditOverlay = document.getElementById('adminUserEditOverlay')
        var userEditClose = document.getElementById('adminUserEditClose')
        var userEditCancel = document.getElementById('adminUserEditCancel')
        var userEditForm = document.getElementById('adminUserEditForm')
        var userEditError = document.getElementById('adminUserEditError')
        var userEditSubtitle = document.getElementById('adminUserEditSubtitle')
        var userEditAvatar = document.getElementById('adminUserEditAvatar')
        var userEditRole = document.getElementById('adminUserEditRole')
        var userEditPasswordGroup = document.getElementById('adminUserEditPasswordGroup')
        var userEditPassword = document.getElementById('adminUserEditPassword')
        var userEditSave = document.getElementById('adminUserEditSave')
        var userEditSpinner = document.getElementById('adminUserEditSpinner')
        var editingOriginalRole = null
        var editSubmitting = false

        var userForcePassCard = document.getElementById('adminUserForcePassCard')
        var userResendCard = document.getElementById('adminUserResendCard')
        var userForceNewPassword = document.getElementById('adminUserForceNewPassword')
        var userForceConfirmPassword = document.getElementById('adminUserForceConfirmPassword')
        var userForceRequireChange = document.getElementById('adminUserForceRequireChange')
        var userForceHint = document.getElementById('adminUserForceHint')
        var userForceSubmit = document.getElementById('adminUserForceSubmit')
        var userResendEmail = document.getElementById('adminUserResendEmail')
        var userResendHint = document.getElementById('adminUserResendHint')
        var userResendSubmit = document.getElementById('adminUserResendSubmit')

        var userStatusOverlay = document.getElementById('adminUserStatusOverlay')
        var userStatusClose = document.getElementById('adminUserStatusClose')
        var userStatusCancel = document.getElementById('adminUserStatusCancel')
        var userStatusForm = document.getElementById('adminUserStatusForm')
        var userStatusError = document.getElementById('adminUserStatusError')
        var userStatusSubtitle = document.getElementById('adminUserStatusSubtitle')
        var userStatusSave = document.getElementById('adminUserStatusSave')
        var userStatusSpinner = document.getElementById('adminUserStatusSpinner')

        var editingUserId = null
        // Kept alongside the id so a confirmation dialog can name the account.
        var editingUser = null
        var statusUserId = null
        var submitting = false

        // ───────────── Small helpers ─────────────
        function escapeHtml(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;')
        }

        function cap(s) {
            var v = String(s == null ? '' : s)
            return v.charAt(0).toUpperCase() + v.slice(1)
        }

        function roleLabel(role) {
            var key = String(role || '').toLowerCase()
            return ROLE_LABELS[key] || (key ? cap(key.replace(/_/g, ' ')) : 'None')
        }

        function showUserError(message) {
            if (message && typeof showToast === 'function') showToast(message, 'error')
        }

        function showUserSuccess(message) {
            if (message && typeof showToast === 'function') showToast(message, 'success')
        }

        function showInlineBox(el, message) {
            if (!el) return
            el.textContent = message || ''
            el.classList.toggle('hidden', !message)
        }

        // Dialogs move focus inside on open and hand it back on close, so a
        // keyboard or screen-reader user is never left behind the overlay.
        var lastFocused = null

        function openOverlay(el, focusTarget) {
            if (!el) return
            lastFocused = document.activeElement
            el.classList.remove('hidden')
            el.classList.add('flex')
            if (focusTarget && focusTarget.focus) {
                try { focusTarget.focus() } catch (_) {}
            }
        }

        function closeOverlay(el) {
            if (!el) return
            el.classList.add('hidden')
            el.classList.remove('flex')
            if (lastFocused && lastFocused.isConnected && document.activeElement !== lastFocused) {
                try { lastFocused.focus() } catch (_) {}
            }
            lastFocused = null
        }

        function isOpen(el) {
            return !!el && !el.classList.contains('hidden')
        }

        function formatUserFullName(user) {
            if (!user) return ''
            var parts = []
            if (user.firstname) parts.push(String(user.firstname))
            if (user.middlename) parts.push(String(user.middlename))
            if (user.lastname) parts.push(String(user.lastname))
            // Rows opened from the table supply a precomposed `name` (the API
            // record is not fetched for the edit modal), so fall back to it
            // rather than returning empty and making callers show the email.
            return parts.join(' ').trim() || String(user.name || '').trim()
        }

        function initialsFor(user) {
            var name = formatUserFullName(user) || String((user && user.email) || '')
            var words = name.split(/[\s@._-]+/).filter(Boolean)
            var out = words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('').toUpperCase()
            return out || '?'
        }

        function apiResult(response) {
            return response.json().then(function (data) {
                return { ok: response.ok, status: response.status, data: data }
            }).catch(function () {
                return { ok: response.ok, status: response.status, data: null }
            })
        }

        // 422s carry per-field messages from Laravel; prefer those over a
        // generic "Failed to ..." so validation explains itself.
        function apiErrorMessage(result, fallback) {
            var data = result ? result.data : null
            if (data && data.errors) {
                var key = Object.keys(data.errors)[0]
                if (key && data.errors[key] && data.errors[key][0]) return String(data.errors[key][0])
            }
            if (data && data.message) return String(data.message)
            return fallback
        }

        function findUser(userId) {
            var list = state.users || []
            for (var i = 0; i < list.length; i++) {
                if (String(list[i].user_id) === String(userId)) return list[i]
            }
            return null
        }

        // ───────────── Confirm dialog ─────────────
        // The trailing semicolons matter: Blade's JSON directive swallows the
        // newline that follows it, so without them both statements would collapse
        // onto one line and the whole script would fail to parse.
        var CONFIRM_OK_NORMAL = @json($umBtnPrimary);
        var CONFIRM_OK_DANGER = @json($umBtnDanger);

        // `options.danger` switches the confirm button (and its icon chip) to the
        // rose variant for actions that cannot be undone.
        function confirmAction(message, user, options) {
            var danger = !!(options && options.danger)
            return new Promise(function (resolve) {
                if (!confirmOverlay || !confirmMessage || !confirmOk || !confirmCancel) {
                    resolve(window.confirm(message || 'Are you sure?'))
                    return
                }
                confirmMessage.textContent = message || 'Are you sure?'

                if (confirmOk) confirmOk.className = danger ? CONFIRM_OK_DANGER : CONFIRM_OK_NORMAL
                var iconWrap = document.getElementById('adminUserConfirmIconWrap')
                if (iconWrap) {
                    iconWrap.classList.toggle('bg-rose-50', danger)
                    iconWrap.classList.toggle('ring-rose-100', danger)
                    iconWrap.classList.toggle('text-rose-700', danger)
                    iconWrap.classList.toggle('bg-amber-50', !danger)
                    iconWrap.classList.toggle('ring-amber-100', !danger)
                    iconWrap.classList.toggle('text-amber-700', !danger)
                }

                // The optional second argument names the account the action lands
                // on, so a destructive change is never confirmed blind.
                var card = document.getElementById('adminUserConfirmUserCard')
                if (card) {
                    card.classList.toggle('hidden', !user)
                    if (user) {
                        // `name` covers the rows that only carry a display name.
                        var fullName = formatUserFullName(user) || (user.name || '') || (user.email || '')
                        var words = fullName.split(/\s+/).filter(Boolean)
                        var initials = words.slice(0, 2).map(function (w) { return w.charAt(0) }).join('').toUpperCase()
                        var meta = [user.email || '']
                        if (user.role) {
                            meta.push(String(user.role).replace(/_/g, ' ').replace(/(^|\s)\S/g, function (c) { return c.toUpperCase() }))
                        }
                        var initialsEl = document.getElementById('adminUserConfirmUserInitials')
                        var nameEl = document.getElementById('adminUserConfirmUserName')
                        var metaEl = document.getElementById('adminUserConfirmUserMeta')
                        if (initialsEl) initialsEl.textContent = initials || '?'
                        if (nameEl) nameEl.textContent = fullName
                        if (metaEl) metaEl.textContent = meta.filter(Boolean).join(' \u00b7 ')
                    }
                }

                confirmResolver = resolve
                // Destructive confirms land on Cancel, so Enter cannot confirm by habit.
                openOverlay(confirmOverlay, danger ? confirmCancel : confirmOk)
            })
        }

        function closeConfirm(result) {
            closeOverlay(confirmOverlay)
            if (!result) submitting = false
            var resolver = confirmResolver
            confirmResolver = null
            if (typeof resolver === 'function') {
                resolver(!!result)
            }
        }

        if (confirmOk) confirmOk.addEventListener('click', function () { closeConfirm(true) })
        if (confirmCancel) confirmCancel.addEventListener('click', function () { closeConfirm(false) })
        if (confirmOverlay) {
            confirmOverlay.addEventListener('click', function (e) {
                if (e.target === confirmOverlay) closeConfirm(false)
            })
        }

        // ───────────── Filtering, sorting, paging ─────────────
        function getFiltered() {
            var q = state.q.toLowerCase().trim()
            var list = (state.users || []).filter(function (u) {
                var role = String(u.role || '').toLowerCase()
                var status = String(u.status || 'active').toLowerCase()
                if (state.role && role !== state.role) return false
                if (state.status && status !== state.status) return false
                if (q) {
                    var email = String(u.email || '').toLowerCase()
                    var name = formatUserFullName(u).toLowerCase()
                    var contact = String(u.contact_number || '').toLowerCase()
                    var matches = email.indexOf(q) !== -1 ||
                        name.indexOf(q) !== -1 ||
                        contact.indexOf(q) !== -1 ||
                        ('#' + u.user_id).indexOf(q) !== -1
                    if (!matches) return false
                }
                return true
            })

            var value = state.sort

            // Text sort keys share one comparator; `dir` is 1 ascending, -1 descending.
            var textKey = null
            var dir = 1
            if (value === 'email_asc' || value === 'email_desc') {
                textKey = function (u) { return String(u.email || '').toLowerCase() }
                dir = value === 'email_asc' ? 1 : -1
            } else if (value === 'name_asc' || value === 'name_desc') {
                // Accounts with no name yet sort by email instead of bunching up top.
                textKey = function (u) { return (formatUserFullName(u) || String(u.email || '')).toLowerCase() }
                dir = value === 'name_asc' ? 1 : -1
            } else if (value === 'role_asc') {
                textKey = function (u) { return roleLabel(u.role).toLowerCase() }
            } else if (value === 'status_asc') {
                textKey = function (u) { return String(u.status || 'active').toLowerCase() }
            }

            list.sort(function (a, b) {
                if (textKey) {
                    var ka = textKey(a)
                    var kb = textKey(b)
                    if (ka < kb) return -1 * dir
                    if (ka > kb) return 1 * dir
                    return 0
                }
                var ta = Number(a.created_ts) || 0
                var tb = Number(b.created_ts) || 0
                if (ta < tb) return value === 'created_asc' ? -1 : 1
                if (ta > tb) return value === 'created_asc' ? 1 : -1
                var ia = parseInt(a.user_id, 10) || 0
                var ib = parseInt(b.user_id, 10) || 0
                if (ia < ib) return value === 'created_asc' ? -1 : 1
                if (ia > ib) return value === 'created_asc' ? 1 : -1
                return 0
            })
            return list
        }

        // ───────────── Rendering ─────────────
        function skeletonRows() {
            var row = '<tr class="admin-user-skeleton border-b border-line">' +
                '<td class="py-3.5 px-4 sm:px-5"><div class="flex items-center gap-3"><span class="skeleton w-9 h-9 rounded-full"></span><div class="space-y-1.5"><span class="skeleton h-3 w-32"></span><span class="skeleton h-3 w-40"></span></div></div></td>' +
                '<td class="py-3.5 px-4"><span class="skeleton h-5 w-20"></span></td>' +
                '<td class="py-3.5 px-4"><span class="skeleton h-5 w-16"></span></td>' +
                '<td class="py-3.5 px-4 hidden lg:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                '<td class="py-3.5 px-4 hidden xl:table-cell"><span class="skeleton h-3 w-24"></span></td>' +
                '<td class="py-3.5 px-4 sm:px-5"><span class="skeleton h-8 w-24 ml-auto"></span></td>' +
                '</tr>'
            return row + row + row + row + row
        }

        function emptyRow(title, body, buttonHtml) {
            return '<tr><td colspan="6" class="py-16 text-center"><div class="flex flex-col items-center justify-center gap-2.5 px-4">' +
                '<div class="w-12 h-12 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>' +
                '<div class="text-sm font-semibold text-slate-700">' + title + '</div>' +
                '<div class="text-[0.78rem] text-slate-500 max-w-xs">' + body + '</div>' +
                (buttonHtml || '') +
                '</div></td></tr>'
        }

        function rowHtml(u) {
            var status = String(u.status || 'active').toLowerCase()
            var st = STATUS_STYLES[status] || { pill: 'bg-slate-50 text-slate-600 border-slate-200', dot: 'bg-slate-400', label: cap(status) }
            var fullName = formatUserFullName(u)
            // The name opens the profile view. An account created without a name
            // yet falls back to its email so there is still something to click.
            var nameLabel = fullName || String(u.email || '')
            var nameCell = nameLabel
                ? (typeof window.userProfileLink === 'function'
                    ? (window.userProfileLink(u, u.role, nameLabel) || escapeHtml(nameLabel))
                    : escapeHtml(nameLabel))
                : '<span class="text-slate-400">-</span>'
            var secondary = fullName
                ? escapeHtml(u.email || '')
                : '<span class="text-slate-500">Name not set yet</span>'
            // The search box matches "#<id>", so the id has to be visible or the
            // placeholder promises something the table never shows.
            var idTag = (u.user_id === null || u.user_id === undefined || String(u.user_id) === '')
                ? ''
                : '<span>#' + escapeHtml(u.user_id) + '</span> &middot; '
            var contact = u.contact_number || ''
            var actionBtn = 'h-8 px-3 rounded-lg border text-[0.75rem] font-semibold transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40 '

            return '<tr class="admin-user-row border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors" data-user-id="' + escapeHtml(u.user_id) + '">' +
                '<td class="py-3 px-4 sm:px-5">' +
                    '<div class="flex items-center gap-3 min-w-0">' +
                        '<span class="w-9 h-9 shrink-0 rounded-full ' + (status === 'suspended' ? 'bg-slate-100 text-slate-500 ring-slate-200' : 'bg-brand-soft text-brand ring-green-100') + ' ring-1 text-[0.72rem] font-semibold flex items-center justify-center">' + escapeHtml(initialsFor(u)) + '</span>' +
                        '<div class="min-w-0">' +
                            '<div class="text-[0.82rem] font-semibold text-ink truncate max-w-[220px]">' + nameCell + '</div>' +
                            '<div class="text-[0.72rem] text-slate-500 truncate max-w-[220px]">' + idTag + secondary + '</div>' +
                        '</div>' +
                    '</div>' +
                '</td>' +
                '<td class="py-3 px-4"><span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[0.72rem] font-medium text-slate-700 whitespace-nowrap">' + escapeHtml(roleLabel(u.role)) + '</span></td>' +
                '<td class="py-3 px-4"><span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[0.72rem] font-semibold ' + st.pill + '"><span class="w-1.5 h-1.5 rounded-full ' + st.dot + '"></span>' + escapeHtml(st.label) + '</span></td>' +
                '<td class="py-3 px-4 text-[0.78rem] text-slate-500 hidden lg:table-cell whitespace-nowrap">' + (contact ? escapeHtml(contact) : '<span class="text-slate-300">-</span>') + '</td>' +
                '<td class="py-3 px-4 text-[0.78rem] text-slate-500 hidden xl:table-cell whitespace-nowrap">' + escapeHtml(u.created_at || '-') + '</td>' +
                '<td class="py-3 px-4 sm:px-5">' +
                    '<div class="flex items-center justify-end gap-1.5">' +
                        '<button type="button" data-action="edit" data-user-id="' + escapeHtml(u.user_id) + '" class="' + actionBtn + 'border-slate-200 bg-white text-slate-700 hover:border-green-300 hover:bg-green-50 hover:text-green-700">Manage</button>' +
                        '<button type="button" data-action="menu" data-user-id="' + escapeHtml(u.user_id) + '" aria-label="More actions" title="More actions" aria-haspopup="menu" aria-expanded="false" class="w-8 h-8 inline-flex items-center justify-center rounded-lg border border-transparent text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" class="w-[18px] h-[18px] pointer-events-none" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="12" cy="19" r="1.6"/></svg>' +
                        '</button>' +
                    '</div>' +
                '</td>' +
                '</tr>'
        }

        function renderTable() {
            var tbody = document.getElementById('adminUserTableBody')
            if (!tbody) return

            if (state.loadError) {
                tbody.innerHTML = emptyRow(
                    'Could not load users',
                    'The list could not be fetched. Check your connection and try again.',
                    '<button type="button" data-retry-load class="mt-2 inline-flex items-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors">Try again</button>'
                )
                return
            }

            if (state.users === null) {
                tbody.innerHTML = skeletonRows()
                return
            }

            if (!state.users.length) {
                tbody.innerHTML = emptyRow(
                    'No users yet',
                    'Invite your first user and they will get an email with a temporary password.',
                    '<button type="button" data-open-invite class="' + 'mt-2 inline-flex items-center justify-center h-9 px-4 rounded-lg bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors' + '">Invite user</button>'
                )
                return
            }

            var list = getFiltered()
            if (!list.length) {
                tbody.innerHTML = emptyRow(
                    'No users match your filters',
                    'Try a different search, or clear the filters to see everyone.',
                    '<button type="button" data-clear-filter="all" class="mt-2 inline-flex items-center justify-center h-9 px-4 rounded-lg border border-slate-200 bg-white text-slate-700 text-[0.78rem] font-semibold hover:bg-slate-50 transition-colors">Clear filters</button>'
                )
                return
            }

            var totalPages = Math.max(1, Math.ceil(list.length / state.perPage))
            if (state.page > totalPages) state.page = totalPages
            if (state.page < 1) state.page = 1
            var start = (state.page - 1) * state.perPage
            tbody.innerHTML = list.slice(start, start + state.perPage).map(rowHtml).join('')
        }

        function renderChips() {
            var chips = document.querySelectorAll('#admin_user_role_chips .admin-user-role-chip')
            Array.prototype.forEach.call(chips, function (chip) {
                var on = (chip.getAttribute('data-role-filter') || '') === state.role
                CHIP_ON.forEach(function (c) { chip.classList.toggle(c, on) })
                CHIP_OFF.forEach(function (c) { chip.classList.toggle(c, !on) })
                chip.setAttribute('aria-pressed', on ? 'true' : 'false')
            })
        }

        function renderStatCards() {
            var cards = document.querySelectorAll('.admin-user-stat-card')
            Array.prototype.forEach.call(cards, function (card) {
                var on = (card.getAttribute('data-status-filter') || '') === state.status && state.status !== ''
                STAT_ON.forEach(function (c) { card.classList.toggle(c, on) })
                card.setAttribute('aria-pressed', on ? 'true' : 'false')
            })
        }

        function renderFilterTags() {
            var box = document.getElementById('adminUserActiveFilters')
            if (!box) return
            var tags = []
            var tagClass = 'inline-flex items-center gap-1 rounded-full bg-green-50 border border-green-100 pl-2.5 pr-1 py-0.5 text-green-800 font-medium'
            function tag(label, key) {
                return '<span class="' + tagClass + '">' + escapeHtml(label) +
                    '<button type="button" data-clear-filter="' + key + '" aria-label="Remove filter" class="w-4 h-4 rounded-full inline-flex items-center justify-center text-green-700 hover:bg-green-100">×</button></span>'
            }
            if (state.q.trim()) tags.push(tag('Search: “' + state.q.trim() + '”', 'q'))
            if (state.role) tags.push(tag('Role: ' + roleLabel(state.role), 'role'))
            if (state.status) tags.push(tag('Status: ' + (STATUS_STYLES[state.status] ? STATUS_STYLES[state.status].label : cap(state.status)), 'status'))

            if (!tags.length) {
                box.classList.add('hidden')
                box.classList.remove('flex')
                box.innerHTML = ''
                return
            }
            box.innerHTML = '<span class="text-slate-500">Filtered by</span>' + tags.join('') +
                '<button type="button" data-clear-filter="all" class="ml-1 font-semibold text-slate-500 hover:text-green-700 underline-offset-2 hover:underline">Clear all</button>'
            box.classList.remove('hidden')
            box.classList.add('flex')
        }

        function renderFooter() {
            var countEl = document.getElementById('adminUserResultCount')
            var pagination = document.getElementById('adminUserPagination')
            if (!countEl || !pagination) return

            if (state.loadError) {
                countEl.textContent = 'Could not load users'
                pagination.innerHTML = ''
                return
            }

            if (state.users === null) {
                countEl.textContent = 'Loading users…'
                pagination.innerHTML = ''
                return
            }

            var total = getFiltered().length
            if (!total) {
                countEl.textContent = state.users.length ? '0 of ' + state.users.length + ' users' : 'No users'
                pagination.innerHTML = ''
                return
            }

            var totalPages = Math.max(1, Math.ceil(total / state.perPage))
            var from = (state.page - 1) * state.perPage + 1
            var to = Math.min(state.page * state.perPage, total)
            countEl.textContent = 'Showing ' + from + '–' + to + ' of ' + total + (total === state.users.length ? '' : ' (filtered from ' + state.users.length + ')')

            if (totalPages <= 1) {
                pagination.innerHTML = ''
                return
            }

            var btnBase = 'min-w-[32px] h-8 px-2.5 text-[0.72rem] font-semibold rounded-lg border transition-colors '
            var btnInactive = btnBase + 'border-slate-200 bg-white text-slate-600 hover:bg-green-50 hover:border-green-300 hover:text-green-700 cursor-pointer'
            var btnDisabled = btnBase + 'border-slate-200 bg-white text-slate-300 cursor-default'
            var btnActive = btnBase + 'bg-green-600 text-white border-green-600 shadow-[0_4px_12px_rgba(22,163,74,0.3)]'

            var first = Math.max(1, state.page - 2)
            var last = Math.min(totalPages, first + 4)
            first = Math.max(1, last - 4)

            var html = '<button type="button" class="' + (state.page === 1 ? btnDisabled : btnInactive) + '" data-page="prev"' + (state.page === 1 ? ' disabled' : '') + '>‹ Prev</button>'
            if (first > 1) {
                html += '<button type="button" class="' + btnInactive + '" data-page="1">1</button>'
                if (first > 2) html += '<span class="px-1 text-slate-300">…</span>'
            }
            for (var i = first; i <= last; i++) {
                html += '<button type="button" class="' + (i === state.page ? btnActive : btnInactive) + '" data-page="' + i + '"' + (i === state.page ? ' aria-current="page"' : '') + '>' + i + '</button>'
            }
            if (last < totalPages) {
                if (last < totalPages - 1) html += '<span class="px-1 text-slate-300">…</span>'
                html += '<button type="button" class="' + btnInactive + '" data-page="' + totalPages + '">' + totalPages + '</button>'
            }
            html += '<button type="button" class="' + (state.page === totalPages ? btnDisabled : btnInactive) + '" data-page="next"' + (state.page === totalPages ? ' disabled' : '') + '>Next ›</button>'
            pagination.innerHTML = html
        }

        function renderAll() {
            renderTable()
            renderChips()
            renderStatCards()
            renderFilterTags()
            renderFooter()
            renderCapNotice()
            if (searchClear) {
                var hasQuery = !!state.q
                searchClear.classList.toggle('hidden', !hasQuery)
                searchClear.classList.toggle('inline-flex', hasQuery)
            }
        }

        // The stat cards count every account; the table only holds the most recent
        // slice. Without this the two disagree and it reads as a bug.
        function renderCapNotice() {
            var notice = document.getElementById('adminUserCapNotice')
            if (!notice) return
            var capped = state.users !== null && usersListCap > 0 && state.users.length >= usersListCap
            notice.textContent = capped
                ? 'Showing the ' + usersListCap + ' most recently created accounts. Older accounts are not listed on this page.'
                : ''
            notice.classList.toggle('hidden', !capped)
        }

        // Any filter change goes back to page 1
        function setFilter(key, value) {
            state[key] = value
            state.page = 1
            closeRowMenu()
            renderAll()
        }

        function clearFilter(key) {
            if (key === 'all' || key === 'q') {
                state.q = ''
                if (searchInput) searchInput.value = ''
            }
            if (key === 'all' || key === 'role') state.role = ''
            if (key === 'all' || key === 'status') state.status = ''
            state.page = 1
            renderAll()
        }

        // ───────────── Data loading ─────────────
        function loadUsers() {
            if (typeof window.fetchDashboardData !== 'function') return
            state.loading = true
            state.loadError = false
            if (refreshBtn) {
                var spin = refreshBtn.querySelector('svg')
                if (spin) spin.classList.add('animate-spin')
            }
            window.fetchDashboardData('user-management')
                .then(function (body) {
                    if (!body || !body.ok || !body.data) {
                        // Previously this returned silently, which left the
                        // skeleton rows up forever with no way to recover.
                        state.loadError = true
                        renderAll()
                        return
                    }
                    state.users = body.data.recentUsers || []
                    usersListCap = Number(body.data.usersListCap) || 0
                    updateUserStats(body.data.userStats)
                    renderAll()
                })
                .catch(function () {
                    state.loadError = true
                    renderAll()
                })
                .finally(function () {
                    state.loading = false
                    if (refreshBtn) {
                        var spin2 = refreshBtn.querySelector('svg')
                        if (spin2) spin2.classList.remove('animate-spin')
                    }
                })
        }

        function reloadTable() {
            loadUsers()
        }

        // How many accounts the server actually sent. When the list comes back at
        // the cap, older accounts exist but are not in the table at all - and
        // because search runs in the browser, it cannot reach them either.
        var usersListCap = 0

        // Counters come from the server, so they cover every account rather than
        // just the (capped) rows the table currently has rendered. The raw object
        // is kept for `adminsActive`, which the row menu needs to spot the last
        // administrator.
        var userStats = {}
        function updateUserStats(stats) {
            if (!stats) return
            userStats = stats
            var setStat = function (id, value) {
                var el = document.getElementById(id)
                if (el) el.textContent = String(value == null ? 0 : value)
            }
            setStat('admin_user_stat_new_today', stats.newToday)
            setStat('admin_user_stat_inactive', stats.inactive)
            setStat('admin_user_stat_active', stats.active)
            setStat('admin_user_stat_suspended', stats.suspended)
            setStat('admin_user_stat_total', stats.total)
        }

        function fetchUser(userId) {
            return apiFetch("{{ url('/api/users') }}/" + userId, { method: 'GET' }).then(apiResult)
        }

        // ───────────── Row "more" menu (shared, fixed-position) ─────────────
        var oldMenu = document.getElementById('adminUserRowMenu')
        if (oldMenu && oldMenu.parentNode) oldMenu.parentNode.removeChild(oldMenu)
        var rowMenu = document.createElement('div')
        rowMenu.id = 'adminUserRowMenu'
        rowMenu.className = 'hidden fixed z-[75] w-56 rounded-xl border border-slate-200 bg-white p-1 shadow-[0_12px_40px_rgba(15,23,42,0.16)]'
        rowMenu.setAttribute('role', 'menu')
        document.body.appendChild(rowMenu)
        var menuUserId = null
        // The button that opened the menu, so aria-expanded can be handed back.
        var menuAnchor = null

        function closeRowMenu(restoreFocus) {
            var wasOpen = !rowMenu.classList.contains('hidden')
            rowMenu.classList.add('hidden')
            if (menuAnchor) {
                menuAnchor.setAttribute('aria-expanded', 'false')
                // Only hand focus back when the menu was dismissed deliberately -
                // restoring it on scroll or an outside click would move the page.
                if (restoreFocus && wasOpen && menuAnchor.isConnected) menuAnchor.focus()
            }
            menuAnchor = null
            menuUserId = null
        }

        function openRowMenu(anchor, userId) {
            var u = findUser(userId)
            if (!u) return
            var status = String(u.status || 'active').toLowerCase()
            var role = String(u.role || '').toLowerCase()
            var count = Number(u.children_count) || 0
            var selfId = ''
            try {
                selfId = window.localStorage ? String(window.localStorage.getItem('current_user_id') || '') : ''
            } catch (_) {
                selfId = ''
            }
            var isSelf = selfId !== '' && selfId === String(userId)
            // Only patients own dependents, and a patient with none has nothing
            // to show.
            var showDependents = role === 'patient' || count > 0
            // The server refuses these too (UserController::assertAdministrationStaysReachable).
            // Hiding them here explains why instead of failing after the click.
            var isLastAdmin = role === 'admin' && (userStats.adminsActive <= 1)
            var item = 'w-full flex items-center gap-2.5 rounded-lg px-3 py-2 text-left text-[0.8rem] font-medium transition-colors '
            var note = 'px-3 py-2 text-[0.75rem] text-slate-500 '
            var html = ''

            if (showDependents) {
                html += '<button type="button" data-menu-action="dependents" class="' + item + 'text-slate-700 hover:bg-slate-50">View dependents' +
                    (count > 0 ? '<span class="ml-auto rounded-full bg-slate-100 px-1.5 text-[0.68rem] text-slate-600">' + count + '</span>' : '') + '</button>'
                html += '<div class="my-1 h-px bg-line"></div>'
            }

            if (isSelf) {
                html += '<div class="' + note + '">This is your own account - you cannot suspend it.</div>'
            } else if (isLastAdmin) {
                html += '<div class="' + note + '">Last active administrator - cannot be suspended.</div>'
            } else if (status === 'suspended' || status === 'inactive') {
                html += '<button type="button" data-menu-action="activate" class="' + item + 'text-green-700 hover:bg-green-50">Activate account</button>'
            } else {
                html += '<button type="button" data-menu-action="suspend" class="' + item + 'text-rose-600 hover:bg-rose-50">Suspend account</button>'
            }

            rowMenu.innerHTML = html
            var menuItems = rowMenu.querySelectorAll('button[data-menu-action]')
            Array.prototype.forEach.call(menuItems, function (btn) {
                btn.setAttribute('role', 'menuitem')
            })
            menuUserId = String(userId)
            menuAnchor = anchor
            anchor.setAttribute('aria-expanded', 'true')

            rowMenu.classList.remove('hidden')
            var r = anchor.getBoundingClientRect()
            var menuH = rowMenu.offsetHeight
            var top = r.bottom + 6
            if (top + menuH > window.innerHeight - 8) top = Math.max(8, r.top - menuH - 6)
            rowMenu.style.top = top + 'px'
            rowMenu.style.left = Math.max(8, Math.min(r.right - 224, window.innerWidth - 232)) + 'px'
            if (menuItems.length) menuItems[0].focus()
        }

        // Arrow keys walk the open menu, as a menu is expected to.
        rowMenu.addEventListener('keydown', function (e) {
            if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return
            var items = Array.prototype.slice.call(rowMenu.querySelectorAll('button[data-menu-action]'))
            if (!items.length) return
            e.preventDefault()
            var index = items.indexOf(document.activeElement)
            var next = e.key === 'ArrowDown'
                ? (index + 1) % items.length
                : (index - 1 + items.length) % items.length
            items[next].focus()
        })

        rowMenu.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('button[data-menu-action]') : null
            if (!btn || !menuUserId) return
            var action = btn.getAttribute('data-menu-action')
            var userId = menuUserId
            closeRowMenu()
            if (action === 'dependents') {
                openDependentsDrawer()
                loadDependents(userId)
            } else if (action === 'suspend' || action === 'activate') {
                showUserError('')
                showUserSuccess('')
                fetchUser(userId)
                    .then(function (result) {
                        if (!result.ok || !result.data) {
                            showUserError('Failed to load user details.')
                            return
                        }
                        openUserStatusModal(result.data, action === 'suspend' ? 'suspended' : 'active')
                    })
                    .catch(function () {
                        showUserError('Network error while loading user.')
                    })
            }
        })

        // ───────────── Table + toolbar events ─────────────
        var rootEl = document.getElementById('adminUsersRoot')
        if (rootEl) {
            rootEl.addEventListener('click', function (e) {
                var t = e.target
                if (!t || !t.closest) return

                var actionBtn = t.closest('button[data-action]')
                if (actionBtn) {
                    var userId = actionBtn.getAttribute('data-user-id')
                    var action = actionBtn.getAttribute('data-action')
                    if (action === 'edit') {
                        closeRowMenu()
                        showUserError('')
                        showUserSuccess('')
                        var u = findUser(userId)
                        openUserEditModal({
                            user_id: userId,
                            email: u ? String(u.email || '').toLowerCase() : '',
                            role: u ? String(u.role || '').toLowerCase() : '',
                            // The full name is carried too so the confirm dialog can show who
                            // the change lands on, instead of falling back to the email.
                            name: u ? formatUserFullName(u) : ''
                        })
                    } else if (action === 'menu') {
                        if (menuUserId === String(userId) && !rowMenu.classList.contains('hidden')) {
                            closeRowMenu()
                        } else {
                            openRowMenu(actionBtn, userId)
                        }
                    }
                    e.stopPropagation()
                    return
                }

                var roleChip = t.closest('button[data-role-filter]')
                if (roleChip) {
                    setFilter('role', roleChip.getAttribute('data-role-filter') || '')
                    return
                }

                var statCard = t.closest('button[data-status-filter]')
                if (statCard) {
                    var next = statCard.getAttribute('data-status-filter') || ''
                    // Clicking the selected card again turns the filter off.
                    setFilter('status', next === state.status ? '' : next)
                    return
                }

                var clearBtn = t.closest('button[data-clear-filter]')
                if (clearBtn) {
                    clearFilter(clearBtn.getAttribute('data-clear-filter'))
                    return
                }

                var pageBtn = t.closest('#adminUserPagination button[data-page]')
                if (pageBtn && !pageBtn.disabled) {
                    var p = pageBtn.getAttribute('data-page')
                    var totalPages = Math.max(1, Math.ceil(getFiltered().length / state.perPage))
                    if (p === 'prev') state.page = Math.max(1, state.page - 1)
                    else if (p === 'next') state.page = Math.min(totalPages, state.page + 1)
                    else state.page = parseInt(p, 10) || 1
                    closeRowMenu()
                    renderTable()
                    renderFooter()
                    return
                }

                if (t.closest('[data-retry-load]')) {
                    reloadTable()
                    return
                }

                if (t.closest('[data-open-invite]')) {
                    openInviteModal()
                }
            })
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                setFilter('q', searchInput.value)
            })
        }
        if (searchClear) {
            searchClear.addEventListener('click', function () {
                clearFilter('q')
                if (searchInput) searchInput.focus()
            })
        }
        if (sortSelect) {
            sortSelect.addEventListener('change', function () { setFilter('sort', sortSelect.value) })
        }
        if (perPageSelect) {
            perPageSelect.addEventListener('change', function () {
                state.perPage = parseInt(perPageSelect.value, 10) || 10
                state.page = 1
                renderAll()
            })
        }
        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () { reloadTable() })
        }

        // ───────────── Invite modal ─────────────
        function setSubmitting(isSubmitting) {
            if (submitBtn) submitBtn.disabled = !!isSubmitting
            if (submitSpinner) submitSpinner.classList.toggle('hidden', !isSubmitting)
            if (submitLabel) submitLabel.textContent = isSubmitting ? 'Creating...' : 'Create user'
        }

        function updateRoleHint() {
            if (!newRoleHint || !newRole) return
            newRoleHint.textContent = ROLE_HINTS[newRole.value] || ''
            toggleNewRolePassword()
        }

        // Creating an administrator is privilege escalation, so the acting admin
        // has to re-enter their password - the same rule a role change applies.
        function toggleNewRolePassword() {
            var needed = !!newRole && newRole.value === 'admin'
            if (newRolePasswordGroup) newRolePasswordGroup.classList.toggle('hidden', !needed)
            // Never leave the admin's own password sitting in a hidden field.
            if (!needed && newRolePassword) newRolePassword.value = ''
        }

        function openInviteModal() {
            showInlineBox(inviteError, '')
            // Always open on the least-privilege role rather than whatever was
            // picked last time.
            if (newRole) newRole.value = 'patient'
            if (newRolePassword) newRolePassword.value = ''
            updateRoleHint()
            openOverlay(inviteOverlay, newEmail)
        }

        function closeInviteModal() {
            closeOverlay(inviteOverlay)
        }

        if (inviteOpen) inviteOpen.addEventListener('click', openInviteModal)
        if (inviteClose) inviteClose.addEventListener('click', closeInviteModal)
        if (inviteCancel) inviteCancel.addEventListener('click', closeInviteModal)
        if (inviteOverlay) {
            inviteOverlay.addEventListener('click', function (e) {
                if (e.target === inviteOverlay) closeInviteModal()
            })
        }
        if (newRole) newRole.addEventListener('change', updateRoleHint)

        if (form && !form.hasAttribute('data-submit-bound')) {
            form.setAttribute('data-submit-bound', '1')
            form.addEventListener('submit', function (e) {
                e.preventDefault()

                if (submitting) return
                // Errors belong inside the dialog: a toast can sit behind the
                // overlay and be missed entirely.
                showInlineBox(inviteError, '')
                showUserSuccess('')

                var email = newEmail ? newEmail.value : ''
                var role = newRole ? newRole.value : ''

                if (!email) {
                    showInlineBox(inviteError, 'Email is required.')
                    if (newEmail) newEmail.focus()
                    return
                }

                var body = {
                    email: email,
                    role: role || 'patient'
                }

                if (body.role === 'admin') {
                    var adminPassword = newRolePassword ? String(newRolePassword.value || '') : ''
                    if (!adminPassword) {
                        showInlineBox(inviteError, 'Enter your password to create an administrator account.')
                        if (newRolePassword) newRolePassword.focus()
                        return
                    }
                    // Re-checked on the server; never stored.
                    body.current_password = adminPassword
                }

                // No confirm here: the admin already pressed "Create user", so a
                // second dialog only added a click. Confirms are reserved for
                // destructive actions.
                submitting = true
                setSubmitting(true)
                apiFetch("{{ url('/api/users/invite') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(body)
                })
                    .then(apiResult)
                    .then(function (result) {
                        submitting = false
                        if (!result.ok) {
                            showInlineBox(inviteError, apiErrorMessage(result, 'Failed to create user.'))
                            setSubmitting(false)
                            return
                        }

                        showUserSuccess('Account created and credentials email sent.')
                        if (newEmail) newEmail.value = ''
                        if (newRolePassword) newRolePassword.value = ''
                        closeInviteModal()
                        reloadTable()
                    })
                    .catch(function () {
                        showInlineBox(inviteError, 'Network error while creating user.')
                    })
                    .finally(function () {
                        setSubmitting(false)
                    })
            })
        }

        // ───────────── Edit modal ─────────────
        function refreshEditSave() {
            if (!userEditSave) return
            var changed = !!(userEditRole && editingOriginalRole && userEditRole.value !== editingOriginalRole)
            userEditSave.disabled = editSubmitting || !changed
        }

        function setUserEditSubmitting(isSubmitting) {
            editSubmitting = !!isSubmitting
            if (userEditSpinner) userEditSpinner.classList.toggle('hidden', !isSubmitting)
            refreshEditSave()
        }

        function setUserStatusSubmitting(isSubmitting) {
            if (userStatusSave) userStatusSave.disabled = !!isSubmitting
            if (userStatusSpinner) userStatusSpinner.classList.toggle('hidden', !isSubmitting)
        }

        function openUserEditModal(user) {
            if (!userEditOverlay) return
            editingUserId = user && user.user_id ? String(user.user_id) : null
            editingUser = user || null
            showInlineBox(userEditError, '')
            setUserEditSubmitting(false)

            var name = formatUserFullName(user)
            if (!name) {
                name = user && user.email ? String(user.email) : ('User #' + (user && user.user_id ? user.user_id : ''))
            }
            if (userEditSubtitle) {
                userEditSubtitle.textContent = name + (user && user.email && name !== user.email ? ' · ' + user.email : '')
            }
            if (userEditAvatar) userEditAvatar.textContent = initialsFor(user)

            // Both admin cards start closed and clean on every open.
            if (userForcePassCard) userForcePassCard.open = false
            if (userResendCard) userResendCard.open = false
            if (userResendEmail) userResendEmail.value = user.email || ''
            setCardHint(userForceHint, '', '')
            setCardHint(userResendHint, '', '')
            if (userForceNewPassword) userForceNewPassword.value = ''
            if (userForceConfirmPassword) userForceConfirmPassword.value = ''
            if (typeof window.mhoRefreshPasswordChecklist === 'function') {
                window.mhoRefreshPasswordChecklist('adminUserForceNewPassword')
            }
            // Defaults to on: a forced password is usually temporary credentials.
            if (userForceRequireChange) userForceRequireChange.checked = true

            // Set role and track original
            editingOriginalRole = user && user.role ? String(user.role).toLowerCase() : 'patient'
            if (userEditRole) userEditRole.value = editingOriginalRole
            if (userEditPasswordGroup) userEditPasswordGroup.classList.add('hidden')
            if (userEditPassword) userEditPassword.value = ''
            refreshEditSave()

            openOverlay(userEditOverlay, userEditRole)
        }

        function closeUserEditModal() {
            closeOverlay(userEditOverlay)
            editingUserId = null
            editingUser = null
        }

        if (userEditClose) userEditClose.addEventListener('click', closeUserEditModal)
        if (userEditCancel) userEditCancel.addEventListener('click', closeUserEditModal)
        if (userEditOverlay) {
            userEditOverlay.addEventListener('click', function (e) {
                if (e.target === userEditOverlay) closeUserEditModal()
            })
        }

        if (userEditRole) {
            userEditRole.addEventListener('change', function () {
                if (!userEditPasswordGroup || !editingOriginalRole) return
                var chosen = userEditRole.value
                if (chosen !== editingOriginalRole) {
                    userEditPasswordGroup.classList.remove('hidden')
                } else {
                    userEditPasswordGroup.classList.add('hidden')
                    if (userEditPassword) userEditPassword.value = ''
                }
                refreshEditSave()
            })
        }

        if (userEditForm) {
            userEditForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!editingUserId) return
                if (userEditSave && userEditSave.disabled) return

                showInlineBox(userEditError, '')

                var chosenRole = userEditRole ? userEditRole.value : ''
                var roleChanged = chosenRole && editingOriginalRole && chosenRole !== editingOriginalRole

                // If role changed, verify admin password first
                if (roleChanged) {
                    var adminPassword = userEditPassword ? String(userEditPassword.value || '').trim() : ''
                    if (!adminPassword) {
                        showInlineBox(userEditError, 'Enter your current password to confirm the role change.')
                        if (userEditPassword) userEditPassword.focus()
                        return
                    }

                    setUserEditSubmitting(true)
                    apiFetch("{{ url('/api/users/me/password/verify') }}", {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ current_password: adminPassword })
                    })
                    .then(apiResult)
                    .then(function (result) {
                        if (!result.ok) {
                            var msg = (result.data && result.data.message) ? result.data.message : 'Password verification failed.'
                            showInlineBox(userEditError, msg)
                            setUserEditSubmitting(false)
                            return
                        }
                        // Password verified, confirm before save
                        confirmAction('Change this user\u2019s role to ' + roleLabel(chosenRole) + '?', editingUser, { danger: true })
                            .then(function (confirmed) {
                                if (!confirmed) {
                                    setUserEditSubmitting(false)
                                    return
                                }
                                doSaveUserEdit(chosenRole)
                            })
                    })
                    .catch(function () {
                        showInlineBox(userEditError, 'Network error while verifying password.')
                        setUserEditSubmitting(false)
                    })
                    return
                }

                // No role change: Save is disabled by refreshEditSave() unless the
                // role actually changed, so nothing is left to submit here. The
                // "Save changes to this user?" confirm that used to sit here could
                // never be reached.
            })
        }

        // The two admin cards live inside the edit form, so Enter in their inputs
        // would submit the role form (an empty save) and close the modal
        // mid-action. Swallow it there; the buttons are the only triggers.
        if (userEditForm) {
            userEditForm.addEventListener('keydown', function (e) {
                if (e.key !== 'Enter') return
                var t = e.target
                if (!t || t.tagName !== 'INPUT' || t.type === 'checkbox') return
                if (t.closest && t.closest('#adminUserForcePassCard, #adminUserResendCard')) {
                    e.preventDefault()
                }
            })
        }

        // ── Force Password Change / Resend Credentials (edit modal) ──
        function setCardHint(el, tone, message) {
            if (!el) return
            var tones = {
                error: 'border-red-200 bg-red-50 text-red-700',
                success: 'border-green-200 bg-green-50 text-green-700',
                info: 'border-slate-200 bg-slate-50 text-slate-600'
            }
            el.className = 'rounded-lg border px-3 py-2 text-[0.72rem] ' + (tones[tone] || tones.info)
            el.textContent = message || ''
            el.classList.toggle('hidden', !message)
        }

        // Mirrors the server rule: 8+ chars with upper, lower, number and symbol.
        function validateForcePassword() {
            var value = userForceNewPassword ? String(userForceNewPassword.value || '') : ''
            var again = userForceConfirmPassword ? String(userForceConfirmPassword.value || '') : ''

            if (!value) {
                setCardHint(userForceHint, 'error', 'Enter a new password.')
                return false
            }
            if (value !== again) {
                setCardHint(userForceHint, 'error', 'The two passwords do not match.')
                return false
            }
            if (value.length < 8 || !/[a-z]/.test(value) || !/[A-Z]/.test(value) || !/\d/.test(value) || !/[^A-Za-z0-9]/.test(value)) {
                setCardHint(userForceHint, 'error', 'Use at least 8 characters including uppercase, lowercase, a number and a symbol.')
                return false
            }
            setCardHint(userForceHint, '', '')
            return true
        }

        function submitForcePassword() {
            if (!editingUserId || !validateForcePassword()) return

            var body = {
                password: userForceNewPassword ? String(userForceNewPassword.value || '') : '',
                // Sent on every call, not only when the box is ticked. The
                // endpoint clears is_first_login only when it receives
                // must_change_credentials=false, so omitting the pair left the
                // "must change" flag set and the user was still forced to pick
                // a new password even with the box unchecked.
                is_first_login: userForceRequireChange ? !!userForceRequireChange.checked : false,
                must_change_credentials: userForceRequireChange ? !!userForceRequireChange.checked : false
            }

            if (userForceSubmit) {
                userForceSubmit.disabled = true
                userForceSubmit.textContent = 'Updating...'
            }

            apiFetch("{{ url('/api/users') }}/" + editingUserId, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(body)
            })
                .then(apiResult)
                .then(function (result) {
                    if (!result.ok) {
                        setCardHint(userForceHint, 'error', apiErrorMessage(result, 'Failed to update the password.'))
                        return
                    }
                    if (userForceNewPassword) userForceNewPassword.value = ''
                    if (userForceConfirmPassword) userForceConfirmPassword.value = ''
                    setCardHint(userForceHint, 'success', 'Password updated.')
                    showUserSuccess('Password updated.')
                    reloadTable()
                })
                .catch(function () {
                    setCardHint(userForceHint, 'error', 'Network error while updating the password.')
                })
                .finally(function () {
                    if (userForceSubmit) {
                        userForceSubmit.disabled = false
                        userForceSubmit.textContent = 'Update password'
                    }
                })
        }

        function submitResendCredentials() {
            if (!editingUserId) return

            var email = userResendEmail ? String(userResendEmail.value || '').trim() : ''
            if (!email) {
                setCardHint(userResendHint, 'error', 'Enter the email address to send the credentials to.')
                return
            }

            // Patients have their own endpoint (portal activation rules); staff
            // resets are admin-only and live under /users.
            var url = editingOriginalRole === 'patient'
                ? "{{ url('/api/patients') }}/" + editingUserId + '/resend-credentials'
                : "{{ url('/api/users') }}/" + editingUserId + '/resend-credentials'

            confirmAction('Reset this password and email new credentials?', editingUser, { danger: true }).then(function (confirmed) {
                if (!confirmed) return

                if (userResendSubmit) {
                    userResendSubmit.disabled = true
                    userResendSubmit.textContent = 'Sending...'
                }

                apiFetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ email: email })
                })
                    .then(apiResult)
                    .then(function (result) {
                        // The mail is handed off in the background, so a failure
                        // here is a real one (validation, deleted account) rather
                        // than a slow mail server.
                        if (!result.ok) {
                            setCardHint(userResendHint, 'error', apiErrorMessage(result, 'Failed to resend credentials.'))
                            return
                        }
                        setCardHint(userResendHint, 'success', 'Credentials emailed to ' + email + '.')
                        showUserSuccess('Credentials reset and emailed to ' + email + '.')
                        reloadTable()
                    })
                    .catch(function () {
                        setCardHint(userResendHint, 'error', 'Network error while resending credentials.')
                    })
                    .finally(function () {
                        if (userResendSubmit) {
                            userResendSubmit.disabled = false
                            userResendSubmit.textContent = 'Resend credentials'
                        }
                    })
            })
        }

        // Replacing a sign-in password is destructive and cannot be undone, so it
        // is confirmed first and the dialog names the account it lands on.
        if (userForceSubmit) {
            userForceSubmit.addEventListener('click', function () {
                // Validate before asking, so the confirm is never shown for a form
                // that cannot be submitted anyway.
                if (!editingUserId || !validateForcePassword()) return
                var name = editingUser ? formatUserFullName(editingUser) : ''
                confirmAction('Replace the sign-in password for ' + (name || 'this account') + '?', editingUser, { danger: true }).then(function (confirmed) {
                    if (!confirmed) return
                    submitForcePassword()
                })
            })
        }
        if (userResendSubmit) userResendSubmit.addEventListener('click', submitResendCredentials)

        function doSaveUserEdit(role) {
            // The email is no longer edited here - "Resend credentials" owns that
            // address - so the only thing this form still writes is the role.
            var payload = {}
            if (role && editingOriginalRole && role !== editingOriginalRole) {
                payload.role = role
            }

            if (!Object.keys(payload).length) {
                closeUserEditModal()
                showUserSuccess('No changes to save.')
                return
            }

            apiFetch("{{ url('/api/users') }}/" + editingUserId, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            })
            .then(apiResult)
            .then(function (result) {
                if (!result.ok) {
                    showInlineBox(userEditError, apiErrorMessage(result, 'Failed to update user.'))
                    return
                }

                closeUserEditModal()
                showUserSuccess('User changes saved successfully.')
                reloadTable()
            })
            .catch(function () {
                showInlineBox(userEditError, 'Network error while updating user.')
            })
            .finally(function () {
                setUserEditSubmitting(false)
            })
        }

        // ───────────── Status modal ─────────────
        function getStatusChoice() {
            var checked = document.querySelector('input[name="adminUserStatusChoice"]:checked')
            return checked ? checked.value : ''
        }

        function setStatusChoice(value) {
            var inputs = document.querySelectorAll('input[name="adminUserStatusChoice"]')
            Array.prototype.forEach.call(inputs, function (input) {
                input.checked = input.value === value
            })
        }

        // `preselect` lets the row menu open this straight on "Suspended" or
        // "Active", so the common case is a single confirm.
        function openUserStatusModal(user, preselect) {
            if (!userStatusOverlay) return
            statusUserId = user && user.user_id ? String(user.user_id) : null
            showInlineBox(userStatusError, '')
            setUserStatusSubmitting(false)

            var name = formatUserFullName(user)
            if (!name) {
                name = user && user.email ? String(user.email) : ('User #' + (user && user.user_id ? user.user_id : ''))
            }
            if (userStatusSubtitle) {
                userStatusSubtitle.textContent = name
            }
            setStatusChoice(preselect || String(user.status || 'active').toLowerCase())

            openOverlay(userStatusOverlay, document.querySelector('input[name="adminUserStatusChoice"]:checked'))
        }

        function closeUserStatusModal() {
            closeOverlay(userStatusOverlay)
            statusUserId = null
        }

        if (userStatusClose) userStatusClose.addEventListener('click', closeUserStatusModal)
        if (userStatusCancel) userStatusCancel.addEventListener('click', closeUserStatusModal)
        if (userStatusOverlay) {
            userStatusOverlay.addEventListener('click', function (e) {
                if (e.target === userStatusOverlay) closeUserStatusModal()
            })
        }

        if (userStatusForm) {
            userStatusForm.addEventListener('submit', function (e) {
                e.preventDefault()
                if (!statusUserId) return
                if (userStatusSave && userStatusSave.disabled) return

                showInlineBox(userStatusError, '')

                var nextStatus = getStatusChoice()
                if (!nextStatus) {
                    showInlineBox(userStatusError, 'Please select a status.')
                    return
                }

                var target = findUser(statusUserId)
                confirmAction('Set this account to ' + (STATUS_STYLES[nextStatus] ? STATUS_STYLES[nextStatus].label.toLowerCase() : nextStatus) + '?', target, { danger: nextStatus !== 'active' })
                    .then(function (confirmed) {
                        if (!confirmed) return

                        setUserStatusSubmitting(true)

                        apiFetch("{{ url('/api/users') }}/" + statusUserId, {
                            method: 'PUT',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ status: nextStatus })
                        })
                            .then(apiResult)
                            .then(function (result) {
                                if (!result.ok) {
                                    showInlineBox(userStatusError, apiErrorMessage(result, 'Failed to update user status.'))
                                    return
                                }
                                closeUserStatusModal()
                                showUserSuccess('User status updated successfully.')
                                reloadTable()
                            })
                            .catch(function () {
                                showInlineBox(userStatusError, 'Network error while updating user status.')
                            })
                            .finally(function () {
                                setUserStatusSubmitting(false)
                            })
                    })
            })
        }

        // ───────────── Dependents drawer ─────────────
        function computeAge(birthdate) {
            if (!birthdate) return null
            var d = new Date(birthdate)
            if (isNaN(d.getTime())) return null
            var today = new Date()
            var age = today.getFullYear() - d.getFullYear()
            var m = today.getMonth() - d.getMonth()
            if (m < 0 || (m === 0 && today.getDate() < d.getDate())) {
                age--
            }
            return age
        }

        function formatLongDate(dateValue) {
            if (!dateValue) return ''
            var raw = String(dateValue)
            var normalized = raw.split('T')[0]
            var d = new Date(normalized)
            if (isNaN(d.getTime())) {
                d = new Date(raw)
            }
            if (isNaN(d.getTime())) return ''
            try {
                return new Intl.DateTimeFormat('en-US', { month: 'long', day: 'numeric', year: 'numeric' }).format(d)
            } catch (e) {
                var months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']
                return months[d.getMonth()] + ' ' + d.getDate() + ', ' + d.getFullYear()
            }
        }

        function openDependentsDrawer() {
            if (!dependentsOverlay || !dependentsDrawer) return
            dependentsOverlay.classList.remove('hidden')
            document.body.classList.add('overflow-hidden')
            requestAnimationFrame(function () {
                dependentsDrawer.classList.remove('translate-x-full')
            })
        }

        function closeDependentsDrawer() {
            if (!dependentsOverlay || !dependentsDrawer) return
            dependentsDrawer.classList.add('translate-x-full')
            document.body.classList.remove('overflow-hidden')
            setTimeout(function () {
                dependentsOverlay.classList.add('hidden')
            }, 210)
            dependentsParentUserId = null
            dependentsCache = []
            if (dependentsListView) dependentsListView.innerHTML = ''
            if (dependentsDetailView) {
                dependentsDetailView.innerHTML = ''
                dependentsDetailView.classList.add('hidden')
            }
        }

        function setDependentsSubtitle(text) {
            if (dependentsSubtitle) dependentsSubtitle.textContent = text || ''
        }

        function showDependentsListView() {
            if (dependentsDetailView) dependentsDetailView.classList.add('hidden')
            if (dependentsListView) dependentsListView.classList.remove('hidden')
        }

        function showDependentsDetailView() {
            if (dependentsListView) dependentsListView.classList.add('hidden')
            if (dependentsDetailView) dependentsDetailView.classList.remove('hidden')
        }

        function renderDependentsList(dependents) {
            if (!dependentsListView) return
            showDependentsListView()

            if (!Array.isArray(dependents) || dependents.length === 0) {
                dependentsListView.innerHTML =
                    '<div class="rounded-xl border border-slate-200 bg-white px-4 py-12 flex flex-col items-center justify-center gap-2.5"><div class="w-11 h-11 rounded-full bg-brand-soft flex items-center justify-center text-brand"><svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg></div><span class="text-sm font-medium text-slate-500">No dependents found for this user.</span></div>'
                return
            }

            var html = ''
            html += '<div class="flex items-center mb-3">' +
                '<div class="text-[0.85rem] font-semibold text-slate-900">Dependents</div>' +
                '</div>'

            html += '<div class="overflow-x-auto scrollbar-hidden rounded-xl border border-slate-200">' +
                '<table class="min-w-full text-left text-[0.78rem] text-slate-600">' +
                '<thead>' +
                '<tr class="border-b border-slate-200 bg-slate-50 text-[0.72rem] text-slate-500">' +
                '<th class="py-2.5 px-3 font-semibold">Name</th>' +
                '<th class="py-2.5 px-3 font-semibold">Relationship</th>' +
                '<th class="py-2.5 px-3 font-semibold">Age</th>' +
                '<th class="py-2.5 px-3 font-semibold">Status</th>' +
                '<th class="py-2.5 px-3 font-semibold">Actions</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>'

            dependents.forEach(function (d) {
                var name = ((d.firstname || '') + ' ' + (d.lastname || '')).trim()
                if (!name) {
                    name = d.email ? d.email : ('User #' + d.user_id)
                }
                var relationship = d && d.relationship ? String(d.relationship) : ''
                var age = computeAge(d.birthdate)
                var activated = !!d.account_activated
                var statusLabel = activated ? 'Activated' : 'Not activated'
                var statusClass = activated ? 'bg-green-50 text-green-700 border-green-100' : 'bg-amber-50 text-amber-700 border-amber-100'

                html += '<tr class="border-b border-line last:border-0 hover:bg-slate-50/70 transition-colors">' +
                    '<td class="py-3 px-3 text-slate-700">' +
                        '<button type="button" class="text-left font-semibold text-green-700 hover:text-green-800 hover:underline admin-dependent-open" data-dependent-id="' + escapeHtml(d.user_id) + '">' + escapeHtml(name) + '</button>' +
                    '</td>' +
                    '<td class="py-3 px-3 text-slate-500">' + (relationship ? escapeHtml(relationship) : '-') + '</td>' +
                    '<td class="py-3 px-3 text-slate-500">' + (age === null ? '-' : String(age)) + '</td>' +
                    '<td class="py-3 px-3">' +
                        '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[0.68rem] font-semibold border ' + statusClass + '">' + escapeHtml(statusLabel) + '</span>' +
                    '</td>' +
                    '<td class="py-3 px-3">' +
                        '<div class="flex items-center gap-2 flex-wrap">' +
                            '<button type="button" class="text-[0.72rem] font-semibold text-slate-600 hover:text-green-700 admin-dependent-details" data-dependent-id="' + escapeHtml(d.user_id) + '">View details</button>' +
                        '</div>' +
                    '</td>' +
                    '</tr>'
            })

            html += '</tbody></table></div>'
            dependentsListView.innerHTML = html

            var detailsButtons = dependentsListView.querySelectorAll('.admin-dependent-details')
            detailsButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    var dependentId = this.getAttribute('data-dependent-id')
                    if (!dependentId) return
                    showDependentDetails(dependentId)
                })
            })

            // The dependent's name opens that account's own profile page, the same
            // way every other name in the admin tables does. The profile page sits
            // below this drawer (z-70 vs z-80), so step out of the drawer first.
            var nameButtons = dependentsListView.querySelectorAll('.admin-dependent-open')
            nameButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    var dependentId = this.getAttribute('data-dependent-id')
                    if (!dependentId) return
                    var dependent = dependentsCache.filter(function (item) {
                        return item && String(item.user_id) === String(dependentId)
                    })[0] || null
                    closeDependentsDrawer()
                    if (typeof window.openLinkedUserProfile === 'function') {
                        window.openLinkedUserProfile((dependent && dependent.role) || 'patient', dependent, dependentId)
                    } else if (typeof window.openPatientProfilePage === 'function') {
                        window.openPatientProfilePage(dependentId)
                    }
                })
            })
        }

        function renderDependentDetails(user) {
            if (!dependentsDetailView) return

            var fullName = [user.firstname, user.middlename, user.lastname].filter(function (v) { return !!v }).join(' ')
            if (!fullName) fullName = user.email ? user.email : ('User #' + user.user_id)

            var rows = [
                ['Name', fullName || '-'],
                ['Email', user.email || '-'],
                ['Contact', user.contact_number || '-'],
                ['Birthdate', formatLongDate(user.birthdate) || '-'],
                ['Sex', user.sex || '-'],
                ['Barangay', user.barangay_name || '-'],
                ['Address', user.address || '-'],
                ['Relationship', user.relationship || '-'],
                ['Status', user.status ? String(user.status) : '-'],
                ['Activated', user.account_activated ? 'Yes' : 'No']
            ]

            var html = ''
            html += '<div class="flex items-center mb-3">' +
                '<button type="button" class="inline-flex items-center gap-1 text-[0.75rem] font-semibold text-slate-600 hover:text-green-700 admin-dependent-back">' +
                iconArrowLeft +
                'Back</button>' +
                '</div>'

            html += '<div class="rounded-2xl border border-slate-200/70 bg-white overflow-hidden">' +
                '<div class="px-4 py-3 border-b border-line bg-slate-50">' +
                '<div class="text-[0.85rem] font-semibold text-slate-900">Dependent details</div>' +
                '<div class="text-[0.75rem] text-slate-500 mt-0.5 truncate">' + escapeHtml(fullName) + '</div>' +
                '</div>' +
                '<div class="px-4 py-3 space-y-2.5">'

            rows.forEach(function (pair) {
                html += '<div class="grid grid-cols-5 gap-3">' +
                    '<div class="col-span-2 text-[0.75rem] text-slate-500">' + escapeHtml(pair[0]) + '</div>' +
                    '<div class="col-span-3 text-[0.8rem] text-slate-800 break-words">' + escapeHtml(pair[1]) + '</div>' +
                    '</div>'
            })

            html += '</div></div>'

            dependentsDetailView.innerHTML = html
            showDependentsDetailView()

            var backBtn = dependentsDetailView.querySelector('.admin-dependent-back')
            if (backBtn) {
                backBtn.addEventListener('click', function () {
                    renderDependentsList(dependentsCache)
                })
            }
        }

        function showDependentDetails(dependentId) {
            if (!dependentId || !dependentsDetailView) return
            setDependentsSubtitle('Viewing dependent details')
            dependentsDetailView.innerHTML =
                '<div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-[0.78rem] text-slate-600">Loading details…</div>'
            showDependentsDetailView()

            apiFetch("{{ url('/api/users') }}/" + dependentId, { method: 'GET' })
                .then(apiResult)
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        dependentsDetailView.innerHTML =
                            '<div class="rounded-xl border border-red-200 bg-red-50 px-3 py-3 text-[0.78rem] text-red-700">Failed to load dependent details.</div>'
                        return
                    }
                    renderDependentDetails(result.data)
                })
                .catch(function () {
                    dependentsDetailView.innerHTML =
                        '<div class="rounded-xl border border-red-200 bg-red-50 px-3 py-3 text-[0.78rem] text-red-700">Network error while loading dependent details.</div>'
                })
        }

        function loadDependents(userId) {
            if (!userId) return
            dependentsParentUserId = userId
            if (dependentsTitle) dependentsTitle.textContent = 'Dependents'
            setDependentsSubtitle('Loading dependents…')
            if (dependentsListView) {
                dependentsListView.innerHTML =
                    '<div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-[0.78rem] text-slate-600">Loading…</div>'
            }
            showDependentsListView()

            apiFetch("{{ url('/api/users') }}/" + userId + "/dependents", { method: 'GET' })
                .then(apiResult)
                .then(function (result) {
                    if (!result.ok) {
                        setDependentsSubtitle('Failed to load dependents')
                        if (dependentsListView) {
                            dependentsListView.innerHTML =
                                '<div class="rounded-xl border border-red-200 bg-red-50 px-3 py-3 text-[0.78rem] text-red-700">Failed to load dependents.</div>'
                        }
                        return
                    }
                    dependentsCache = Array.isArray(result.data) ? result.data : []
                    setDependentsSubtitle(dependentsCache.length ? (dependentsCache.length + ' dependent(s) found') : 'No dependents')
                    renderDependentsList(dependentsCache)
                })
                .catch(function () {
                    setDependentsSubtitle('Failed to load dependents')
                    if (dependentsListView) {
                        dependentsListView.innerHTML =
                            '<div class="rounded-xl border border-red-200 bg-red-50 px-3 py-3 text-[0.78rem] text-red-700">Network error while loading dependents.</div>'
                    }
                })
        }

        if (dependentsClose) {
            dependentsClose.addEventListener('click', function () {
                closeDependentsDrawer()
            })
        }

        if (dependentsOverlay) {
            dependentsOverlay.addEventListener('click', function (e) {
                if (e.target === dependentsOverlay) {
                    closeDependentsDrawer()
                }
            })
        }

        // ───────────── Global listeners (replaced, never stacked, on each shell show) ─────────────
        if (window.__adminUsersOnKey) document.removeEventListener('keydown', window.__adminUsersOnKey)
        window.__adminUsersOnKey = function (e) {
            if (e.key !== 'Escape') return
            if (isOpen(confirmOverlay)) { closeConfirm(false); return }
            if (!rowMenu.classList.contains('hidden')) { closeRowMenu(true); return }
            if (isOpen(dependentsOverlay)) { closeDependentsDrawer(); return }
            if (isOpen(userEditOverlay)) { closeUserEditModal(); return }
            if (isOpen(userStatusOverlay)) { closeUserStatusModal(); return }
            if (isOpen(inviteOverlay)) { closeInviteModal(); return }
        }
        document.addEventListener('keydown', window.__adminUsersOnKey)

        if (window.__adminUsersOnDocClick) document.removeEventListener('click', window.__adminUsersOnDocClick)
        window.__adminUsersOnDocClick = function (e) {
            if (rowMenu.classList.contains('hidden')) return
            var t = e.target
            if (t && t.closest && (t.closest('#adminUserRowMenu') || t.closest('button[data-action="menu"]'))) return
            closeRowMenu()
        }
        document.addEventListener('click', window.__adminUsersOnDocClick)

        if (window.__adminUsersOnScroll) window.removeEventListener('scroll', window.__adminUsersOnScroll, true)
        window.__adminUsersOnScroll = function () { closeRowMenu() }
        window.addEventListener('scroll', window.__adminUsersOnScroll, true)

        // ───────────── Go ─────────────
        renderAll()
        // Load fresh user data on every shell show (first load + SPA cache hits)
        loadUsers()
    })()
</script>
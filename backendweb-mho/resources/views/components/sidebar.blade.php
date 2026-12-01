@props(['role' => 'admin'])

@php
    $roleKey = strtolower($role ?? 'admin');

    $roleNames = [
        'admin' => 'Admin',
        'doctor' => 'Doctor',
        'receptionist' => 'Receptionist',
        'patient' => 'Patient',
        // Both spellings are valid in the users table; the header renders this
        // one as "Lab Personnel", so the sidebar must not fall back to the
        // ucfirst() default and print "Laboratory" for the same account.
        'laboratory' => 'Lab Personnel',
        'laboratory_personnel' => 'Lab Personnel',
        'triage_staff' => 'Triage Staff',
    ];

    $roleLabel = $roleNames[$roleKey] ?? ucfirst($roleKey);

    // The footer identity block opens the signed-in user's own profile. Admins
    // are the exception: they have no profile page of their own (their account
    // is managed in Admin Management), so theirs stays a plain read-out.
    $canOpenOwnProfile = $roleKey !== 'admin';

    $currentSection = request()->query('section');
    $currentSection = $currentSection ?: 'overview';
    if ($currentSection === 'medical-background-viewer') {
        $currentSection = 'patient-records';
    }

    // ── Nav styles (mock: docs/OPOL - MHO Admin Dashboard (redesign).html) ──
    // The active link carries a styling-free marker class, `sidebar-active-link`,
    // because the sidebar's scroll-into-view logic below and
    // app.blade.php's updateSidebarActive() both have to find it. It used to be
    // `text-green-700`, which no longer matches the white-on-green active pill.
    $navBase = 'relative flex items-center gap-[11px] px-2.5 py-[9px] rounded-[10px] text-[0.875rem] font-medium mb-0.5 transition-colors';
    $navInactive = 'text-sidebar-ink hover:bg-sidebar-hover hover:text-white';
    $navActive = 'sidebar-active-link bg-brand text-white font-semibold shadow-[0_6px_16px_rgba(3,15,9,0.30)]';

    $groupHeaderBase = 'sidebar-group-header flex items-center justify-between gap-2 pt-4 pb-1.5 px-2.5 text-sidebar-label text-[11px] font-semibold';
    $groupLabel = 'sidebar-group-header pt-4 pb-1.5 px-2.5 text-sidebar-label text-[11px] font-semibold';
    $groupToggleBtn = 'inline-flex items-center justify-center w-6 h-6 rounded-md text-sidebar-label transition-colors hover:bg-sidebar-hover hover:text-white';
@endphp

<aside id="sidebar-aside" class="sticky top-0 flex flex-col self-start flex-shrink-0 h-screen bg-sidebar text-sidebar-ink">
<style>
    #sidebar-aside {
        width: 250px;
        transition: width 0.12s ease-in-out;
        overflow: hidden;
        white-space: nowrap;
    }
    #sidebar-aside.sidebar-collapsed {
        width: 68px;
    }

    /* ── Independent scrollable nav area ── */
    #sidebar-aside .sidebar-nav {
        flex: 1;
        overflow-y: auto;
        scrollbar-width: none;
    }
    #sidebar-aside .sidebar-nav::-webkit-scrollbar {
        width: 0;
        height: 0;
    }

    /* ── Bottom section stays pinned at bottom of sidebar ── */
    #sidebar-aside .sidebar-bottom {
        flex-shrink: 0;
    }

    /* ── Nav icons follow the link colour, exactly as the mock does ──
       The markup still carries a leftover `text-green-600` on the active item's
       icon, so this rule has to win over that utility: it targets the element
       directly at a higher specificity, and unlayered CSS also outranks
       Tailwind's layered utilities. */
    #sidebar-aside nav a svg {
        color: inherit;
    }
    #sidebar-aside nav a:focus-visible {
        outline: 2px solid #4ade80;
        outline-offset: 2px;
    }

    /* ── Nav links: icon centered in collapsed sidebar, text fully hidden ── */
    #sidebar-aside.sidebar-collapsed nav a {
        justify-content: center;
        gap: 0;
        padding: 0.6rem 0;
        font-size: 0;
    }
    #sidebar-aside.sidebar-collapsed nav a svg {
        font-size: initial;
        width: 20px;
        height: 20px;
        flex-shrink: 0;
    }

    /* ── Logo header: push toggle to right when expanded; stack when collapsed ── */
    #sidebar-aside:not(.sidebar-collapsed) #sidebarCollapseToggle {
        margin-left: auto;
    }
    #sidebar-aside.sidebar-collapsed .sidebar-logo-wrap {
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        height: auto;
        padding: 1rem 0;
    }

    /* ── Bottom section: center items when collapsed ── */
    #sidebar-aside.sidebar-collapsed .sidebar-bottom {
        padding-left: 0;
        padding-right: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
    }
    #sidebar-aside.sidebar-collapsed .sidebar-bottom > div:first-child {
        justify-content: center;
        padding: 0.5rem;
        width: auto;
        border-radius: 0.75rem;
    }
    #sidebar-aside.sidebar-collapsed .sidebar-bottom > button {
        justify-content: center;
        padding: 0.5rem;
        width: 40px;
        height: 40px;
        margin: 0 auto;
        border-radius: 0.75rem;
    }

    /* ── Hide text/labels when collapsed ── */
    #sidebar-aside.sidebar-collapsed .sidebar-text,
    #sidebar-aside.sidebar-collapsed .sidebar-group-header,
    #sidebar-aside.sidebar-collapsed .sidebar-group-toggle,
    #sidebar-aside.sidebar-collapsed .sidebar-user-details {
        display: none !important;
    }

    /* ── Floating label tooltip shown while collapsed on hover ──
       Light on purpose: it sits against the dark green rail, so a dark tooltip
       would have almost no edge. */
    .sidebar-tooltip {
        position: fixed;
        z-index: 9999;
        background: #ffffff;
        color: #0f1a15;
        font-size: 0.78rem;
        font-weight: 600;
        line-height: 1.2;
        white-space: nowrap;
        padding: 6px 10px;
        border-radius: 8px;
        box-shadow: 0 6px 20px rgba(10, 26, 18, 0.28);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(-50%);
        transition: opacity 0.12s ease, visibility 0.12s ease;
    }
    .sidebar-tooltip.show {
        opacity: 1;
        visibility: visible;
    }

    @media (max-width: 767px) {
        #sidebar-aside {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 50;
            width: min(280px, 86vw);
            max-width: 86vw;
            height: 100vh;
            height: 100dvh;
            transform: translateX(-100%);
            visibility: hidden;
            transition: transform 0.2s ease, visibility 0.2s ease;
            box-shadow: 12px 0 32px rgba(15, 23, 42, 0.22);
        }
        #sidebar-aside.sidebar-collapsed {
            width: min(280px, 86vw);
        }
        body.mobile-sidebar-open #sidebar-aside {
            transform: translateX(0);
            visibility: visible;
        }
        #sidebar-aside #sidebarCollapseToggle {
            display: none;
        }
        body.mobile-sidebar-open #mobileSidebarBackdrop {
            display: block;
        }
    }
</style>

{{-- Logo row is h-16 so its bottom border lines up with the top header --}}
<div class="flex items-center gap-2.5 px-4 h-16 border-b border-white/[0.08] sidebar-logo-wrap">
    {{-- The seal is already a circular mark with its own ring, so it sits on the
         rail bare - the green tile behind it only boxed it in. --}}
    <img src="{{ asset('images/MHOLogoV2.png') }}" alt="OPOL - MHO" class="object-contain w-9 h-9 shrink-0">
    <div class="truncate sidebar-text">
        <div class="font-bold leading-tight text-white text-[15px]">OPOL - MHO</div>
        <div class="text-[11px] font-semibold leading-tight text-sidebar-accent mt-0.5">{{ $roleLabel }}</div>
    </div>
    <button type="button" id="sidebarCollapseToggle" title="Collapse sidebar" aria-expanded="true" aria-label="Toggle sidebar"
        class="inline-flex items-center justify-center w-8 h-8 transition-colors rounded-lg shrink-0 text-sidebar-label hover:bg-sidebar-hover hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-sidebar-accent">
        <x-lucide-chevrons-left id="sidebarCollapseIconExpanded" class="w-[18px] h-[18px]" />
        <x-lucide-chevrons-right id="sidebarCollapseIconCollapsed" class="hidden w-[18px] h-[18px]" />
    </button>
</div>

    <nav class="flex-1 px-3 py-1 overflow-y-auto sidebar-nav scrollbar-hidden">
        @php
            $isDashboardActive = $currentSection === 'overview';
        @endphp

        @if ($roleKey !== 'admin')
            @php
                $mainGroupKey = $roleKey . '-main';
            @endphp

            <div class="{{ $groupHeaderBase }}">
                <div>Main Menu</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="{{ $mainGroupKey }}">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="{{ $mainGroupKey }}">
                <a href="{{ route('dashboard', ['role' => $roleKey]) }}" class="{{ $navBase }} {{ $isDashboardActive ? $navActive : $navInactive }}">
                    <x-lucide-layout-dashboard class="w-[18px] h-[18px] flex-shrink-0 {{ $isDashboardActive ? 'text-green-600' : '' }}" />
                    Dashboard
                </a>
            </div>
        @endif

        @if ($roleKey === 'admin')
            @php
                $isUserManagement = $currentSection === 'user-management';
                $isDoctorManagement = $currentSection === 'doctor-management';
                $isServicesManagement = $currentSection === 'services-management';
                $isMedicinesManagement = $currentSection === 'medicines-management';
                $isLabInventory = $currentSection === 'lab-inventory';
                $isPatientRecords = $currentSection === 'patient-records';
                $isAppointments = $currentSection === 'appointments';
                $isLaboratoryHistory = $currentSection === 'laboratory-history';
                $isReferralsHistory = $currentSection === 'referrals';
                $isVerificationOversight = $currentSection === 'verification-oversight';
                $isReports = $currentSection === 'reports';
                $isStatistics = $currentSection === 'statistics';
                $isBarangayManagement = $currentSection === 'barangay-management';
                $isChatbotManagement = $currentSection === 'chatbot-management';
                $isLogs = $currentSection === 'logs';
                $isSettings = $currentSection === 'settings';
            @endphp

            <div class="{{ $groupHeaderBase }}">
                <div>Main Menu</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="admin-main">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="admin-main">
                <a href="{{ route('dashboard', ['role' => $roleKey]) }}" class="{{ $navBase }} {{ $isDashboardActive ? $navActive : $navInactive }}">
                    <x-lucide-layout-dashboard class="w-[18px] h-[18px] flex-shrink-0 {{ $isDashboardActive ? 'text-green-600' : '' }}" />
                    Dashboard
                </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>Administrative Tools</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="admin-tools">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="admin-tools">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'user-management']) }}" class="{{ $navBase }} {{ $isUserManagement ? $navActive : $navInactive }}">
                    <x-lucide-users class="w-[18px] h-[18px] flex-shrink-0 {{ $isUserManagement ? 'text-green-600' : '' }}" />
                    Users
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'verification-oversight']) }}" class="{{ $navBase }} {{ $isVerificationOversight ? $navActive : $navInactive }}">
                    <x-lucide-user-check class="w-[18px] h-[18px] flex-shrink-0 {{ $isVerificationOversight ? 'text-green-600' : '' }}" />
                    Verification Oversight
                </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>Clinical Management</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="admin-clinical">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="admin-clinical">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'doctor-management']) }}" class="{{ $navBase }} {{ $isDoctorManagement ? $navActive : $navInactive }}">
                    <x-lucide-user-cog class="w-[18px] h-[18px] flex-shrink-0 {{ $isDoctorManagement ? 'text-green-600' : '' }}" />
                    Staff
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'appointments']) }}" class="{{ $navBase }} {{ $isAppointments ? $navActive : $navInactive }}">
                    <x-lucide-calendar class="w-[18px] h-[18px] flex-shrink-0 {{ $isAppointments ? 'text-green-600' : '' }}" />
                    Appointments
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'laboratory-history']) }}" class="{{ $navBase }} {{ $isLaboratoryHistory ? $navActive : $navInactive }}">
                    <x-lucide-flask-conical class="w-[18px] h-[18px] flex-shrink-0 {{ $isLaboratoryHistory ? 'text-green-600' : '' }}" />
                    Laboratory History
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'referrals']) }}" class="{{ $navBase }} {{ $isReferralsHistory ? $navActive : $navInactive }}">
                    <x-lucide-send class="w-[18px] h-[18px] flex-shrink-0 {{ $isReferralsHistory ? 'text-green-600' : '' }}" />
                    Referrals History
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'patient-records']) }}" class="{{ $navBase }} {{ $isPatientRecords ? $navActive : $navInactive }}">
                    <x-lucide-folder-open class="w-[18px] h-[18px] flex-shrink-0 {{ $isPatientRecords ? 'text-green-600' : '' }}" />
                    Patient Records
                </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>Inventory &amp; Services</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="admin-inventory">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="admin-inventory">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'services-management']) }}" class="{{ $navBase }} {{ $isServicesManagement ? $navActive : $navInactive }}">
                    <x-lucide-briefcase-medical class="w-[18px] h-[18px] flex-shrink-0 {{ $isServicesManagement ? 'text-green-600' : '' }}" />
                    Services
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'medicines-management']) }}" class="{{ $navBase }} {{ $isMedicinesManagement ? $navActive : $navInactive }}">
                    <x-lucide-syringe class="w-[18px] h-[18px] flex-shrink-0 {{ $isMedicinesManagement ? 'text-green-600' : '' }}" />
                    Medicines
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'lab-inventory']) }}" class="{{ $navBase }} {{ $isLabInventory ? $navActive : $navInactive }}">
                    <x-lucide-package class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabInventory ? 'text-green-600' : '' }}" />
                    Laboratory Inventory
                </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>System &amp; Analytics</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="admin-system">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="admin-system">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'reports']) }}" class="{{ $navBase }} {{ $isReports ? $navActive : $navInactive }}">
                    <x-lucide-chart-no-axes-combined class="w-[18px] h-[18px] flex-shrink-0 {{ $isReports ? 'text-green-600' : '' }}" />
                    Reports
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'statistics']) }}" class="{{ $navBase }} {{ $isStatistics ? $navActive : $navInactive }}">
                    <x-lucide-chart-pie class="w-[18px] h-[18px] flex-shrink-0 {{ $isStatistics ? 'text-green-600' : '' }}" />
                    Statistics
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'barangay-management']) }}" class="{{ $navBase }} {{ $isBarangayManagement ? $navActive : $navInactive }}">
                    <x-lucide-map-pin class="w-[18px] h-[18px] flex-shrink-0 {{ $isBarangayManagement ? 'text-green-600' : '' }}" />
                    Barangay
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'logs']) }}" class="{{ $navBase }} {{ $isLogs ? $navActive : $navInactive }}">
                    <x-lucide-folder class="w-[18px] h-[18px] flex-shrink-0 {{ $isLogs ? 'text-green-600' : '' }}" />
                    Logs
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'chatbot-management']) }}" class="{{ $navBase }} {{ $isChatbotManagement ? $navActive : $navInactive }}">
                    <x-lucide-bot class="w-[18px] h-[18px] flex-shrink-0 {{ $isChatbotManagement ? 'text-green-600' : '' }}" />
                    Chatbot
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'settings']) }}" class="{{ $navBase }} {{ $isSettings ? $navActive : $navInactive }}">
                    <x-lucide-settings class="w-[18px] h-[18px] flex-shrink-0 {{ $isSettings ? 'text-green-600' : '' }}" />
                    Profile &amp; settings
                </a>
            </div>
        @elseif ($roleKey === 'receptionist')
            @php
                $isReceptionRegister = $currentSection === 'register-patient';
                $isReceptionAppointments = $currentSection === 'book-appointment';
                $isReceptionWalkIns = $currentSection === 'walk-ins';
                $isReceptionQueue = $currentSection === 'queue-management';
                $isReceptionRecordPayments = $currentSection === 'record-payment';
                $isReceptionTreasury = $currentSection === 'treasury';
                $isReceptionVerificationOversight = $currentSection === 'verification-oversight';
                $isReceptionSettings = $currentSection === 'settings-reception';
            @endphp

            <div class="{{ $groupHeaderBase }}">
                <div>Patients &amp; Appointments</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="reception-patients">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="reception-patients">

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'register-patient']) }}" class="{{ $navBase }} {{ $isReceptionRegister ? $navActive : $navInactive }}">
                <x-lucide-user-plus class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionRegister ? 'text-green-600' : '' }}" />
                Patient Records
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'book-appointment']) }}" class="{{ $navBase }} {{ $isReceptionAppointments ? $navActive : $navInactive }}">
                <x-lucide-calendar class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionAppointments ? 'text-green-600' : '' }}" />
                Appointments
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'walk-ins']) }}" class="{{ $navBase }} {{ $isReceptionWalkIns ? $navActive : $navInactive }}">
                <x-lucide-user-check class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionWalkIns ? 'text-green-600' : '' }}" />
                Walk-ins
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'queue-management']) }}" class="{{ $navBase }} {{ $isReceptionQueue ? $navActive : $navInactive }}">
                <x-lucide-list class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionQueue ? 'text-green-600' : '' }}" />
                Queue management
            </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>Billing</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="reception-billing">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="reception-billing">

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'record-payment']) }}" class="{{ $navBase }} {{ $isReceptionRecordPayments ? $navActive : $navInactive }}">
                <x-lucide-credit-card class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionRecordPayments ? 'text-green-600' : '' }}" />
                Record payments
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'treasury']) }}" class="{{ $navBase }} {{ $isReceptionTreasury ? $navActive : $navInactive }}">
                <x-lucide-wallet class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionTreasury ? 'text-green-600' : '' }}" />
                Treasury
            </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>Verification</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="reception-verification">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="reception-verification">

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'verification-oversight']) }}" class="{{ $navBase }} {{ $isReceptionVerificationOversight ? $navActive : $navInactive }}">
                <x-lucide-user-check class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionVerificationOversight ? 'text-green-600' : '' }}" />
                Verification requests
            </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>System</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="reception-system">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="reception-system">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'settings-reception']) }}" class="{{ $navBase }} {{ $isReceptionSettings ? $navActive : $navInactive }}">
                    <x-lucide-settings class="w-[18px] h-[18px] flex-shrink-0 {{ $isReceptionSettings ? 'text-green-600' : '' }}" />
                    Profile &amp; settings
                </a>
            </div>
        @elseif ($roleKey === 'triage_staff')
            @php
                $isTriageRegister = $currentSection === 'register-patient';
                $isTriageSettings = $currentSection === 'settings-triage';
            @endphp

            <div class="{{ $groupHeaderBase }}">
                <div>Patients</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="triage-patients">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="triage-patients">

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'register-patient']) }}" class="{{ $navBase }} {{ $isTriageRegister ? $navActive : $navInactive }}">
                <x-lucide-user-plus class="w-[18px] h-[18px] flex-shrink-0 {{ $isTriageRegister ? 'text-green-600' : '' }}" />
                Patient Records
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'settings-triage']) }}" class="{{ $navBase }} {{ $isTriageSettings ? $navActive : $navInactive }}">
                <x-lucide-settings class="w-[18px] h-[18px] flex-shrink-0 {{ $isTriageSettings ? 'text-green-600' : '' }}" />
                Profile &amp; settings
            </a>
            </div>
        @elseif ($roleKey === 'doctor')
            @php
                $isDoctorSchedule = $currentSection === 'my-schedule';
                $isDoctorConsultation = $currentSection === 'consultation';
                $isDoctorConsultationHistory = $currentSection === 'consultation-history' || $currentSection === 'history' || $currentSection === 'visits';
                $isDoctorReferralHistory = $currentSection === 'referral-history';
                $isDoctorPatientRecords = $currentSection === 'patient-records';
                $isDoctorSettings = $currentSection === 'settings-doctor';
            @endphp

            <div class="{{ $groupLabel }}">Work</div>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'my-schedule']) }}" class="{{ $navBase }} {{ $isDoctorSchedule ? $navActive : $navInactive }}">
                <x-lucide-calendar class="w-[18px] h-[18px] flex-shrink-0 {{ $isDoctorSchedule ? 'text-green-600' : '' }}" />
                My Appointments
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'consultation']) }}" class="{{ $navBase }} {{ $isDoctorConsultation ? $navActive : $navInactive }}">
                <x-lucide-clipboard-list class="w-[18px] h-[18px] flex-shrink-0 {{ $isDoctorConsultation ? 'text-green-600' : '' }}" />
                Consultation
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'consultation-history']) }}" class="{{ $navBase }} {{ $isDoctorConsultationHistory ? $navActive : $navInactive }}">
                <x-lucide-history class="w-[18px] h-[18px] flex-shrink-0 {{ $isDoctorConsultationHistory ? 'text-green-600' : '' }}" />
                Consultation History
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'referral-history']) }}" class="{{ $navBase }} {{ $isDoctorReferralHistory ? $navActive : $navInactive }}">
                <x-lucide-send class="w-[18px] h-[18px] flex-shrink-0 {{ $isDoctorReferralHistory ? 'text-green-600' : '' }}" />
                Referral History
            </a>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'patient-records']) }}" class="{{ $navBase }} {{ $isDoctorPatientRecords ? $navActive : $navInactive }}">
                <x-lucide-folder-open class="w-[18px] h-[18px] flex-shrink-0 {{ $isDoctorPatientRecords ? 'text-green-600' : '' }}" />
                Patient Records
            </a>

            <div class="{{ $groupLabel }}">Settings</div>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'settings-doctor']) }}" class="{{ $navBase }} {{ $isDoctorSettings ? $navActive : $navInactive }}">
                <x-lucide-settings class="w-[18px] h-[18px] flex-shrink-0 {{ $isDoctorSettings ? 'text-green-600' : '' }}" />
                Profile &amp; settings
            </a>
        @elseif ($roleKey === 'patient')
            @php
                $isPatientSettings = $currentSection === 'settings-patient';
            @endphp

            <div class="{{ $groupLabel }}">System</div>

            <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'settings-patient']) }}" class="{{ $navBase }} {{ $isPatientSettings ? $navActive : $navInactive }}">
                <x-lucide-settings class="w-[18px] h-[18px] flex-shrink-0 {{ $isPatientSettings ? 'text-green-600' : '' }}" />
                Profile &amp; settings
            </a>
        @elseif (in_array($roleKey, ['laboratory', 'laboratory_personnel'], true))
            @php
                $isLabRecords = $currentSection === 'records' || $currentSection === 'records-view';
                $isLabResults = $currentSection === 'results' || in_array($currentSection, ['lab-result', 'ultrasound-result', 'xray-result', 'xray-pdf']);
                $isLabLaboratoryRecords = $currentSection === 'laboratory-records';
                $isLabUltrasoundRecords = $currentSection === 'ultrasound-records';
                $isLabXrayRecords = $currentSection === 'xray-records';
                $isLabSettings = $currentSection === 'settings-lab';
                $isLabInventory = $currentSection === 'lab-inventory';
                $isLabInventoryTransaction = $currentSection === 'lab-inventory-transaction';
            @endphp

            <div class="{{ $groupHeaderBase }}">
                <div>Laboratory Work</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="lab-work">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="lab-work">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'records']) }}" class="{{ $navBase }} {{ $isLabRecords ? $navActive : $navInactive }}">
                    <x-lucide-folder-open class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabRecords ? 'text-green-600' : '' }}" />
                    Patient Records
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'results']) }}" class="{{ $navBase }} {{ $isLabResults ? $navActive : $navInactive }}">
                    <x-lucide-clipboard-list class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabResults ? 'text-green-600' : '' }}" />
                    Medical Results
                </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>Departments</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="lab-departments">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="lab-departments">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'laboratory-records']) }}" class="{{ $navBase }} {{ $isLabLaboratoryRecords ? $navActive : $navInactive }}">
                    <x-lucide-flask-conical class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabLaboratoryRecords ? 'text-green-600' : '' }}" />
                    Laboratory
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'ultrasound-records']) }}" class="{{ $navBase }} {{ $isLabUltrasoundRecords ? $navActive : $navInactive }}">
                    <x-lucide-activity class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabUltrasoundRecords ? 'text-green-600' : '' }}" />
                    Ultrasound
                </a>

                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'xray-records']) }}" class="{{ $navBase }} {{ $isLabXrayRecords ? $navActive : $navInactive }}">
                    <x-lucide-scan-line class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabXrayRecords ? 'text-green-600' : '' }}" />
                    X-Ray
                </a>
            </div>

            <div class="{{ $groupHeaderBase }}">
                <div>Inventory</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="lab-inventory-group">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="lab-inventory-group">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'lab-inventory']) }}" class="{{ $navBase }} {{ $isLabInventory ? $navActive : $navInactive }}">
                    <x-lucide-package class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabInventory ? 'text-green-600' : '' }}" />
                    Lab Inventory
                </a>
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'lab-inventory-transaction']) }}" class="{{ $navBase }} {{ $isLabInventoryTransaction ? $navActive : $navInactive }}">
                    <x-lucide-arrow-left-right class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabInventoryTransaction ? 'text-green-600' : '' }}" />
                    Inventory Transactions
                </a>
            </div>

            {{-- ══════════ SEPARATE GROUP: System ══════════ --}}
            <div class="{{ $groupHeaderBase }}">
                <div>System</div>
                <button type="button" class="{{ $groupToggleBtn }} sidebar-group-toggle" data-group="lab-system-group">
                    <x-lucide-chevron-down class="w-4 h-4 sidebar-group-icon-expanded" />
                    <x-lucide-chevron-right class="hidden w-4 h-4 sidebar-group-icon-collapsed" />
                </button>
            </div>
            <div data-group-body="lab-system-group">
                <a href="{{ route('dashboard', ['role' => $roleKey, 'section' => 'settings-lab']) }}" class="{{ $navBase }} {{ $isLabSettings ? $navActive : $navInactive }}">
                    <x-lucide-settings class="w-[18px] h-[18px] flex-shrink-0 {{ $isLabSettings ? 'text-green-600' : '' }}" />
                    Profile &amp; settings
                </a>
            </div>
        @endif
    </nav>

    {{-- Identity + sign-out share one row, as in the mock. The two are siblings
         (not nested) so the sign-out click cannot bubble into the profile one. --}}
    <div class="sidebar-bottom flex items-center gap-2 px-3 pt-3 pb-3 border-t border-white/[0.08]">
        <div @if ($canOpenOwnProfile) id="sidebarProfileButton" role="button" tabindex="0" title="View profile" @endif class="flex items-center gap-2.5 min-w-0 flex-1 p-1 rounded-lg {{ $canOpenOwnProfile ? 'cursor-pointer transition-colors hover:bg-sidebar-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-sidebar-accent' : '' }}">
            <div class="flex items-center justify-center overflow-hidden text-white rounded-full w-9 h-9 bg-brand shrink-0">
                <img id="sidebarUserImage" src="" class="hidden object-cover w-full h-full" alt="Profile">
                <x-lucide-user id="sidebarUserIcon" class="w-[18px] h-[18px]" />
            </div>
            <div class="min-w-0 sidebar-user-details">
                <div id="sidebarUserName" class="text-white font-semibold text-[13px] leading-tight truncate">{{ $roleLabel }}</div>
                <div id="sidebarUserEmail" class="text-[11px] text-sidebar-ink truncate"></div>
            </div>
        </div>
        <button id="sidebarLogoutButton" type="button" data-label="Sign Out" title="Sign Out" aria-label="Sign Out" class="inline-flex items-center justify-center p-1.5 rounded-lg shrink-0 text-sidebar-ink transition-colors hover:bg-sidebar-hover hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-sidebar-accent">
            <x-lucide-log-out class="w-[18px] h-[18px]" />
        </button>
    </div>
</aside>

<!-- z-[90], not z-[80]: while the profile page is open the dashboard header is
     lifted to z-80 so its dropdowns stay reachable, and the header comes later
     in the DOM than this sidebar - at equal z-index the header painted over
     this dialog and its backdrop. A blocking dialog must outrank the lifted
     header, so it sits above it. -->
<div id="sidebarLogoutModal" class="hidden fixed inset-0 z-[90] bg-slate-900/50 backdrop-blur-sm p-4 items-center justify-center">
    <div class="w-full max-w-md rounded-2xl bg-white border border-slate-200 shadow-[0_24px_80px_rgba(15,23,42,0.28)]">
        <div class="px-5 py-4 border-b border-slate-100">
            <div class="text-sm font-semibold text-slate-900">Confirm Sign Out</div>
            <div class="mt-1 text-[0.8rem] text-slate-600">Are you sure you want to log out?</div>
        </div>
        <div class="flex items-center justify-end gap-2 px-5 py-4">
            <button id="sidebarLogoutCancel" type="button" class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-white text-slate-700 text-[0.78rem] font-semibold hover:bg-slate-50 border border-slate-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500/40">
                Cancel
            </button>
            <button id="sidebarLogoutConfirm" type="button" class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-rose-600 text-white text-[0.78rem] font-semibold hover:bg-rose-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-400">
                Sign out
            </button>
        </div>
    </div>
</div>

<script>
    (function () {
        function sidebarApiFetch(path, options) {
            var method = (options && options.method) ? options.method : 'GET'
            var reqHeaders = (options && options.headers) ? Object.assign({}, options.headers) : {}
            reqHeaders['Accept'] = 'application/json'

            var token = null
            try { token = window.localStorage ? window.localStorage.getItem('api_token') : null } catch (_) { token = null }
            if (token) {
                reqHeaders['Authorization'] = 'Bearer ' + token
            }

            if (typeof window.axios === 'function') {
                var config = { method: method, url: path, headers: reqHeaders }
                if (options && options.body && method !== 'GET') {
                    config.data = options.body
                }
                return window.axios(config).then(function (response) {
                    return { ok: true, status: response.status, json: function () { return Promise.resolve(response.data) }, data: response.data }
                }).catch(function (err) {
                    var resp = (err && err.response) ? err.response : { status: 0, data: null }
                    return { ok: false, status: resp.status, json: function () { return Promise.resolve(resp.data) }, data: resp.data }
                })
            }

            // Fallback to native fetch
            var fetchOptions = { method: method, headers: reqHeaders }
            if (options && options.body && method !== 'GET') {
                fetchOptions.body = options.body
            }
            return fetch(path, fetchOptions).then(function (response) {
                return response.json().then(function (data) {
                    return { ok: response.ok, status: response.status, json: function () { return Promise.resolve(data) }, data: data }
                })
            }).catch(function () {
                return { ok: false, status: 0, json: function () { return Promise.resolve(null) }, data: null }
            })
        }

        function formatUserName(user) {
            if (!user) {
                return ''
            }
            var parts = []
            if (user.firstname) parts.push(String(user.firstname))
            if (user.middlename) parts.push(String(user.middlename))
            if (user.lastname) parts.push(String(user.lastname))
            var name = parts.join(' ').trim()
            if (name) {
                return name
            }
            return 'User'
        }

        document.addEventListener('DOMContentLoaded', function () {
            if (window.__sidebarInited) return;
            window.__sidebarInited = true;
            var logoutButton = document.getElementById('sidebarLogoutButton')
            var logoutModal = document.getElementById('sidebarLogoutModal')
            var logoutCancel = document.getElementById('sidebarLogoutCancel')
            var logoutConfirm = document.getElementById('sidebarLogoutConfirm')
            var logoutButtonDefaultHtml = logoutButton ? logoutButton.innerHTML : ''
            var logoutConfirmDefaultHtml = logoutConfirm ? logoutConfirm.innerHTML : ''
            var logoutSubmitting = false

            // The footer identity block opens the signed-in user's own profile
            // page. The element is only rendered for roles that have one, so this
            // is a no-op for admins.
            var profileButton = document.getElementById('sidebarProfileButton')
            if (profileButton) {
                var openOwnProfile = function () {
                    if (typeof window.openOwnProfilePage === 'function') window.openOwnProfilePage()
                }
                profileButton.addEventListener('click', openOwnProfile)
                profileButton.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault()
                        openOwnProfile()
                    }
                })
            }

            function setLogoutSubmittingState(submitting) {
                logoutSubmitting = !!submitting
                if (logoutButton) {
                    logoutButton.disabled = logoutSubmitting
                    logoutButton.classList.toggle('opacity-70', logoutSubmitting)
                    logoutButton.classList.toggle('cursor-not-allowed', logoutSubmitting)
                    logoutButton.innerHTML = logoutSubmitting
                        ? '<span class="inline-flex items-center gap-2"><span class="w-4 h-4 border-2 border-red-300 rounded-full border-t-red-600 animate-spin"></span><span>Signing Out...</span></span>'
                        : logoutButtonDefaultHtml
                }
                if (logoutCancel) {
                    logoutCancel.disabled = logoutSubmitting
                    logoutCancel.classList.toggle('opacity-70', logoutSubmitting)
                    logoutCancel.classList.toggle('cursor-not-allowed', logoutSubmitting)
                }
                if (logoutConfirm) {
                    logoutConfirm.disabled = logoutSubmitting
                    logoutConfirm.classList.toggle('opacity-70', logoutSubmitting)
                    logoutConfirm.classList.toggle('cursor-not-allowed', logoutSubmitting)
                    logoutConfirm.innerHTML = logoutSubmitting
                        ? '<span class="inline-flex items-center gap-2"><span class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span><span>Signing out...</span></span>'
                        : logoutConfirmDefaultHtml
                }
            }

            function closeLogoutModal() {
                if (!logoutModal || logoutSubmitting) return
                logoutModal.classList.add('hidden')
                logoutModal.classList.remove('flex')
            }

            function openLogoutModal() {
                if (!logoutModal || logoutSubmitting) return
                logoutModal.classList.remove('hidden')
                logoutModal.classList.add('flex')
            }

            function doLogout() {
                if (logoutSubmitting) return
                setLogoutSubmittingState(true)

                var token = null
                try {
                    token = window.localStorage ? window.localStorage.getItem('api_token') : null
                } catch (_) {
                    token = null
                }

                // Tell the server before leaving: dropping localStorage alone left
                // the token AND the session cookie alive, so a copied token kept
                // working after "sign out" and the first-login screens stayed
                // reachable. keepalive lets the request finish during the
                // navigation below, and signing out is never blocked on it - if it
                // fails, the local credentials still go.
                if (token) {
                    try {
                        fetch("{{ url('/api/logout') }}", {
                            method: 'POST',
                            headers: { 'Authorization': 'Bearer ' + token, 'Accept': 'application/json' },
                            keepalive: true
                        }).catch(function () {})
                    } catch (_) {}
                }

                try {
                    if (window.localStorage) {
                        window.localStorage.removeItem('api_token')
                        window.localStorage.removeItem('current_user_id')
                        window.localStorage.removeItem('current_user_uuid')
                    }
                } catch (_) {}
                window.location.href = "{{ route('webadmin.login') }}"
            }

            if (logoutButton) {
                logoutButton.addEventListener('click', openLogoutModal)
            }
            if (logoutCancel) {
                logoutCancel.addEventListener('click', closeLogoutModal)
            }
            if (logoutConfirm) {
                logoutConfirm.addEventListener('click', doLogout)
            }
            if (logoutModal) {
                logoutModal.addEventListener('click', function (e) {
                    if (e.target === logoutModal) closeLogoutModal()
                })
            }
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') closeLogoutModal()
            })

            var toggles = document.querySelectorAll('.sidebar-group-toggle')
            toggles.forEach(function (btn) {
                var group = btn.getAttribute('data-group')
                if (!group) {
                    return
                }
                var body = document.querySelector('[data-group-body="' + group + '"]')
                var iconExpanded = btn.querySelector('.sidebar-group-icon-expanded')
                var iconCollapsed = btn.querySelector('.sidebar-group-icon-collapsed')
                var storageKey = 'sidebar_group_' + group
                var collapsed = false
                try {
                    collapsed = window.localStorage ? window.localStorage.getItem(storageKey) === '1' : false
                } catch (_) {
                    collapsed = false
                }
                if (body) {
                    body.classList.toggle('hidden', collapsed)
                }
                if (iconExpanded) iconExpanded.classList.toggle('hidden', collapsed)
                if (iconCollapsed) iconCollapsed.classList.toggle('hidden', !collapsed)
                btn.addEventListener('click', function () {
                    collapsed = !collapsed
                    if (body) {
                        body.classList.toggle('hidden', collapsed)
                    }
                    if (iconExpanded) iconExpanded.classList.toggle('hidden', collapsed)
                    if (iconCollapsed) iconCollapsed.classList.toggle('hidden', !collapsed)
                    try {
                        if (window.localStorage) {
                            window.localStorage.setItem(storageKey, collapsed ? '1' : '0')
                        }
                    } catch (_) {}
                })
            })

            var nameEl = document.getElementById('sidebarUserName')
            var emailEl = document.getElementById('sidebarUserEmail')
            if (!nameEl || !emailEl) {
                return
            }

            var userRef = null
            try {
                userRef = window.localStorage ? window.localStorage.getItem('current_user_uuid') : null
            } catch (_) {
                userRef = null
            }

            if (!userRef) {
                try {
                    userRef = window.localStorage ? window.localStorage.getItem('current_user_id') : null
                } catch (_) {
                    userRef = null
                }
            }

            if (!userRef) return

            try {
                var dashboardLinks = document.querySelectorAll('a[href*="/dashboard/"]')
                dashboardLinks.forEach(function (anchor) {
                    if (!anchor || !anchor.href) return
                    var u = new URL(anchor.href, window.location.origin)
                    var path = String(u.pathname || '').toLowerCase()
                    u.searchParams.delete('user_id')
                    if (!u.searchParams.get('user_uuid')) {
                        u.searchParams.set('user_uuid', String(userRef))
                    }
                    anchor.href = u.toString()
                })
            } catch (_) {}

            sidebarApiFetch("{{ url('/api/users') }}/" + encodeURIComponent(userRef), { method: 'GET' })
                .then(function (response) {
                    return response.json().then(function (data) {
                        return { ok: response.ok, data: data }
                    }).catch(function () {
                        return { ok: response.ok, data: null }
                    })
                })
                .then(function (result) {
                    if (!result.ok || !result.data) {
                        return
                    }
                    var user = result.data
                    nameEl.textContent = formatUserName(user)
                    emailEl.textContent = user && user.email ? String(user.email) : ''

                    var imgEl = document.getElementById('sidebarUserImage')
                    var iconEl = document.getElementById('sidebarUserIcon')
                    if (imgEl && iconEl) {
                        if (user.prof_path_url) {
                            imgEl.src = user.prof_path_url
                            imgEl.classList.remove('hidden')
                            iconEl.classList.add('hidden')
                        } else {
                            imgEl.src = ''
                            imgEl.classList.add('hidden')
                            iconEl.classList.remove('hidden')
                        }
                    }
                })
                .catch(function () {})
        })
    })();

    // ── Sidebar scroll: save on every scroll (throttled) ──
    // Restore is handled in the layout (app.blade.php)
    (function () {
        var nav = document.querySelector('.sidebar-nav');
        if (!nav) return;
        var timer = null;
        nav.addEventListener('scroll', function () {
            if (timer) clearTimeout(timer);
            timer = setTimeout(function () {
                try { window.localStorage.setItem('sidebar_scroll_top', String(nav.scrollTop)); } catch (_) {}
            }, 150);
        });
    })();

    // ── On hover, scroll to active tab ──
    (function () {
        var aside = document.getElementById('sidebar-aside');
        if (!aside) return;
        aside.addEventListener('mouseenter', function () {
            var nav = aside.querySelector('.sidebar-nav');
            if (!nav) return;
            var active = nav.querySelector('a.sidebar-active-link');
            if (!active) return;
            var linkRect = active.getBoundingClientRect();
            var navRect = nav.getBoundingClientRect();
            if (linkRect.top >= navRect.top + 10 && linkRect.bottom <= navRect.bottom - 10) return;
            var targetScroll = (linkRect.top - navRect.top) + nav.scrollTop - navRect.height / 2 + linkRect.height / 2;
            nav.scrollTop = Math.max(0, Math.min(targetScroll, nav.scrollHeight - nav.clientHeight));
        });
    })();

    // ── Manual sidebar retract/show + hover labels while collapsed ──
    (function () {
        var aside = document.getElementById('sidebar-aside');
        var toggle = document.getElementById('sidebarCollapseToggle');
        if (!aside || !toggle || aside.getAttribute('data-sidebar-toggle-bound') === '1') return;
        aside.setAttribute('data-sidebar-toggle-bound', '1');

        var iconExpanded = document.getElementById('sidebarCollapseIconExpanded');
        var iconCollapsed = document.getElementById('sidebarCollapseIconCollapsed');
        var storageKey = 'sidebar_collapsed';
        var collapsed = false;
        try {
            collapsed = window.localStorage ? window.localStorage.getItem(storageKey) === '1' : false;
        } catch (_) {
            collapsed = false;
        }

        // One shared floating tooltip appended to <body> so it is never clipped by the sidebar
        var tooltip = document.querySelector('.sidebar-tooltip');
        if (!tooltip) {
            tooltip = document.createElement('div');
            tooltip.className = 'sidebar-tooltip';
            document.body.appendChild(tooltip);
        }

        function labelFor(el) {
            var explicit = el.getAttribute('data-label');
            if (explicit) return explicit;
            return (el.textContent || '').replace(/\s+/g, ' ').trim();
        }

        function positionTooltip(el) {
            var r = el.getBoundingClientRect();
            tooltip.style.top = (r.top + r.height / 2) + 'px';
            tooltip.style.left = (r.right + 12) + 'px';
        }

        function bindHoverLabel(el) {
            if (!el || el.getAttribute('data-label-bound') === '1') return;
            el.setAttribute('data-label-bound', '1');
            el.addEventListener('mouseenter', function () {
                if (!aside.classList.contains('sidebar-collapsed')) return;
                var label = labelFor(el);
                if (!label) return;
                tooltip.textContent = label;
                positionTooltip(el);
                tooltip.classList.add('show');
            });
            el.addEventListener('mousemove', function () {
                if (!aside.classList.contains('sidebar-collapsed')) return;
                positionTooltip(el);
            });
            el.addEventListener('mouseleave', function () {
                tooltip.classList.remove('show');
            });
            el.addEventListener('click', function () {
                tooltip.classList.remove('show');
            });
        }

        function applyCollapsed(c) {
            var compact = c && !window.matchMedia('(max-width: 767px)').matches;
            aside.classList.toggle('sidebar-collapsed', compact);
            if (iconExpanded) iconExpanded.classList.toggle('hidden', compact);
            if (iconCollapsed) iconCollapsed.classList.toggle('hidden', !compact);
            toggle.setAttribute('title', compact ? 'Expand sidebar' : 'Collapse sidebar');
            toggle.setAttribute('aria-expanded', String(!compact));
            tooltip.classList.remove('show');
            aside.querySelectorAll('nav a').forEach(bindHoverLabel);
            var logoutBtn = document.getElementById('sidebarLogoutButton');
            if (logoutBtn) bindHoverLabel(logoutBtn);
        }

        applyCollapsed(collapsed);
        var viewportQuery = window.matchMedia('(max-width: 767px)');
        var handleViewportChange = function () { applyCollapsed(collapsed); };
        if (viewportQuery.addEventListener) {
            viewportQuery.addEventListener('change', handleViewportChange);
        } else if (viewportQuery.addListener) {
            viewportQuery.addListener(handleViewportChange);
        }

        toggle.addEventListener('click', function () {
            collapsed = !collapsed;
            applyCollapsed(collapsed);
            try {
                if (window.localStorage) window.localStorage.setItem(storageKey, collapsed ? '1' : '0');
            } catch (_) {}
        });
    })();
</script>
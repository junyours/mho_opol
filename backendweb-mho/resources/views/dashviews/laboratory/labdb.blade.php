@php
    $sectionKey = $section ?? 'overview';
    $viewId = request()->query('view');
    $resultType = request()->query('type');
    $sectionTitles = [
        'records' => $viewId ? 'Patient Record' : 'Patient Records',
        'view-details' => 'Patient Record Details',
        'results' => 'Results',
        'laboratory-records' => 'Laboratory Records',
        'ultrasound-records' => 'Ultrasound Records',
        'xray-records' => 'X-Ray Records',
        'lab-result' => 'Laboratory Result',
        'ultrasound-result' => 'Ultrasound Result',
        'xray-result' => 'X-Ray Result',
        'xray-pdf' => 'X-Ray Report',
        'lab-inventory' => 'Laboratory Inventory',
        'lab-inventory-transaction' => 'Inventory Transaction',
        'settings-lab' => 'Settings',
    ];
    $sectionTitle = $sectionKey === 'overview'
        ? 'Dashboard'
        : ($sectionTitles[$sectionKey] ?? 'Laboratory workspace');
    $dashUrl = route('dashboard', ['role' => 'laboratory']);
@endphp

<nav data-header-breadcrumb aria-label="Breadcrumb" class="flex items-center gap-2 min-w-0 text-[0.82rem]">
    @if ($sectionKey === 'overview')
        <span class="font-semibold truncate text-ink" aria-current="page">Dashboard</span>
    @else
        <a href="{{ $dashUrl }}" data-spa-nav="1" class="font-medium transition-colors rounded shrink-0 text-mute hover:text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-bright">Dashboard</a>
        <span class="shrink-0 text-slate-400" aria-hidden="true">/</span>
        <span class="font-semibold truncate text-ink" aria-current="page">{{ $sectionTitle }}</span>
    @endif
</nav>

@if ($sectionKey === 'records' && $viewId)
    @include('dashviews.laboratory.lab_record_view')
@elseif ($sectionKey === 'records')
    @include('dashviews.laboratory.lab_patient_records')
@elseif ($sectionKey === 'view-details' && $viewId)
    @include('dashviews.laboratory.lab_view_details')
@elseif ($sectionKey === 'results' && $viewId && $resultType === 'laboratory')
    @include('dashviews.laboratory.lab_laboratory_result')
@elseif ($sectionKey === 'results' && $viewId && $resultType === 'ultrasound')
    @include('dashviews.laboratory.lab_ultrasound_result')
@elseif ($sectionKey === 'results' && $viewId && $resultType === 'xray')
    @include('dashviews.laboratory.lab_xray_result')
@elseif ($sectionKey === 'results')
    @include('dashviews.laboratory.lab_results')
@elseif ($sectionKey === 'laboratory-records')
    @include('dashviews.laboratory.lab_laboratory_records')
@elseif ($sectionKey === 'ultrasound-records')
    @include('dashviews.laboratory.lab_ultrasound_records')
@elseif ($sectionKey === 'xray-records')
    @include('dashviews.laboratory.lab_xray_records')
@elseif ($sectionKey === 'lab-result')
    @include('dashviews.laboratory.lab_laboratory_result')
@elseif ($sectionKey === 'ultrasound-result')
    @include('dashviews.laboratory.lab_ultrasound_result')
@elseif ($sectionKey === 'xray-result')
    @include('dashviews.laboratory.lab_xray_result')
@elseif ($sectionKey === 'xray-pdf')
    @include('dashviews.laboratory.lab_xray_pdf')
@elseif ($sectionKey === 'lab-inventory')
    @include('dashviews.laboratory.lab_inventory')
@elseif ($sectionKey === 'lab-inventory-transaction')
    @include('dashviews.laboratory.lab_inventory_transaction')
@elseif ($sectionKey === 'settings-lab')
    @include('dashviews.laboratory.lab_settings')
@else
    @include('dashviews.laboratory.lab_dashboard')
@endif
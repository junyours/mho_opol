<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = $request->user();

        $request->validate([
            'status' => ['nullable', 'in:active,inactive'],
            'category' => ['nullable', 'string', 'max:100'],
            'dept' => ['nullable', 'string', 'max:255'],
            'service_type' => ['nullable', 'string', 'max:100'],
            'requires_consultation' => ['nullable', 'boolean'],
            'with_departments' => ['nullable', 'boolean'],
            'anchor_dept' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'sort' => ['nullable', 'in:name_asc,name_desc,price_asc,price_desc,created_desc,created_asc'],
            'search' => ['nullable', 'string', 'max:255'],
            'service_names' => ['nullable', 'string', 'max:500'],
        ]);

        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $sort = strtolower((string) $request->query('sort', 'name_asc'));
        $query = Service::query();

        // Filter by specific service names (comma-separated)
        if ($namesFilter = $request->query('service_names')) {
            $names = array_map('trim', explode(',', $namesFilter));
            $names = array_filter($names);
            if (! empty($names)) {
                $query->whereIn('service_name', $names);
            }
        }

        if ($search = $request->query('search')) {
            $search = trim($search);
            $query->where(function ($q) use ($search) {
                $q->where('service_name', 'like', '%' . $search . '%')
                  ->orWhere('description', 'like', '%' . $search . '%');
            });
        }

        if ($category = $request->query('category')) {
            $query->where('service_category', strtolower(trim($category)));
        }

        // Where a service can be taken: one value or a comma-separated list,
        // e.g. "both,walk_in" for walk-ins and "both,scheduled" for bookings.
        // The receptionist pickers rely on this so their filters apply to the
        // whole catalogue instead of just the page they have already loaded.
        if ($serviceType = $request->query('service_type')) {
            $types = array_map(fn ($v) => strtolower(trim($v)), explode(',', (string) $serviceType));
            $types = array_values(array_intersect(array_filter($types), ['walk_in', 'scheduled', 'both']));

            if (! empty($types)) {
                $query->whereIn('service_type', $types);
            }
        }

        if ($request->has('requires_consultation')) {
            $query->where('requires_consultation', $request->boolean('requires_consultation'));
        }

        if (! $currentUser || $currentUser->role !== 'admin') {
            $query->where('is_active', true);
        } else {
            if ($request->filled('status')) {
                $query->where('is_active', $request->query('status') === 'active');
            } elseif ($request->has('is_active')) {
                $query->where('is_active', $request->boolean('is_active'));
            }
        }

        // The department filter lists the departments left after every other
        // filter has been applied (but not the department filter itself), so
        // it only ever offers options that can actually return services.
        $departments = null;
        if ($request->boolean('with_departments')) {
            $deptQuery = (clone $query);

            // Once a consultation is picked, every other consultation on the same
            // walk-in/booking is pinned to that service's department, so
            // consultations from any other department can never be returned.
            // Dropping them here keeps those departments out of the options too,
            // instead of offering a filter whose only result is an empty list.
            if ($anchorDept = $request->query('anchor_dept')) {
                $deptQuery->where(function ($q) use ($anchorDept) {
                    $q->where('service_category', '!=', 'consultation')
                      ->orWhereRaw('LOWER(TRIM(service_dept)) = ?', [strtolower(trim($anchorDept))]);
                });
            }

            $departments = $deptQuery
                ->whereNotNull('service_dept')
                ->orderBy('service_dept')
                ->pluck('service_dept')
                ->map(fn ($dept) => trim((string) $dept))
                ->filter()
                ->unique(fn ($dept) => mb_strtolower($dept))
                ->values();
        }

        // service_dept is free text, so match it case- and whitespace-insensitively.
        if ($dept = $request->query('dept')) {
            $query->whereRaw('LOWER(TRIM(service_dept)) = ?', [strtolower(trim($dept))]);
        }

        switch ($sort) {
            case 'name_desc':
                $query->orderByDesc('service_name')->orderByDesc('service_id');
                break;
            case 'price_asc':
                $query->orderByRaw('price IS NULL ASC')->orderBy('price')->orderByDesc('service_id');
                break;
            case 'price_desc':
                $query->orderByRaw('price IS NULL ASC')->orderByDesc('price')->orderByDesc('service_id');
                break;
            case 'created_asc':
                $query->orderBy('service_id');
                break;
            case 'created_desc':
                $query->orderByDesc('service_id');
                break;
            case 'name_asc':
            default:
                $query->orderBy('service_name')->orderByDesc('service_id');
                break;
        }

        $paginator = $query->paginate($perPage);

        // The pickers need the departments they can filter on. These come from
        // the filtered catalogue as a whole (built above), not just this page.
        if ($departments !== null) {
            $payload = $paginator->toArray();
            $payload['departments'] = $departments;

            return response()->json($payload);
        }

        return $paginator;
    }

    public function popular(Request $request)
    {
        $currentUser = $request->user();

        $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
            'service_names' => ['nullable', 'string', 'max:500'],
        ]);

        $limit = (int) $request->query('limit', 10);
        if ($limit < 1) {
            $limit = 10;
        }
        if ($limit > 20) {
            $limit = 20;
        }

        $query = Service::query()
            ->leftJoin('appointment_services', 'services.service_id', '=', 'appointment_services.service_id')
            ->select([
                'services.service_id',
                'services.service_name',
                'services.description',
                'services.price',
                'services.duration_minutes',
                'services.is_active',
            ])
            ->selectRaw('COUNT(appointment_services.appointment_id) as usage_count')
            ->groupBy([
                'services.service_id',
                'services.service_name',
                'services.description',
                'services.price',
                'services.duration_minutes',
                'services.is_active',
            ])
            ->orderByDesc('usage_count')
            ->orderBy('services.service_name');

        // Filter by specific service names (comma-separated)
        if ($namesFilter = $request->query('service_names')) {
            $names = array_map('trim', explode(',', $namesFilter));
            $names = array_filter($names);
            if (! empty($names)) {
                $query->whereIn('services.service_name', $names);
            }
        }

        if (! $currentUser || $currentUser->role !== 'admin') {
            $query->where('services.is_active', true);
        }

        return response()->json($query->limit($limit)->get());
    }

    public function store(Request $request)
{
    $currentUser = $request->user();
    if (! $currentUser || $currentUser->role !== 'admin') {
        abort(403);
    }

    $data = $request->validate([
        'service_name' => ['required', 'string'],
        'service_category' => ['nullable', 'in:consultation,laboratory'],
        'service_dept' => ['nullable', 'string', 'max:255'],
        'room_number' => ['nullable', 'string', 'max:255'],
        'requires_consultation' => ['nullable', 'boolean'],
        'service_type' => ['nullable', 'in:walk_in,scheduled,both'],
        'description' => ['nullable', 'string'],
        'price' => ['nullable', 'numeric'],
        'duration_minutes' => ['nullable', 'integer', 'min:1', 'max:480'],

        // NEW
        'default_supplies' => ['nullable', 'array'],
        'default_supplies.*.inventory_id' => ['required_with:default_supplies', 'integer'],
        'default_supplies.*.quantity' => ['nullable', 'integer', 'min:1'],
    ]);

    if (isset($data['service_category']) && $data['service_category'] !== null && $data['service_category'] !== '') {
        $data['service_category'] = strtolower(trim($data['service_category']));
    } else {
        $data['service_category'] = 'consultation';
    }

    // Supplies and the room label belong to laboratory services only:
    // laboratory personnel have no doctor schedule, so the queue board reads
    // the room from the service itself.
    if (($data['service_category'] ?? '') !== 'laboratory') {
        $data['default_supplies'] = null;
        $data['room_number'] = null;
    } else {
        $data['room_number'] = filled($data['room_number'] ?? null) ? trim((string) $data['room_number']) : null;
        $data['default_supplies'] = collect($data['default_supplies'] ?? [])
            ->filter(fn ($row) => !empty($row['inventory_id']))
            ->map(fn ($row) => [
                'inventory_id' => (int) $row['inventory_id'],
                'quantity'     => (int) ($row['quantity'] ?? 1),
            ])
            ->values()
            ->all();
    }

    $service = Service::create($data);

    return response()->json($service, 201);
}
    public function show(Request $request, Service $service)
    {
        $currentUser = $request->user();
        if ($service->is_active === false && $currentUser && $currentUser->role !== 'admin') {
            abort(404);
        }

        return $service;
    }

    public function update(Request $request, Service $service)
{
    $currentUser = $request->user();
    if (! $currentUser || $currentUser->role !== 'admin') {
        abort(403);
    }

    $data = $request->validate([
        'service_name' => ['sometimes', 'string'],
        'service_category' => ['sometimes', 'nullable', 'in:consultation,laboratory'],
        'service_dept' => ['sometimes', 'nullable', 'string', 'max:255'],
        'room_number' => ['sometimes', 'nullable', 'string', 'max:255'],
        'requires_consultation' => ['sometimes', 'nullable', 'boolean'],
        'service_type' => ['sometimes', 'nullable', 'in:walk_in,scheduled,both'],
        'description' => ['sometimes', 'nullable', 'string'],
        'price' => ['sometimes', 'nullable', 'numeric'],
        'duration_minutes' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:480'],
        'is_active' => ['sometimes', 'boolean'],

        // NEW na gi apply nako
        'default_supplies' => ['sometimes', 'array'],
        'default_supplies.*.inventory_id' => ['required_with:default_supplies', 'integer'],
        'default_supplies.*.quantity' => ['nullable', 'integer', 'min:1'],
    ]);

    if (isset($data['service_category']) && $data['service_category'] !== null && $data['service_category'] !== '') {
        $data['service_category'] = strtolower(trim($data['service_category']));
    }

    // Only sync supplies if the request explicitly included them
    if (array_key_exists('default_supplies', $data)) {
        $finalCategory = $data['service_category'] ?? $service->service_category;

        if ($finalCategory !== 'laboratory') {
            // Consultation → clear supplies
            $data['default_supplies'] = null;
        } else {
            $data['default_supplies'] = collect($data['default_supplies'] ?? [])
                ->filter(fn ($row) => !empty($row['inventory_id']))
                ->map(fn ($row) => [
                    'inventory_id' => (int) $row['inventory_id'],
                    'quantity'     => (int) ($row['quantity'] ?? 1),
                ])
                ->values()
                ->all();
        }
    }

    // The room label follows the same rule: laboratory services only.
    if (array_key_exists('room_number', $data)) {
        $roomCategory = $data['service_category'] ?? $service->service_category;

        $data['room_number'] = ($roomCategory === 'laboratory' && filled($data['room_number']))
            ? trim((string) $data['room_number'])
            : null;
    }

    $service->update($data);

    return $service->refresh();
}

    public function destroy(Request $request, Service $service)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role !== 'admin') {
            abort(403);
        }

        $service->delete();

        return response()->json([
            'message' => 'Service deleted',
        ]);
    }

    /**
     * Remove a department from every service tagged with it.
     */
    public function deleteDepartment(Request $request, string $name)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role !== 'admin') {
            abort(403);
        }

        $name = trim($name);
        if ($name === '') {
            return response()->json(['message' => 'Department name is required.'], 422);
        }

        $affected = Service::query()
            ->whereRaw('TRIM(service_dept) = ?', [$name])
            ->update(['service_dept' => null]);

        return response()->json([
            'message' => 'Department removed from '.$affected.' service(s).',
            'affected' => $affected,
        ]);
    }

    /**
     * Departments a patient can book a scheduled consultation in.
     *
     * The booking picker pages through these ten at a time and re-queries on
     * every search change, so the list has to come from the database instead of
     * being sliced on the client. Only consultation services that can actually
     * be booked ahead of time are counted, so a department is never offered for
     * a service the patient would not then be able to select.
     */
    public function departments(Request $request)
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) $request->query('per_page', 10);
        if ($perPage < 1) {
            $perPage = 10;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $query = Service::query()
            ->where('service_category', 'consultation')
            ->where('service_type', 'scheduled')
            ->where('is_active', true)
            ->whereNotNull('service_dept')
            ->whereRaw("TRIM(service_dept) <> ''");

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where('service_dept', 'like', '%'.$search.'%');
        }

        // Grouping in SQL keeps service_count true for the whole catalogue
        // rather than just the current page, and lets the database do the paging.
        $paginator = $query
            ->selectRaw('TRIM(service_dept) as department_name, COUNT(*) as service_count')
            ->groupByRaw('TRIM(service_dept)')
            ->orderByRaw('TRIM(service_dept) ASC')
            ->paginate($perPage);

        $payload = $paginator->toArray();
        $payload['data'] = collect($paginator->items())
            ->map(fn ($row) => [
                'name' => (string) $row->department_name,
                'service_count' => (int) $row->service_count,
            ])
            ->values()
            ->all();

        return response()->json($payload);
    }
}

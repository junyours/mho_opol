<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class BarangayController extends Controller
{
   
    public function index()
    {
        return response()->json([
            'data' => Barangay::options()->values(),
        ]);
    }

    
    public function manage(Request $request)
    {
        $request->validate([
            'type' => ['nullable', 'in:official,custom'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);

        $perPage = (int) $request->query('per_page', 10);
        if ($perPage < 1) {
            $perPage = 10;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $query = Barangay::query()->select([
            'barangay_id',
            'barangay_code',
            'barangay_name',
            'is_official',
        ]);

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($inner) use ($search) {
                $inner->where('barangay_name', 'like', '%' . $search . '%')
                    ->orWhere('barangay_code', 'like', '%' . $search . '%');
            });
        }

        if ($request->query('type') === 'official') {
            $query->where('is_official', true);
        } elseif ($request->query('type') === 'custom') {
            $query->where('is_official', false);
        }

      
        return $query->orderBy('barangay_name')->orderBy('barangay_id')->paginate($perPage);
    }

    
    public function distribution()
    {
        return response()->json([
            'data' => Barangay::patientDistribution()->values(),
        ]);
    }

   
    public function store(Request $request)
    {
        $data = $request->validate([
            'barangay_code' => ['required', 'string', 'max:20', 'unique:barangays,barangay_code'],
            'barangay_name' => ['required', 'string', 'max:255'],
        ]);

        $data['is_official'] = false;

        $barangay = Barangay::create($data);

        Barangay::flushCache();

        return response()->json([
            'message' => 'Barangay added',
            'data' => $barangay,
        ], 201);
    }

    
    public function update(Request $request, Barangay $barangay)
    {
        $data = $request->validate([
            'barangay_code' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('barangays', 'barangay_code')->ignore($barangay->barangay_id, 'barangay_id'),
            ],
            'barangay_name' => ['sometimes', 'string', 'max:255'],
            'is_official' => ['sometimes', 'boolean'],
        ]);

        $barangay->update($data);

        Barangay::flushCache();

        return response()->json([
            'message' => 'Barangay updated',
            'data' => $barangay->refresh(),
        ]);
    }

   
    public function destroy(Barangay $barangay)
    {
        if ($barangay->is_official) {
            return response()->json([
                'message' => 'This is one of the 14 official Opol barangays and cannot be deleted.',
            ], 422);
        }

        $patients = $barangay->patients()->count();

        if ($patients > 0) {
            return response()->json([
                'message' => $patients === 1
                    ? '1 patient is assigned to this barangay. Reassign that patient first.'
                    : $patients . ' patients are assigned to this barangay. Reassign them first.',
            ], 422);
        }

        $barangay->delete();

        Barangay::flushCache();

        return response()->json([
            'message' => 'Barangay deleted',
        ]);
    }
}

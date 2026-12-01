<?php

namespace App\Support;

use App\Models\LabRequest;
use App\Models\Transaction;
use Illuminate\Support\Collection;

/**
 * Attaches the laboratory requests (and their results) that hang off each
 * appointment service of a set of visits.
 *
 * Both the visit endpoints and the consultation-history endpoint hand the
 * service list to the frontend, and both need to know which service has a lab
 * request so a "Lab result" action can be offered.
 */
trait AttachesLabRequests
{
    protected function attachLabRequests(Collection $visits): void
    {
        $appointmentIds = $visits
            ->map(fn (Transaction $visit) => $visit->appointment->appointment_id ?? null)
            ->filter()
            ->unique()
            ->values();

        if ($appointmentIds->isEmpty()) {
            return;
        }

        $labByService = LabRequest::with(['labResult.performedBy', 'requestedBy'])
            ->whereHas('appointmentService', function ($q) use ($appointmentIds) {
                $q->whereIn('appointment_id', $appointmentIds);
            })
            ->get()
            ->groupBy('appointment_service_id');

        $visits->each(function (Transaction $visit) use ($labByService) {
            if (! $visit->appointment) {
                return;
            }
            foreach ($visit->appointment->services as $service) {
                $service->setRelation('labRequests', $labByService->get((int) $service->pivot->id, collect()));
            }
        });
    }
}

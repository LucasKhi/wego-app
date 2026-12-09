<?php

namespace App\Http\Controllers;

use App\Actions\CreateReviewAction;
use App\Http\Requests\StoreIncidentReportRequest;
use App\Http\Requests\StoreReviewRequest;
use App\Models\IncidentReport;
use App\Models\RideTrip;
use Illuminate\Http\RedirectResponse;

class ReviewReportController extends Controller
{
    public function storeReview(
        StoreReviewRequest $request,
        CreateReviewAction $action
    ): RedirectResponse {
        $validated = $request->validated();
        $rideTrip = RideTrip::query()->findOrFail($validated['ride_trip_id']);

        $action->execute(
            reviewer: $request->user(),
            rideTrip: $rideTrip,
            rating: (int) $validated['rating'],
            comment: $validated['comment'] ?? null,
            tags: $validated['tags'] ?? [],
        );

        if ($request->boolean('redirect_home')) {
            return redirect()
                ->route('routines.index')
                ->with('success', 'Avaliação enviada! Obrigado por fortalecer a comunidade WeGo.');
        }

        return back()->with('success', 'Avaliação registrada. Obrigado por fortalecer a comunidade WeGo!');
    }

    public function storeIncident(StoreIncidentReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        IncidentReport::query()->create([
            'ride_trip_id' => $validated['ride_trip_id'] ?? null,
            'reporter_id' => $request->user()->id,
            'reported_user_id' => $validated['reported_user_id'],
            'category' => $validated['category'],
            'description' => trim($validated['description']),
            'status' => 'open',
        ]);

        return back()->with('success', 'Relato de segurança registrado e encaminhado para análise.');
    }
}

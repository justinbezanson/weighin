<?php

namespace App\Http\Controllers;

use App\Actions\CompleteSetup;
use App\Http\Requests\StoreSetupRequest;
use App\MeasurementTemplate;
use App\UnitPreference;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SetupController extends Controller
{
    /**
     * Show the setup flow for a user who has not completed it.
     */
    public function edit(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasCompletedSetup()) {
            return to_route('dashboard');
        }

        return Inertia::render('setup/Setup', [
            'defaults' => [
                'unit_preference' => $user->unit_preference?->value,
                'timezone' => $user->timezone,
            ],
            'templates' => MeasurementTemplate::options(),
            'timezones' => timezone_identifiers_list(DateTimeZone::ALL),
        ]);
    }

    /**
     * Complete setup and create the user's measurement catalog.
     */
    public function store(StoreSetupRequest $request, CompleteSetup $completeSetup): RedirectResponse
    {
        $validated = $request->validated();

        $completeSetup->handle(
            $request->user(),
            UnitPreference::from($validated['unit_preference']),
            $validated['timezone'],
            array_map(
                fn (string $template) => MeasurementTemplate::from($template),
                $validated['templates'] ?? [],
            ),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Setup complete. Welcome to WeighIn.'),
        ]);

        return to_route('dashboard');
    }
}

<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdatePreferencesRequest;
use App\UnitPreference;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PreferencesController extends Controller
{
    /**
     * Show the user's unit and timezone preferences.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Preferences', [
            'preferences' => [
                'unit_preference' => $user->unit_preference?->value,
                'timezone' => $user->timezone,
            ],
            'timezones' => timezone_identifiers_list(DateTimeZone::ALL),
        ]);
    }

    /**
     * Update the user's unit and timezone preferences.
     */
    public function update(UpdatePreferencesRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->update([
            'unit_preference' => UnitPreference::from($validated['unit_preference']),
            'timezone' => $validated['timezone'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Preferences updated.'),
        ]);

        return to_route('preferences.edit');
    }
}

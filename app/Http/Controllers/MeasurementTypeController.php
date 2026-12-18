<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMeasurementTypeRequest;
use App\Http\Requests\UpdateMeasurementTypeRequest;
use App\MeasurementDimension;
use App\Models\MeasurementType;
use App\UnitPreference;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MeasurementTypeController extends Controller
{
    /**
     * Show the user's measurement types.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $unitPreference = $user->unit_preference ?? UnitPreference::Metric;

        $types = $user->measurementTypes()
            ->orderByDesc('is_builtin')
            ->orderByRaw('archived_at is not null')
            ->orderBy('id')
            ->get();

        return Inertia::render('Measurements', [
            'types' => $types->map(fn (MeasurementType $type): array => [
                'id' => $type->id,
                'name' => $type->name,
                'dimension' => $type->dimension,
                'is_builtin' => $type->is_builtin,
                'is_archived' => $type->archived_at !== null,
                'has_values' => $type->values()->exists(),
                'unit' => $unitPreference->unitSymbol($type->dimension),
            ])->values(),
        ]);
    }

    /**
     * Create a custom body-length measurement type for the user.
     */
    public function store(StoreMeasurementTypeRequest $request): RedirectResponse
    {
        $user = $request->user();
        $name = $request->validated('name');
        $normalizedName = MeasurementType::normalizeName($name);

        $existingType = $user->measurementTypes()
            ->where('normalized_name', $normalizedName)
            ->first();

        if ($existingType !== null) {
            throw ValidationException::withMessages([
                'name' => __('You already have a measurement named :name.', [
                    'name' => $existingType->name,
                ]),
            ]);
        }

        try {
            $user->measurementTypes()->create([
                'name' => $name,
                'normalized_name' => $normalizedName,
                'dimension' => MeasurementDimension::Length,
                'is_builtin' => false,
                'archived_at' => null,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => __('You already have a measurement with that name.'),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Measurement added.'),
        ]);

        return to_route('measurements.index');
    }

    /**
     * Rename a custom measurement type for the user.
     */
    public function update(UpdateMeasurementTypeRequest $request, MeasurementType $type): RedirectResponse
    {
        abort_unless($type->user_id === $request->user()->id, 404);
        Gate::authorize('update', $type);

        $name = $request->validated('name');
        $normalizedName = MeasurementType::normalizeName($name);

        $existingType = $request->user()->measurementTypes()
            ->where('normalized_name', $normalizedName)
            ->whereKeyNot($type->id)
            ->first();

        if ($existingType !== null) {
            throw ValidationException::withMessages([
                'name' => __('You already have a measurement named :name.', [
                    'name' => $existingType->name,
                ]),
            ]);
        }

        try {
            $type->update([
                'name' => $name,
                'normalized_name' => $normalizedName,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => __('You already have a measurement with that name.'),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Measurement renamed.'),
        ]);

        return to_route('measurements.index');
    }

    /**
     * Archive a custom measurement type for the user.
     */
    public function archive(Request $request, MeasurementType $type): RedirectResponse
    {
        abort_unless($type->user_id === $request->user()->id, 404);
        Gate::authorize('archive', $type);

        if ($type->archived_at === null) {
            $type->forceFill(['archived_at' => now()])->save();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Measurement archived.'),
        ]);

        return to_route('measurements.index');
    }

    /**
     * Restore an archived custom measurement type for the user.
     */
    public function restore(Request $request, MeasurementType $type): RedirectResponse
    {
        abort_unless($type->user_id === $request->user()->id, 404);
        Gate::authorize('restore', $type);

        if ($type->archived_at !== null) {
            $type->forceFill(['archived_at' => null])->save();
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Measurement restored.'),
        ]);

        return to_route('measurements.index');
    }

    /**
     * Permanently delete an unused custom measurement type for the user.
     */
    public function destroy(Request $request, MeasurementType $type): RedirectResponse
    {
        abort_unless($type->user_id === $request->user()->id, 404);
        Gate::authorize('delete', $type);

        if ($type->values()->exists()) {
            throw ValidationException::withMessages([
                'measurementType' => __('Measurements with recorded values cannot be deleted. Archive them instead.'),
            ]);
        }

        $type->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Measurement deleted.'),
        ]);

        return to_route('measurements.index');
    }
}

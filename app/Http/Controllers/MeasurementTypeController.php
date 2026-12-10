<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMeasurementTypeRequest;
use App\MeasurementDimension;
use App\Models\MeasurementType;
use App\UnitPreference;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MeasurementTypeController extends Controller
{
    /**
     * Show the user's active measurement types.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $unitPreference = $user->unit_preference ?? UnitPreference::Metric;

        $types = $user->measurementTypes()
            ->active()
            ->orderByDesc('is_builtin')
            ->orderBy('id')
            ->get();

        return Inertia::render('Measurements', [
            'types' => $types->map(fn (MeasurementType $type): array => [
                'id' => $type->id,
                'name' => $type->name,
                'dimension' => $type->dimension,
                'is_builtin' => $type->is_builtin,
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
}

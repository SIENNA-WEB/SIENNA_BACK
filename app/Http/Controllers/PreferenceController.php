<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePreferenceRequest;
use App\Models\Preference;
use Illuminate\Http\Request;

class PreferenceController extends Controller
{
    public function show(Request $request)
    {
        return response()->json(
            $this->preferenceData(
                $request->user()->preference
            )
        );
    }

    public function update(UpdatePreferenceRequest $request)
    {
        $data = $request->validated();

        $data['preferred_size'] =
            $data['preferred_sizes'][0] ?? null;

        $data['preferred_color'] =
            $data['preferred_colors'][0] ?? null;

        $data['preferred_category'] =
            $data['preferred_categories'][0] ?? null;

        $preference = $request->user()
            ->preference()
            ->updateOrCreate([], $data);

        return response()->json(
            $this->preferenceData($preference)
        );
    }

    private function preferenceData(?Preference $preference): array
    {
        return [
            'preferred_sizes' =>
                $preference?->preferred_sizes
                ?? array_values(array_filter([
                    $preference?->preferred_size
                ])),

            'preferred_colors' =>
                $preference?->preferred_colors
                ?? array_values(array_filter([
                    $preference?->preferred_color
                ])),

            'preferred_categories' =>
                $preference?->preferred_categories
                ?? array_values(array_filter([
                    $preference?->preferred_category
                ])),

            'preferred_styles' =>
                $preference?->preferred_styles ?? [],

            'preferred_occasions' =>
                $preference?->preferred_occasions ?? [],

            'min_budget' => $preference?->min_budget !== null
                ? (float) $preference->min_budget
                : null,

            'max_budget' => $preference?->max_budget !== null
                ? (float) $preference->max_budget
                : null,
        ];
    }
}
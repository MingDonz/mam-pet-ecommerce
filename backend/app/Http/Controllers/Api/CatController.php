<?php

namespace App\Http\Controllers\Api;

use App\Models\Cat;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CatController
{
    public function index(Request $request)
    {
        return $request->user()->cats()->latest('id')->paginate(20);
    }

    public function store(Request $request)
    {
        $cat = $request->user()->cats()->create($this->validateCat($request));

        return response()->json($cat, 201);
    }

    public function show(Request $request, int $id)
    {
        return $request->user()->cats()->findOrFail($id);
    }

    public function update(Request $request, int $id)
    {
        $cat = $request->user()->cats()->findOrFail($id);
        $cat->update($this->validateCat($request, $request->isMethod('patch')));

        return $cat->refresh();
    }

    public function destroy(Request $request, int $id)
    {
        $request->user()->cats()->findOrFail($id)->delete();

        return response()->noContent();
    }

    private function validateCat(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'name' => ($partial ? 'sometimes|' : '').'required|string|max:100',
            'birth_date' => 'nullable|date|before_or_equal:today',
            'gender' => ['nullable', Rule::in(Cat::GENDERS)],
            'current_weight_kg' => 'nullable|numeric|gt:0|lt:50',
            'current_food' => 'nullable|string|max:255',
            'photo_path' => 'nullable|string|max:2048',
        ]);
    }
}

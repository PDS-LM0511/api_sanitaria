<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): JsonResponse {
            $patient = $request->user()
                ->load(['medicalRecords.doctor:id,name']);

            return response()->json([
                'success' => true,
                'message' => 'Ficha médica obtenida correctamente.',
                'data' => $patient,
            ]);
        });
    }

    public function update(Request $request): JsonResponse
    {
        return $this->respond(function () use ($request): JsonResponse {
            $validated = $request->validate([
                'peso' => ['required_without:altura', 'numeric', 'between:1,500'],
                'altura' => ['required_without:peso', 'numeric', 'between:30,250'],
            ]);

            $patient = $request->user();
            $patient->fill($validated)->save();

            return response()->json([
                'success' => true,
                'message' => 'Datos biométricos actualizados correctamente.',
                'data' => $patient->only(['id', 'peso', 'altura']),
            ]);
        });
    }
}

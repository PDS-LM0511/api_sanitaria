<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function showPatient(int $patientId): JsonResponse
    {
        return $this->respond(function () use ($patientId): JsonResponse {
            $patient = User::query()
                ->where('role', 'paciente')
                ->with(['medicalRecords.doctor:id,name'])
                ->findOrFail($patientId);

            return response()->json([
                'success' => true,
                'message' => 'Ficha médica del paciente obtenida correctamente.',
                'data' => $patient,
            ]);
        });
    }

    public function storeMedicalRecord(Request $request, int $patientId): JsonResponse
    {
        return $this->respond(function () use ($request, $patientId): JsonResponse {
            $validated = $request->validate([
                'consultation_date' => ['required', 'date_format:Y-m-d'],
                'diagnosis' => ['required', 'string', 'max:10000'],
                'treatment' => ['required', 'string', 'max:10000'],
                'notes' => ['nullable', 'string', 'max:10000'],
            ]);

            $patient = User::query()
                ->where('role', 'paciente')
                ->findOrFail($patientId);

            $record = MedicalRecord::query()->create([
                ...$validated,
                'patient_id' => $patient->id,
                'doctor_id' => $request->user()->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Entrada médica registrada correctamente.',
                'data' => $record->load('doctor:id,name'),
            ], JsonResponse::HTTP_CREATED);
        });
    }

    public function updateAllergies(Request $request, int $patientId): JsonResponse
    {
        return $this->respond(function () use ($request, $patientId): JsonResponse {
            $validated = $request->validate([
                'alergias' => ['required', 'array'],
                'alergias.*' => ['required', 'string', 'max:100'],
            ]);

            $patient = User::query()
                ->where('role', 'paciente')
                ->findOrFail($patientId);
            $patient->update(['alergias' => $validated['alergias']]);

            return response()->json([
                'success' => true,
                'message' => 'Alergias actualizadas correctamente.',
                'data' => $patient->only(['id', 'alergias']),
            ]);
        });
    }
}

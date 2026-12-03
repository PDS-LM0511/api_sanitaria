<?php

namespace Database\Seeders;

use App\Models\MedicalRecord;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class HealthServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $doctor = User::query()->updateOrCreate(
            ['email' => 'medico@salud.test'],
            [
                'name' => 'Dra. Ana Martínez',
                'password' => Hash::make('Medico123!'),
                'role' => 'medico',
                'peso' => null,
                'altura' => null,
                'alergias' => null,
            ],
        );

        $patients = [
            [
                'email' => 'lucia.garcia@salud.test',
                'name' => 'Lucía García',
                'peso' => 64.50,
                'altura' => 168.00,
                'alergias' => ['penicilina'],
            ],
            [
                'email' => 'carlos.rodriguez@salud.test',
                'name' => 'Carlos Rodríguez',
                'peso' => 82.30,
                'altura' => 179.00,
                'alergias' => [],
            ],
        ];

        foreach ($patients as $patientData) {
            $patient = User::query()->updateOrCreate(
                ['email' => $patientData['email']],
                [
                    ...$patientData,
                    'password' => Hash::make('Paciente123!'),
                    'role' => 'paciente',
                ],
            );

            if ($patient->email === 'lucia.garcia@salud.test') {
                MedicalRecord::query()->firstOrCreate(
                    [
                        'patient_id' => $patient->id,
                        'doctor_id' => $doctor->id,
                        'consultation_date' => '2026-11-18',
                    ],
                    [
                        'diagnosis' => 'Rinitis alérgica estacional.',
                        'treatment' => 'Lavados nasales y antihistamínico según indicación.',
                        'notes' => 'Evitar exposición a pólenes; seguimiento en cuatro semanas.',
                    ],
                );
            }
        }
    }
}

<?php

use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('registers new accounts as patients even if the request asks for a doctor role', function () {
    $response = $this->postJson('/api/register', [
        'name' => 'Elena Prueba',
        'email' => 'elena@example.test',
        'password' => 'Password123!',
        'role' => 'medico',
    ]);

    $response->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.role', 'paciente');

    $this->assertDatabaseHas('users', [
        'email' => 'elena@example.test',
        'role' => 'paciente',
    ]);
});

it('returns 401 when a private endpoint receives no token', function () {
    $this->getJson('/api/patient/me')
        ->assertUnauthorized()
        ->assertJsonPath('success', false)
        ->assertJsonPath('data', null);
});

it('stores only a token hash and uses the returned token to authenticate', function () {
    $patient = User::factory()->create([
        'email' => 'patient@example.test',
        'password' => 'Password123!',
    ]);

    $login = $this->postJson('/api/login', [
        'email' => 'patient@example.test',
        'password' => 'Password123!',
    ])->assertOk()->assertJsonPath('success', true);

    $plainTextToken = $login->json('data.token');
    $this->assertDatabaseHas('api_tokens', [
        'user_id' => $patient->id,
        'token_hash' => hash('sha256', $plainTextToken),
    ]);
    expect(ApiToken::query()->firstOrFail()->token_hash)->not->toBe($plainTextToken);

    $this->withToken($plainTextToken)->getJson('/api/patient/me')
        ->assertOk()
        ->assertJsonPath('data.id', $patient->id);
});

it('allows a patient to update only their own biometric fields', function () {
    $patient = User::factory()->create(['role' => 'paciente', 'peso' => 60]);
    $otherPatient = User::factory()->create(['role' => 'paciente', 'peso' => 80]);
    $token = 'patient-token';
    $patient->apiTokens()->create([
        'name' => 'test',
        'token_hash' => hash('sha256', $token),
    ]);

    $this->withToken($token)->patchJson('/api/patient/me', [
        'peso' => 61.5,
        'role' => 'medico',
    ])->assertOk()->assertJsonPath('data.peso', 61.5);

    expect($patient->fresh()->role)->toBe('paciente')
        ->and((float) $patient->fresh()->peso)->toBe(61.5)
        ->and((float) $otherPatient->fresh()->peso)->toBe(80.0);
});

it('returns 403 when a patient attempts a doctor operation', function () {
    $patient = User::factory()->create(['role' => 'paciente']);
    $patient->apiTokens()->create([
        'name' => 'test',
        'token_hash' => hash('sha256', 'patient-token'),
    ]);

    $this->withToken('patient-token')->getJson('/api/doctor/patients/1')
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('data', null);
});

it('allows a doctor to view a patient and add an attributed medical record', function () {
    $doctor = User::factory()->create(['role' => 'medico']);
    $patient = User::factory()->create(['role' => 'paciente']);
    $token = 'doctor-token';
    $doctor->apiTokens()->create([
        'name' => 'test',
        'token_hash' => hash('sha256', $token),
    ]);

    $this->withToken($token)->getJson("/api/doctor/patients/{$patient->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $patient->id);

    $response = $this->withToken($token)->postJson("/api/doctor/patients/{$patient->id}/medical-records", [
        'consultation_date' => '2026-12-03',
        'diagnosis' => 'Migraña episódica.',
        'treatment' => 'Hidratación y seguimiento.',
    ]);

    $response->assertCreated()->assertJsonPath('data.doctor_id', $doctor->id);
    $this->assertDatabaseHas('medical_records', [
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'diagnosis' => 'Migraña episódica.',
    ]);
});

it('allows a doctor to update patient allergies and returns unified validation errors', function () {
    $doctor = User::factory()->create(['role' => 'medico']);
    $patient = User::factory()->create(['role' => 'paciente', 'alergias' => []]);
    $token = 'doctor-token';
    $doctor->apiTokens()->create([
        'name' => 'test',
        'token_hash' => hash('sha256', $token),
    ]);

    $this->withToken($token)->patchJson("/api/doctor/patients/{$patient->id}/allergies", [
        'alergias' => ['latex'],
    ])->assertOk()->assertJsonPath('data.alergias.0', 'latex');

    expect($patient->fresh()->alergias)->toBe(['latex']);

    $this->withToken($token)->postJson("/api/doctor/patients/{$patient->id}/medical-records", [])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonPath('message', 'Los datos proporcionados no son válidos.')
        ->assertJsonStructure([
            'success',
            'message',
            'data' => ['consultation_date', 'diagnosis', 'treatment'],
        ]);
});

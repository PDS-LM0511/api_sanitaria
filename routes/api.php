<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DoctorController;
use App\Http\Controllers\Api\PatientController;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('api.token')->group(function () {
    Route::get('/patient/me', [PatientController::class, 'show']);
    Route::patch('/patient/me', [PatientController::class, 'update']);

    Route::prefix('doctor')->middleware('role.doctor')->group(function () {
        Route::get('/patients/{patientId}', [DoctorController::class, 'showPatient']);
        Route::post('/patients/{patientId}/medical-records', [DoctorController::class, 'storeMedicalRecord']);
        Route::patch('/patients/{patientId}/allergies', [DoctorController::class, 'updateAllergies']);
    });
});

<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\DoctorController;
use App\Http\Controllers\Admin\InsuranceController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController;
use App\Livewire\Admin\AppointmentForm;
use App\Livewire\Admin\ConsultationManager;
use App\Livewire\Admin\DoctorSchedule;
use App\Livewire\Admin\EditAppointment;
use App\Livewire\Doctors\EditDoctor;
use Illuminate\Support\Facades\Route;

Route::get('/', [AdminController::class, 'index'])->name('dashboard');
Route::resource('roles', RoleController::class);
Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

// Gestión de pacientes
Route::resource('patients', PatientController::class);

// Gestión de convenios de seguro
Route::resource('insurances', InsuranceController::class);

// Gestión de doctores
Route::get('doctors', [DoctorController::class, 'index'])->name('doctors.index');
Route::get('doctors/{doctor}/edit', EditDoctor::class)->name('doctors.edit');
Route::get('doctors/{doctor}/schedules', DoctorSchedule::class)->name('doctors.schedules');

// Gestión de citas médicas
Route::get('appointments', [AppointmentController::class, 'index'])->name('appointments.index');
Route::get('appointments/create', AppointmentForm::class)->name('appointments.create');
Route::get('appointments/{appointment}/edit', EditAppointment::class)->name('appointments.edit');
Route::get('appointments/{appointment}/consultation', ConsultationManager::class)->name('appointments.consultation');

<?php

use App\Livewire\Admin\AppointmentForm;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function (): void {
    config([
        'services.twilio.sid' => 'ACTEST123',
        'services.twilio.token' => 'testtoken',
        'services.twilio.whatsapp_from' => 'whatsapp:+14155238886',
    ]);
});

it('sends a WhatsApp confirmation when an appointment is created', function (): void {
    Http::fake([
        'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
    ]);

    $this->actingAs(User::factory()->create());

    $patientUser = User::factory()->create(['phone' => '+529991234567']);
    $patient = Patient::factory()->create(['user_id' => $patientUser->id]);
    $doctor = Doctor::factory()->create();

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->set('doctor_id', $doctor->id)
        ->set('patient_id', $patient->id)
        ->set('reason', 'Chequeo general')
        ->call('confirm')
        ->assertRedirect(route('admin.appointments.index'));

    Http::assertSent(function ($request): bool {
        return str_contains($request->url(), 'api.twilio.com')
            && str_contains($request['To'], 'whatsapp:')
            && str_contains($request['Body'], 'Confirmación de Cita Médica');
    });
});

it('does not call WhatsApp if the patient has no phone', function (): void {
    Http::fake([
        'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
    ]);

    $this->actingAs(User::factory()->create());

    $patientUser = User::factory()->create(['phone' => null]);
    $patient = Patient::factory()->create(['user_id' => $patientUser->id]);
    $doctor = Doctor::factory()->create();

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->set('doctor_id', $doctor->id)
        ->set('patient_id', $patient->id)
        ->set('reason', 'Chequeo general')
        ->call('confirm');

    Http::assertNothingSent();
});

it('sends reminders only for scheduled appointments tomorrow', function (): void {
    Http::fake([
        'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
    ]);

    $patientUser = User::factory()->create(['phone' => '+529991234567']);
    $patient = Patient::factory()->create(['user_id' => $patientUser->id]);

    // Appointment mañana — debe recibir recordatorio
    Appointment::factory()->for($patient)->create([
        'date' => now()->addDay()->format('Y-m-d'),
        'status' => Appointment::STATUS_SCHEDULED,
    ]);

    // Appointment pasado mañana — no debe recibir recordatorio
    Appointment::factory()->for($patient)->create([
        'date' => now()->addDays(2)->format('Y-m-d'),
        'status' => Appointment::STATUS_SCHEDULED,
    ]);

    // Appointment mañana pero cancelada — no debe recibir recordatorio
    Appointment::factory()->for($patient)->create([
        'date' => now()->addDay()->format('Y-m-d'),
        'status' => Appointment::STATUS_CANCELLED,
    ]);

    $this->artisan('appointments:send-reminders')
        ->assertSuccessful();

    Http::assertSentCount(1);
});

it('skips patients without phone number when sending reminders', function (): void {
    Http::fake([
        'api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201),
    ]);

    $patientUser = User::factory()->create(['phone' => null]);
    $patient = Patient::factory()->create(['user_id' => $patientUser->id]);

    Appointment::factory()->for($patient)->create([
        'date' => now()->addDay()->format('Y-m-d'),
        'status' => Appointment::STATUS_SCHEDULED,
    ]);

    $this->artisan('appointments:send-reminders')
        ->assertSuccessful();

    Http::assertNothingSent();
});

it('reports no appointments when there are none scheduled tomorrow', function (): void {
    Http::fake();

    $this->artisan('appointments:send-reminders')
        ->expectsOutputToContain('No hay citas programadas')
        ->assertSuccessful();

    Http::assertNothingSent();
});

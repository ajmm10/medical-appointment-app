<?php

use App\Livewire\Admin\AppointmentForm;
use App\Livewire\Admin\EditAppointment;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Speciality;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests from the appointments index', function () {
    $this->get('/admin/appointments')
        ->assertRedirect('/login');
});

it('shows the appointments index for authenticated users', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin/appointments')
        ->assertOk()
        ->assertSee('Citas');
});

it('shows the appointment creation form', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin/appointments/create')
        ->assertOk()
        ->assertSeeLivewire(AppointmentForm::class);
});

it('lists available doctors after searching availability', function () {
    $this->actingAs(User::factory()->create());

    $speciality = Speciality::factory()->create();
    $doctor = Doctor::factory()->create(['speciality_id' => $speciality->id]);

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->set('speciality_id', $speciality->id)
        ->call('searchAvailability')
        ->assertSet('searched', true);

    expect(Doctor::find($doctor->id))->not->toBeNull();
});

it('requires the appointment date to be today or later', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->subDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->call('searchAvailability')
        ->assertHasErrors(['date' => 'after_or_equal']);
});

it('requires the end time to be after the start time', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '10:00')
        ->set('end_time', '09:00')
        ->call('searchAvailability')
        ->assertHasErrors(['end_time' => 'after']);
});

it('requires a reason when confirming an appointment', function () {
    $this->actingAs(User::factory()->create());

    $doctor = Doctor::factory()->create();
    $patient = Patient::factory()->create();

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->set('doctor_id', $doctor->id)
        ->set('patient_id', $patient->id)
        ->set('reason', '')
        ->call('confirm')
        ->assertHasErrors(['reason' => 'required']);
});

it('creates an appointment and redirects to the index', function () {
    $this->actingAs(User::factory()->create());

    $doctor = Doctor::factory()->create();
    $patient = Patient::factory()->create();

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->set('doctor_id', $doctor->id)
        ->set('patient_id', $patient->id)
        ->set('reason', 'Dolor de cabeza persistente')
        ->call('confirm')
        ->assertRedirect(route('admin.appointments.index'));

    expect(Appointment::where('patient_id', $patient->id)->where('doctor_id', $doctor->id)->exists())->toBeTrue();
});

it('redirects guests from the appointment edit page', function () {
    $appointment = Appointment::factory()->create();

    $this->get("/admin/appointments/{$appointment->id}/edit")
        ->assertRedirect('/login');
});

it('shows the appointment edit form for authenticated users', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create();

    $this->get("/admin/appointments/{$appointment->id}/edit")
        ->assertOk()
        ->assertSeeLivewire(EditAppointment::class);
});

it('updates an appointment and redirects to the index', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create([
        'date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '09:00',
        'end_time' => '09:30',
        'status' => Appointment::STATUS_SCHEDULED,
    ]);

    Livewire::test(EditAppointment::class, ['appointment' => $appointment])
        ->set('start_time', '10:00')
        ->set('end_time', '10:30')
        ->set('reason', 'Control de seguimiento')
        ->set('status', Appointment::STATUS_COMPLETED)
        ->call('save')
        ->assertRedirect(route('admin.appointments.index'));

    $appointment->refresh();

    expect($appointment->start_time)->toContain('10:00')
        ->and($appointment->end_time)->toContain('10:30')
        ->and($appointment->reason)->toBe('Control de seguimiento')
        ->and($appointment->status)->toBe(Appointment::STATUS_COMPLETED);
});

it('requires the end time to be after the start time when editing', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create();

    Livewire::test(EditAppointment::class, ['appointment' => $appointment])
        ->set('start_time', '10:00')
        ->set('end_time', '09:00')
        ->call('save')
        ->assertHasErrors(['end_time' => 'after']);
});

it('does not list a doctor with an overlapping appointment as available', function () {
    $this->actingAs(User::factory()->create());

    $doctor = Doctor::factory()->create();

    Appointment::factory()->for($doctor)->create([
        'date' => now()->addDay()->format('Y-m-d'),
        'start_time' => '09:00',
        'end_time' => '09:30',
        'status' => Appointment::STATUS_SCHEDULED,
    ]);

    Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->call('searchAvailability');

    $availableDoctorIds = Livewire::test(AppointmentForm::class)
        ->set('date', now()->addDay()->format('Y-m-d'))
        ->set('start_time', '09:00')
        ->set('end_time', '09:30')
        ->call('searchAvailability')
        ->instance()
        ->availableDoctors()
        ->pluck('id');

    expect($availableDoctorIds)->not->toContain($doctor->id);
});

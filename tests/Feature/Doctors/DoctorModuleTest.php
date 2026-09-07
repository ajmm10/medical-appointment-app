<?php

use App\Livewire\Admin\DoctorSchedule;
use App\Livewire\Doctors\EditDoctor;
use App\Models\Doctor;
use App\Models\Speciality;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests from the doctors index', function () {
    $this->get('/admin/doctors')
        ->assertRedirect('/login');
});

it('shows the doctors index for authenticated users', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/admin/doctors')
        ->assertOk()
        ->assertSee('Doctores');
});

it('redirects guests from the doctor edit page', function () {
    $doctor = Doctor::factory()->create();

    $this->get("/admin/doctors/{$doctor->id}/edit")
        ->assertRedirect('/login');
});

it('shows the doctor edit page for authenticated users', function () {
    $user = User::factory()->create();
    $doctor = Doctor::factory()->for($user)->create();

    $this->actingAs($user);

    $this->get("/admin/doctors/{$doctor->id}/edit")
        ->assertOk()
        ->assertSeeLivewire(EditDoctor::class);
});

it('can update a doctor profile', function () {
    $speciality = Speciality::factory()->create();
    $user = User::factory()->create();
    $doctor = Doctor::factory()->for($user)->create();

    $this->actingAs($user);

    Livewire::test(EditDoctor::class, ['doctor' => $doctor])
        ->set('speciality_id', $speciality->id)
        ->set('medical_license_number', 'MED-9999AA')
        ->set('biography', 'Nueva biografía')
        ->call('save')
        ->assertRedirect(route('admin.doctors.edit', $doctor));

    expect($doctor->fresh()->medical_license_number)->toBe('MED-9999AA')
        ->and($doctor->fresh()->biography)->toBe('Nueva biografía');
});

it('requires a valid speciality when updating a doctor', function () {
    $user = User::factory()->create();
    $doctor = Doctor::factory()->for($user)->create();

    $this->actingAs($user);

    Livewire::test(EditDoctor::class, ['doctor' => $doctor])
        ->set('speciality_id', 99999)
        ->call('save')
        ->assertHasErrors(['speciality_id']);
});

it('shows the doctor schedules page for authenticated users', function () {
    $this->actingAs(User::factory()->create());

    $doctor = Doctor::factory()->create();

    $this->get("/admin/doctors/{$doctor->id}/schedules")
        ->assertOk()
        ->assertSeeLivewire(DoctorSchedule::class);
});

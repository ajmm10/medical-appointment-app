<?php

use App\Livewire\Admin\ConsultationManager;
use App\Models\Appointment;
use App\Models\Consultation;
use App\Models\User;
use Livewire\Livewire;

it('redirects guests from the consultation page', function () {
    $appointment = Appointment::factory()->create();

    $this->get("/admin/appointments/{$appointment->id}/consultation")
        ->assertRedirect('/login');
});

it('shows the consultation manager for authenticated users', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create();

    $this->get("/admin/appointments/{$appointment->id}/consultation")
        ->assertOk()
        ->assertSeeLivewire(ConsultationManager::class);
});

it('requires diagnosis and treatment to save a consultation', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create();

    Livewire::test(ConsultationManager::class, ['appointment' => $appointment])
        ->set('diagnosis', '')
        ->set('treatment', '')
        ->call('save')
        ->assertHasErrors(['diagnosis' => 'required', 'treatment' => 'required']);
});

it('does not require notes to save a consultation', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create();

    Livewire::test(ConsultationManager::class, ['appointment' => $appointment])
        ->set('diagnosis', 'Migraña')
        ->set('treatment', 'Analgésicos')
        ->set('notes', '')
        ->call('save')
        ->assertHasNoErrors(['notes'])
        ->assertRedirect(route('admin.appointments.index'));
});

it('saves a consultation with medications and marks the appointment as completed', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create();

    Livewire::test(ConsultationManager::class, ['appointment' => $appointment])
        ->set('diagnosis', 'Faringitis')
        ->set('treatment', 'Reposo y antibióticos')
        ->set('notes', 'Revisión en una semana')
        ->set('medications.0.name', 'Amoxicilina 500mg')
        ->set('medications.0.dosage', '1 cada 8 horas')
        ->set('medications.0.frequency', 'Por 7 días')
        ->call('addMedication')
        ->set('medications.1.name', 'Paracetamol 500mg')
        ->set('medications.1.dosage', '1 cada 8 horas')
        ->set('medications.1.frequency', 'Por 3 días')
        ->call('save')
        ->assertRedirect(route('admin.appointments.index'));

    $consultation = Consultation::where('appointment_id', $appointment->id)->first();

    expect($consultation)->not->toBeNull()
        ->and($consultation->medications()->count())->toBe(2)
        ->and($appointment->fresh()->status)->toBe(Appointment::STATUS_COMPLETED);
});

it('lists previous consultations for the patient', function () {
    $this->actingAs(User::factory()->create());

    $appointment = Appointment::factory()->create();

    $previousAppointment = Appointment::factory()->completed()->create([
        'patient_id' => $appointment->patient_id,
    ]);

    Consultation::factory()->for($previousAppointment)->create([
        'diagnosis' => 'Gripe',
        'treatment' => 'Reposo',
    ]);

    Livewire::test(ConsultationManager::class, ['appointment' => $appointment])
        ->assertSee('Gripe');
});

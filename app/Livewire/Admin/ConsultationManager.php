<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Consultation;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class ConsultationManager extends Component
{
    public Appointment $appointment;

    public string $activeTab = 'consulta';

    public string $diagnosis = '';

    public string $treatment = '';

    public ?string $notes = null;

    /** @var array<int, array{name: string, dosage: string, frequency: string|null}> */
    public array $medications = [];

    public bool $showHistoryModal = false;

    public bool $showPreviousConsultationsModal = false;

    public bool $showDetailModal = false;

    public ?int $detailedConsultationId = null;

    public function mount(Appointment $appointment): void
    {
        $this->appointment = $appointment->load(['patient.user', 'patient.bloodType', 'doctor.user']);

        $consultation = $this->appointment->consultation;

        if ($consultation) {
            $this->diagnosis = $consultation->diagnosis;
            $this->treatment = $consultation->treatment;
            $this->notes = $consultation->notes;
            $this->medications = $consultation->medications()->get()
                ->map(fn ($medication) => [
                    'name' => $medication->name,
                    'dosage' => $medication->dosage,
                    'frequency' => $medication->frequency,
                ])
                ->all();
        }

        if (empty($this->medications)) {
            $this->addMedication();
        }
    }

    public function addMedication(): void
    {
        $this->medications[] = ['name' => '', 'dosage' => '', 'frequency' => ''];
    }

    public function removeMedication(int $index): void
    {
        unset($this->medications[$index]);

        $this->medications = array_values($this->medications);

        if (empty($this->medications)) {
            $this->addMedication();
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return [
            'diagnosis' => ['required', 'string', 'max:2000'],
            'treatment' => ['required', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'medications.*.name' => ['nullable', 'string', 'max:255'],
            'medications.*.dosage' => ['nullable', 'string', 'max:255'],
            'medications.*.frequency' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'diagnosis.required' => 'El diagnóstico es obligatorio.',
            'treatment.required' => 'El tratamiento es obligatorio.',
        ];
    }

    public function save(): mixed
    {
        try {
            $this->validate();
        } catch (ValidationException $e) {
            $this->activeTab = 'consulta';
            throw $e;
        }

        $consultation = Consultation::updateOrCreate(
            ['appointment_id' => $this->appointment->id],
            [
                'diagnosis' => $this->diagnosis,
                'treatment' => $this->treatment,
                'notes' => $this->notes,
            ]
        );

        $consultation->medications()->delete();

        foreach ($this->medications as $medication) {
            if (filled($medication['name']) || filled($medication['dosage']) || filled($medication['frequency'])) {
                $consultation->medications()->create($medication);
            }
        }

        $this->appointment->update(['status' => Appointment::STATUS_COMPLETED]);

        session()->flash('message', 'Consulta guardada correctamente.');

        return redirect()->route('admin.appointments.index');
    }

    #[Computed]
    public function previousConsultations(): Collection
    {
        return Consultation::query()
            ->whereHas(
                'appointment',
                fn ($query) => $query->where('patient_id', $this->appointment->patient_id)
                    ->where('id', '!=', $this->appointment->id)
            )
            ->with(['appointment.doctor.user', 'medications'])
            ->latest()
            ->get();
    }

    public function viewConsultationDetail(int $consultationId): void
    {
        $this->detailedConsultationId = $consultationId;
        $this->showDetailModal = true;
    }

    public function closeConsultationDetail(): void
    {
        $this->showDetailModal = false;
        $this->detailedConsultationId = null;
    }

    #[Computed]
    public function detailedConsultation(): ?Consultation
    {
        if (! $this->detailedConsultationId) {
            return null;
        }

        return Consultation::query()
            ->with(['appointment.doctor.user', 'medications'])
            ->find($this->detailedConsultationId);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.admin.consultation-manager');
    }
}

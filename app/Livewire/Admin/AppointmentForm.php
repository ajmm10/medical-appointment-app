<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Speciality;
use App\Services\WhatsAppService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class AppointmentForm extends Component
{
    public string $date = '';

    public string $start_time = '08:00';

    public string $end_time = '08:15';

    public ?int $speciality_id = null;

    public ?int $doctor_id = null;

    public ?int $patient_id = null;

    public string $reason = '';

    public bool $searched = false;

    public function mount(): void
    {
        $this->date = now()->format('Y-m-d');
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return [
            'date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'speciality_id' => ['nullable', 'integer', 'exists:specialities,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'date.after_or_equal' => 'La fecha debe ser igual o posterior a hoy.',
            'end_time.after' => 'La hora de término debe ser posterior a la hora de inicio.',
            'doctor_id.required' => 'Debes seleccionar un doctor disponible.',
            'patient_id.required' => 'Debes seleccionar un paciente.',
            'reason.required' => 'El motivo de la cita es obligatorio.',
        ];
    }

    public function searchAvailability(): void
    {
        $this->validate([
            'date' => $this->rules()['date'],
            'start_time' => $this->rules()['start_time'],
            'end_time' => $this->rules()['end_time'],
            'speciality_id' => $this->rules()['speciality_id'],
        ]);

        $this->searched = true;
        $this->doctor_id = null;
        unset($this->availableDoctors);
    }

    public function selectDoctor(int $doctorId): void
    {
        $this->doctor_id = $doctorId;
    }

    #[Computed]
    public function availableDoctors(): Collection
    {
        if (! $this->searched) {
            return new Collection;
        }

        return Doctor::query()
            ->with(['user', 'speciality'])
            ->when($this->speciality_id, fn ($query) => $query->where('speciality_id', $this->speciality_id))
            ->get()
            ->reject(fn (Doctor $doctor) => $doctor->appointments()
                ->whereDate('date', $this->date)
                ->where('status', '!=', Appointment::STATUS_CANCELLED)
                ->where('start_time', '<', $this->end_time)
                ->where('end_time', '>', $this->start_time)
                ->exists()
            )
            ->values();
    }

    #[Computed]
    public function patients(): Collection
    {
        return Patient::query()->with('user')->get();
    }

    #[Computed]
    public function specialities(): Collection
    {
        return Speciality::query()->orderBy('name')->get();
    }

    #[Computed]
    public function selectedDoctor(): ?Doctor
    {
        if (! $this->doctor_id) {
            return null;
        }

        return Doctor::query()->with(['user', 'speciality'])->find($this->doctor_id);
    }

    #[Computed]
    public function durationInMinutes(): int
    {
        $start = Carbon::createFromFormat('H:i', $this->start_time);
        $end = Carbon::createFromFormat('H:i', $this->end_time);

        return max(0, $start->diffInMinutes($end, true));
    }

    public function confirm(): void
    {
        $this->validate();

        $appointment = Appointment::create([
            'patient_id' => $this->patient_id,
            'doctor_id' => $this->doctor_id,
            'date' => $this->date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'duration' => $this->durationInMinutes(),
            'reason' => $this->reason,
            'status' => Appointment::STATUS_SCHEDULED,
        ]);

        $appointment->load(['patient.user', 'doctor.user']);
        $phone = $appointment->patient->user->phone;

        if ($phone) {
            $date = Carbon::parse($appointment->date)->translatedFormat('l d \d\e F \d\e Y');
            $message = "✅ *Confirmación de Cita Médica*\n\n"
                ."Hola {$appointment->patient->user->name}, tu cita ha sido registrada con éxito.\n\n"
                ."📅 *Fecha:* {$date}\n"
                ."⏰ *Hora:* {$appointment->start_time}\n"
                ."👨‍⚕️ *Doctor:* {$appointment->doctor->user->name}\n"
                ."📋 *Motivo:* {$appointment->reason}\n\n"
                .'Si necesitas cancelar, contáctanos con anticipación.';

            app(WhatsAppService::class)->send($phone, $message);
        }

        session()->flash('message', 'Cita registrada correctamente.');

        $this->redirectRoute('admin.appointments.index', navigate: false);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.admin.appointment-form');
    }
}

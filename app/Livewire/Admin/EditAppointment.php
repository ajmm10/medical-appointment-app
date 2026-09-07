<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class EditAppointment extends Component
{
    public Appointment $appointment;

    public string $date = '';

    public string $start_time = '';

    public string $end_time = '';

    public string $reason = '';

    public int $status = Appointment::STATUS_SCHEDULED;

    public function mount(Appointment $appointment): void
    {
        $this->appointment = $appointment->load(['patient.user', 'doctor.user']);
        $this->date = $appointment->date->format('Y-m-d');
        $this->start_time = substr((string) $appointment->start_time, 0, 5);
        $this->end_time = substr((string) $appointment->end_time, 0, 5);
        $this->reason = (string) $appointment->reason;
        $this->status = $appointment->status;
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    protected function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'max:1000'],
            'status' => ['required', 'integer', 'in:'.Appointment::STATUS_SCHEDULED.','.Appointment::STATUS_CANCELLED.','.Appointment::STATUS_COMPLETED],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'end_time.after' => 'La hora de término debe ser posterior a la hora de inicio.',
            'reason.required' => 'El motivo de la cita es obligatorio.',
        ];
    }

    public function save(): mixed
    {
        $this->validate();

        $start = Carbon::createFromFormat('H:i', $this->start_time);
        $end = Carbon::createFromFormat('H:i', $this->end_time);

        $this->appointment->update([
            'date' => $this->date,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'duration' => $start->diffInMinutes($end, true),
            'reason' => $this->reason,
            'status' => $this->status,
        ]);

        session()->flash('message', 'Cita actualizada correctamente.');

        return redirect()->route('admin.appointments.index');
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.admin.edit-appointment');
    }
}

<?php

namespace App\Livewire\Admin;

use App\Models\Appointment;
use App\Models\Doctor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class DoctorSchedule extends Component
{
    public Doctor $doctor;

    public string $weekStart = '';

    public function mount(Doctor $doctor): void
    {
        $this->doctor = $doctor->load(['user', 'speciality']);
        $this->weekStart = now()->startOfWeek()->format('Y-m-d');
    }

    public function previousWeek(): void
    {
        $this->weekStart = Carbon::parse($this->weekStart)->subWeek()->format('Y-m-d');
    }

    public function nextWeek(): void
    {
        $this->weekStart = Carbon::parse($this->weekStart)->addWeek()->format('Y-m-d');
    }

    public function goToCurrentWeek(): void
    {
        $this->weekStart = now()->startOfWeek()->format('Y-m-d');
    }

    /**
     * @return array<int, Carbon>
     */
    #[Computed]
    public function days(): array
    {
        $start = Carbon::parse($this->weekStart);

        return collect(range(0, 6))
            ->map(fn (int $offset) => $start->copy()->addDays($offset))
            ->all();
    }

    /**
     * @return array<int, string>
     */
    #[Computed]
    public function timeSlots(): array
    {
        $slots = [];
        $start = Carbon::createFromTime(8, 0);
        $end = Carbon::createFromTime(18, 0);

        while ($start->lt($end)) {
            $slots[] = $start->format('H:i');
            $start->addMinutes(30);
        }

        return $slots;
    }

    #[Computed]
    public function appointments(): Collection
    {
        $start = Carbon::parse($this->weekStart)->format('Y-m-d');
        $end = Carbon::parse($this->weekStart)->addDays(6)->format('Y-m-d');

        return $this->doctor->appointments()
            ->with('patient.user')
            ->whereDate('date', '>=', $start)
            ->whereDate('date', '<=', $end)
            ->where('status', '!=', Appointment::STATUS_CANCELLED)
            ->get();
    }

    public function appointmentFor(string $date, string $time): ?Appointment
    {
        return $this->appointments
            ->first(fn (Appointment $appointment) => $appointment->date->format('Y-m-d') === $date
                && substr($appointment->start_time, 0, 5) <= $time
                && substr($appointment->end_time, 0, 5) > $time
            );
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.admin.doctor-schedule');
    }
}

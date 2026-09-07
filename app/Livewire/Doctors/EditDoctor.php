<?php

namespace App\Livewire\Doctors;

use App\Models\Doctor;
use App\Models\Speciality;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class EditDoctor extends Component
{
    public Doctor $doctor;

    public string $activeTab = 'datos-personales';

    public $speciality_id;

    public $medical_license_number;

    public $biography;

    public function mount(Doctor $doctor): void
    {
        $this->doctor = $doctor;
        $this->speciality_id = $doctor->speciality_id;
        $this->medical_license_number = $doctor->medical_license_number;
        $this->biography = $doctor->biography;
    }

    protected function rules(): array
    {
        return [
            'speciality_id' => 'required|exists:specialities,id',
            'medical_license_number' => 'nullable|string|max:255',
            'biography' => 'nullable|string|max:1000',
        ];
    }

    protected function messages(): array
    {
        return [
            'speciality_id.required' => 'La especialidad es obligatoria.',
            'speciality_id.exists' => 'La especialidad seleccionada no es válida.',
            'medical_license_number.max' => 'El número de licencia no debe ser mayor que 255 caracteres.',
            'biography.max' => 'La biografía no debe ser mayor que 1000 caracteres.',
        ];
    }

    public function save(): mixed
    {
        try {
            $this->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->activeTab = 'informacion-profesional';
            throw $e;
        }

        $this->doctor->update([
            'speciality_id' => $this->speciality_id,
            'medical_license_number' => $this->medical_license_number,
            'biography' => $this->biography,
        ]);

        session()->flash('message', 'Doctor actualizado correctamente.');

        return redirect()->route('admin.doctors.edit', $this->doctor);
    }

    public function render(): \Illuminate\View\View
    {
        return view('livewire.doctors.edit-doctor', [
            'specialities' => Speciality::orderBy('name')->get(),
        ]);
    }
}

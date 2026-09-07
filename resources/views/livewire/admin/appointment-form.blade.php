<div>
    @php
        $breadcrumbs = [
            ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
            ['name' => 'Citas', 'href' => route('admin.appointments.index')],
            ['name' => 'Nuevo'],
        ];
    @endphp

    @include('layouts.includes.breadcrumb', ['breadcrumbs' => $breadcrumbs])

    {{-- Buscar disponibilidad --}}
    <x-wire-card class="mb-6">
        <h2 class="text-lg font-bold text-gray-900">Buscar disponibilidad</h2>
        <p class="text-sm text-gray-500 mb-4">Encuentra el horario perfecto para tu cita.</p>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <x-wire-input
                label="Fecha"
                type="date"
                wire:model="date"
                :min="now()->format('Y-m-d')"
                :error="$errors->first('date')" />

            <x-wire-input
                label="Hora inicio"
                type="time"
                wire:model="start_time"
                :error="$errors->first('start_time')" />

            <x-wire-input
                label="Hora fin"
                type="time"
                wire:model="end_time"
                :error="$errors->first('end_time')" />

            <x-wire-native-select
                label="Especialidad (opcional)"
                wire:model="speciality_id"
                :error="$errors->first('speciality_id')">
                <option value="">-- Todas las especialidades --</option>
                @foreach ($this->specialities as $speciality)
                    <option value="{{ $speciality->id }}">{{ $speciality->name }}</option>
                @endforeach
            </x-wire-native-select>
        </div>

        <div class="mt-4">
            <x-wire-button primary wire:click="searchAvailability">
                <i class="fa-solid fa-magnifying-glass"></i>
                Buscar disponibilidad
            </x-wire-button>
        </div>
    </x-wire-card>

    @if ($searched)
        <div class="grid gap-6 lg:grid-cols-3">

            {{-- Doctores disponibles --}}
            <div class="lg:col-span-2 flex flex-col gap-4">
                @forelse ($this->availableDoctors as $availableDoctor)
                    <x-wire-card>
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-full bg-indigo-100 flex items-center justify-center flex-shrink-0">
                                <span class="text-indigo-600 font-bold text-sm select-none">
                                    {{ strtoupper(substr($availableDoctor->user->name, 0, 1)) }}{{ strtoupper(substr($availableDoctor->user->name, strrpos($availableDoctor->user->name, ' ') + 1, 1)) }}
                                </span>
                            </div>
                            <div class="flex-1">
                                <p class="font-bold text-gray-900">{{ $availableDoctor->user->name }}</p>
                                <p class="text-sm text-indigo-500">{{ $availableDoctor->speciality?->name }}</p>

                                <p class="text-xs text-gray-500 mt-3 mb-1">Horarios disponibles:</p>
                                <button
                                    type="button"
                                    wire:click="selectDoctor({{ $availableDoctor->id }})"
                                    @class([
                                        'rounded-md px-3 py-1.5 text-sm font-medium transition',
                                        'bg-indigo-600 text-white' => $doctor_id === $availableDoctor->id,
                                        'bg-indigo-100 text-indigo-700 hover:bg-indigo-200' => $doctor_id !== $availableDoctor->id,
                                    ])
                                >
                                    {{ $start_time }}
                                </button>
                            </div>
                        </div>
                    </x-wire-card>
                @empty
                    <x-wire-card>
                        <p class="text-sm text-gray-500">
                            No hay doctores disponibles para la fecha y horario seleccionados.
                        </p>
                    </x-wire-card>
                @endforelse
            </div>

            {{-- Resumen de la cita --}}
            <div>
                <x-wire-card>
                    <h2 class="text-lg font-bold text-gray-900 mb-4">Resumen de la cita</h2>

                    <dl class="space-y-2 text-sm mb-4">
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Doctor:</dt>
                            <dd class="font-medium text-gray-900">{{ $this->selectedDoctor?->user->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Fecha:</dt>
                            <dd class="font-medium text-gray-900">{{ $date }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Horario:</dt>
                            <dd class="font-medium text-gray-900">{{ $start_time }} - {{ $end_time }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-gray-500">Duración:</dt>
                            <dd class="font-medium text-gray-900">{{ $this->durationInMinutes() }} minutos</dd>
                        </div>
                    </dl>

                    @error('doctor_id')
                        <p class="text-sm text-red-600 mb-2">{{ $message }}</p>
                    @enderror

                    <x-wire-native-select
                        label="Paciente"
                        wire:model="patient_id"
                        class="mb-4"
                        :error="$errors->first('patient_id')">
                        <option value="">-- Seleccionar paciente --</option>
                        @foreach ($this->patients as $patient)
                            <option value="{{ $patient->id }}">{{ $patient->user->name }}</option>
                        @endforeach
                    </x-wire-native-select>

                    <x-wire-textarea
                        label="Motivo de la cita"
                        wire:model="reason"
                        rows="3"
                        placeholder="Describe el motivo de la consulta..."
                        :error="$errors->first('reason')" />

                    <div class="mt-4 flex justify-end">
                        <x-wire-button primary wire:click="confirm">
                            Confirmar cita
                        </x-wire-button>
                    </div>
                </x-wire-card>
            </div>
        </div>
    @endif
</div>

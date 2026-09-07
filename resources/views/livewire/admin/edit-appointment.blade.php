<div>
    @php
        $breadcrumbs = [
            ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
            ['name' => 'Citas', 'href' => route('admin.appointments.index')],
            ['name' => 'Editar'],
        ];
    @endphp

    @include('layouts.includes.breadcrumb', ['breadcrumbs' => $breadcrumbs])

    <form wire:submit.prevent="save">

        {{-- Información de la cita --}}
        <x-wire-card class="mb-6">
            <div class="lg:flex lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-lg font-bold text-gray-900">{{ $appointment->patient->user->name }}</h2>
                    <p class="text-sm text-gray-500">Doctor: {{ $appointment->doctor->user->name }}</p>
                </div>

                <div class="mt-4 flex gap-3 lg:mt-0">
                    <x-wire-button flat href="{{ route('admin.appointments.index') }}">
                        Volver
                    </x-wire-button>
                    <x-wire-button primary type="submit" icon="check">
                        Guardar cambios
                    </x-wire-button>
                </div>
            </div>
        </x-wire-card>

        {{-- Datos de la cita --}}
        <x-wire-card>
            <h2 class="text-lg font-bold text-gray-900 mb-4">Datos de la cita</h2>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-wire-input
                    label="Fecha"
                    type="date"
                    wire:model="date"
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
                    label="Estado"
                    wire:model="status"
                    :error="$errors->first('status')">
                    <option value="{{ \App\Models\Appointment::STATUS_SCHEDULED }}">Programado</option>
                    <option value="{{ \App\Models\Appointment::STATUS_CANCELLED }}">Cancelado</option>
                    <option value="{{ \App\Models\Appointment::STATUS_COMPLETED }}">Completado</option>
                </x-wire-native-select>
            </div>

            <x-wire-textarea
                label="Motivo de la cita"
                wire:model="reason"
                rows="3"
                class="mt-4"
                placeholder="Describe el motivo de la consulta..."
                :error="$errors->first('reason')" />
        </x-wire-card>
    </form>
</div>

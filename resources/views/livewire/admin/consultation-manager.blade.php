<div>
    @php
        $breadcrumbs = [
            ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
            ['name' => 'Citas', 'href' => route('admin.appointments.index')],
            ['name' => 'Consulta'],
        ];

        $errorGroups = [
            'consulta' => ['diagnosis', 'treatment', 'notes'],
            'receta' => ['medications', 'medications.*.name', 'medications.*.dosage', 'medications.*.frequency'],
        ];
    @endphp

    @include('layouts.includes.breadcrumb', ['breadcrumbs' => $breadcrumbs])

    {{-- Encabezado del paciente --}}
    <x-wire-card class="mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center flex-shrink-0">
                    <span class="text-purple-600 font-bold select-none">
                        {{ strtoupper(substr($appointment->patient->user->name, 0, 1)) }}{{ strtoupper(substr($appointment->patient->user->name, strrpos($appointment->patient->user->name, ' ') + 1, 1)) }}
                    </span>
                </div>
                <div>
                    <p class="font-bold text-gray-900">{{ $appointment->patient->user->name }}</p>
                    <p class="text-sm text-gray-500">DNI: {{ $appointment->patient->user->identification_number ?? 'N/A' }}</p>
                    <p class="text-sm text-gray-500">
                        {{ $appointment->date->format('d/m/Y') }} ·
                        {{ substr($appointment->start_time, 0, 5) }} - {{ substr($appointment->end_time, 0, 5) }} ·
                        Dr. {{ $appointment->doctor->user->name }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-3">
                <x-wire-button gray wire:click="$set('showHistoryModal', true)">
                    <i class="fa-solid fa-notes-medical"></i>
                    Ver Historia
                </x-wire-button>
                <x-wire-button gray wire:click="$set('showPreviousConsultationsModal', true)">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    Consultas Anteriores
                </x-wire-button>
            </div>
        </div>
    </x-wire-card>

    {{-- Tabs de Consulta / Receta --}}
    <x-wire-card>
        <div x-data="{ tab: $wire.entangle('activeTab') }">
            <div class="border-b border-gray-200">
                <ul class="flex flex-wrap -mb-px text-sm font-medium text-center text-gray-500">

                    {{-- Tab: Consulta --}}
                    @php $hasError = $errors->hasAny($errorGroups['consulta']); @endphp
                    <li class="me-2">
                        <a href="#" x-on:click.prevent="tab = 'consulta'"
                           :class="{
                               'text-red-600 border-red-600': {{ $hasError ? 'true' : 'false' }} && tab !== 'consulta',
                               'text-blue-600 border-blue-600 active': tab === 'consulta' && !{{ $hasError ? 'true' : 'false' }},
                               'text-red-600 border-red-600 active': tab === 'consulta' && {{ $hasError ? 'true' : 'false' }},
                               'border-transparent hover:text-blue-600 hover:border-gray-300': tab !== 'consulta' && !{{ $hasError ? 'true' : 'false' }},
                           }"
                           class="inline-flex items-center justify-center p-4 border-b-2 rounded-t-lg group transition-colors duration-200"
                           :aria-current="tab === 'consulta' ? 'page' : undefined">
                            <i class="fa-solid fa-stethoscope me-2"></i>
                            Consulta
                            @if($hasError)
                                <i class="fa-solid fa-circle-exclamation ms-1 text-xs"></i>
                            @endif
                        </a>
                    </li>

                    {{-- Tab: Receta --}}
                    @php $hasError = $errors->hasAny($errorGroups['receta']); @endphp
                    <li class="me-2">
                        <a href="#" x-on:click.prevent="tab = 'receta'"
                           :class="{
                               'text-red-600 border-red-600': {{ $hasError ? 'true' : 'false' }} && tab !== 'receta',
                               'text-blue-600 border-blue-600 active': tab === 'receta' && !{{ $hasError ? 'true' : 'false' }},
                               'text-red-600 border-red-600 active': tab === 'receta' && {{ $hasError ? 'true' : 'false' }},
                               'border-transparent hover:text-blue-600 hover:border-gray-300': tab !== 'receta' && !{{ $hasError ? 'true' : 'false' }},
                           }"
                           class="inline-flex items-center justify-center p-4 border-b-2 rounded-t-lg group transition-colors duration-200"
                           :aria-current="tab === 'receta' ? 'page' : undefined">
                            <i class="fa-solid fa-pills me-2"></i>
                            Receta
                            @if($hasError)
                                <i class="fa-solid fa-circle-exclamation ms-1 text-xs"></i>
                            @endif
                        </a>
                    </li>
                </ul>
            </div>

            {{-- Contenido: Consulta --}}
            <div x-show="tab === 'consulta'">
                <div class="grid gap-4 mt-6">
                    <x-wire-textarea
                        label="Diagnóstico"
                        wire:model="diagnosis"
                        rows="3"
                        placeholder="Describe el diagnóstico del paciente..."
                        :error="$errors->first('diagnosis')" />

                    <x-wire-textarea
                        label="Tratamiento"
                        wire:model="treatment"
                        rows="3"
                        placeholder="Describe el tratamiento indicado..."
                        :error="$errors->first('treatment')" />

                    <x-wire-textarea
                        label="Notas"
                        wire:model="notes"
                        rows="3"
                        placeholder="Notas adicionales (opcional)..."
                        :error="$errors->first('notes')" />
                </div>
            </div>

            {{-- Contenido: Receta --}}
            <div x-show="tab === 'receta'" style="display: none;">
                <div class="mt-6 flex flex-col gap-4">
                    @foreach ($medications as $index => $medication)
                        <div class="grid gap-4 sm:grid-cols-12 sm:items-end" wire:key="medication-{{ $index }}">
                            <div class="sm:col-span-4">
                                <x-wire-input
                                    label="Medicamento"
                                    wire:model="medications.{{ $index }}.name"
                                    placeholder="Ej. Amoxicilina 500mg"
                                    :error="$errors->first('medications.'.$index.'.name')" />
                            </div>
                            <div class="sm:col-span-3">
                                <x-wire-input
                                    label="Dosis"
                                    wire:model="medications.{{ $index }}.dosage"
                                    placeholder="Ej. 1 cada 8 horas"
                                    :error="$errors->first('medications.'.$index.'.dosage')" />
                            </div>
                            <div class="sm:col-span-4">
                                <x-wire-input
                                    label="Frecuencia / Duración"
                                    wire:model="medications.{{ $index }}.frequency"
                                    placeholder="Ej. Por 7 días"
                                    :error="$errors->first('medications.'.$index.'.frequency')" />
                            </div>
                            <div class="sm:col-span-1">
                                <x-wire-button red wire:click="removeMedication({{ $index }})">
                                    <i class="fa-solid fa-trash"></i>
                                </x-wire-button>
                            </div>
                        </div>
                    @endforeach

                    <div>
                        <x-wire-button gray wire:click="addMedication">
                            <i class="fa-solid fa-plus"></i>
                            Agregar medicamento
                        </x-wire-button>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <x-wire-button flat href="{{ route('admin.appointments.index') }}">
                    Cancelar
                </x-wire-button>
                <x-wire-button primary wire:click="save">
                    Guardar Consulta
                </x-wire-button>
            </div>
        </div>
    </x-wire-card>

    {{-- Modal: Ver Historia --}}
    <x-wire-modal-card title="Historia clínica" wire:model="showHistoryModal">
        <dl class="space-y-4 text-sm">
            <div class="flex justify-between">
                <dt class="text-gray-500 font-semibold">Tipo de sangre:</dt>
                <dd class="text-gray-900">{{ $appointment->patient->bloodType?->name ?? 'Sin registro' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 font-semibold mb-1">Alergias:</dt>
                <dd class="text-gray-900">{{ $appointment->patient->allergies ?: 'Sin registro' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 font-semibold mb-1">Enfermedades crónicas:</dt>
                <dd class="text-gray-900">{{ $appointment->patient->chronic_conditions ?: 'Sin registro' }}</dd>
            </div>
            <div>
                <dt class="text-gray-500 font-semibold mb-1">Antecedentes quirúrgicos:</dt>
                <dd class="text-gray-900">{{ $appointment->patient->surgical_history ?: 'Sin registro' }}</dd>
            </div>
        </dl>

        <x-slot name="footer">
            <x-wire-button flat wire:click="$set('showHistoryModal', false)">
                Cerrar
            </x-wire-button>
            <x-wire-button primary href="{{ route('admin.patients.edit', $appointment->patient) }}?tab=antecedentes" target="_blank">
                Ver expediente completo
            </x-wire-button>
        </x-slot>
    </x-wire-modal-card>

    {{-- Modal: Consultas Anteriores --}}
    <x-wire-modal-card title="Consultas anteriores" wire:model="showPreviousConsultationsModal">
        <div class="flex flex-col gap-3 max-h-96 overflow-y-auto">
            @forelse ($this->previousConsultations as $previous)
                <div class="flex items-start justify-between gap-4 border border-gray-200 rounded-lg p-4" wire:key="previous-{{ $previous->id }}">
                    <div>
                        <p class="font-semibold text-gray-900">{{ $previous->appointment->date->format('d/m/Y') }}</p>
                        <p class="text-sm text-gray-500">Dr. {{ $previous->appointment->doctor->user->name }}</p>
                        <p class="text-sm text-gray-700 mt-2"><span class="font-medium">Diagnóstico:</span> {{ $previous->diagnosis }}</p>
                        <p class="text-sm text-gray-700"><span class="font-medium">Tratamiento:</span> {{ $previous->treatment }}</p>
                    </div>
                    <x-wire-button gray xs wire:click="viewConsultationDetail({{ $previous->id }})">
                        Consultar Detalle
                    </x-wire-button>
                </div>
            @empty
                <p class="text-sm text-gray-500">Este paciente no tiene consultas anteriores.</p>
            @endforelse
        </div>

        <x-slot name="footer">
            <x-wire-button flat wire:click="$set('showPreviousConsultationsModal', false)">
                Cerrar
            </x-wire-button>
        </x-slot>
    </x-wire-modal-card>

    {{-- Modal: Detalle de consulta --}}
    <x-wire-modal-card title="Detalle de la consulta" wire:model="showDetailModal">
        @if ($this->detailedConsultation)
            <dl class="space-y-4 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500 font-semibold">Fecha:</dt>
                    <dd class="text-gray-900">{{ $this->detailedConsultation->appointment->date->format('d/m/Y') }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-gray-500 font-semibold">Doctor:</dt>
                    <dd class="text-gray-900">{{ $this->detailedConsultation->appointment->doctor->user->name }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 font-semibold mb-1">Diagnóstico:</dt>
                    <dd class="text-gray-900">{{ $this->detailedConsultation->diagnosis }}</dd>
                </div>
                <div>
                    <dt class="text-gray-500 font-semibold mb-1">Tratamiento:</dt>
                    <dd class="text-gray-900">{{ $this->detailedConsultation->treatment }}</dd>
                </div>
                @if ($this->detailedConsultation->notes)
                    <div>
                        <dt class="text-gray-500 font-semibold mb-1">Notas:</dt>
                        <dd class="text-gray-900">{{ $this->detailedConsultation->notes }}</dd>
                    </div>
                @endif
                @if ($this->detailedConsultation->medications->isNotEmpty())
                    <div>
                        <dt class="text-gray-500 font-semibold mb-2">Medicamentos recetados:</dt>
                        <dd>
                            <ul class="space-y-2">
                                @foreach ($this->detailedConsultation->medications as $medication)
                                    <li class="border border-gray-200 rounded-lg p-3">
                                        <p class="font-medium text-gray-900">{{ $medication->name }}</p>
                                        <p class="text-gray-500">{{ $medication->dosage }} · {{ $medication->frequency }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        </dd>
                    </div>
                @endif
            </dl>
        @endif

        <x-slot name="footer">
            <x-wire-button flat wire:click="closeConsultationDetail">
                Cerrar
            </x-wire-button>
        </x-slot>
    </x-wire-modal-card>
</div>

<div>
    <form wire:submit.prevent="save">

        {{-- Header con avatar, nombre y botones --}}
        <x-wire-card class="mb-8">
            <div class="lg:flex lg:justify-between lg:items-center">
                <div class="flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full bg-indigo-500 flex items-center justify-center flex-shrink-0">
                        <span class="text-white font-bold text-xl select-none">
                            {{ strtoupper(substr($doctor->user->name, 0, 1)) }}{{ strtoupper(substr($doctor->user->name, strrpos($doctor->user->name, ' ') + 1, 1)) }}
                        </span>
                    </div>
                    <p class="text-xl font-bold text-gray-900">{{ $doctor->user->name }}</p>
                </div>

                <div class="flex gap-3">
                    <x-wire-button flat href="{{ route('admin.doctors.index') }}">
                        Volver
                    </x-wire-button>
                    <x-wire-button primary type="submit" icon="check">
                        Guardar cambios
                    </x-wire-button>
                </div>
            </div>
        </x-wire-card>

        {{-- Tabs --}}
        <x-wire-card>
            @if (session()->has('message'))
                <x-wire-alert title="{{ session('message') }}" positive class="mb-4" />
            @endif

            <div x-data="{ tab: $wire.entangle('activeTab') }">

                {{-- Menú de pestañas --}}
                <div class="border-b border-gray-200">
                    <ul class="flex flex-wrap -mb-px text-sm font-medium text-center text-gray-500">

                        {{-- Tab 1: Datos personales --}}
                        <li class="me-2">
                            <a href="#" x-on:click.prevent="tab = 'datos-personales'"
                               :class="{
                                   'text-blue-600 border-blue-600 active': tab === 'datos-personales',
                                   'border-transparent hover:text-blue-600 hover:border-gray-300': tab !== 'datos-personales'
                               }"
                               class="inline-flex items-center justify-center p-4 border-b-2 rounded-t-lg group transition-colors duration-200"
                               :aria-current="tab === 'datos-personales' ? 'page' : undefined">
                                <i class="fa-solid fa-user me-2"></i>
                                Datos personales
                            </a>
                        </li>

                        {{-- Tab 2: Información profesional --}}
                        @php $hasProfError = $errors->hasAny(['speciality_id', 'medical_license_number', 'biography']); @endphp
                        <li class="me-2">
                            <a href="#" x-on:click.prevent="tab = 'informacion-profesional'"
                               :class="{
                                   'text-red-600 border-red-600': {{ $hasProfError ? 'true' : 'false' }} && tab !== 'informacion-profesional',
                                   'text-blue-600 border-blue-600 active': tab === 'informacion-profesional' && !{{ $hasProfError ? 'true' : 'false' }},
                                   'text-red-600 border-red-600 active': tab === 'informacion-profesional' && {{ $hasProfError ? 'true' : 'false' }},
                                   'border-transparent hover:text-blue-600 hover:border-gray-300': tab !== 'informacion-profesional' && !{{ $hasProfError ? 'true' : 'false' }},
                               }"
                               class="inline-flex items-center justify-center p-4 border-b-2 rounded-t-lg group transition-colors duration-200"
                               :aria-current="tab === 'informacion-profesional' ? 'page' : undefined">
                                <i class="fa-solid fa-stethoscope me-2"></i>
                                Información profesional
                                @if($hasProfError)
                                    <span class="w-2 h-2 rounded-full bg-red-600 ms-1 inline-block"></span>
                                @endif
                            </a>
                        </li>

                    </ul>
                </div>

                {{-- Tab 1: Datos Personales --}}
                <div x-show="tab === 'datos-personales'">
                    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-r-lg shadow-sm mt-6">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <i class="fa-solid fa-user-gear text-blue-500 text-xl mt-1"></i>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-bold text-blue-800">Edición de cuenta de usuario</h3>
                                    <div class="mt-1 text-sm text-blue-600">
                                        <p>La <strong>información de acceso</strong> (Nombre, email y contraseña)
                                            debe gestionarse desde la cuenta de usuario asociada.</p>
                                    </div>
                                </div>
                            </div>
                            <div class="flex-shrink-0">
                                <x-wire-button primary sm href="{{ route('admin.users.edit', $doctor->user) }}" target="_blank">
                                    Editar usuario
                                    <i class="fa-solid fa-arrow-up-right-from-square ms-2"></i>
                                </x-wire-button>
                            </div>
                        </div>
                    </div>

                    <div class="grid lg:grid-cols-2 gap-4">
                        <div>
                            <span class="text-gray-500 font-semibold">Teléfono:</span>
                            <span class="text-gray-900 text-sm ml-1">{{ $doctor->user->phone }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 font-semibold">Email:</span>
                            <span class="text-gray-900 text-sm ml-1">{{ $doctor->user->email }}</span>
                        </div>
                        <div>
                            <span class="text-gray-500 font-semibold">Dirección:</span>
                            <span class="text-gray-900 text-sm ml-1">{{ $doctor->user->address }}</span>
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Información Profesional --}}
                <div x-show="tab === 'informacion-profesional'" style="display: none;">
                    <div class="flex flex-col gap-5 mt-6">

                        <x-wire-native-select
                            label="Especialidad"
                            wire:model="speciality_id"
                            :error="$errors->first('speciality_id')">
                            <option value="">-- Seleccionar especialidad --</option>
                            @foreach ($specialities as $s)
                                <option value="{{ $s->id }}">{{ $s->name }}</option>
                            @endforeach
                        </x-wire-native-select>

                        <x-wire-input
                            label="Número de licencia médica"
                            wire:model="medical_license_number"
                            placeholder="Ej: 6549876341654654"
                            :error="$errors->first('medical_license_number')" />

                        <x-wire-textarea
                            label="Biografía"
                            wire:model="biography"
                            placeholder="Descripción del doctor..."
                            rows="4"
                            :error="$errors->first('biography')" />

                    </div>
                </div>

            </div>
        </x-wire-card>

    </form>
</div>

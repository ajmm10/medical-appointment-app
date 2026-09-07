<div>
    @php
        $breadcrumbs = [
            ['name' => 'Dashboard', 'href' => route('admin.dashboard')],
            ['name' => 'Doctores', 'href' => route('admin.doctors.index')],
            ['name' => 'Horarios'],
        ];
    @endphp

    @include('layouts.includes.breadcrumb', ['breadcrumbs' => $breadcrumbs])

    <x-wire-card class="mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-indigo-100 flex items-center justify-center flex-shrink-0">
                    <span class="text-indigo-600 font-bold select-none">
                        {{ strtoupper(substr($doctor->user->name, 0, 1)) }}{{ strtoupper(substr($doctor->user->name, strrpos($doctor->user->name, ' ') + 1, 1)) }}
                    </span>
                </div>
                <div>
                    <p class="font-bold text-gray-900">{{ $doctor->user->name }}</p>
                    <p class="text-sm text-indigo-500">{{ $doctor->speciality?->name }}</p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <x-wire-button gray xs wire:click="previousWeek">
                    <i class="fa-solid fa-chevron-left"></i>
                </x-wire-button>
                <x-wire-button gray xs wire:click="goToCurrentWeek">
                    Hoy
                </x-wire-button>
                <x-wire-button gray xs wire:click="nextWeek">
                    <i class="fa-solid fa-chevron-right"></i>
                </x-wire-button>
            </div>
        </div>
    </x-wire-card>

    <x-wire-card>
        <h2 class="text-lg font-bold text-gray-900 mb-4">
            Semana del {{ $this->days[0]->format('d/m/Y') }} al {{ $this->days[6]->format('d/m/Y') }}
        </h2>

        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr>
                        <th class="p-2 border border-gray-200 bg-gray-50 text-gray-500 font-semibold">Hora</th>
                        @foreach ($this->days as $day)
                            <th class="p-2 border border-gray-200 bg-gray-50 text-gray-700 font-semibold whitespace-nowrap">
                                {{ $day->translatedFormat('D d/m') }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($this->timeSlots as $time)
                        <tr wire:key="slot-{{ $time }}">
                            <td class="p-2 border border-gray-200 text-gray-500 font-medium whitespace-nowrap">
                                {{ $time }}
                            </td>
                            @foreach ($this->days as $day)
                                @php
                                    $appointment = $this->appointmentFor($day->format('Y-m-d'), $time);
                                @endphp
                                <td class="p-2 border border-gray-200 align-top {{ $appointment ? 'bg-indigo-50' : '' }}" wire:key="cell-{{ $day->format('Y-m-d') }}-{{ $time }}">
                                    @if ($appointment)
                                        <p class="font-semibold text-indigo-700 text-xs">{{ $appointment->patient->user->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $appointment->statusLabel() }}</p>
                                    @else
                                        <span class="text-xs text-gray-300">Disponible</span>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-wire-card>
</div>

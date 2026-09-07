<x-admin-layout title="Convenios de Seguro" :breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Convenios de Seguro',
    ],
]">

    <x-slot name="action">
        <x-wire-button blue href="{{ route('admin.insurances.create') }}">
            <i class="fa-solid fa-plus mr-1"></i>
            Nuevo convenio
        </x-wire-button>
    </x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-center">
                <div class="space-y-2">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-600">
                        Convenios y Coberturas
                    </p>
                    <h2 class="text-2xl font-semibold text-slate-900">
                        Gestión de convenios de seguro médico
                    </h2>
                    <p class="max-w-2xl text-sm leading-6 text-slate-600">
                        Administra las aseguradoras en convenio, códigos identificadores y los porcentajes de cobertura/descuento aplicables en las consultas de los pacientes.
                    </p>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Convenios Activos</p>
                        <p class="mt-2 text-sm font-medium text-slate-900">
                            {{ \App\Models\Insurance::query()->where('status', true)->count() }} convenios listos para uso
                        </p>
                    </div>

                    <div class="rounded-xl border border-emerald-100 bg-emerald-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-emerald-600">Cobertura Máxima</p>
                        <p class="mt-2 text-sm font-medium text-slate-900">
                            Hasta {{ number_format(\App\Models\Insurance::query()->max('discount_rate') ?? 0, 0) }}% de cobertura registrado
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <x-wire-card>
            <div class="mb-4 space-y-1">
                <h2 class="text-lg font-semibold text-slate-900">Listado de Convenios</h2>
                <p class="text-sm text-slate-500">
                    Consulta y modifica los convenios de seguro médico disponibles en la plataforma.
                </p>
            </div>

            <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Código</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Aseguradora / Nombre</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Descuento / Cobertura</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Descripción</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Estado</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($insurances as $insurance)
                            <tr class="hover:bg-slate-50 transition duration-150">
                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-900">
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-1 text-xs font-medium text-slate-700">
                                        {{ $insurance->code }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm font-medium text-slate-900">
                                    {{ $insurance->name }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-slate-800">
                                    <span class="font-semibold text-emerald-600">
                                        {{ number_format($insurance->discount_rate, 2) }}%
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-slate-500 max-w-xs truncate" title="{{ $insurance->description }}">
                                    {{ $insurance->description ?: 'Sin descripción' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm">
                                    @if ($insurance->status)
                                        <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                                            Activo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                                            Inactivo
                                        </span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium">
                                    <div class="flex justify-end gap-2">
                                        <x-wire-button xs flat blue href="{{ route('admin.insurances.edit', $insurance) }}">
                                            <i class="fa-solid fa-pen"></i>
                                        </x-wire-button>

                                        <form action="{{ route('admin.insurances.destroy', $insurance) }}" method="POST" class="delete-form inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <x-wire-button xs flat red type="submit">
                                                <i class="fa-solid fa-trash"></i>
                                            </x-wire-button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">
                                    No se encontraron convenios de seguro registrados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $insurances->links() }}
            </div>
        </x-wire-card>
    </div>
</x-admin-layout>

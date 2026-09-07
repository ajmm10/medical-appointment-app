<x-admin-layout title="Editar Convenio" :breadcrumbs="[
    [
        'name' => 'Dashboard',
        'href' => route('admin.dashboard'),
    ],
    [
        'name' => 'Convenios de Seguro',
        'href' => route('admin.insurances.index'),
    ],
    [
        'name' => 'Editar convenio',
    ],
]">

    <x-slot name="action">
        <x-wire-button blue href="{{ route('admin.insurances.index') }}">
            <i class="fa-solid fa-arrow-left mr-1"></i>
            Volver
        </x-wire-button>
    </x-slot>

    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem] lg:items-center">
                <div class="space-y-2">
                    <p class="text-sm font-semibold uppercase tracking-[0.2em] text-emerald-600">
                        Modificar Convenio
                    </p>
                    <h2 class="text-2xl font-semibold text-slate-900">
                        Editar convenio: {{ $insurance->name }}
                    </h2>
                    <p class="max-w-2xl text-sm leading-6 text-slate-600">
                        Actualiza la información de la aseguradora, el código único y el porcentaje de cobertura aplicable.
                    </p>
                </div>
            </div>
        </section>

        <x-wire-card>
            <form action="{{ route('admin.insurances.update', $insurance) }}" method="POST" class="space-y-6">
                @csrf
                @method('PUT')

                <div class="grid gap-6 md:grid-cols-2">
                    <div class="space-y-2">
                        <x-wire-input
                            label="Nombre de la Aseguradora"
                            name="name"
                            placeholder="Ej. GNP Seguros, Axa, MetLife"
                            value="{{ old('name', $insurance->name) }}"
                            required
                        />
                    </div>

                    <div class="space-y-2">
                        <x-wire-input
                            label="Código del Convenio"
                            name="code"
                            placeholder="Ej. GNP-CONV, AXA-01"
                            value="{{ old('code', $insurance->code) }}"
                            required
                        />
                    </div>

                    <div class="space-y-2">
                        <x-wire-input
                            label="Porcentaje de Descuento / Cobertura"
                            name="discount_rate"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            placeholder="Ej. 15.00"
                            value="{{ old('discount_rate', $insurance->discount_rate) }}"
                            required
                        />
                    </div>

                    <div class="space-y-2 flex items-center pt-6">
                        <x-wire-checkbox
                            id="status"
                            name="status"
                            label="Convenio Activo"
                            description="Permite aplicar este convenio a las consultas y citas médicas."
                            value="1"
                            :checked="old('status', $insurance->status)"
                        />
                    </div>

                    <div class="space-y-2 md:col-span-2">
                        <x-wire-textarea
                            label="Descripción / Notas del Convenio"
                            name="description"
                            placeholder="Describe los términos o alcances del convenio de seguro..."
                        >{{ old('description', $insurance->description) }}</x-wire-textarea>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6">
                    <x-wire-button href="{{ route('admin.insurances.index') }}" flat label="Cancelar" />
                    <x-wire-button type="submit" blue label="Guardar Cambios" />
                </div>
            </form>
        </x-wire-card>
    </div>
</x-admin-layout>

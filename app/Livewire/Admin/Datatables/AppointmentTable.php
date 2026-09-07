<?php

namespace App\Livewire\Admin\Datatables;

use App\Models\Appointment;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;

class AppointmentTable extends DataTableComponent
{
    public function builder(): Builder
    {
        return Appointment::query()->with(['patient.user', 'doctor.user']);
    }

    public function configure(): void
    {
        $this->setPrimaryKey('id');
        $this->setAdditionalSelects(['appointments.status']);
        $this->setDefaultSort('date', 'desc');
        $this->setPerPage(10);
        $this->setPerPageAccepted([10, 25, 50]);
        $this->setSearchPlaceholder('Buscar');
        $this->setQueryStringDisabled();
        $this->setSortingPillsDisabled();
        $this->setFilterPillsDisabled();
        $this->setSecondaryHeaderDisabled();
        $this->setTableWrapperAttributes([
            'class' => 'overflow-x-auto rounded-lg border border-slate-200 bg-white',
            'default' => false,
        ]);
        $this->setToolBarAttributes([
            'class' => 'mb-4 flex flex-col gap-3 px-0 sm:flex-row sm:items-center sm:justify-between',
            'default-styling' => false,
        ]);
        $this->setPerPageFieldAttributes([
            'class' => 'w-24 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-300 focus:ring focus:ring-indigo-200',
            'default-styling' => false,
            'default-colors' => false,
        ]);
        $this->setTableAttributes([
            'class' => 'min-w-full',
            'default' => false,
        ]);
        $this->setTheadAttributes([
            'class' => 'bg-slate-50',
            'default' => false,
        ]);
        $this->setThAttributes(function (): array {
            return [
                'class' => 'px-6 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500',
            ];
        });
        $this->setTdAttributes(function (): array {
            return [
                'class' => 'px-6 py-4 text-sm text-slate-800',
            ];
        });
        $this->setSearchFieldAttributes([
            'class' => 'w-full rounded-md border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-indigo-300 focus:ring focus:ring-indigo-200',
            'default' => false,
            'default-styling' => false,
            'default-colors' => false,
        ]);
    }

    public function columns(): array
    {
        return [
            Column::make('Id', 'id')
                ->sortable(),
            Column::make('Paciente', 'patient.user.name')
                ->searchable()
                ->sortable(),
            Column::make('Doctor', 'doctor.user.name')
                ->searchable()
                ->sortable(),
            Column::make('Fecha', 'date')
                ->sortable()
                ->format(fn (mixed $value, Appointment $row) => $row->date->format('d/m/Y')),
            Column::make('Hora', 'start_time')
                ->sortable()
                ->format(fn (mixed $value, Appointment $row) => substr((string) $row->start_time, 0, 5)),
            Column::make('Hora fin', 'end_time')
                ->sortable()
                ->format(fn (mixed $value, Appointment $row) => substr((string) $row->end_time, 0, 5)),
            Column::make('Estado')
                ->label(fn (Appointment $appointment) => view('admin.appointments.status', ['appointment' => $appointment])),
            Column::make('Acciones')
                ->label(fn (Appointment $appointment) => view('admin.appointments.actions', ['appointment' => $appointment])),
        ];
    }
}

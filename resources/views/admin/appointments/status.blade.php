@php
    $statusClasses = match ($appointment->status) {
        \App\Models\Appointment::STATUS_SCHEDULED => 'bg-blue-100 text-blue-700',
        \App\Models\Appointment::STATUS_CANCELLED => 'bg-red-100 text-red-700',
        \App\Models\Appointment::STATUS_COMPLETED => 'bg-emerald-100 text-emerald-700',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusClasses }}">
    {{ $appointment->statusLabel() }}
</span>

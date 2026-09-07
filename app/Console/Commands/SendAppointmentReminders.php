<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Services\WhatsAppService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SendAppointmentReminders extends Command
{
    protected $signature = 'appointments:send-reminders';

    protected $description = 'Envía recordatorios de WhatsApp para citas programadas mañana';

    public function handle(WhatsAppService $whatsApp): int
    {
        $tomorrow = Carbon::tomorrow()->toDateString();

        $appointments = Appointment::query()
            ->with(['patient.user', 'doctor.user'])
            ->whereDate('date', $tomorrow)
            ->where('status', Appointment::STATUS_SCHEDULED)
            ->get();

        if ($appointments->isEmpty()) {
            $this->info("No hay citas programadas para mañana ({$tomorrow}).");

            return self::SUCCESS;
        }

        $sent = 0;

        foreach ($appointments as $appointment) {
            $phone = $appointment->patient->user->phone ?? null;

            if (! $phone) {
                $this->warn("Paciente ID {$appointment->patient_id} no tiene número de teléfono.");

                continue;
            }

            $date = Carbon::parse($appointment->date)->translatedFormat('l d \d\e F \d\e Y');
            $message = "⚠️ *Recordatorio de Cita Médica*\n\n"
                ."Hola {$appointment->patient->user->name}, te recordamos que tienes una cita médica *mañana*.\n\n"
                ."📅 *Fecha:* {$date}\n"
                ."⏰ *Hora:* {$appointment->start_time}\n"
                ."👨‍⚕️ *Doctor:* {$appointment->doctor->user->name}\n"
                ."📋 *Motivo:* {$appointment->reason}\n\n"
                .'Por favor, confirma tu asistencia o avísanos si necesitas cancelar.';

            if ($whatsApp->send($phone, $message)) {
                $this->info("Recordatorio enviado a {$appointment->patient->user->name} ({$phone}).");
                $sent++;
            }
        }

        $this->info("Total de recordatorios enviados: {$sent} de {$appointments->count()}.");

        return self::SUCCESS;
    }
}

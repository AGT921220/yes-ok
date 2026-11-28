<?php

namespace App\Features\Appointments\Jobs;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class GenerateUpcomingAppointmentRemindersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private ?string $window = null) {}

    public function handle(): void
    {
        $window = $this->window ?: '24h';
        $appointments = $this->getAppointments($window);

        Log::info('Generando recordatorios WhatsApp', [
            'window' => $window,
            'count' => $appointments->count(),
        ]);

        foreach ($appointments as $appointment) {
            RemindUpcomingAppointmentsViaWhatsAppJob::dispatch($appointment->id)->onQueue('whatsapp');
        }
    }

    private function getAppointments(string $window): Collection
    {
        $hoursBefore = $window === 'same_day'
            ? (int) config('booking.reminder_same_day_hours_before', 2)
            : (int) config('booking.reminder_hours_before', 24);

        if ($hoursBefore <= 0) {
            return collect();
        }

        $target = Carbon::now()->addHours($hoursBefore);
        $date = $target->toDateString();
        $from = $target->copy()->subMinutes(30)->format('H:i:s');
        $to = $target->copy()->addMinutes(30)->format('H:i:s');

        return Appointment::query()
            ->with('client')
            ->where('date', $date)
            ->whereBetween('start_time', [$from, $to])
            ->where('is_personal', false)
            ->whereNotNull('client_id')
            ->whereIn('status', [
                AppointmentStatus::PENDIENTE->value,
                AppointmentStatus::CONFIRMADA->value,
            ])
            ->get();
    }
}

<?php

namespace App\Features\Appointments\Jobs;

use App\Features\WhatsApp\Application\DTO\SendTextMessageInput;
use App\Features\WhatsApp\Application\UseCases\SendWhatsappMessage;
use App\Models\Appointment;
use App\Support\WhatsAppAppointmentMessages;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendAppointmentConfirmationWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private int $appointmentId) {}

    public function handle(SendWhatsappMessage $sendWhatsappMessage): void
    {
        $appointment = Appointment::with(['client', 'services'])->find($this->appointmentId);
        if (! $appointment || $appointment->is_personal) {
            return;
        }

        $client = $appointment->client;
        if (! $client?->whatsapp) {
            Log::info('Confirmación WhatsApp omitida: sin teléfono', [
                'appointment_id' => $this->appointmentId,
            ]);

            return;
        }

        if ($client->consent_notifications === false) {
            Log::info('Confirmación WhatsApp omitida: sin consentimiento', [
                'appointment_id' => $this->appointmentId,
            ]);

            return;
        }

        $message = WhatsAppAppointmentMessages::confirmation($appointment);

        try {
            $sendWhatsappMessage(new SendTextMessageInput(
                to: $client->whatsapp,
                message: $message,
            ));
        } catch (\Throwable $e) {
            Log::error('Error enviando confirmación WhatsApp de cita', [
                'appointment_id' => $this->appointmentId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}

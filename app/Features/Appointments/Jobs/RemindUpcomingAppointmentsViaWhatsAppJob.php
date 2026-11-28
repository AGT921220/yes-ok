<?php

namespace App\Features\Appointments\Jobs;

use App\Enums\AppointmentStatus;
use App\Features\WhatsApp\Application\DTO\SendTextMessageInput;
use App\Features\WhatsApp\Application\UseCases\SendWhatsappMessage;
use App\Features\WhatsApp\Application\UseCases\SendWhatsappTemplate;
use App\Features\WhatsApp\Domain\Templates\AppointmentConfirmationRequestTemplate;
use App\Models\Appointment;
use App\Support\WhatsAppAppointmentMessages;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class RemindUpcomingAppointmentsViaWhatsAppJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(private int $appointmentId) {}

    public function tags(): array
    {
        return [
            'event:remind-upcoming-whatsapp',
            'appointmentId:'.$this->appointmentId,
        ];
    }

    public function handle(SendWhatsappMessage $sendWhatsappMessage, SendWhatsappTemplate $sendWhatsappTemplate): void
    {
        $appointment = Appointment::with(['client', 'services', 'staff'])->find($this->appointmentId);
        if (! $appointment || $appointment->is_personal) {
            return;
        }

        if (in_array($appointment->status, [AppointmentStatus::CANCELADA, AppointmentStatus::COMPLETADA], true)) {
            return;
        }

        $client = $appointment->client;
        if (! $client?->whatsapp || $client->consent_notifications === false) {
            return;
        }

        $message = WhatsAppAppointmentMessages::reminder($appointment);

        try {
            $sendWhatsappMessage(new SendTextMessageInput(
                to: $client->whatsapp,
                message: $message,
            ));
        } catch (\Throwable $e) {
            Log::warning('Recordatorio texto falló; se intenta plantilla Twilio', [
                'appointment_id' => $this->appointmentId,
                'error' => $e->getMessage(),
            ]);
            $this->fallbackTemplate($sendWhatsappTemplate, $appointment, $client->whatsapp);
        }
    }

    private function fallbackTemplate(SendWhatsappTemplate $sendWhatsappTemplate, Appointment $appointment, string $phone): void
    {
        $date = Carbon::parse($appointment->date)->toDateString();
        $time = Carbon::parse($appointment->start_time)->format('g:i A');
        $staffName = $appointment->staff?->name ?: (string) config('booking.business_name', 'Yes-Ok');
        $location = $appointment->location
            ?: (string) config('booking.business_address', '')
            ?: 'la dirección acordada';
        $contact = (string) config('booking.business_phone', '') ?: $phone;

        $template = new AppointmentConfirmationRequestTemplate(
            $appointment->id,
            $staffName,
            $appointment->client->full_name,
            $date,
            $time,
            $location,
            $contact
        );

        $sendWhatsappTemplate($phone, $template);
    }
}

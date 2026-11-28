<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Client;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Controlador para webhooks de Twilio
 * Maneja mensajes entrantes y actualizaciones de estado
 */
class TwilioWebhookController extends Controller
{
    /**
     * Recibe mensajes entrantes de WhatsApp vía Twilio
     * POST /webhooks/twilio/whatsapp
     */
    public function handleInboundMessage(Request $request): JsonResponse
    {
        try {

            $action = $request->input('ButtonPayload', null);
            if ($action) {
                $payload = json_decode($action, true);

                $type = $payload['type'] ?? null;
                $appointmentId = $payload['appointment_id'] ?? null;

                if (!$type || !$appointmentId) {
                    return response()->json([
                        'message' => 'Invalid payload',
                    ], 200);
                }

                if ($type == Appointment::CONFIRMATION_WHATSAPP_TEXT_ACTION) {
                    $appointment = Appointment::find($appointmentId);
                    if ($appointment) {
                        $appointment->status = AppointmentStatus::CONFIRMADA;
                        $appointment->save();
                    }
                }
                if ($type == Appointment::CANCELLATION_WHATSAPP_TEXT_ACTION) {
                    $appointment = Appointment::find($appointmentId);
                    if ($appointment) {
                        app(AppointmentService::class)->cancel(
                            $appointment,
                            'Cancelada por el cliente desde WhatsApp',
                            true
                        );
                    }
                }
            }

            $body = strtoupper(trim((string) $request->input('Body', '')));
            $from = $this->normalizePhoneNumber((string) $request->input('From', ''));
            if ($body !== '' && $from !== '') {
                $this->applyTextConfirmation($from, $body);
            }

            return response()->json([
                'status' => 'received',
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error al procesar mensaje entrante de Twilio', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Error al procesar mensaje',
            ], 500);
        }
    }

    /**
     * Recibe actualizaciones de estado de mensajes
     * POST /webhooks/twilio/status
     */
    public function handleStatusCallback(Request $request): JsonResponse
    {
        try {
            $messageSid = $request->input('MessageSid', '');
            $status = $request->input('MessageStatus', '');
            $to = $request->input('To', '');
            $from = $request->input('From', '');
            $errorCode = $request->input('ErrorCode', null);
            $errorMessage = $request->input('ErrorMessage', null);

            Log::info('Status callback de Twilio WhatsApp', [
                'message_sid' => $messageSid,
                'status' => $status,
                'to' => $to,
                'from' => $from,
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
            ]);

            // Mapear estados de Twilio a estados internos
            $internalStatus = $this->mapTwilioStatus($status);

            // TODO: Actualizar estado del mensaje en BD si aplica
            // Ejemplo: NotificationLog::where('external_id', $messageSid)->update(['status' => $internalStatus]);

            return response()->json([
                'status' => 'processed',
                'message_sid' => $messageSid,
                'internal_status' => $internalStatus,
            ], 200);
        } catch (\Exception $e) {
            Log::error('Error al procesar status callback de Twilio', [
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'request' => $request->all(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Error al procesar status',
            ], 500);
        }
    }

    /**
     * Normaliza número de teléfono (remueve prefijo whatsapp:)
     */
    private function normalizePhoneNumber(string $phone): string
    {
        return str_replace('whatsapp:', '', $phone);
    }

    /**
     * Respuestas de texto CONFIRMO / CANCELAR (doble confirmación estilo AgendaPro).
     */
    private function applyTextConfirmation(string $from, string $body): void
    {
        $digits = preg_replace('/\D/', '', $from) ?: '';
        $local = strlen($digits) > 10 ? substr($digits, -10) : $digits;
        if ($local === '') {
            return;
        }

        $client = Client::query()
            ->where('whatsapp', $local)
            ->orWhere('whatsapp', $digits)
            ->orWhere('whatsapp', 'like', '%'.$local)
            ->first();
        if (! $client) {
            return;
        }

        $appointment = Appointment::query()
            ->where('client_id', $client->id)
            ->whereIn('status', [AppointmentStatus::PENDIENTE->value, AppointmentStatus::CONFIRMADA->value])
            ->whereDate('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->orderBy('start_time')
            ->first();
        if (! $appointment) {
            return;
        }

        if (str_contains($body, 'CONFIRMO') || $body === 'SI' || $body === 'SÍ') {
            $appointment->status = AppointmentStatus::CONFIRMADA;
            $appointment->save();
            return;
        }

        if (str_contains($body, 'CANCELAR') || str_contains($body, 'CANCEL')) {
            app(AppointmentService::class)->cancel(
                $appointment,
                'Cancelada por el cliente respondiendo CANCELAR por WhatsApp',
                true
            );
        }
    }

    /**
     * Mapea estados de Twilio a estados internos
     */
    private function mapTwilioStatus(string $twilioStatus): string
    {
        return match (strtolower($twilioStatus)) {
            'queued' => 'queued',
            'sent' => 'sent',
            'delivered' => 'delivered',
            'read' => 'read',
            'failed' => 'failed',
            'undelivered' => 'failed',
            default => 'unknown',
        };
    }

    /**
     * Valida la firma de Twilio (opcional, requiere configurar auth token)
     * 
     * @see https://www.twilio.com/docs/usage/webhooks/webhooks-security
     */
    private function validateTwilioSignature(Request $request): void
    {
        $authToken = config('messaging.twilio.auth_token');

        if (empty($authToken)) {
            Log::warning('No se puede validar firma de Twilio: auth_token no configurado');
            return;
        }

        $signature = $request->header('X-Twilio-Signature');
        $url = $request->fullUrl();
        $params = $request->all();

        // Ordenar parámetros
        ksort($params);
        $data = $url;
        foreach ($params as $key => $value) {
            $data .= $key . $value;
        }

        $computedSignature = base64_encode(hash_hmac('sha1', $data, $authToken, true));

        if (!hash_equals($signature, $computedSignature)) {
            throw new \RuntimeException('Firma de Twilio inválida');
        }
    }
}

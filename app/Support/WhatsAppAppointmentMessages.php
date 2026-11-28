<?php

namespace App\Support;

use App\Models\Appointment;
use Carbon\Carbon;

class WhatsAppAppointmentMessages
{
    public static function confirmation(Appointment $appointment): string
    {
        $client = $appointment->client;
        $name = $client?->full_name ?: 'cliente';
        $negocio = (string) config('booking.business_name', 'Yes-Ok');
        $lugar = $appointment->location
            ?: (string) config('booking.business_address', '')
            ?: 'la dirección acordada';
        $telefono = (string) config('booking.business_phone', '') ?: '[teléfono del negocio]';

        return sprintf(
            'Hola %s. Somos %s. Te escribimos para notificar que tu cita ha sido agendada con éxito para el día %s a las %s en %s. Dudas: %s.',
            $name,
            $negocio,
            self::fechaLarga($appointment->date),
            self::hora12((string) $appointment->start_time),
            $lugar,
            $telefono
        );
    }

    public static function reminder(Appointment $appointment): string
    {
        $client = $appointment->client;
        $name = $client?->full_name ?: 'cliente';
        $negocio = (string) config('booking.business_name', 'Yes-Ok');
        $lugar = $appointment->location
            ?: (string) config('booking.business_address', '')
            ?: 'la dirección acordada';
        $telefono = (string) config('booking.business_phone', '') ?: '[teléfono del negocio]';
        $tipo = $appointment->services->pluck('name')->filter()->implode(', ')
            ?: ($appointment->reason ?: 'tu cita');

        return sprintf(
            'Hola %s, te recordamos tu cita de %s con %s el día %s a las %s en %s. ¿Nos confirmas tu asistencia? Responde CONFIRMO para confirmar o CANCELAR para liberar tu horario. Dudas: %s.',
            $name,
            $tipo,
            $negocio,
            self::fechaLarga($appointment->date),
            self::hora12((string) $appointment->start_time),
            $lugar,
            $telefono
        );
    }

    public static function fechaLarga(mixed $date): string
    {
        $d = $date instanceof Carbon ? $date->copy() : Carbon::parse((string) $date);
        $months = [
            1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
            'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
        ];

        return $d->day.' de '.$months[$d->month].' de '.$d->year;
    }

    public static function hora12(string $time): string
    {
        $parts = explode(':', $time);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $ap = $h >= 12 ? 'p.m.' : 'a.m.';
        $h12 = $h % 12 ?: 12;

        return $h12.':'.str_pad((string) $m, 2, '0', STR_PAD_LEFT).' '.$ap;
    }
}

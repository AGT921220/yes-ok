<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Ventana de agendamiento (horario "habitual")
    |--------------------------------------------------------------------------
    |
    | Formato HH:mm (24 h). Define los slots sugeridos y la reserva pública.
    | En la agenda del personal, fuera de esta ventana se AVISA y no se bloquea.
    | Modifica en .env: BOOKING_SCHEDULE_START y BOOKING_SCHEDULE_END
    |
    */

    'schedule_start' => env('BOOKING_SCHEDULE_START', '07:00'),

    'schedule_end' => env('BOOKING_SCHEDULE_END', '21:00'),

    /*
    | Paso entre slots (minutos) para slots públicos y referencia en API.
    | El panel de agenda usa el mismo valor vía /public/booking-config
    |
    */

    'slot_step_minutes' => (int) env('BOOKING_SLOT_STEP_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Datos del negocio (mensajes WhatsApp estilo AgendaPro)
    |--------------------------------------------------------------------------
    */

    'business_name' => env('BUSINESS_NAME', env('APP_NAME', 'Yes-Ok')),

    'business_phone' => env('BUSINESS_PHONE', ''),

    'business_address' => env('BUSINESS_ADDRESS', ''),

    /*
    |--------------------------------------------------------------------------
    | Recordatorios WhatsApp (doble confirmación)
    |--------------------------------------------------------------------------
    */

    'reminder_hours_before' => (int) env('BOOKING_REMINDER_HOURS_BEFORE', 24),

    'reminder_same_day_hours_before' => (int) env('BOOKING_REMINDER_SAME_DAY_HOURS', 2),

];

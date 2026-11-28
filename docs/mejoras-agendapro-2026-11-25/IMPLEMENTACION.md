# Implementación en Yes-Ok (28 nov 2026)

Resumen de lo integrado desde la especificación «Mejoras Yes-Ok estilo AgendaPro».

## Hecho en el servidor Laravel

1. **Fecha de nacimiento** en `clients.birth_date` (formulario web, Store/Update requests, API `ClientResource`).
2. **Lugar / ubicación** en `appointments.location` y **cita personal** (`is_personal`, `title`, `client_id` nullable).
3. **Horario habitual configurable** (`BOOKING_SCHEDULE_*`, default 07:00–21:00). Fuera de horario se **avisa** y **no se bloquea** (sí se sigue bloqueando domingo sin «Horario completo»).
4. **Confirmación WhatsApp al guardar** vía `SendAppointmentConfirmationWhatsAppJob` + plantilla de texto propia (`WhatsAppAppointmentMessages`).
5. **Recordatorios doble confirmación** (24 h y mismo día, configurables) + respuesta `CONFIRMO`/`CANCELAR` en webhook Twilio. Estados visibles: Pendiente / Confirmada / Cancelada.
6. **Agenda móvil primero**: vista por defecto `day`, selector de semana con días grandes, tarjetas con hora/estado/lugar; en escritorio vista semanal amplia.

## Configuración (.env)

```
BOOKING_SCHEDULE_START=07:00
BOOKING_SCHEDULE_END=21:00
BUSINESS_NAME=Yes-Ok
BUSINESS_PHONE=
BUSINESS_ADDRESS=
BOOKING_REMINDER_HOURS_BEFORE=24
BOOKING_REMINDER_SAME_DAY_HOURS=2
```

## Migraciones

```
php artisan migrate
```

- `2026_11_28_040000_add_birth_date_to_clients_table`
- `2026_11_28_040100_add_location_and_personal_to_appointments_table`

## Prototipo de referencia

Los archivos `index.html`, `app.js`, `config.js` y los `.docx` de esta carpeta son la referencia visual/funcional; la app de producción es Blade + API Laravel.

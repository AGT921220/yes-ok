# Yes-Ok renovado — código funcional (para Alfredo)

Emmanuel pidió que Yes-Ok quedara **funcionando** con el concepto de AgendaPro, no solo especificado. Esta carpeta trae la app de agenda renovada, con código propio, lista para probar en el navegador y para que la pases a tu servidor.

## Archivos

| Archivo | Qué es |
|---|---|
| `config.js` | **El único archivo que tienes que llenar**: número celular/WhatsApp del negocio, nombre, teléfono de «Dudas», dirección, horario (por defecto 07:00–21:00) y el espacio para la API de WhatsApp automático. |
| `index.html` | La pantalla. Ábrelo en el navegador y la app funciona. |
| `app.js` | La lógica, comentada en español por secciones. Los pendientes de servidor están marcados como **TODO ALFREDO**. |
| `instrucciones-alfredo-yes-ok-renovado.docx` | Documento breve y técnico: qué llenar, cómo se prueba, cómo se carga y los pendientes de integración. |

## Qué ya funciona

- Agenda **primero para el celular**: días y fechas grandes, selector de semana con botones grandes, vista por día en tarjetas, anterior / siguiente / Hoy. En computadora, vista semanal amplia.
- Crear, editar y cancelar citas, guardadas en el navegador (localStorage).
- Ficha completa: nombre, **fecha de nacimiento**, WhatsApp, tipo de cita según la plantilla por profesión, fecha, hora **sin el bloqueo de 10:00–20:00** (horario configurable en `config.js`; fuera de horario avisa, no bloquea), lugar/ubicación y cita personal.
- **Confirmación por WhatsApp**: al guardar se genera el mensaje con la plantilla y un botón que lo abre en wa.me al número del cliente. Trae precargada la cita de demostración de Fisionova (Manuel Ortiz, 27 nov 2026, 6:00 p.m., Calle 31 #1204, Chihuahua).
- **Recordatorios con doble confirmación**: cada cita tiene estado (Pendiente / Confirmada / Cancelada), se genera el mensaje de recordatorio listo para enviar, y en `app.js` está marcado el punto exacto (`enviarWhatsAppAutomatico()`) donde conectarás el envío automático real.

## Pendientes tuyos (servidor)

Base de datos en lugar de localStorage, envío automático real de WhatsApp, que la respuesta CONFIRMO/CANCELAR del cliente actualice el estado, y usuarios/negocios con su propia configuración. El detalle está en el documento Word.

En esta misma carpeta de Drive también quedó la especificación larga (`especificacion-mejoras-yes-ok-para-alfredo.docx`) y el prototipo anterior actualizado (`prototipo-yes-ok-mejoras.html`), como referencia.

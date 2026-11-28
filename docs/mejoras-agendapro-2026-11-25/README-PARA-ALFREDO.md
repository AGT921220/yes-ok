# Mejoras de Yes-Ok estilo AgendaPro — para Alfredo

Hola, Alfredo. En esta carpeta van las mejoras que Emmanuel pidió el 25 de noviembre de 2026, después de agendar una cita en Fisionova (que usa AgendaPro) y recibir su confirmación automática por WhatsApp. Se copia el CONCEPTO de funcionamiento, no el código ni la marca de AgendaPro.

## Archivos

1. **especificacion-mejoras-yes-ok-para-alfredo.docx** — La especificación completa. En resumen:
   - Ficha del cliente/paciente con **fecha de nacimiento** (se captura una vez; sirve para su ficha y para felicitarlo en su cumpleaños).
   - **Confirmación automática por WhatsApp al guardar la cita**, con la plantilla y el ejemplo real de Fisionova que trae el documento.
   - **Recordatorios con doble confirmación** (propuesta ajustable: 24 h antes y el mismo día) y estados visibles: Confirmada / Pendiente / Cancelada.
   - **Agenda pensada primero para el celular**: días y fechas grandes, selector de semana con botones grandes, vista por día en tarjetas; en computadora, vista semanal amplia.
   - Ajustes ya pedidos antes: horario configurable (hoy solo deja 10:00–20:00 y la cita de las 9:00 con Gilberto no se pudo crear), campo de lugar/ubicación, y cita personal sin cliente.
2. **prototipo-yes-ok-mejoras.html** — Prototipo interactivo actualizado. Ábrelo en el navegador: trae interruptor **Celular / Computadora**, el selector de semana con días grandes, la ficha con fecha de nacimiento y la maqueta del mensaje de WhatsApp de confirmación. Mantiene las plantillas por profesión de siempre.
3. **README-PARA-ALFREDO.md** — Este archivo.

## Al terminar

Prueba en celular y computadora el flujo completo: crear la cita (incluida una a las 9:00 a.m.), que llegue la confirmación por WhatsApp, confirmar y cancelar desde el recordatorio, y que la agenda refleje el estado. La lista de pruebas está en la sección 6 del documento.

/* ============================================================================
   Yes-Ok — ARCHIVO DE CONFIGURACIÓN
   ----------------------------------------------------------------------------
   ALFREDO: este es el ÚNICO archivo que tienes que llenar para que la app
   funcione para un negocio. Todo lo demás (index.html y app.js) ya funciona
   sin tocar código. Cuando lo pases al servidor de Yes-Ok, estos mismos
   valores pueden venir de la base de datos del negocio; la estructura de
   nombres está pensada para eso.
   ============================================================================ */

window.YESOK_CONFIG = {

  /* --- 1) DATOS DEL NEGOCIO (llena estos) -------------------------------- */
  negocioNombre:    "Fisionova",               // Ej. "Fisionova", "iQ Inmobiliario"
  negocioWhatsApp:  "",                          // <<<< NÚMERO CELULAR DEL NEGOCIO (solo dígitos, con lada país, ej. "5216140000000").
                                                 // Es el número desde el que saldrán las confirmaciones cuando se conecte
                                                 // el envío automático. Emmanuel/Alfredo: escriban aquí el número indicado.
  negocioTelefono:  "",                          // Teléfono que se muestra en el mensaje como "Dudas: [teléfono]".
                                                 // Si se deja vacío, se usa negocioWhatsApp.
  negocioDireccion: "Calle 31 #1204, Chihuahua", // Dirección que se muestra en el mensaje de confirmación.

  /* --- 2) HORARIO DE AGENDA ----------------------------------------------
     Ya NO es el horario fijo de antes (10:00–20:00, que bloqueó la cita de
     las 9:00 a.m.). Es amplio por defecto y cada negocio lo ajusta aquí.
     Fuera de este horario la app AVISA, pero NO bloquea la cita.           */
  horarioInicio: "07:00",
  horarioFin:    "21:00",

  /* --- 3) RECORDATORIOS (propuesta ajustable) ------------------------------
     recordatorioHorasAntes: recordatorio que se prepara X horas antes.
     recordatorioMismoDiaHoras: segundo recordatorio el mismo día, X horas
     antes de la cita. Pon 0 para desactivar cualquiera de los dos.         */
  recordatorioHorasAntes:    24,
  recordatorioMismoDiaHoras: 2,

  /* --- 4) ENVÍO AUTOMÁTICO DE WHATSAPP (para cuando se contrate) -----------
     HOY la app funciona SIN servidor: al guardar la cita genera el mensaje
     y un botón que lo abre en WhatsApp (wa.me) listo para enviar.
     Cuando contraten un proveedor de envío automático (WhatsApp Business
     API / Twilio / etc.), llena estos datos y conecta la función
     enviarWhatsAppAutomatico() en app.js (está marcada con "TODO ALFREDO"). */
  whatsappApi: {
    proveedor: "",   // Ej. "whatsapp-business-api", "twilio"
    endpoint:  "",   // URL del servicio de envío
    token:     ""    // Credencial/API key (en el servidor NUNCA debe quedar visible en el navegador;
                     // al pasar a producción, este token se lee desde el servidor, no desde este archivo)
  }
};

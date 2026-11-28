/* ============================================================================
   Yes-Ok renovado — lógica de la agenda (app.js)
   ----------------------------------------------------------------------------
   Cómo está organizado (para seguir modificándolo, en orden):
     1) Configuración (se lee de config.js — Alfredo solo llena ese archivo)
     2) Plantillas por profesión (las de siempre, no cambian)
     3) Datos: las citas se guardan en el navegador (localStorage).
        TODO ALFREDO (servidor): sustituir guardar()/cargar() por llamadas a
        la base de datos de Yes-Ok; la forma de cada cita ya es la definitiva.
     4) Pantallas: semana con días grandes, día en tarjetas, semana amplia.
     5) Formulario de cita (crear / editar / cancelar).
     6) WhatsApp: confirmación al agendar y recordatorio con doble
        confirmación. El envío automático real se conecta en
        enviarWhatsAppAutomatico() (marcado TODO ALFREDO).
   ============================================================================ */

/* ---------- 1) CONFIGURACIÓN ---------- */
const CFG = Object.assign({
  negocioNombre: "Mi negocio",
  negocioWhatsApp: "",
  negocioTelefono: "",
  negocioDireccion: "",
  horarioInicio: "07:00",
  horarioFin: "21:00",
  recordatorioHorasAntes: 24,
  recordatorioMismoDiaHoras: 2,
  whatsappApi: { proveedor: "", endpoint: "", token: "" }
}, window.YESOK_CONFIG || {});
const TELEFONO_DUDAS = CFG.negocioTelefono || CFG.negocioWhatsApp || "[teléfono del negocio]";

/* ---------- 2) PLANTILLAS POR PROFESIÓN (las de siempre) ---------- */
const DATA = {
  Inmobiliaria: { color: "#0ea5a4", types: [["Mostrar casa",45,"Presencial en la propiedad","Dirección + link Maps, identificación"],["Primera asesoría",60,"Oficina o videollamada","Objetivo, presupuesto y zona"],["Firma de contrato",60,"Oficina o notaría","Identificaciones y apartado"],["Entrega de llaves",45,"En la propiedad","Acta de entrega e inventario"]] },
  Abogados:     { color: "#2563eb", types: [["Primera consulta",60,"Despacho o videollamada","Resumen breve del caso"],["Seguimiento de caso",30,"Despacho o teléfono","Número de expediente"],["Firma de documentos",45,"Despacho o notaría","Documentos a firmar"],["Audiencia",120,"Juzgado","No reagendable por el cliente"]] },
  Contadores:   { color: "#d97706", types: [["Primera asesoría fiscal",60,"Oficina o videollamada","Régimen y actividad"],["Entrega de documentos",30,"Oficina o digital","Facturas y estados del mes"],["Revisión de declaración",45,"Oficina o videollamada","Periodo fiscal obligatorio"],["Cierre anual",90,"Oficina","Documentación anual completa"]] },
  Psicologos:   { color: "#7c3aed", types: [["Primera sesión",60,"Consultorio o en línea","Formulario previo confidencial"],["Sesión de seguimiento",50,"Consultorio o en línea","Semanal, misma hora, margen 10 min"],["Sesión de pareja",60,"Consultorio","Nombres de asistentes"],["Sesión en línea",50,"Videollamada","Link privado por sesión"]] }
};

/* ---------- 3) DATOS (localStorage por ahora) ---------- */
const LS_KEY = "yesok_citas_v1";
let citas = cargar();
let prof = "Inmobiliaria";
let editId = null;        // id de la cita en edición (null = cita nueva)
let ultimaCitaId = null;  // última cita guardada: es la del panel de WhatsApp

function cargar() {
  try {
    const raw = localStorage.getItem(LS_KEY);
    if (raw) return JSON.parse(raw);
  } catch (e) { /* almacenamiento no disponible: se trabaja en memoria */ }
  // Datos de demostración (solo la primera vez): incluyen la cita real de
  // Fisionova que recibió Emmanuel, para ver exactamente cómo se ve.
  return [
    { id: "demo1", prof: "Psicologos", tipo: "Primera sesión", cliente: "Manuel Ortiz", nacimiento: "", wa: "", fecha: "2026-11-27", hora: "18:00", lugar: "Calle 31 #1204, Chihuahua", personal: false, estado: "pendiente", negocioDemo: "Fisionova" },
    { id: "demo2", prof: "Inmobiliaria", tipo: "Reunión", cliente: "Gilberto Corral", nacimiento: "", wa: "", fecha: "2026-11-28", hora: "09:00", lugar: "Por definir", personal: false, estado: "confirmada" },
    { id: "demo3", prof: "Inmobiliaria", tipo: "Mostrar casa", cliente: "Cliente de ejemplo", nacimiento: "", wa: "", fecha: "2026-11-25", hora: "10:30", lugar: "Oficina", personal: false, estado: "cancelada" }
  ];
}
function guardar() {
  try { localStorage.setItem(LS_KEY, JSON.stringify(citas)); } catch (e) { /* sin almacenamiento: sigue en memoria */ }
}

/* ---------- Utilidades de fecha/hora ---------- */
const DOW = ["lun","mar","mié","jue","vie","sáb","dom"];
const MONTHS = ["enero","febrero","marzo","abril","mayo","junio","julio","agosto","septiembre","octubre","noviembre","diciembre"];
let monday = lunesDe(new Date());
let selDay = iso(new Date());
function iso(d) { return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2, "0") + "-" + String(d.getDate()).padStart(2, "0"); }
function lunesDe(d) { const x = new Date(d.getFullYear(), d.getMonth(), d.getDate()); x.setDate(x.getDate() - ((x.getDay() + 6) % 7)); return x; }
function fechaLarga(v) { const d = new Date(v + "T12:00:00"); return d.getDate() + " de " + MONTHS[d.getMonth()] + " de " + d.getFullYear(); }
function hora12(v) { let [h, m] = v.split(":").map(Number); const ap = h >= 12 ? "p.m." : "a.m."; h = h % 12 || 12; return h + ":" + String(m).padStart(2, "0") + " " + ap; }
function citasDelDia(f) { return citas.filter(c => c.fecha === f).sort((a, b) => a.hora.localeCompare(b.hora)); }
function colorDe(c) { return (DATA[c.prof] || {}).color || "#0fb5a6"; }
function telWa(num) { // Deja el número listo para wa.me (México: antepone 52 si son 10 dígitos)
  let d = (num || "").replace(/\D/g, "");
  if (d.length === 10) d = "52" + d;
  return d;
}

/* ---------- 4) PANTALLAS ---------- */
function setView(v) {
  document.getElementById("frame").className = "frame " + (v === "phone" ? "phone" : "desktop");
  document.getElementById("vPhone").className = v === "phone" ? "on" : "";
  document.getElementById("vDesk").className = v === "desktop" ? "on" : "";
}
function renderProf() {
  document.getElementById("profBar").innerHTML = Object.keys(DATA).map(p =>
    '<button class="chip ' + (p === prof ? "on" : "") + '" onclick="setProf(\'' + p + '\')">' + p + "</button>").join("");
}
function setProf(p) { prof = p; renderProf(); fillTypes(); renderAll(); }
function moveWeek(dir) { monday.setDate(monday.getDate() + 7 * dir); selDay = iso(monday); renderAll(); }
function goToday() { monday = lunesDe(new Date()); selDay = iso(new Date()); renderAll(); }
function pickDay(k) { selDay = k; renderAll(); }
function estChip(c) {
  const map = { confirmada: ["est-conf", "Confirmada"], pendiente: ["est-pend", "Pendiente de confirmar"], cancelada: ["est-canc", "Cancelada"] };
  const m = map[c.estado] || map.pendiente;
  return '<button class="estado ' + m[0] + '" title="Toca para cambiar el estado" onclick="ciclarEstado(\'' + c.id + '\')">' + m[1] + "</button>";
}
function renderAll() {
  const end = new Date(monday); end.setDate(end.getDate() + 6);
  document.getElementById("weekLabel").textContent = "Semana del " + monday.getDate() + " al " + end.getDate() + " de " + MONTHS[end.getMonth()] + " de " + end.getFullYear();
  let html = "", grid = "";
  const hoy = iso(new Date());
  for (let i = 0; i < 7; i++) {
    const d = new Date(monday); d.setDate(d.getDate() + i); const k = iso(d);
    const list = citasDelDia(k); const n = list.filter(c => c.estado !== "cancelada").length;
    html += '<button class="daybtn ' + (k === selDay ? "sel" : "") + (k === hoy ? " istoday" : "") + '" onclick="pickDay(\'' + k + '\')"><span class="dow">' + DOW[i] + '</span><span class="dnum">' + d.getDate() + '</span><span class="cnt">' + (n ? n + (n === 1 ? " cita" : " citas") : "—") + "</span></button>";
    grid += '<div class="wcol"><h4>' + DOW[i] + " " + d.getDate() + "</h4>" + (list.length
      ? list.map(c => '<div class="mini" style="border-left-color:' + colorDe(c) + '" onclick="pickDay(\'' + k + '\')"><b>' + c.hora + " · " + c.tipo + "</b>" + (c.personal ? "Personal" : c.cliente) + "</div>").join("")
      : '<div class="mini" style="border-left-color:#cbd6e2">Sin citas</div>') + "</div>";
  }
  document.getElementById("week").innerHTML = html;
  document.getElementById("weekGrid").innerHTML = grid;
  const d = new Date(selDay + "T12:00:00");
  document.getElementById("dayTitle").textContent = "Citas del " + DOW[(d.getDay() + 6) % 7] + " " + d.getDate() + " de " + MONTHS[d.getMonth()];
  const list = citasDelDia(selDay);
  document.getElementById("dayList").innerHTML = list.length ? list.map(c =>
    '<div class="appt" style="border-left-color:' + colorDe(c) + '"><div class="hour">' + c.hora + "<small>" + hora12(c.hora) + '</small></div><div class="what"><b>' + c.tipo + "</b><span>" +
    (c.personal ? "Cita personal" : c.cliente) + "</span><span>📍 " + (c.lugar || "Por definir") + "</span>" + estChip(c) +
    '</div><div class="acts"><button onclick="editar(\'' + c.id + '\')">Editar</button><button onclick="usarParaWhatsApp(\'' + c.id + '\')">WhatsApp</button></div></div>').join("")
    : '<div class="empty">Sin citas este día. Toca «+ Nueva cita» para agendar.</div>';
}
function ciclarEstado(id) {
  const c = citas.find(x => x.id === id); if (!c) return;
  c.estado = c.estado === "pendiente" ? "confirmada" : c.estado === "confirmada" ? "cancelada" : "pendiente";
  guardar(); renderAll();
}

/* ---------- 5) FORMULARIO (crear / editar / cancelar) ---------- */
function fillTypes() {
  const s = document.getElementById("tipo");
  s.innerHTML = DATA[prof].types.map((t, i) => '<option value="' + i + '">' + t[0] + " — " + t[1] + " min</option>").join("");
  fillMeta();
  document.getElementById("pubTitle").textContent = "Agenda — " + prof;
  document.getElementById("pubList").innerHTML = DATA[prof].types.map(t =>
    '<div style="border:1px solid #e2e8f0;border-radius:10px;padding:10px;margin-bottom:7px"><b>' + t[0] + "</b> · " + t[1] + ' min<br><span style="font-size:13px;color:#64748b">' + t[2] + "</span></div>").join("");
}
function fillMeta() {
  const t = DATA[prof].types[document.getElementById("tipo").value || 0];
  document.getElementById("meta").innerHTML = "<b>Duración:</b> " + t[1] + " min<br><b>Modalidad:</b> " + t[2] + "<br><b>Qué pedir:</b> " + t[3] +
    "<br><b>Recordatorios:</b> " + CFG.recordatorioHorasAntes + " h antes y el mismo día (" + CFG.recordatorioMismoDiaHoras + " h antes), según config.js";
}
function togglePersonal() {
  const p = document.getElementById("personal").checked;
  document.getElementById("clientFields").style.display = p ? "none" : "block";
}
function checkHour() {
  const v = document.getElementById("hora").value;
  const w = document.getElementById("warn");
  if (v && (v < CFG.horarioInicio || v > CFG.horarioFin)) {
    w.style.display = "block";
    w.textContent = "Fuera del horario habitual del negocio (" + CFG.horarioInicio + "–" + CFG.horarioFin + ", según config.js). La cita SÍ se puede guardar: solo se avisa, no se bloquea. Así ya no se repite lo de la cita de las 9:00 a.m. que antes no se pudo crear.";
  } else { w.style.display = "none"; }
}
function nuevaCita() {
  editId = null;
  document.getElementById("formTitle").textContent = "2. Nueva cita — ficha completa";
  document.getElementById("saveBtn").textContent = "Guardar cita y preparar confirmación";
  document.getElementById("cancelEditBtn").style.display = "none";
  document.getElementById("personal").checked = false; togglePersonal();
  document.getElementById("cliente").value = ""; document.getElementById("nacimiento").value = "";
  document.getElementById("wa").value = ""; document.getElementById("lugar").value = "";
  document.getElementById("fecha").value = selDay; document.getElementById("hora").value = "09:00";
  document.getElementById("saved").style.display = "none"; checkHour();
  document.getElementById("tipo").scrollIntoView({ behavior: "smooth" });
}
function editar(id) {
  const c = citas.find(x => x.id === id); if (!c) return;
  editId = id; prof = c.prof || prof; renderProf(); fillTypes();
  const idx = DATA[prof].types.findIndex(t => t[0] === c.tipo);
  document.getElementById("tipo").value = idx >= 0 ? idx : 0; fillMeta();
  document.getElementById("personal").checked = !!c.personal; togglePersonal();
  document.getElementById("cliente").value = c.cliente || "";
  document.getElementById("nacimiento").value = c.nacimiento || "";
  document.getElementById("wa").value = c.wa || "";
  document.getElementById("fecha").value = c.fecha; document.getElementById("hora").value = c.hora;
  document.getElementById("lugar").value = c.lugar || "";
  document.getElementById("formTitle").textContent = "2. Editando cita";
  document.getElementById("saveBtn").textContent = "Guardar cambios";
  document.getElementById("cancelEditBtn").style.display = "block";
  checkHour();
  document.getElementById("tipo").scrollIntoView({ behavior: "smooth" });
}
function cancelEdit() { nuevaCita(); }
function save() {
  const personal = document.getElementById("personal").checked;
  const t = DATA[prof].types[document.getElementById("tipo").value || 0];
  const datos = {
    prof: prof, tipo: t[0], personal: personal,
    cliente: personal ? "" : (document.getElementById("cliente").value.trim() || "Cliente"),
    nacimiento: personal ? "" : document.getElementById("nacimiento").value,
    wa: personal ? "" : document.getElementById("wa").value.trim(),
    fecha: document.getElementById("fecha").value || selDay,
    hora: document.getElementById("hora").value || "09:00",
    lugar: document.getElementById("lugar").value.trim()
  };
  let cita;
  if (editId) {
    cita = citas.find(x => x.id === editId); Object.assign(cita, datos);
  } else {
    cita = Object.assign({ id: "c" + Date.now(), estado: "pendiente" }, datos);
    citas.push(cita);
  }
  guardar();
  selDay = cita.fecha; monday = lunesDe(new Date(cita.fecha + "T12:00:00"));
  editId = null; renderAll();
  usarParaWhatsApp(cita.id);
  const b = document.getElementById("saved");
  b.style.display = "block";
  b.textContent = personal
    ? "Cita personal guardada: " + cita.tipo + ", " + fechaLarga(cita.fecha) + " a las " + hora12(cita.hora) + ". (Sin cliente: no se envía WhatsApp.)"
    : "Cita guardada: " + cita.tipo + " con " + cita.cliente + ", " + fechaLarga(cita.fecha) + " a las " + hora12(cita.hora) + ". Abajo quedó listo el mensaje de confirmación para enviar por WhatsApp.";
}

/* ---------- 6) WHATSAPP: confirmación y recordatorio ---------- */
/* Plantilla de confirmación (redacción propia para Yes-Ok, estilo AgendaPro):
   "Hola [Nombre]. Somos [Negocio]. Te escribimos para notificar que tu cita
   ha sido agendada con éxito para el día [fecha en letras] a las [hora] en
   [dirección]. Dudas: [teléfono]."                                        */
function nombreNegocio(c) { return c.negocioDemo || CFG.negocioNombre; }
function mensajeConfirmacion(c) {
  return "Hola " + (c.cliente || "cliente") + ". Somos " + nombreNegocio(c) +
    ". Te escribimos para notificar que tu cita ha sido agendada con éxito para el día " +
    fechaLarga(c.fecha) + " a las " + hora12(c.hora) + " en " + (c.lugar || CFG.negocioDireccion || "la dirección acordada") +
    ". Dudas: " + TELEFONO_DUDAS + ".";
}
function mensajeRecordatorio(c) {
  return "Hola " + (c.cliente || "cliente") + ", te recordamos tu cita de " + c.tipo + " con " + nombreNegocio(c) +
    " el día " + fechaLarga(c.fecha) + " a las " + hora12(c.hora) + " en " + (c.lugar || CFG.negocioDireccion || "la dirección acordada") +
    ". ¿Nos confirmas tu asistencia? Responde CONFIRMO para confirmar o CANCELAR para liberar tu horario. Dudas: " + TELEFONO_DUDAS + ".";
}
function linkWa(c, mensaje) {
  const num = telWa(c.wa);
  return "https://wa.me/" + num + "?text=" + encodeURIComponent(mensaje);
}
function usarParaWhatsApp(id) {
  const c = citas.find(x => x.id === id); if (!c) return;
  ultimaCitaId = id;
  document.getElementById("waBiz").textContent = nombreNegocio(c);
  const msg = mensajeConfirmacion(c);
  document.getElementById("waMsg").innerHTML = msg.replace(/</g, "&lt;") + '<span class="tm">✓✓</span>';
  const a = document.getElementById("waSend");
  a.href = linkWa(c, msg);
  a.textContent = c.wa ? "Enviar confirmación por WhatsApp a " + c.cliente : "Enviar confirmación por WhatsApp (falta el número del cliente)";
  document.getElementById("waSendRec").style.display = "none";
  // Intento de envío automático: hoy devuelve false (no hay servidor) y la
  // app se queda con el botón wa.me. Ver enviarWhatsAppAutomatico().
  enviarWhatsAppAutomatico(c, msg);
}
function prepararRecordatorio() {
  const c = citas.find(x => x.id === ultimaCitaId);
  if (!c) { alert("Primero guarda o elige una cita (botón WhatsApp en su tarjeta)."); return; }
  const msg = mensajeRecordatorio(c);
  document.getElementById("waMsg").innerHTML = msg.replace(/</g, "&lt;") + '<span class="tm">✓✓</span>';
  const a = document.getElementById("waSendRec");
  a.href = linkWa(c, msg); a.style.display = "block";
  a.textContent = "Enviar recordatorio por WhatsApp a " + (c.cliente || "el cliente");
  document.getElementById("recHint").textContent = "Recordatorio listo para " + (c.cliente || "el cliente") + ". En la versión con servidor, este mensaje saldrá solo " + CFG.recordatorioHorasAntes + " h antes y otra vez el mismo día (" + CFG.recordatorioMismoDiaHoras + " h antes), y la respuesta del cliente cambiará el estado de la cita a Confirmada o Cancelada.";
}

/* TODO ALFREDO — ENVÍO AUTOMÁTICO REAL DE WHATSAPP:
   Aquí se conecta el envío automático cuando se contrate el proveedor
   (WhatsApp Business API, Twilio, etc.). Pasos:
     1) Llenar CFG.whatsappApi en config.js (proveedor, endpoint y token).
        En producción el token debe vivir en el SERVIDOR, nunca en el navegador.
     2) Descomentar el fetch de abajo y adaptarlo al proveedor elegido.
     3) Llamar esta misma función desde el servidor al guardar la cita y al
        cumplirse los tiempos de recordatorio de config.js; la respuesta del
        cliente (CONFIRMO / CANCELAR) debe actualizar cita.estado.          */
function enviarWhatsAppAutomatico(cita, mensaje) {
  if (!CFG.whatsappApi || !CFG.whatsappApi.endpoint || !CFG.whatsappApi.token) {
    return false; // Sin proveedor configurado: se usa el botón wa.me.
  }
  /* fetch(CFG.whatsappApi.endpoint, {
       method: "POST",
       headers: { "Content-Type": "application/json", "Authorization": "Bearer " + CFG.whatsappApi.token },
       body: JSON.stringify({ to: telWa(cita.wa), text: mensaje })
     }); */
  return false;
}

/* ---------- Arranque ---------- */
document.getElementById("bizLine").innerHTML =
  "Agenda de <b>" + CFG.negocioNombre + "</b>: crea, edita y cancela citas; se guardan en este navegador. Vista pensada <b>primero para el celular</b>, confirmación por WhatsApp al agendar y recordatorios con doble confirmación.";
document.getElementById("waBiz").textContent = CFG.negocioNombre;
renderProf(); fillTypes(); renderAll(); checkHour();
// Al abrir, el panel de WhatsApp muestra la cita de demostración de Fisionova,
// para ver de inmediato cómo queda el mensaje de confirmación.
usarParaWhatsApp("demo1");

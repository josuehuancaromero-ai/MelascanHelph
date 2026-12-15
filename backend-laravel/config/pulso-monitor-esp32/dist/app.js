import { CURRENT_POLL_MS, HISTORY_POLL_MS, STALE_MS, classify, demoHistory, demoReading, finiteNumber, ranges, receiptTime, stateLabels } from "./model.js";
import { HistoryChart, paintWave } from "./charts.js";

const $ = (id) => document.getElementById(id);
const icons = {
  activity: '<path d="M2 12h4l3-7 4 14 3-7h6"/>',
  login: '<path d="M10 4h8a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-8m-6-8h11m-4-4 4 4-4 4"/>',
  logout: '<path d="M14 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8m6-8H9m7-4 4 4-4 4"/>',
  chip: '<rect x="5" y="5" width="14" height="14" rx="3"/><path d="M9 2v3m6-3v3M9 19v3m6-3v3M2 9h3m-3 6h3m14-6h3m-3 6h3"/><rect x="9" y="9" width="6" height="6" rx="1"/>',
  chevron: '<path d="m6 9 6 6 6-6"/>',
  info: '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
  clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  thermo: '<path d="M9 14.2V5a3 3 0 0 1 6 0v9.2a5 5 0 1 1-6 0ZM12 8v9"/><circle cx="12" cy="18" r=".6"/>',
  drop: '<path d="M12 2.8c2.6 3.7 6.5 7.9 6.5 11.6a6.5 6.5 0 1 1-13 0C5.5 10.7 9.4 6.5 12 2.8Z"/><path d="M8.9 14.7a3.2 3.2 0 0 0 3.1 3"/>',
  wind: '<path d="M2 8h12a2.5 2.5 0 1 0-2.5-2.5M2 12h17a2.5 2.5 0 1 1-2.5 2.5M2 16h8a2.5 2.5 0 1 1-2.5 2.5"/>',
  bell: '<path d="M10 20a2 2 0 0 0 4 0M5 17h14c-1.8-1.8-2-3-2-7a5 5 0 1 0-10 0c0 4-.2 5.2-2 7Z"/>',
  warning: '<path d="M10.4 4.7 3 18a1.3 1.3 0 0 0 1.1 2h15.8a1.3 1.3 0 0 0 1.1-2L13.6 4.7a1.8 1.8 0 0 0-3.2 0Z"/><path d="M12 9v4m0 3h.01"/>',
  close: '<path d="m6 6 12 12M18 6 6 18"/>',
};
function setIcon(element, name) {
  if (element.dataset.renderedIcon === name) return;
  element.dataset.renderedIcon = name;
  element.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + icons[name] + "</svg>";
}
for (const element of document.querySelectorAll("[data-icon]")) setIcon(element, element.dataset.icon);

const temperatureChart = new HistoryChart($("temperature-chart"), $("temperature-empty"), $("temperature-tooltip"), {
  key: "temperatura_c", color: "#7950ee", fill: "#9e81ff48", name: "Temperatura", unit: "°C",
});
const humidityChart = new HistoryChart($("humidity-chart"), $("humidity-empty"), $("humidity-tooltip"), {
  key: "humedad_porcentaje", color: "#138e8c", fill: "#48c6c14a", name: "Humedad relativa", unit: "%",
});
new ResizeObserver(() => paintWave($("wave"))).observe($("wave"));

const config = window.PULSO_CONFIG;
const db = config && window.supabase?.createClient(config.url, config.publishableKey, {
  auth: { detectSessionInUrl: false, storageKey: "pulso-monitor-auth" },
});
const decimal = new Intl.NumberFormat("es", { minimumFractionDigits: 1, maximumFractionDigits: 1 });
const reportDate = new Intl.DateTimeFormat("es", { day: "2-digit", month: "short", hour: "2-digit", minute: "2-digit", second: "2-digit" });
const tableDate = new Intl.DateTimeFormat("es", { day: "2-digit", month: "short", hour: "2-digit", minute: "2-digit" });
const dateTime = new Intl.DateTimeFormat("es", { dateStyle: "full", timeStyle: "long" });
const columns = "dispositivo_id,temperatura_c,humedad_porcentaje,dht_ok,gas_detectado,temperatura_alta,alarma,estado,actualizado_en";
const historyColumns = "registrado_en,temperatura_c,humedad_porcentaje,gas_detectado,alarma,estado";
let userId = null;
let authorized = false;
let waiting = true;
let currentError = false;
let currentReading = null;
let readings = [];
let chosenDevice = "";
let range = "24h";
let demoPausedAt = null;
let currentRequest = null;
let historyRequest = null;

function setText(id, text) {
  if ($(id).textContent !== text) $(id).textContent = text;
}
function formatNumber(value) {
  const number = finiteNumber(value);
  return number === null ? "—" : decimal.format(number);
}

function renderState() {
  const now = Date.now();
  const row = userId ? currentReading : demoReading(now, demoPausedAt);
  const status = classify(row, now, { requestError: currentError, waiting });
  $("status-card").dataset.tone = status.tone;
  setIcon($("status-icon"), status.icon);
  setText("status-title", status.title);
  setText("status-copy", status.detail);
  const at = receiptTime(row);
  if (at !== null) {
    const elapsed = Math.max(0, (now - at) / 1000);
    let age = elapsed < 5 ? "Hace instantes" : "Hace " + Math.floor(elapsed) + " s";
    if (elapsed >= 60) age = elapsed < 3600 ? "Hace " + Math.floor(elapsed / 60) + " min" : "Hace " + Math.floor(elapsed / 3600) + " h";
    $("last-report").dateTime = new Date(at).toISOString();
    $("last-report").title = dateTime.format(at);
    setText("last-report", reportDate.format(at));
    setText("report-age", age);
  } else {
    $("last-report").removeAttribute("datetime");
    $("last-report").removeAttribute("title");
    setText("last-report", "—");
    setText("report-age", "");
  }

  const fault = row?.dht_ok === false;
  setText("temperature", fault ? "—" : formatNumber(row?.temperatura_c));
  setText("humidity", fault ? "—" : formatNumber(row?.humedad_porcentaje));
  setText("temperature-detail", fault ? "Lectura no disponible" : "DHT22");
  setText("humidity-detail", fault ? "Lectura no disponible" : "Humedad relativa");
  setText("gas", row ? row.gas_detectado ? "Detectado" : "No detectado" : "—");
  setText("alarm", row ? row.alarma ? "Activa" : "Inactiva" : "—");
  setText("alarm-detail", at !== null && now - at >= STALE_MS ? "Último estado registrado" : "Alarma local");
  $("gas").classList.toggle("danger", !!row?.gas_detectado);
  $("alarm").classList.toggle("danger", !!row?.alarma);
}

function showAppNotice(message) {
  $("app-notice").hidden = !message;
  setText("app-notice-text", message);
}

function showHistoryNotice(message) {
  $("history-notice").hidden = !message;
  setText("history-notice-text", message);
}

function noRows(message) {
  const tr = document.createElement("tr");
  const td = document.createElement("td");
  td.colSpan = 5;
  td.textContent = message;
  tr.append(td);
  $("history-rows").replaceChildren(tr);
}

function renderHistory(data) {
  temperatureChart.show({ ...data, range }, "Sin datos de temperatura en este periodo.");
  humidityChart.show({ ...data, range }, "Sin datos de humedad en este periodo.");
  const count = data.points.reduce((total, point) => total + (Number(point.muestras) || 0), 0);
  setText("history-detail", count === 0 ? "Temperatura y humedad en el tiempo." :
    new Intl.NumberFormat("es").format(count) + (count === 1 ? " lectura registrada en el periodo." : " lecturas registradas en el periodo."));
  if (!data.rows.length) {
    noRows($("alarm-filter").checked ? "Sin alarmas registradas en este periodo." : "Sin lecturas en este periodo.");
    return;
  }
  const rows = data.rows.map((row) => {
    const tr = document.createElement("tr");
    const when = document.createElement("time");
    when.dateTime = row.registrado_en;
    when.textContent = tableDate.format(new Date(row.registrado_en));
    tr.insertCell().append(when);
    const badge = document.createElement("span");
    badge.className = "event" + (row.estado === "FALLO_DHT" ? " sensor" : row.alarma ? " alarm" : "");
    badge.textContent = stateLabels[row.estado] ?? (row.alarma ? "Alarma" : "Desconocido");
    tr.insertCell().append(badge);
    const temp = formatNumber(row.temperatura_c);
    const humidity = formatNumber(row.humedad_porcentaje);
    tr.insertCell().textContent = temp === "—" ? temp : temp + " °C";
    tr.insertCell().textContent = humidity === "—" ? humidity : humidity + " %";
    tr.insertCell().textContent = row.gas_detectado ? "Detectado" : "No detectado";
    return tr;
  });
  $("history-rows").replaceChildren(...rows);
}

function clearHistory(message) {
  const emptyData = { points: [], start: 0, end: 0, range };
  temperatureChart.show(emptyData, message);
  humidityChart.show(emptyData, message);
  setText("history-detail", "Temperatura y humedad en el tiempo.");
  noRows(message);
}

function renderDevices() {
  const select = $("device");
  const options = userId
    ? readings.map((reading) => [reading.dispositivo_id, reading.dispositivo_id])
    : [["esp32-demo", "ESP32 de demostración"]];
  if (!options.length) options.push(["", "Sin dispositivos disponibles"]);
  if (select.options.length !== options.length ||
      options.some(([value], index) => select.options[index].value !== value)) {
    select.replaceChildren(...options.map(([value, label]) => new Option(label, value)));
  }
  select.value = userId ? chosenDevice : "esp32-demo";
  select.disabled = options.length < 2;
}

function setMode(nextUserId) {
  if (userId === nextUserId) return;
  currentRequest?.abort();
  historyRequest?.abort();
  userId = nextUserId;
  currentRequest = historyRequest = null;
  chosenDevice = "";
  readings = [];
  waiting = !!userId;
  currentReading = null;
  currentError = false;
  authorized = false;
  $("connect").hidden = !!userId;
  $("signout").hidden = !userId;
  $("demo-notice").hidden = !!userId;
  $("mode-chip").classList.toggle("real", !!userId);
  $("mode-chip").lastChild.textContent = userId ? " Datos de Supabase" : " Demostración";
  showAppNotice("");
  showHistoryNotice("");
  renderDevices();
  renderState();
  if (userId) {
    clearHistory("Cargando historial…");
    void refreshCurrent();
  } else {
    void refreshHistory();
  }
}

async function refreshCurrent() {
  if (!userId || currentRequest) return;
  const request = new AbortController();
  currentRequest = request;
  const timer = setTimeout(() => request.abort(), 12_000);
  try {
    if (!authorized) {
      const membership = await db.from("monitor_usuarios").select("usuario_id").eq("usuario_id", userId).abortSignal(request.signal).maybeSingle();
      if (currentRequest !== request) return;
      if (membership.error) throw membership.error;
      if (!membership.data) {
        currentError = true;
        showAppNotice("Tu cuenta aún no está autorizada. Pide al administrador que habilite tu acceso al panel.");
        clearHistory("Se requiere una cuenta autorizada.");
        return;
      }
      authorized = true;
    }
    const { data, error } = await db.from("lecturas_actuales").select(columns).order("dispositivo_id").abortSignal(request.signal);
    if (currentRequest !== request) return;
    if (error) throw error;
    const oldDevice = chosenDevice;
    readings = data;
    if (!readings.some((row) => row.dispositivo_id === chosenDevice)) {
      chosenDevice = readings.find((row) => row.dispositivo_id === config.preferredDevice)?.dispositivo_id ?? readings[0]?.dispositivo_id ?? "";
    }
    currentReading = readings.find((row) => row.dispositivo_id === chosenDevice) ?? null;
    currentError = false;
    showAppNotice("");
    renderDevices();
    if (chosenDevice !== oldDevice) void refreshHistory({ reset: true });
    if (!chosenDevice) clearHistory("Sin lecturas disponibles.");
  } catch (error) {
    if (currentRequest !== request) return;
    currentError = true;
    const needsSetup = ["42P01", "42703", "PGRST204", "PGRST205"].includes(error?.code);
    showAppNotice(needsSetup ? "Falta activar el panel en el proyecto Supabase. El administrador debe ejecutar la migración SQL." : "No se pudo consultar Supabase. Revisa la conexión e inténtalo de nuevo.");
    if (!currentReading) clearHistory("No se pudo cargar el historial.");
  } finally {
    clearTimeout(timer);
    if (currentRequest === request) {
      waiting = false;
      currentRequest = null;
      renderState();
    }
  }
}

async function refreshHistory({ reset = false, replace = false } = {}) {
  if (!userId) {
    renderHistory(demoHistory(range, Date.now(), demoPausedAt, $("alarm-filter").checked));
    return;
  }
  if (reset || replace) {
    historyRequest?.abort();
    historyRequest = null;
  }
  if (reset) {
    showHistoryNotice("");
    clearHistory("Cargando historial…");
  }
  if (!authorized || !chosenDevice || historyRequest) return;
  const request = new AbortController();
  historyRequest = request;
  const timer = setTimeout(() => request.abort(), 20_000);
  const end = Date.now();
  const start = end - ranges[range].ms;
  const until = new Date(end).toISOString();
  const since = new Date(start).toISOString();
  const series = db.rpc("monitor_series", {
    p_dispositivo_id: chosenDevice, p_desde: since, p_hasta: until, p_intervalo_segundos: ranges[range].bucket,
  }).abortSignal(request.signal);
  let recent = db.from("lecturas_historial").select(historyColumns).eq("dispositivo_id", chosenDevice)
    .gte("registrado_en", since).lt("registrado_en", until).order("registrado_en", { ascending: false })
    .order("id", { ascending: false }).limit(8).abortSignal(request.signal);
  if ($("alarm-filter").checked) recent = recent.eq("alarma", true);
  try {
    const [points, rows] = await Promise.all([series, recent]);
    if (historyRequest !== request) return;
    if (points.error) throw points.error;
    if (rows.error) throw rows.error;
    showHistoryNotice("");
    renderHistory({ start, end, points: points.data, rows: rows.data });
  } catch (error) {
    if (historyRequest !== request) return;
    if (reset) clearHistory("No se pudo cargar el historial.");
    if (replace) noRows("No se pudieron cargar las lecturas.");
    showHistoryNotice(error?.code === "PGRST202" ? "La consulta de gráficas aún no está activada en Supabase." : "No se pudo actualizar el historial.");
  } finally {
    clearTimeout(timer);
    if (historyRequest === request) historyRequest = null;
  }
}

$("retry").addEventListener("click", () => void refreshCurrent());
$("retry-history").addEventListener("click", () => void refreshHistory({ reset: true }));
$("device").addEventListener("change", () => {
  chosenDevice = $("device").value;
  currentReading = readings.find((row) => row.dispositivo_id === chosenDevice) ?? null;
  renderState();
  void refreshHistory({ reset: true });
});
for (const option of document.querySelectorAll("[data-range]")) {
  option.addEventListener("click", () => {
    if (range === option.dataset.range) return;
    range = option.dataset.range;
    for (const button of document.querySelectorAll("[data-range]")) button.setAttribute("aria-pressed", String(button === option));
    void refreshHistory({ reset: true });
  });
}
$("alarm-filter").addEventListener("change", () => {
  noRows("Cargando lecturas…");
  void refreshHistory({ replace: true });
});
$("pause-demo").addEventListener("click", () => {
  demoPausedAt = demoPausedAt === null ? Date.now() - STALE_MS - 15_000 : null;
  $("pause-demo").setAttribute("aria-pressed", String(demoPausedAt !== null));
  setText("pause-demo", demoPausedAt === null ? "Simular pausa de envío" : "Reanudar simulación");
  renderState();
  void refreshHistory();
});

const dialog = $("login-dialog");
$("connect").addEventListener("click", () => dialog.showModal());
$("close-dialog").addEventListener("click", () => dialog.close());
dialog.addEventListener("close", () => {
  $("password").value = "";
  $("login-error").hidden = true;
});
$("login-form").addEventListener("submit", async (event) => {
  event.preventDefault();
  $("login-error").hidden = true;
  $("login-submit").disabled = true;
  setText("login-submit", "Conectando…");
  try {
    if (!db) throw new Error("El servicio de autenticación no está disponible.");
    const result = await db.auth.signInWithPassword({ email: $("email").value.trim(), password: $("password").value });
    if (result.error) {
      const authMessages = {
        invalid_credentials: "El correo o la contraseña no coinciden con una cuenta del proyecto.",
        email_not_confirmed: "Confirma tu correo electrónico antes de iniciar sesión.",
        over_request_rate_limit: "Se hicieron demasiados intentos. Espera un momento para volver a intentar.",
      };
      throw new Error(authMessages[result.error.code] || "No se pudo iniciar sesión en Supabase.");
    }
    if (!result.data.user) throw new Error("Supabase no devolvió una sesión válida.");
    dialog.close();
    setMode(result.data.user.id);
  } catch (error) {
    setText("login-error", error.message);
    $("login-error").hidden = false;
  } finally {
    $("login-submit").disabled = false;
    setText("login-submit", "Iniciar sesión");
  }
});
$("signout").addEventListener("click", async () => {
  $("signout").disabled = true;
  try {
    const { error } = await db.auth.signOut({ scope: "local" });
    if (error) throw error;
    setMode(null);
  } catch {
    showAppNotice("No se pudo cerrar la sesión. Inténtalo de nuevo.");
  } finally {
    $("signout").disabled = false;
  }
});

renderDevices();
renderState();
void refreshHistory();
db?.auth.onAuthStateChange((_event, session) => {
  setTimeout(() => setMode(session?.user?.id ?? null), 0);
});
setInterval(renderState, 1000);
setInterval(() => { if (!document.hidden && userId) void refreshCurrent(); }, CURRENT_POLL_MS);
setInterval(() => { if (!document.hidden) void refreshHistory(); }, HISTORY_POLL_MS);
document.addEventListener("visibilitychange", () => {
  if (document.hidden) return;
  renderState();
  if (userId) void refreshCurrent();
  void refreshHistory();
});

export const STALE_MS = 60_000;
export const CURRENT_POLL_MS = 5_000;
export const HISTORY_POLL_MS = 60_000;

const hour = 3_600_000;
const day = 24 * hour;
export const ranges = {
  "1h": { ms: hour, bucket: 60 },
  "24h": { ms: day, bucket: 600 },
  "7d": { ms: 7 * day, bucket: 3600 },
  "30d": { ms: 30 * day, bucket: 14400 },
};
export const stateLabels = { NORMAL: "Normal", ALARMA: "Alarma", FALLO_DHT: "Fallo del sensor" };

export function finiteNumber(value) {
  return value === null || value === undefined || value === "" || !Number.isFinite(Number(value))
    ? null
    : Number(value);
}

export function receiptTime(row) {
  const timestamp = Date.parse(row?.actualizado_en);
  return Number.isFinite(timestamp) ? timestamp : null;
}

export function classify(row, now, { waiting = false, requestError = false } = {}) {
  if (!row) {
    if (requestError) return { tone: "stale", title: "Consulta no disponible", detail: "No se pudo obtener la lectura del dispositivo.", icon: "warning" };
    if (waiting) return { tone: "idle", title: "Cargando lecturas", detail: "Consultando el último reporte.", icon: "activity" };
    return { tone: "idle", title: "Sin lecturas disponibles", detail: "Esperando el primer reporte del ESP32.", icon: "activity" };
  }

  const received = receiptTime(row);
  if (received === null) {
    return { tone: "stale", title: "Sin hora de recepción", detail: "La última lectura aún no tiene una hora de reporte.", icon: "clock" };
  }
  if (now - received >= STALE_MS) {
    const lastState = stateLabels[row.estado] ?? "Desconocido";
    return { tone: "stale", title: "Sin datos recientes", detail: 'El ESP32 lleva al menos 1 minuto sin reportar. Último estado: ' + lastState + '.', icon: "warning" };
  }
  if (requestError) {
    return { tone: "stale", title: "No se pudo actualizar", detail: "Los valores que ves son de la última consulta válida.", icon: "warning" };
  }
  if (row.dht_ok === false || row.estado === "FALLO_DHT") {
    return { tone: "alarm", title: "Fallo del sensor", detail: "El DHT22 está reportando un fallo.", icon: "warning" };
  }
  if (row.alarma || row.estado === "ALARMA") {
    const causes = [row.gas_detectado ? "gas detectado" : "", row.temperatura_alta ? "temperatura alta" : ""].filter(Boolean);
    return { tone: "alarm", title: "Alarma activa", detail: causes.length ? 'Motivo: ' + causes.join(" y ") + '.' : "El ESP32 reportó una alarma.", icon: "bell" };
  }
  return { tone: "normal", title: "Operativo · Normal", detail: "El ESP32 está enviando lecturas.", icon: "activity" };
}

export function demoReading(now, pausedAt) {
  return {
    actualizado_en: new Date(pausedAt ?? Math.floor(now / CURRENT_POLL_MS) * CURRENT_POLL_MS).toISOString(),
    temperatura_c: 24.6,
    humedad_porcentaje: 52.4,
    dht_ok: true,
    gas_detectado: false,
    temperatura_alta: false,
    alarma: false,
    estado: "NORMAL",
  };
}

export function demoHistory(range, now, pausedAt, alarmOnly) {
  const { ms, bucket } = ranges[range];
  const start = now - ms;
  const end = pausedAt ?? now;
  const sampleStep = Math.max(60_000, bucket * 1000);
  const series = [];
  for (let time = Math.ceil(start / sampleStep) * sampleStep; time < end; time += sampleStep) {
    const minute = time / 60_000;
    series.push({
      registrado_en: new Date(time).toISOString(),
      temperatura_c: 25 + Math.sin(minute / 55) * .60 + Math.sin(minute / 181) * 1.85 + Math.sin(minute / 17) * .23,
      humedad_porcentaje: 53 + Math.sin(minute / 63) * 1.5 - Math.sin(minute / 181) * 4.2 + Math.sin(minute / 19) * .55,
      muestras: Math.ceil(sampleStep / 60_000),
    });
  }
  const lastMinute = Math.floor(end / 60_000) * 60_000;
  const rows = [];
  for (let minute = 0; minute < 52 && rows.length < 8; minute += 1) {
    const at = lastMinute - minute * 60_000;
    if (at < start) break;
    const alarm = minute === 12 || minute === 34;
    if (alarmOnly && !alarm) continue;
    rows.push({
      registrado_en: new Date(at).toISOString(),
      temperatura_c: 24.6 + Math.sin(minute / 9) * .5,
      humedad_porcentaje: 52.4 + Math.sin(minute / 14) * 1.1,
      gas_detectado: alarm,
      alarma: alarm,
      estado: alarm ? "ALARMA" : "NORMAL",
    });
  }
  return { start, end: now, points: series, rows };
}

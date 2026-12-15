import { finiteNumber, ranges } from "./model.js";

const axisNumber = new Intl.NumberFormat("es", { maximumFractionDigits: 1 });
const axisHour = new Intl.DateTimeFormat("es", { hour: "2-digit", minute: "2-digit" });
const axisDay = new Intl.DateTimeFormat("es", { day: "2-digit", month: "short" });
const pointTime = new Intl.DateTimeFormat("es", { day: "numeric", month: "short", hour: "2-digit", minute: "2-digit" });

function sizeCanvas(canvas) {
  const { width, height } = canvas.getBoundingClientRect();
  const scale = window.devicePixelRatio || 1;
  if (width === 0 || height === 0) return null;
  canvas.width = Math.round(width * scale);
  canvas.height = Math.round(height * scale);
  const ctx = canvas.getContext("2d");
  ctx.scale(scale, scale);
  return { ctx, width, height };
}

export class HistoryChart {
  constructor(canvas, empty, tooltip, { key, color, fill, name, unit }) {
    Object.assign(this, { canvas, empty, tooltip, key, color, fill, name, unit });
    this.data = { points: [], start: 0, end: 0, range: "24h" };
    this.selection = null;
    new ResizeObserver(() => this.draw()).observe(canvas);
    canvas.addEventListener("pointermove", (event) => this.inspect(event));
    canvas.addEventListener("pointerleave", () => this.clearSelection());
  }

  show(data, emptyText) {
    this.data = data;
    this.emptyText = emptyText;
    this.selection = null;
    this.tooltip.hidden = true;
    this.draw();
  }

  clearSelection() {
    if (!this.selection) return;
    this.selection = null;
    this.tooltip.hidden = true;
    this.draw();
  }

  inspect(event) {
    if (!this.plot?.points.length) return;
    const { left } = this.canvas.getBoundingClientRect();
    const pointerX = event.clientX - left;
    const closest = this.plot.points.reduce((best, point) =>
      Math.abs(pointerX - best.x) <= Math.abs(pointerX - point.x) ? best : point
    );
    if (Math.abs(pointerX - closest.x) > 28) {
      this.clearSelection();
      return;
    }
    this.selection = closest;
    this.draw();
  }

  draw() {
    const size = sizeCanvas(this.canvas);
    if (!size) return;
    const { ctx, width, height } = size;
    const { start, end, range, points } = this.data;
    const observations = points.map((point) => ({
      at: Date.parse(point.registrado_en),
      value: finiteNumber(point[this.key]),
    })).filter((point) => Number.isFinite(point.at));
    const valid = observations.filter((point) => point.value !== null);
    const left = 36;
    const right = width - 9;
    const top = 12;
    const bottom = height - 31;
    this.plot = null;
    this.empty.hidden = valid.length > 0;
    this.empty.textContent = this.emptyText ?? "Sin datos en este periodo.";
    this.canvas.setAttribute("aria-label", valid.length ? this.name + " histórica en " + this.unit : this.name + ": sin datos para graficar.");
    if (!valid.length || end <= start || right <= left) return;

    const values = valid.map((point) => point.value);
    const minValue = Math.min(...values);
    const maxValue = Math.max(...values);
    let step = 1;
    for (const candidate of [1, 2, 5, 10, 20, 30, 50]) {
      step = candidate;
      if (candidate * 3 >= maxValue - minValue + 0.75) break;
    }
    const upperLimit = this.key === "humedad_porcentaje" ? 100 : 80;
    const lowerLimit = this.key === "humedad_porcentaje" ? 0 : -40;
    const maxY = Math.min(upperLimit, Math.max(Math.ceil(maxValue / step) * step, Math.floor(minValue / step) * step + step * 2));
    const minY = Math.max(lowerLimit, Math.min(Math.floor(minValue / step) * step, maxY - step * 2));
    const xAt = (time) => left + (time - start) * (right - left) / (end - start);
    const yAt = (value) => bottom - (value - minY) * (bottom - top) / (maxY - minY);
    ctx.font = '12px Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
    ctx.lineWidth = 1;
    ctx.strokeStyle = "#ebebf3";
    ctx.fillStyle = "#66677f";
    ctx.textBaseline = "middle";
    ctx.textAlign = "right";
    for (let value = minY; value <= maxY + .001; value += step) {
      const y = yAt(value);
      ctx.beginPath();
      ctx.moveTo(left, y);
      ctx.lineTo(right, y);
      ctx.stroke();
      ctx.fillText(axisNumber.format(value), left - 8, y);
    }
    const numberOfTicks = width < 310 ? 3 : width < 450 ? 4 : 5;
    for (let tick = 0; tick < numberOfTicks; tick += 1) {
      const fraction = tick / (numberOfTicks - 1);
      ctx.textAlign = tick === 0 ? "left" : tick === numberOfTicks - 1 ? "right" : "center";
      ctx.fillText((range === "1h" || range === "24h" ? axisHour : axisDay).format(start + fraction * (end - start)), left + fraction * (right - left), bottom + 19);
    }
    const gap = ranges[range].bucket * 1800;
    const segments = [];
    let segment = [];
    let lastTime = -Infinity;
    for (const point of observations) {
      if (point.value === null || point.at - lastTime > gap) {
        if (segment.length) segments.push(segment);
        segment = [];
      }
      if (point.value !== null) segment.push({ ...point, x: xAt(point.at), y: yAt(point.value) });
      lastTime = point.at;
    }
    if (segment.length) segments.push(segment);
    this.plot = { points: segments.flat() };

    const gradient = ctx.createLinearGradient(0, top, 0, bottom);
    gradient.addColorStop(0, this.fill);
    gradient.addColorStop(1, "#ffffff00");
    ctx.save();
    ctx.beginPath();
    ctx.rect(left - 3, top - 3, right - left + 6, bottom - top + 6);
    ctx.clip();
    ctx.lineJoin = "round";
    ctx.lineCap = "round";
    ctx.lineWidth = 2.3;
    ctx.strokeStyle = this.color;
    for (const line of segments) {
      ctx.beginPath();
      ctx.moveTo(line[0].x, line[0].y);
      for (const point of line.slice(1)) ctx.lineTo(point.x, point.y);
      if (line.length === 1) {
        ctx.arc(line[0].x, line[0].y, 2.6, 0, Math.PI * 2);
        ctx.fillStyle = this.color;
        ctx.fill();
        continue;
      }
      ctx.stroke();
      ctx.lineTo(line.at(-1).x, bottom);
      ctx.lineTo(line[0].x, bottom);
      ctx.closePath();
      ctx.fillStyle = gradient;
      ctx.fill();
    }
    if (this.selection) {
      const { x, y } = this.selection;
      ctx.strokeStyle = this.color;
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(x, top);
      ctx.lineTo(x, bottom);
      ctx.stroke();
      ctx.fillStyle = this.color;
      ctx.beginPath();
      ctx.arc(x, y, 4, 0, Math.PI * 2);
      ctx.fill();
    }
    ctx.restore();

    if (this.selection) {
      this.tooltip.textContent = pointTime.format(this.selection.at) + " · " + axisNumber.format(this.selection.value) + " " + this.unit;
      this.tooltip.hidden = false;
      this.tooltip.style.left = Math.max(0, Math.min(width - this.tooltip.offsetWidth, this.selection.x + 8)) + "px";
    }
  }
}

export function paintWave(canvas) {
  const size = sizeCanvas(canvas);
  if (!size) return;
  const { ctx, width, height } = size;
  const start = width * .38;
  for (let line = 0; line < 14; line += 1) {
    const colors = ctx.createLinearGradient(start, 0, width, 0);
    colors.addColorStop(0, "#9c7cff00");
    colors.addColorStop(.48, "#a68bfa51");
    colors.addColorStop(1, "#9064e52a");
    ctx.strokeStyle = colors;
    ctx.lineWidth = .8;
    ctx.beginPath();
    for (let x = start; x <= width + 4; x += 4) {
      const p = (x - start) / (width - start);
      const y = height * .61 + (line - 6.5) * (4 + p * 5)
        + Math.sin(p * 11 + line * .13) * (p * 21 + 7)
        - Math.sin(p * Math.PI) * 21;
      if (x === start) ctx.moveTo(x, y);
      else ctx.lineTo(x, y);
    }
    ctx.stroke();
  }
}

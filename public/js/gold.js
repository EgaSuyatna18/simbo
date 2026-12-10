// Line chart harga emas (IDR/gram), polling 1 detik sekali.
const API_URL = '/harga-emas';
const INTERVAL_MS = 1000;
const MAX_POINTS = 120;

const canvas = document.getElementById('gold-chart');
const ctx = canvas.getContext('2d');
const priceEl = document.getElementById('gold-price');
const changeEl = document.getElementById('gold-change');
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const jam = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

const points = [];

const GOLD_GRAMS_PER_UNIT = { gram: 1, kilogram: 1000, ounce: 28.349523125 };

// Harga per gram tiap item di inventory (price item dibagi beratnya dalam gram), tanpa duplikat
function itemPricesPerGram() {
  const values = Array.from(document.querySelectorAll('.items .gold-item'))
    .map((cell) => Number(cell.dataset.price) / (Number(cell.dataset.weight) * GOLD_GRAMS_PER_UNIT[cell.dataset.unit]))
    .filter((value) => Number.isFinite(value) && value > 0);

  return [...new Set(values)];
}

function draw() {
  // Accordion tertutup: canvas belum punya ukuran
  if (!canvas.clientWidth) {
    return;
  }

  const ratio = window.devicePixelRatio || 1;
  const width = canvas.clientWidth;
  const height = canvas.clientHeight;
  canvas.width = width * ratio;
  canvas.height = height * ratio;
  ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
  ctx.clearRect(0, 0, width, height);

  if (points.length < 2) return;

  const pad = { top: 10, right: 12, bottom: 24, left: 86 };
  const values = points.map((p) => p.price);
  const itemLines = itemPricesPerGram();
  let min = Math.min(...values, ...itemLines);
  let max = Math.max(...values, ...itemLines);
  if (min === max) { min -= 1; max += 1; }
  const margin = (max - min) * 0.1;
  min -= margin;
  max += margin;

  const x = (i) => pad.left + (i / (MAX_POINTS - 1)) * (width - pad.left - pad.right);
  const y = (v) => pad.top + (1 - (v - min) / (max - min)) * (height - pad.top - pad.bottom);
  const ujung = points.length - 1;

  ctx.font = '12px Lato, sans-serif';
  ctx.fillStyle = 'rgba(0, 0, 0, 0.8)';
  ctx.strokeStyle = '#eeebe0';
  ctx.lineWidth = 1;
  ctx.textAlign = 'right';
  ctx.textBaseline = 'middle';
  for (let i = 0; i <= 4; i++) {
    const v = min + ((max - min) * i) / 4;
    ctx.beginPath();
    ctx.moveTo(pad.left, y(v));
    ctx.lineTo(width - pad.right, y(v));
    ctx.stroke();
    ctx.fillText(rupiah.format(v), pad.left - 8, y(v));
  }

  ctx.textAlign = 'left';
  ctx.textBaseline = 'top';
  ctx.fillText(jam.format(points[0].time), x(0), height - pad.bottom + 8);
  ctx.textAlign = 'right';
  ctx.fillText(jam.format(points.at(-1).time), x(ujung), height - pad.bottom + 8);

  const garis = 'rgba(125, 149, 182, 0.8)';
  const bawah = height - pad.bottom;

  ctx.beginPath();
  points.forEach((p, i) => (i ? ctx.lineTo(x(i), y(p.price)) : ctx.moveTo(x(i), y(p.price))));
  ctx.lineTo(x(ujung), bawah);
  ctx.lineTo(x(0), bawah);
  ctx.closePath();
  ctx.fillStyle = 'rgba(139, 146, 167, 0.2)';
  ctx.fill();

  ctx.strokeStyle = garis;
  ctx.lineWidth = 2;
  ctx.lineJoin = 'round';
  ctx.beginPath();
  points.forEach((p, i) => (i ? ctx.lineTo(x(i), y(p.price)) : ctx.moveTo(x(i), y(p.price))));
  ctx.stroke();

  // Garis lurus per item: merah di bawah harga real, hijau di atas harga real
  const terbaru = points.at(-1).price;
  ctx.lineWidth = 1.5;
  itemLines.forEach((value) => {
    ctx.strokeStyle = value < terbaru ? '#dc2626' : '#16a34a';
    ctx.beginPath();
    ctx.moveTo(pad.left, y(value));
    ctx.lineTo(width - pad.right, y(value));
    ctx.stroke();
  });

  ctx.fillStyle = garis;
  ctx.beginPath();
  ctx.arc(x(ujung), y(points.at(-1).price), 3.5, 0, Math.PI * 2);
  ctx.fill();
}

function render() {
  const last = points.at(-1);
  priceEl.textContent = rupiah.format(last.price);

  const diff = last.price - points[0].price;
  changeEl.textContent = (diff >= 0 ? '+' : '') + rupiah.format(diff);
  changeEl.className = diff >= 0 ? 'up' : 'down';

  draw();
}

async function poll() {
  try {
    const response = await fetch(API_URL, { cache: 'no-store' });
    if (!response.ok) throw new Error(response.status);

    const data = await response.json();
    points.push({ price: Number(data.price), time: new Date() });
    window.goldPricePerGram = Number(data.price);
    document.dispatchEvent(new CustomEvent('gold-price'));
    if (points.length > MAX_POINTS) points.shift();

    render();
  } catch {
    // Gagal sesaat: lewati, polling berikutnya mencoba lagi
  }
}

window.addEventListener('resize', draw);
document.querySelector('.gold-section').addEventListener('toggle', draw);

// Polling berikutnya baru dijadwalkan setelah yang sekarang selesai, agar tidak menumpuk
(async function loop() {
  await poll();
  setTimeout(loop, INTERVAL_MS);
})();

// TradingView Lightweight Charts untuk harga emas Binance (PAXGUSDT -> IDR/gram), polling 1 detik.
(() => {
const API_URL = '/harga-emas';
const INTERVAL_MS = 1000;

const container = document.getElementById('gold-chart');
const quickTogglesEl = document.getElementById('gold-quick-toggles');
const section = document.querySelector('.gold-section');
const priceEl = document.getElementById('gold-price');
const changeEl = document.getElementById('gold-change');
const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

const GOLD_GRAMS_PER_UNIT = { gram: 1, kilogram: 1000, ounce: 28.349523125 };
const GOLD_UNIT_LABEL = { gram: 'g', kilogram: 'kg', ounce: 'oz' };

let chart = null;
let series = null;
let priceLines = [];
let basePrice = null;
let lastPointTime = 0;
let historyLoaded = false;
let historyData = [];
const hiddenTempKeys = new Set();

// Harga per gram tiap item di inventory, dikelompokkan berdasarkan harga per gram yang sama
function itemPriceGroups() {
  const groups = new Map();

  for (const cell of document.querySelectorAll('.items .gold-item')) {
    const grams = Number(cell.dataset.weight) * GOLD_GRAMS_PER_UNIT[cell.dataset.unit];
    const price = Number(cell.dataset.price) / grams;
    if (!Number.isFinite(price) || price <= 0) continue;

    const unitLabel = GOLD_UNIT_LABEL[cell.dataset.unit] || 'g';
    const weightLabel = `${cell.dataset.weight}${unitLabel}`;
    const merek = (cell.dataset.merek || '').trim();

    if (!groups.has(price)) {
      groups.set(price, { price, weightLabel, mereks: new Set() });
    }
    if (merek) {
      groups.get(price).mereks.add(merek);
    }
  }

  return Array.from(groups.values());
}

function itemPricesPerGram() {
  return itemPriceGroups().map((group) => group.price);
}

function enabledStargoldItems() {
  const groups = window.chartSettings?.stargold || [];
  const list = [];
  for (const group of groups) {
    for (const item of group.items || []) {
      if (
        item.enabled
        && !hiddenTempKeys.has(item.key)
        && Number.isFinite(Number(item.price_per_gram))
        && Number(item.price_per_gram) > 0
      ) {
        list.push(item);
      }
    }
  }
  return list;
}

function isBinanceEnabled() {
  const key = window.chartSettings?.binance?.key || 'binance:PAXGUSDT';
  return window.chartSettings?.binance?.enabled !== false && !hiddenTempKeys.has(key);
}

function renderQuickToggles() {
  if (!quickTogglesEl) return;
  quickTogglesEl.innerHTML = '';

  const activeApis = [];
  const binance = window.chartSettings?.binance;
  if (binance?.enabled !== false) {
    activeApis.push({ key: binance?.key || 'binance:PAXGUSDT', label: 'Binance' });
  }

  for (const group of window.chartSettings?.stargold || []) {
    for (const item of group.items || []) {
      if (item.enabled) {
        activeApis.push({ key: item.key, label: `${item.merek} ${item.gram}g` });
      }
    }
  }

  activeApis.forEach(({ key, label }) => {
    const wrap = document.createElement('label');
    wrap.className = 'gold-quick-toggle';

    const checkbox = document.createElement('input');
    checkbox.type = 'checkbox';
    checkbox.checked = !hiddenTempKeys.has(key);
    checkbox.addEventListener('change', () => {
      if (checkbox.checked) {
        hiddenTempKeys.delete(key);
      } else {
        hiddenTempKeys.add(key);
      }
      if (series) {
        syncItemLines(window.goldPricePerGram || 0);
      }
    });

    const text = document.createElement('span');
    text.textContent = label;

    wrap.append(checkbox, text);
    quickTogglesEl.appendChild(wrap);
  });
}

function initChart() {
  if (chart || !container.clientWidth || !window.LightweightCharts) {
    return;
  }

  chart = window.LightweightCharts.createChart(container, {
    width: container.clientWidth,
    height: Math.max(container.clientHeight, 260),
    layout: {
      background: { color: '#ffffff' },
      textColor: '#1c1b17',
      fontFamily: 'Lato, sans-serif',
    },
    grid: {
      vertLines: { color: '#eeebe0' },
      horzLines: { color: '#eeebe0' },
    },
    rightPriceScale: {
      borderColor: '#e5e2d8',
      mode: window.LightweightCharts.PriceScaleMode.Logarithmic,
      scaleMargins: {
        top: 0.1,
        bottom: 0.1,
      },
    },
    timeScale: {
      borderColor: '#e5e2d8',
      timeVisible: true,
      secondsVisible: true,
    },
    localization: {
      priceFormatter: (price) => rupiah.format(price),
    },
  });

  series = chart.addAreaSeries({
    lineColor: '#2563eb',
    topColor: 'rgba(37, 99, 235, 0.28)',
    bottomColor: 'rgba(37, 99, 235, 0.03)',
    lineWidth: 2,
    lastValueVisible: true,
    priceLineVisible: true,
    autoscaleInfoProvider: (original) => {
      const res = original();
      if (!res || !res.priceRange) return res;
      const itemValues = itemPricesPerGram();
      const apiValues = enabledStargoldItems().map((item) => Number(item.price_per_gram));
      const extra = [...itemValues, ...apiValues];

      let minValue = isBinanceEnabled() || extra.length === 0 ? res.priceRange.minValue : Math.min(...extra);
      let maxValue = isBinanceEnabled() || extra.length === 0 ? res.priceRange.maxValue : Math.max(...extra);

      for (const value of extra) {
        if (value < minValue) minValue = value;
        if (value > maxValue) maxValue = value;
      }

      return {
        ...res,
        priceRange: {
          minValue: Math.max(minValue, 0.01),
          maxValue,
        },
      };
    },
  });

  if (historyData.length > 0) {
    series.setData(historyData);
    chart.timeScale().fitContent();
  }
}

function syncItemLines(currentPrice) {
  if (!series) return;

  const binanceOn = isBinanceEnabled();
  series.applyOptions({
    visible: true,
    lineColor: binanceOn ? '#2563eb' : 'transparent',
    topColor: binanceOn ? 'rgba(37, 99, 235, 0.28)' : 'transparent',
    bottomColor: binanceOn ? 'rgba(37, 99, 235, 0.03)' : 'transparent',
    crosshairMarkerVisible: binanceOn,
    lastValueVisible: binanceOn,
    priceLineVisible: binanceOn,
  });

  priceLines.forEach((line) => series.removePriceLine(line));
  const itemLines = itemPriceGroups().map((group) => {
    const merekList = Array.from(group.mereks).join(', ');
    const title = merekList ? `${group.weightLabel} ${merekList}` : group.weightLabel;

    return series.createPriceLine({
      price: group.price,
      color: '#16a34a',
      lineWidth: 2,
      lineStyle: window.LightweightCharts.LineStyle.Dashed,
      axisLabelVisible: true,
      title,
    });
  });

  const stargoldLines = enabledStargoldItems().map((item) =>
    series.createPriceLine({
      price: Number(item.price_per_gram),
      color: '#d4af37',
      lineWidth: 2,
      lineStyle: window.LightweightCharts.LineStyle.Dotted,
      axisLabelVisible: true,
      title: `${item.merek} ${item.gram}g`,
    })
  );

  priceLines = [...itemLines, ...stargoldLines];
  chart.priceScale('right').applyOptions({ autoScale: true });
}

function resizeChart() {
  if (!container.clientWidth) return;
  if (!chart) {
    initChart();
    return;
  }
  chart.applyOptions({
    width: container.clientWidth,
    height: Math.max(container.clientHeight, 260),
  });
}

function updateSummary(price) {
  priceEl.textContent = rupiah.format(price);
  if (basePrice === null) basePrice = price;

  const diff = price - basePrice;
  changeEl.textContent = (diff >= 0 ? '+' : '') + rupiah.format(diff);
  changeEl.className = diff >= 0 ? 'up' : 'down';
}

async function poll() {
  try {
    const url = historyLoaded ? API_URL : `${API_URL}?history=1`;
    const response = await fetch(url, { cache: 'no-store' });
    if (!response.ok) throw new Error(response.status);

    const data = await response.json();
    const price = Number(data.price);
    if (!Number.isFinite(price)) return;

    window.goldPricePerGram = price;
    document.dispatchEvent(new CustomEvent('gold-price'));

    if (!historyLoaded && Array.isArray(data.history) && data.history.length > 0) {
      historyLoaded = true;
      historyData = data.history.map((item) => ({
        time: Number(item.time),
        value: Number(item.value),
      }));
      basePrice = historyData[0].value;
      lastPointTime = historyData.at(-1).time;
      if (series) {
        series.setData(historyData);
        chart.timeScale().fitContent();
      }
    }

    const nowSec = Math.floor(Date.now() / 1000);
    const pointTime = Math.max(nowSec, lastPointTime);
    const point = { time: pointTime, value: price };

    if (historyData.length > 0 && historyData.at(-1).time === pointTime) {
      historyData[historyData.length - 1] = point;
    } else {
      historyData.push(point);
    }
    lastPointTime = pointTime;

    initChart();
    if (series) {
      series.update(point);
      syncItemLines(price);
    }

    updateSummary(price);
  } catch {
    // Gagal sesaat: lewati, polling berikutnya mencoba lagi
  }
}

window.addEventListener('resize', resizeChart);
section.addEventListener('toggle', () => {
  if (!section.open) return;
  resizeChart();
  if (series && window.goldPricePerGram) {
    syncItemLines(window.goldPricePerGram);
  }
});

const itemsEl = document.querySelector('.items');
if (itemsEl) {
  new MutationObserver(() => {
    if (series && window.goldPricePerGram) {
      syncItemLines(window.goldPricePerGram);
    }
  }).observe(itemsEl, { childList: true, subtree: true, attributes: true, attributeFilter: ['data-price', 'data-weight', 'data-unit'] });
}

document.addEventListener('chart-settings-updated', () => {
  renderQuickToggles();
  if (series && window.goldPricePerGram) {
    syncItemLines(window.goldPricePerGram);
  }
});

renderQuickToggles();

// Polling berikutnya baru dijadwalkan setelah yang sekarang selesai, agar tidak menumpuk
(async function loop() {
  await poll();
  setTimeout(loop, INTERVAL_MS);
})();
})();

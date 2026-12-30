(() => {
  const bodyEl = document.getElementById('chart-settings-body');
  if (!bodyEl) return;

  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
  const rupiah = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });

  window.chartSettings = {
    binance: { key: 'binance:PAXGUSDT', enabled: true },
    stargold: [],
  };

  function emitUpdate() {
    document.dispatchEvent(new CustomEvent('chart-settings-updated', { detail: window.chartSettings }));
  }

  async function toggleSetting(key, enabled, checkbox) {
    checkbox.disabled = true;
    try {
      const res = await fetch('/chart-settings', {
        method: 'PUT',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({ key, enabled }),
      });
      if (!res.ok) throw new Error();

      if (key === window.chartSettings.binance.key) {
        window.chartSettings.binance.enabled = enabled;
      } else {
        for (const group of window.chartSettings.stargold) {
          const target = group.items.find((item) => item.key === key);
          if (target) {
            target.enabled = enabled;
            break;
          }
        }
      }
      emitUpdate();
    } catch {
      checkbox.checked = !enabled;
    } finally {
      checkbox.disabled = false;
    }
  }

  function createCheckboxRow(labelText, key, checked) {
    const label = document.createElement('label');
    label.className = 'chart-setting-item';

    const input = document.createElement('input');
    input.type = 'checkbox';
    input.checked = Boolean(checked);
    input.addEventListener('change', () => toggleSetting(key, input.checked, input));

    const span = document.createElement('span');
    span.textContent = labelText;

    label.append(input, span);
    return label;
  }

  function render() {
    bodyEl.innerHTML = '';

    const binanceGroup = document.createElement('div');
    binanceGroup.className = 'chart-setting-group';
    const binanceTitle = document.createElement('div');
    binanceTitle.className = 'chart-setting-brand';
    binanceTitle.textContent = 'API Binance';
    const binanceRow = createCheckboxRow(
      'PAXGUSDT (Harga Emas Spot)',
      window.chartSettings.binance.key,
      window.chartSettings.binance.enabled,
    );
    binanceRow.classList.add('chart-setting-item--indent');
    binanceGroup.append(binanceTitle, binanceRow);
    bodyEl.appendChild(binanceGroup);

    if (window.chartSettings.stargold.length > 0) {
      const scrapeHeader = document.createElement('div');
      scrapeHeader.className = 'chart-setting-section-title';
      scrapeHeader.textContent = 'Stargold.id (/price/)';
      bodyEl.appendChild(scrapeHeader);

      window.chartSettings.stargold.forEach((group) => {
        const groupEl = document.createElement('div');
        groupEl.className = 'chart-setting-group';

        const brandEl = document.createElement('div');
        brandEl.className = 'chart-setting-brand';
        brandEl.textContent = group.merek;
        groupEl.appendChild(brandEl);

        group.items.forEach((item) => {
          const text = `${item.gram}g — ${rupiah.format(item.price_per_gram)} / gr`;
          const row = createCheckboxRow(text, item.key, item.enabled);
          row.classList.add('chart-setting-item--indent');
          groupEl.appendChild(row);
        });

        bodyEl.appendChild(groupEl);
      });
    }
  }

  async function loadSettings() {
    try {
      const res = await fetch('/chart-settings', { headers: { Accept: 'application/json' } });
      if (!res.ok) throw new Error();
      const data = await res.json();
      window.chartSettings = data;
      render();
      emitUpdate();
    } catch {
      bodyEl.innerHTML = '<p class="chart-settings-loading">Gagal memuat pengaturan chart.</p>';
    }
  }

  loadSettings();
})();

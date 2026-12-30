// Modal tambah dan edit item emas (termasuk hapus dengan konfirmasi).
(function () {
  const modal = document.getElementById('item-modal');
  const form = document.getElementById('item-form');

  const GRAMS_PER_UNIT = { gram: 1, kilogram: 1000, ounce: 28.349523125 };
  const UNIT_LABEL = { gram: 'g', kilogram: 'kg', ounce: 'oz' };

  // Pecahan dalam gram beserta warna latarnya
  const TIERS = [
    [0.5, '#FAF6E9'],
    [1, '#F6EDCF'],
    [2, '#F2E4B6'],
    [3, '#EEDB9D'],
    [5, '#EAD285'],
    [10, '#E6C86E'],
    [25, '#E2BE58'],
    [50, '#DEB444'],
    [100, '#D9A933'],
    [250, '#D4A025'],
    [500, '#CF961A'],
    [1000, '#C98C10'],
  ];

  // Item di bawah (atau tepat sebesar) suatu pecahan memakai warna pecahan itu; di atas 1000 g tetap warna terakhir
  function tierColor(grams) {
    const tier = TIERS.find(([limit]) => grams <= limit) ?? TIERS[TIERS.length - 1];

    return tier[1];
  }

  const FIELDS = ['price', 'weight', 'unit', 'merek', 'keterangan', 'tanggal_beli'];
  const title = document.getElementById('item-modal-title');
  const errorBox = document.getElementById('item-error');
  const saveButton = document.getElementById('item-save');
  const deleteButton = document.getElementById('item-delete');
  const footer = document.getElementById('item-footer');
  const confirmBox = document.getElementById('item-confirm');
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

  // Kotak yang sedang diedit; null berarti modal dalam mode tambah
  let editing = null;

  function showConfirm(visible) {
    footer.style.display = visible ? 'none' : '';
    confirmBox.style.display = visible ? '' : 'none';
  }

  // Waktu lokal sekarang (sampai detik) dalam format input datetime-local
  function nowLocal() {
    const now = new Date();

    return new Date(now.getTime() - now.getTimezoneOffset() * 60000).toISOString().slice(0, 19);
  }

  function openAdd() {
    editing = null;
    form.reset();
    form.elements.tanggal_beli.value = nowLocal();
    title.textContent = 'Add items';
    saveButton.textContent = 'Add items';
    deleteButton.style.display = 'none';
    modal.showModal();
  }

  function openEdit(cell) {
    editing = cell;
    form.reset();
    FIELDS.forEach((name) => {
      if (name === 'merek') {
        const select = form.elements.merek;
        const val = cell.dataset.merek;
        if (val && !Array.from(select.options).some((opt) => opt.value === val)) {
          const opt = document.createElement('option');
          opt.value = val;
          opt.textContent = val;
          select.appendChild(opt);
        }
      }
      form.elements[name].value = cell.dataset[name];
    });
    title.textContent = 'Edit item';
    saveButton.textContent = 'Save';
    deleteButton.style.display = '';
    modal.showModal();
  }

  // Fase capture agar berjalan sebelum handler "Add items" milik inventory.js
  document.addEventListener(
    'click',
    (event) => {
      if (!event.target.closest('#add-item')) {
        return;
      }

      event.stopPropagation();
      openAdd();
    },
    true,
  );

  // Klik pada item emas membuka modal edit
  document.querySelector('.items').addEventListener('click', (event) => {
    const cell = event.target.closest('.gold-item');
    if (cell) {
      openEdit(cell);
    }
  });

  document.getElementById('item-cancel').addEventListener('click', () => modal.close());

  modal.addEventListener('close', () => {
    errorBox.textContent = '';
    showConfirm(false);
  });

  // Menerapkan data ke kotak: dataset, warna latar sesuai pecahan gram, glow, dan label berat+unit
  function decorate(cell, record) {
    ['id', ...FIELDS].forEach((name) => {
      cell.dataset[name] = record[name];
    });

    const grams = Number(record.weight) * GRAMS_PER_UNIT[record.unit];
    const text = record.weight + UNIT_LABEL[record.unit];

    cell.style.backgroundColor = tierColor(grams);
    cell.style.setProperty('--glow', tierColor(grams));
    cell.classList.add('gold-item');
    // Pecahan di atas 100 g berdenyut seperti tier legendary
    cell.classList.toggle('gold-item-heavy', grams > 100);

    if (!cell.querySelector('.item-label')) {
      cell.insertAdjacentHTML('beforeend', '<span class="item-label"></span>');
    }

    const labelEl = cell.querySelector('.item-label');
    labelEl.textContent = text;
    // Label panjang dikecilkan agar kotak tidak melebar
    labelEl.style.fontSize = text.length <= 4 ? '1.5rem' : text.length === 5 ? '1.2rem' : '1rem';
  }

  // Menaruh satu data emas ke kotak kosong pertama; ikon bawaan disembunyikan
  function fillSlot(record) {
    window.inventoryPager.ensureEmptySlot();

    const slot = Array.from(document.querySelectorAll('.items svg')).find((svg) => !svg.querySelector('path'));
    addItem();

    if (!slot) {
      return;
    }

    slot.removeAttribute('class');
    slot.style.display = 'none';
    decorate(slot.parentElement, record);
  }

  function request(method, path, body) {
    return fetch(path, {
      method,
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: body ? JSON.stringify(body) : undefined,
    });
  }

  // 401/419: sesi habis atau token kedaluwarsa, muat ulang untuk masuk lagi
  function sessionExpired(response) {
    if (response.status === 401 || response.status === 419) {
      location.reload();

      return true;
    }

    return false;
  }

  function refreshView() {
    window.inventorySort?.reapply();
    window.inventoryPager.render();
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    errorBox.textContent = '';
    saveButton.disabled = true;

    try {
      const payload = Object.fromEntries(new FormData(form));
      const response = editing ? await request('PUT', `/gold/${editing.dataset.id}`, payload) : await request('POST', '/gold', payload);

      if (sessionExpired(response)) {
        return;
      }

      const result = await response.json();

      if (!response.ok) {
        errorBox.textContent = Object.values(result.errors ?? {}).flat().join(' ') || 'Gagal menyimpan.';

        return;
      }

      if (editing) {
        decorate(editing, result.data);
      } else {
        fillSlot(result.data);
      }

      refreshView();
      modal.close();
    } catch {
      errorBox.textContent = 'Gagal menyimpan, coba lagi.';
    } finally {
      saveButton.disabled = false;
    }
  });

  deleteButton.addEventListener('click', () => showConfirm(true));
  document.getElementById('item-confirm-no').addEventListener('click', () => showConfirm(false));

  document.getElementById('item-confirm-yes').addEventListener('click', async () => {
    const yes = document.getElementById('item-confirm-yes');
    yes.disabled = true;

    try {
      const response = await request('DELETE', `/gold/${editing.dataset.id}`);

      if (sessionExpired(response)) {
        return;
      }

      if (!response.ok) {
        showConfirm(false);
        errorBox.textContent = 'Gagal menghapus.';

        return;
      }

      // Kotak dihapus dan diganti satu kotak kosong di akhir agar jumlah kotak per halaman tetap
      editing.parentElement.remove();
      window.inventoryPager.addCells(1);
      updateInventory();
      refreshView();
      modal.close();
    } catch {
      showConfirm(false);
      errorBox.textContent = 'Gagal menghapus, coba lagi.';
    } finally {
      yes.disabled = false;
    }
  });

  // Muat data yang sudah tersimpan
  request('GET', '/gold')
    .then((response) => (response.ok ? response.json() : { data: [] }))
    .then(({ data }) => {
      data.forEach(fillSlot);
      refreshView();
    })
    .catch(() => {});
})();

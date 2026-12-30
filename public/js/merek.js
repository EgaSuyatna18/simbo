(() => {
  const select = document.getElementById('item-merek-select');
  const openBtn = document.getElementById('open-merek-modal');
  const modal = document.getElementById('merek-modal');
  const closeBtn = document.getElementById('merek-close');
  const form = document.getElementById('merek-form');
  const input = document.getElementById('merek-input');
  const submitBtn = document.getElementById('merek-submit');
  const cancelEditBtn = document.getElementById('merek-cancel-edit');
  const errorEl = document.getElementById('merek-error');
  const listEl = document.getElementById('merek-list');
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

  if (!select || !modal) return;

  let items = [];
  let editingId = null;

  function renderSelect() {
    const current = select.value;
    select.innerHTML = '';
    items.forEach((item) => {
      const opt = document.createElement('option');
      opt.value = item.nama_merek;
      opt.textContent = item.nama_merek;
      select.appendChild(opt);
    });
    if (current && items.some((i) => i.nama_merek === current)) {
      select.value = current;
    }
  }

  function renderList() {
    listEl.innerHTML = '';
    items.forEach((item) => {
      const li = document.createElement('li');
      li.className = 'merek-list-item';

      const nameSpan = document.createElement('span');
      nameSpan.textContent = item.nama_merek;

      const actions = document.createElement('div');
      actions.className = 'merek-list-actions';

      const editBtn = document.createElement('button');
      editBtn.type = 'button';
      editBtn.textContent = 'Edit';
      editBtn.addEventListener('click', () => {
        editingId = item.id;
        input.value = item.nama_merek;
        submitBtn.textContent = 'Simpan';
        cancelEditBtn.style.display = '';
        errorEl.textContent = '';
        input.focus();
      });

      const delBtn = document.createElement('button');
      delBtn.type = 'button';
      delBtn.className = 'merek-delete-btn';
      delBtn.textContent = 'Hapus';
      delBtn.addEventListener('click', () => deleteMerek(item.id));

      actions.append(editBtn, delBtn);
      li.append(nameSpan, actions);
      listEl.appendChild(li);
    });
  }

  function resetForm() {
    editingId = null;
    input.value = '';
    submitBtn.textContent = 'Tambah';
    cancelEditBtn.style.display = 'none';
    errorEl.textContent = '';
  }

  async function loadMerek() {
    try {
      const res = await fetch('/merek', { headers: { Accept: 'application/json' } });
      if (!res.ok) return;
      const json = await res.json();
      items = Array.isArray(json.data) ? json.data : [];
      renderSelect();
      renderList();
    } catch {
      // Abaikan gangguan jaringan sesaat
    }
  }

  async function saveMerek(event) {
    event.preventDefault();
    const nama = input.value.trim();
    if (!nama) return;

    errorEl.textContent = '';
    submitBtn.disabled = true;

    try {
      const url = editingId ? `/merek/${editingId}` : '/merek';
      const method = editingId ? 'PUT' : 'POST';
      const res = await fetch(url, {
        method,
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({ nama_merek: nama }),
      });

      const json = await res.json().catch(() => ({}));
      if (!res.ok) {
        const msg = json.errors?.nama_merek?.[0] || json.message || 'Gagal menyimpan merek.';
        throw new Error(msg);
      }

      resetForm();
      await loadMerek();
    } catch (err) {
      errorEl.textContent = err.message;
    } finally {
      submitBtn.disabled = false;
    }
  }

  async function deleteMerek(id) {
    errorEl.textContent = '';
    try {
      const res = await fetch(`/merek/${id}`, {
        method: 'DELETE',
        headers: {
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
      });
      if (!res.ok) throw new Error('Gagal menghapus merek.');
      if (editingId === id) resetForm();
      await loadMerek();
    } catch (err) {
      errorEl.textContent = err.message;
    }
  }

  openBtn?.addEventListener('click', () => {
    resetForm();
    modal.showModal();
  });
  closeBtn?.addEventListener('click', () => modal.close());
  cancelEditBtn?.addEventListener('click', resetForm);
  form.addEventListener('submit', saveMerek);

  loadMerek();
})();

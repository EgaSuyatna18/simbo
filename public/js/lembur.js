// Modal lembur: dibuka dengan klik kanan pada tanggal (lihat calendar.js)
const modal = document.getElementById('lembur-modal');
const form = document.getElementById('lembur-form');
const pesanError = document.getElementById('lembur-error');
const tombolHapus = document.getElementById('lembur-hapus');
const tombolSimpan = document.getElementById('lembur-simpan');
let tanggalModal = null;

// Klik kanan di mana pun pada halaman tidak memunculkan menu browser
document.addEventListener('contextmenu', event => event.preventDefault());

function bukaModalLembur(date, tanggal) {
  const data = lembur.get(tanggal);
  const akhirPekan = date.getDay() === 0 || date.getDay() === 6;

  tanggalModal = tanggal;
  form.reset();
  form.elements.jam_mulai.value = data ? data.jam_mulai.slice(0, 5) : '';
  form.elements.jam_selesai.value = data ? data.jam_selesai.slice(0, 5) : '';
  form.elements.hari_libur.value = (data ? data.hari_libur : akhirPekan) ? '1' : '0';
  form.elements.ijin.value = data?.ijin ? '1' : '0';
  form.elements.keterangan.value = data?.keterangan ?? '';

  document.getElementById('lembur-judul').textContent =
    `${HARI[date.getDay()]}, ${date.getDate()} ${BULAN[date.getMonth()]} ${date.getFullYear()}`;
  pesanError.textContent = '';
  tombolHapus.hidden = !data;
  modal.showModal();
}

async function kirimLembur(url, method, body) {
  pesanError.textContent = '';
  tombolSimpan.disabled = tombolHapus.disabled = true;
  try {
    const response = await fetch(url, {
      method,
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: body && JSON.stringify(body),
    });
    const hasil = response.status === 204 ? null : await response.json().catch(() => ({}));
    if (!response.ok) throw new Error(hasil?.message || `HTTP ${response.status}`);

    if (hasil) lembur.set(hasil.tanggal, hasil);
    else lembur.delete(tanggalModal);
    renderCalendar();
    modal.close();
  } catch (error) {
    pesanError.textContent = `Gagal: ${error.message}`;
  } finally {
    tombolSimpan.disabled = tombolHapus.disabled = false;
  }
}

form.addEventListener('submit', event => {
  event.preventDefault();
  const isian = Object.fromEntries(new FormData(form));
  kirimLembur('/overtime', 'POST', { tanggal: tanggalModal, ...isian });
});

tombolHapus.addEventListener('click', () => {
  if (confirm('Hapus data lembur tanggal ini?')) kirimLembur(`/overtime/${tanggalModal}`, 'DELETE');
});

document.getElementById('lembur-batal').addEventListener('click', () => modal.close());

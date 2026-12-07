/* Glassmorphism CSS Calendar Widget - CodeFronts (MIT) */
const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

// Kalender dimulai 1 November 2026 (bulan di JavaScript dihitung dari 0)
const BULAN_AWAL = new Date(2026, 10, 1);

const today = new Date();
let viewed = new Date(today.getFullYear(), today.getMonth(), 1);
if (viewed < BULAN_AWAL) viewed = new Date(BULAN_AWAL);

// Tanggal yang tersimpan di tabel mbo (format YYYY-MM-DD)
const aktif = new Map(Object.entries(window.MBO));
const diproses = new Set();
// Data tabel overtime, dikelompokkan per tanggal
const lembur = new Map(Object.entries(window.LEMBUR));
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

const grid = document.getElementById('cal-01-calGrid');
const prevBtn = document.getElementById('cal-01-prev');
const nextBtn = document.getElementById('cal-01-next');

const sameDay = (a, b) => a.toDateString() === b.toDateString();

// Pakai waktu lokal; toISOString() bisa menggeser tanggal karena UTC
const formatTanggal = d =>
  `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

// Isi input pada kartu "Hari Ini"
const isiForm = () => ({
  lokasi: document.getElementById('cal-01-lokasi').value,
  keterangan: document.getElementById('cal-01-keterangan').value,
  nilai: document.getElementById('cal-01-nilai').value,
});

async function toggleTanggal(tanggal) {
  if (diproses.has(tanggal)) return;
  diproses.add(tanggal);

  const hapus = aktif.has(tanggal);
  try {
    const response = await fetch(hapus ? `/mbo/${tanggal}` : '/mbo', {
      method: hapus ? 'DELETE' : 'POST',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: hapus ? undefined : JSON.stringify({ tanggal, ...isiForm() }),
    });
    if (!response.ok) {
      const { message } = await response.json().catch(() => ({}));
      throw new Error(message || `HTTP ${response.status}`);
    }

    if (hapus) aktif.delete(tanggal);
    else aktif.set(tanggal, await response.json());
    renderCalendar();
  } catch (error) {
    alert(`Gagal menyimpan tanggal ${tanggal} (${error.message}). Muat ulang halaman lalu coba lagi.`);
  } finally {
    diproses.delete(tanggal);
  }
}

// Tanggal yang sedang ditampilkan di panel kanan
let ditampilkan = today;

// Baris informasi; teks panjang dipotong, teks lengkapnya ada di tooltip
function tulisInfo(id, teks) {
  const el = document.getElementById(id);
  el.textContent = teks;
  el.title = teks;
}

function tampilkanData(tanggal) {
  const mbo = aktif.get(tanggal);
  tulisInfo('info-mbo-judul', mbo ? `MBO · ${mbo.nilai?.toLocaleString('id-ID') ?? '-'}` : 'MBO');
  tulisInfo('info-mbo-1', mbo ? mbo.lokasi || 'Lokasi tidak diisi' : 'Tidak ada data');
  tulisInfo('info-mbo-2', mbo?.keterangan ?? '');

  const ot = lembur.get(tanggal);
  tulisInfo('info-lembur-judul', ot ? `Lembur · ${ot.jam_mulai.slice(0, 5)}–${ot.jam_selesai.slice(0, 5)}` : 'Lembur');
  tulisInfo('info-lembur-1', ot
    ? `${ot.hari_libur ? 'Hari libur' : 'Hari kerja'} · ${ot.ijin ? 'Sudah ijin' : 'Belum ijin'}`
    : 'Tidak ada data');
  tulisInfo('info-lembur-2', ot?.keterangan ?? '');
}

// Blok tanggal: mengikuti tanggal yang di-hover, kembali ke hari ini setelahnya
function tampilkanTanggal(date) {
  ditampilkan = date;
  tampilkanData(formatTanggal(date));
  document.getElementById('cal-01-todayDate').textContent = date.getDate();
  document.getElementById('cal-01-todayInfo').textContent =
    `${HARI[date.getDay()]}, ${BULAN[date.getMonth()]} ${date.getFullYear()}`;
}

function renderCalendar() {
  const year = viewed.getFullYear();
  const month = viewed.getMonth();

  document.getElementById('cal-01-monthName').textContent = BULAN[month];
  document.getElementById('cal-01-yearLabel').textContent = year;
  prevBtn.disabled = viewed <= BULAN_AWAL;

  const offset = new Date(year, month, 1).getDay();
  const days = new Date(year, month + 1, 0).getDate();
  // Jumlah sel yang terlihat (4-6 baris)
  const visible = Math.ceil((offset + days) / 7) * 7;

  grid.replaceChildren();
  // Selalu 6 baris (42 sel) agar tinggi kartu tetap sama di semua bulan
  for (let i = 0; i < 42; i++) {
    const date = new Date(year, month, i - offset + 1);
    const cell = document.createElement('div');
    cell.className = 'cal-01-cell';
    cell.textContent = date.getDate();

    if (date.getDay() === 0 || date.getDay() === 6) cell.classList.add('cal-01-weekend');

    if (i >= visible) cell.style.visibility = 'hidden';
    cell.addEventListener('mouseenter', () => tampilkanTanggal(date));

    if (date.getMonth() !== month) {
      cell.classList.add('cal-01-other-month');
    } else {
      if (sameDay(date, today)) cell.classList.add('cal-01-today');
      const tanggal = formatTanggal(date);
      if (aktif.has(tanggal)) cell.classList.add('cal-01-selected');
      if (lembur.has(tanggal)) cell.classList.add('cal-01-lembur');
      cell.addEventListener('click', () => toggleTanggal(tanggal));
      cell.addEventListener('contextmenu', () => bukaModalLembur(date, tanggal));
    }

    grid.appendChild(cell);
  }

  // Segarkan panel setelah data disimpan atau dihapus
  tampilkanTanggal(ditampilkan);
}

function changeMonth(step) {
  viewed = new Date(viewed.getFullYear(), viewed.getMonth() + step, 1);
  renderCalendar();
}

prevBtn.addEventListener('click', () => changeMonth(-1));
nextBtn.addEventListener('click', () => changeMonth(1));
grid.addEventListener('mouseleave', () => tampilkanTanggal(today));

renderCalendar();

// Halaman kunci. Sengaja tidak ada tanggapan apa pun di layar.
// Komputer: tahan Shift, ketik password, lalu lepas Shift.
// HP: ketuk mikrofon 5 kali, ketik password, lalu tekan Enter/Go.
const form = document.getElementById('lock-form');
const input = document.getElementById('lock-input');
let ketikan = '';
let ketukan = 0;
let jedaKetukan;

async function buka(password) {
  const response = await fetch('/unlock', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    },
    body: JSON.stringify({ password }),
  });

  // 419: halaman terlalu lama dibiarkan, muat ulang untuk token baru
  if (response.ok || response.status === 419) location.reload();
}

document.addEventListener('keydown', (event) => {
  if (event.target === input) return;
  if (!event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) return;
  if (event.key.length !== 1) return;

  event.preventDefault();
  if (!event.repeat) ketikan += event.key;
});

document.addEventListener('keyup', (event) => {
  if (event.key !== 'Shift' || !ketikan) return;

  const password = ketikan;
  ketikan = '';
  buka(password);
});

window.addEventListener('blur', () => (ketikan = ''));

document.getElementById('lock-mic').addEventListener('click', () => {
  clearTimeout(jedaKetukan);
  jedaKetukan = setTimeout(() => (ketukan = 0), 600);

  if (++ketukan < 5) return;

  ketukan = 0;
  input.value = '';
  // Harus dipanggil langsung dari ketukan, agar keyboard HP mau muncul
  input.focus();
});

form.addEventListener('submit', (event) => {
  event.preventDefault();

  const password = input.value;
  input.value = '';
  input.blur();
  if (password) buka(password);
});

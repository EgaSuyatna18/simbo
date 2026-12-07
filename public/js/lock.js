// Halaman kunci: tahan Shift, ketik password, lalu lepas Shift.
// Sengaja tidak ada tanggapan apa pun di layar.
let ketikan = '';

document.addEventListener('keydown', (event) => {
  if (!event.shiftKey || event.ctrlKey || event.altKey || event.metaKey) return;
  if (event.key.length !== 1) return;

  event.preventDefault();
  if (!event.repeat) ketikan += event.key;
});

document.addEventListener('keyup', async (event) => {
  if (event.key !== 'Shift' || !ketikan) return;

  const password = ketikan;
  ketikan = '';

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
});

window.addEventListener('blur', () => (ketikan = ''));

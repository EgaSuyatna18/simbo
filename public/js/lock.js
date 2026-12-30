// Halaman kunci. Sengaja tidak ada tanggapan apa pun di layar.
// Komputer: tahan Shift, ketik password, lalu lepas Shift.
// HP: ketuk mikrofon 1x untuk sidik jari, atau tahan lama untuk mode password.
const form = document.getElementById('lock-form');
const input = document.getElementById('lock-input');
const mic = document.getElementById('lock-mic');
const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

let ketikan = '';
let timerTahan;
let modePassword = false;
let sedangVerifikasi = false;

function base64UrlToBytes(base64Url) {
  const padded = base64Url.replace(/-/g, '+').replace(/_/g, '/') + '='.repeat((4 - (base64Url.length % 4)) % 4);
  const binary = atob(padded);
  const bytes = new Uint8Array(binary.length);
  for (let i = 0; i < binary.length; i++) {
    bytes[i] = binary.charCodeAt(i);
  }
  return bytes;
}

function bytesToBase64Url(buffer) {
  const bytes = new Uint8Array(buffer);
  let binary = '';
  for (let i = 0; i < bytes.length; i++) {
    binary += String.fromCharCode(bytes[i]);
  }
  return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

async function buka(password) {
  const response = await fetch('/unlock', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': csrfToken,
    },
    body: JSON.stringify({ password }),
  });

  // 419: halaman terlalu lama dibiarkan, muat ulang untuk token baru
  if (response.ok || response.status === 419) location.reload();
}

async function bukaSidikJari() {
  if (sedangVerifikasi || !window.PublicKeyCredential || !window.isSecureContext) return;
  sedangVerifikasi = true;

  try {
    const optRes = await fetch('/unlock/webauthn/options', {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
    });

    if (optRes.status === 419) {
      location.reload();
      return;
    }
    if (!optRes.ok) return;

    const options = await optRes.json();
    options.challenge = base64UrlToBytes(options.challenge);
    options.allowCredentials = (options.allowCredentials || []).map((cred) => ({
      ...cred,
      id: base64UrlToBytes(cred.id),
    }));

    const credential = await navigator.credentials.get({ publicKey: options });
    if (!credential) return;

    const verifyRes = await fetch('/unlock/webauthn', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken,
      },
      body: JSON.stringify({
        id: credential.id,
        clientDataJSON: bytesToBase64Url(credential.response.clientDataJSON),
        authenticatorData: bytesToBase64Url(credential.response.authenticatorData),
        signature: bytesToBase64Url(credential.response.signature),
      }),
    });

    if (verifyRes.ok || verifyRes.status === 419) location.reload();
  } catch {
    // Sengaja diam jika pengguna membatalkan atau sensor gagal
  } finally {
    sedangVerifikasi = false;
  }
}

function aktifkanModePassword() {
  modePassword = true;
  input.value = '';
  input.focus();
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

window.addEventListener('blur', () => {
  ketikan = '';
  clearTimeout(timerTahan);
});

mic.addEventListener('pointerdown', (event) => {
  if (event.button && event.button !== 0) return;
  modePassword = false;
  clearTimeout(timerTahan);
  timerTahan = setTimeout(aktifkanModePassword, 600);
});

mic.addEventListener('pointerup', () => {
  clearTimeout(timerTahan);
  if (modePassword) input.focus();
});

mic.addEventListener('pointercancel', () => {
  clearTimeout(timerTahan);
});

mic.addEventListener('contextmenu', (event) => {
  event.preventDefault();
});

mic.addEventListener('click', () => {
  if (modePassword) {
    modePassword = false;
    input.focus();
    return;
  }

  bukaSidikJari();
});

form.addEventListener('submit', (event) => {
  event.preventDefault();

  const password = input.value;
  input.value = '';
  input.blur();
  if (password) buka(password);
});

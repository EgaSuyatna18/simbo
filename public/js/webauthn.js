(() => {
  const card = document.getElementById('webauthn-card');
  const button = document.getElementById('webauthn-toggle');
  const statusEl = document.getElementById('webauthn-status');

  if (!card || !button || !window.PublicKeyCredential || !window.isSecureContext) return;

  const STORAGE_KEY = 'simbo_webauthn_id';
  const csrfToken = document.querySelector('meta[name="csrf-token"]').content;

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

  function renderState(pesan = '') {
    const terdaftar = Boolean(localStorage.getItem(STORAGE_KEY));
    button.textContent = terdaftar ? 'Hapus Sidik Jari' : 'Aktifkan Sidik Jari';
    button.classList.toggle('session-btn--danger', terdaftar);
    button.classList.toggle('session-btn--primary', !terdaftar);
    if (statusEl) {
      statusEl.textContent = pesan || (terdaftar ? 'Sidik jari aktif di perangkat ini' : 'Buka kunci tanpa mengetik password');
    }
  }

  async function daftarSidikJari() {
    button.disabled = true;
    try {
      const optRes = await fetch('/webauthn/register/options', {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
      });
      if (!optRes.ok) throw new Error('Gagal memulai pendaftaran.');

      const options = await optRes.json();
      options.challenge = base64UrlToBytes(options.challenge);
      options.user.id = base64UrlToBytes(options.user.id);
      options.excludeCredentials = (options.excludeCredentials || []).map((cred) => ({
        ...cred,
        id: base64UrlToBytes(cred.id),
      }));

      const credential = await navigator.credentials.create({ publicKey: options });
      if (!credential) return;

      const regRes = await fetch('/webauthn/register', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify({
          clientDataJSON: bytesToBase64Url(credential.response.clientDataJSON),
          attestationObject: bytesToBase64Url(credential.response.attestationObject),
        }),
      });

      if (!regRes.ok) {
        const err = await regRes.json().catch(() => ({}));
        throw new Error(err.message || 'Gagal menyimpan sidik jari.');
      }

      const data = await regRes.json();
      localStorage.setItem(STORAGE_KEY, data.credential_id);
      renderState('Sidik jari berhasil didaftarkan');
    } catch (err) {
      if (err && err.name === 'InvalidStateError') {
        renderState('Perangkat ini sudah terdaftar sebelumnya');
      } else if (err && err.name === 'NotAllowedError') {
        renderState('Pendaftaran dibatalkan');
      } else {
        renderState(err.message || 'Gagal mendaftarkan sidik jari');
      }
    } finally {
      button.disabled = false;
    }
  }

  async function hapusSidikJari() {
    const id = localStorage.getItem(STORAGE_KEY);
    if (!id) return;

    button.disabled = true;
    try {
      const res = await fetch(`/webauthn/${encodeURIComponent(id)}`, {
        method: 'DELETE',
        headers: {
          Accept: 'application/json',
          'X-CSRF-TOKEN': csrfToken,
        },
      });
      if (!res.ok) throw new Error('Gagal menghapus sidik jari.');

      localStorage.removeItem(STORAGE_KEY);
      renderState('Sidik jari dihapus dari perangkat ini');
    } catch (err) {
      renderState(err.message || 'Gagal menghapus sidik jari');
    } finally {
      button.disabled = false;
    }
  }

  PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable()
    .then((available) => {
      if (!available) return;
      button.hidden = false;
      if (statusEl) statusEl.hidden = false;
      renderState();
    })
    .catch(() => {});

  button.addEventListener('click', () => {
    if (localStorage.getItem(STORAGE_KEY)) {
      hapusSidikJari();
    } else {
      daftarSidikJari();
    }
  });
})();

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=Outfit:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="{{ asset('css/calendar.css') }}">
</head>
<body>
<div class="cal-01-scene">

  <!-- Main Calendar -->
  <div class="cal-01-card">
    <div class="cal-01-header">
      <div class="cal-01-month-display">
        <div class="cal-01-month-name" id="cal-01-monthName"></div>
        <div class="cal-01-year" id="cal-01-yearLabel"></div>
      </div>
      <div class="cal-01-nav">
        <button type="button" class="cal-01-nav-btn" id="cal-01-prev" aria-label="Bulan sebelumnya">‹</button>
        <button type="button" class="cal-01-nav-btn" id="cal-01-next" aria-label="Bulan berikutnya">›</button>
      </div>
    </div>

    <div class="cal-01-days-header">
      <div class="cal-01-day-label">Min</div>
      <div class="cal-01-day-label">Sen</div>
      <div class="cal-01-day-label">Sel</div>
      <div class="cal-01-day-label">Rab</div>
      <div class="cal-01-day-label">Kam</div>
      <div class="cal-01-day-label">Jum</div>
      <div class="cal-01-day-label">Sab</div>
    </div>

    <div class="cal-01-grid" id="cal-01-calGrid"></div>
  </div>

  <!-- Side Panel -->
  <div class="cal-01-side">

    <div class="cal-01-mini-card cal-01-today-card">
      <div class="cal-01-today-label">Data MBO</div>

      <div class="cal-01-form">
        <label class="cal-01-field">
          <span>Lokasi</span>
          <input type="text" id="cal-01-lokasi" maxlength="255" autocomplete="off" value="{{ $default['lokasi'] }}">
        </label>
        <label class="cal-01-field">
          <span>Keterangan</span>
          <textarea id="cal-01-keterangan" rows="3" maxlength="5000">{{ $default['keterangan'] }}</textarea>
        </label>
        <label class="cal-01-field">
          <span>Nilai</span>
          <input type="number" id="cal-01-nilai" min="0" max="2147483647" step="1" value="{{ $default['nilai'] }}">
        </label>
      </div>
    </div>

    <div class="cal-01-mini-card">
      <div class="cal-01-date-block">
        <div class="cal-01-today-date" id="cal-01-todayDate"></div>
        <div class="cal-01-today-info" id="cal-01-todayInfo"></div>
      </div>

      <div class="cal-01-info cal-01-info--mbo">
        <div class="cal-01-info-title" id="info-mbo-judul"></div>
        <div class="cal-01-info-line" id="info-mbo-1"></div>
        <div class="cal-01-info-line" id="info-mbo-2"></div>
      </div>

      <div class="cal-01-info cal-01-info--lembur">
        <div class="cal-01-info-title" id="info-lembur-judul"></div>
        <div class="cal-01-info-line" id="info-lembur-1"></div>
        <div class="cal-01-info-line" id="info-lembur-2"></div>
      </div>
    </div>

    <div class="cal-01-mini-card cal-01-export-card">
      <button type="button" class="cal-01-btn cal-01-btn--export" id="export-buka">Eksport</button>
    </div>

    <div class="cal-01-mini-card cal-01-webauthn-card" id="webauthn-card">
      <div class="cal-01-webauthn-info" id="webauthn-status" hidden></div>
      <div class="cal-01-session-actions">
        <button type="button" class="cal-01-btn cal-01-btn--primary" id="webauthn-toggle" hidden>Aktifkan Sidik Jari</button>
        <form action="{{ url('logout') }}" method="post" class="cal-01-session-form">
          @csrf
          <button type="submit" class="cal-01-btn cal-01-btn--logout">Logout</button>
        </form>
      </div>
    </div>

  </div>
</div>

    <dialog class="cal-01-modal" id="lembur-modal" aria-labelledby="lembur-judul">
      <form id="lembur-form">
        <div class="cal-01-modal-label">Lembur</div>
        <h2 class="cal-01-modal-title" id="lembur-judul"></h2>

        <div class="cal-01-form">
          <div class="cal-01-field-row">
            <label class="cal-01-field">
              <span>Jam mulai</span>
              <input type="time" name="jam_mulai" required>
            </label>
            <label class="cal-01-field">
              <span>Jam selesai</span>
              <input type="time" name="jam_selesai" required>
            </label>
          </div>

          <fieldset class="cal-01-field">
            <legend>Jenis hari</legend>
            <div class="cal-01-choice">
              <label><input type="radio" name="hari_libur" value="0"><span>Hari kerja</span></label>
              <label><input type="radio" name="hari_libur" value="1"><span>Hari libur</span></label>
            </div>
          </fieldset>

          <fieldset class="cal-01-field">
            <legend>Status ijin</legend>
            <div class="cal-01-choice">
              <label><input type="radio" name="ijin" value="0"><span>Belum</span></label>
              <label><input type="radio" name="ijin" value="1"><span>Sudah ijin</span></label>
            </div>
          </fieldset>

          <label class="cal-01-field">
            <span>Keterangan</span>
            <textarea name="keterangan" rows="3" maxlength="5000"></textarea>
          </label>
        </div>

        <p class="cal-01-modal-error" id="lembur-error" role="alert"></p>

        <div class="cal-01-modal-actions">
          <button type="button" class="cal-01-btn cal-01-btn--danger" id="lembur-hapus">Hapus</button>
          <button type="button" class="cal-01-btn" id="lembur-batal">Batal</button>
          <button type="submit" class="cal-01-btn cal-01-btn--primary" id="lembur-simpan">Simpan</button>
        </div>
      </form>
    </dialog>

    <dialog class="cal-01-modal" id="export-modal" aria-labelledby="export-judul">
      <form id="export-form" action="{{ url('export') }}" method="get">
        <div class="cal-01-modal-label">Eksport</div>
        <h2 class="cal-01-modal-title" id="export-judul">Unduh Excel</h2>

        <div class="cal-01-form">
          <label class="cal-01-field">
            <span>Nama</span>
            <input type="text" name="nama" maxlength="100" required value="{{ $karyawan['nama'] }}">
          </label>
          <label class="cal-01-field">
            <span>Jabatan</span>
            <input type="text" name="jabatan" maxlength="100" required value="{{ $karyawan['jabatan'] }}">
          </label>
          <div class="cal-01-field-row">
            <label class="cal-01-field">
              <span>Dari tanggal</span>
              <input type="date" name="dari" min="2026-11-01" required>
            </label>
            <label class="cal-01-field">
              <span>Sampai tanggal</span>
              <input type="date" name="sampai" min="2026-11-01" required>
            </label>
          </div>
        </div>

        <div class="cal-01-modal-actions">
          <button type="button" class="cal-01-btn" id="export-batal">Batal</button>
          <button type="submit" class="cal-01-btn cal-01-btn--primary">Unduh</button>
        </div>
      </form>
    </dialog>

    <script>
        window.MBO = @json($mbo);
        window.LEMBUR = @json($lembur);
    </script>
    <script src="{{ asset('js/calendar.js') }}"></script>
    <script src="{{ asset('js/lembur.js') }}"></script>
    <script src="{{ asset('js/export.js') }}"></script>
    <script src="{{ asset('js/webauthn.js') }}"></script>
</body>
</html>

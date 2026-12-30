<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/inventory.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-pagination.css') }}">
    <link rel="stylesheet" href="{{ asset('css/inventory-modal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/gold.css') }}">
</head>
<body>
<div class="inventory">
  <!--   inventory title -->
  <div class="title">
    <div class="name">
      <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24">
        <path fill="currentColor" d="M8 3h8v4h6v14H2V7h6V3zm2 4h4V5h-4v2zM4 9v10h16V9H4z" />
      </svg>
      <h1>Inventory</h1>
    </div>
    <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24">
      <path fill="currentColor" d="M5 5h2v2H5V5zm4 4H7V7h2v2zm2 2H9V9h2v2zm2 0h-2v2H9v2H7v2H5v2h2v-2h2v-2h2v-2h2v2h2v2h2v2h2v-2h-2v-2h-2v-2h-2v-2zm2-2v2h-2V9h2zm2-2v2h-2V7h2zm0 0V5h2v2h-2z" />
    </svg>
  </div>

  <!--   inventory tabs -->
  <div class="tabs">
    <div class="selected" data-tab="1">
      <span class="tab-label">All</span>
    </div>
    <div data-tab="2" style="display: none">
      <span class="tab-label"></span>
    </div>
    <div data-tab="3" style="display: none">
      <span class="tab-label"></span>
    </div>
    <div data-tab="4" style="display: none">
      <span class="tab-label"></span>
    </div>
    <div data-menu>
      <button class="filter">
        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24">
          <path fill="currentColor" d="M4 5h16v2H4V5zm8 4h8v2h-8V9zm-8 4v2h16v-2H4zm8 4h8v2h-8v-2z" />
        </svg>
      </button>
      <ul class="list">
        <li class="list-item">
          <div class="sort-option">
            <label for="sort-weight-asc">Sort by weight (asc)</label>
            <input type="radio" name="sort" id="sort-weight-asc" value="weight-asc">
          </div>
        </li>
        <li class="list-item">
          <div class="sort-option">
            <label for="sort-weight-desc">Sort by weight (desc)</label>
            <input type="radio" name="sort" id="sort-weight-desc" value="weight-desc">
          </div>
        </li>
        <li class="list-item">
          <div class="sort-option">
            <label for="sort-date-asc">Sort by date (asc)</label>
            <input type="radio" name="sort" id="sort-date-asc" value="date-asc">
          </div>
        </li>
        <li class="list-item">
          <div class="sort-option">
            <label for="sort-date-desc">Sort by date (desc)</label>
            <input type="radio" name="sort" id="sort-date-desc" value="date-desc">
          </div>
        </li>
      </ul>
    </div>
  </div>

  <!--   inventory items -->
  <div class="items">
    @foreach ([1] as $section)
    <section id="section{{ $section }}">
      @for ($i = 0; $i < 24; $i++)
      <div>
        <div>
          <svg></svg>
        </div>
      </div>
      @endfor
    </section>
    @endforeach
  </div>

  <!--   inventory pager -->
  <div class="pager">
    <button type="button" id="pager-prev" aria-label="Halaman sebelumnya">&lsaquo;</button>
    <span id="pager-label"></span>
    <button type="button" id="pager-next" aria-label="Halaman berikutnya">&rsaquo;</button>
  </div>

  <!--   inventory footer -->
  <div class="footer">
    <div class="cash cost">
      <div>
        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24">
          <path fill="currentColor" d="M16 4H2v12h4v4h16V8h-4V4h-2zm0 2v2H6v6H4V6h12zm-8 4h12v8H8v-8zm8 2h-4v4h4v-4z" />
        </svg>
      </div>
      <span id="inventory-cost">Rp. 0</span>
    </div>

    <div class="capacity">
      <div>
        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24">
          <path fill="currentColor" d="M11 2h2v2h8v2h-1.6l3.1 7a4.5 4.5 0 0 1-9 0l3.1-7H13v13h5v2H6v-2h5V6H8.6l3.1 7a4.5 4.5 0 0 1-9 0l3.1-7H3V4h8V2zM6.9 8.4L4.5 13.8h4.8L6.900 8.400zm10.2 0l-2.4 5.400h4.800l-2.400-5.400z" />
        </svg>
      </div>
      <p id="inventory-weight">0g</p>
    </div>
  </div>
</div>

<div class="button-group">
  <div class="cash">
    <div>
      <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24">
        <path fill="currentColor" d="M16 4H2v12h4v4h16V8h-4V4h-2zm0 2v2H6v6H4V6h12zm-8 4h12v8H8v-8zm8 2h-4v4h4v-4z" />
      </svg>
    </div>
    <span id="inventory-value">Rp. 0</span>
  </div>
  <button type="button" id="add-item">
    <div>
      <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24">
        <path fill="currentColor" d="M11 4h2v7h7v2h-7v7h-2v-7H4v-2h7V4z" />
      </svg>
      </svg>
    </div>
    Add items
  </button>
</div>

<div class="session-card" id="webauthn-card">
  <div class="session-status" id="webauthn-status" hidden></div>
  <div class="session-actions">
    <button type="button" class="session-btn session-btn--primary" id="webauthn-toggle" hidden>Aktifkan Sidik Jari</button>
    <form action="{{ url('logout') }}" method="post" class="session-form">
      @csrf
      <button type="submit" class="session-btn session-btn--logout">Logout</button>
    </form>
  </div>
</div>

<div class="session-card merek-card">
  <button type="button" class="session-btn session-btn--logout" id="open-merek-modal">Kelola Merek</button>
</div>

<details class="gold-section">
  <summary>
    <h2>Harga Emas</h2>
    <strong id="gold-price">-</strong>
    <span id="gold-change"></span>
  </summary>
  <div class="gold-quick-toggles" id="gold-quick-toggles"></div>
  <div id="gold-chart"></div>
</details>

<details class="gold-section chart-settings-section" id="chart-settings-section">
  <summary>
    <h2>Chart Setting</h2>
  </summary>
  <div class="chart-settings-body" id="chart-settings-body">
    <p class="chart-settings-loading">Memuat pengaturan...</p>
  </div>
</details>

<dialog id="item-modal" class="item-modal">
  <form id="item-form" autocomplete="off">
    <div class="modal-title">
      <h1 id="item-modal-title">Add items</h1>
      <button type="button" id="item-cancel" aria-label="Tutup">&times;</button>
    </div>

    <div class="modal-body">
      <label class="field">
        <span>Price</span>
        <input type="number" name="price" min="0" max="2147483647" step="1" required>
      </label>
      <label class="field">
        <span>Weight</span>
        <input type="number" name="weight" min="1" max="2147483647" step="1" required>
      </label>
      <label class="field">
        <span>Unit</span>
        <select name="unit" required>
          <option value="gram">gram</option>
          <option value="kilogram">kilogram</option>
          <option value="ounce">ounce</option>
        </select>
      </label>
      <label class="field">
        <span>Merek</span>
        <select name="merek" id="item-merek-select" required></select>
      </label>
      <label class="field">
        <span>Tanggal beli</span>
        <input type="datetime-local" name="tanggal_beli" step="1" required>
      </label>
      <label class="field">
        <span>Keterangan</span>
        <textarea name="keterangan" rows="3" required></textarea>
      </label>
    </div>

    <div class="modal-footer" id="item-footer">
      <button type="button" id="item-delete" style="display: none">Delete</button>
      <p id="item-error" role="alert"></p>
      <button type="submit" id="item-save">Add items</button>
    </div>

    <div class="modal-footer" id="item-confirm" style="display: none">
      <p>Hapus item ini?</p>
      <button type="button" id="item-confirm-no">Batal</button>
      <button type="button" id="item-confirm-yes">Ya, hapus</button>
    </div>
  </form>
</dialog>

<dialog id="merek-modal" class="item-modal">
  <form id="merek-form" autocomplete="off">
    <div class="modal-title">
      <h1>Kelola Merek</h1>
      <button type="button" id="merek-close" aria-label="Tutup">&times;</button>
    </div>

    <div class="modal-body">
      <div class="merek-form-row">
        <input type="text" id="merek-input" placeholder="Nama merek" maxlength="255" required>
        <button type="submit" id="merek-submit">Tambah</button>
        <button type="button" id="merek-cancel-edit" style="display: none">Batal</button>
      </div>
      <p id="merek-error" role="alert"></p>
      <ul class="merek-list" id="merek-list"></ul>
    </div>
  </form>
</dialog>

    <script src="https://unpkg.com/lightweight-charts@4.2.1/dist/lightweight-charts.standalone.production.js"></script>
    <script src="{{ asset('js/merek.js') }}"></script>
    <script src="{{ asset('js/chart-settings.js') }}"></script>
    <script src="{{ asset('js/gold.js') }}"></script>
    <script src="{{ asset('js/inventory.js') }}"></script>
    <script src="{{ asset('js/inventory-pagination.js') }}"></script>
    <script src="{{ asset('js/inventory-modal.js') }}"></script>
    <script src="{{ asset('js/inventory-sort.js') }}"></script>
    <script src="{{ asset('js/inventory-footer.js') }}"></script>
    <script src="{{ asset('js/webauthn.js') }}"></script>
</body>
</html>

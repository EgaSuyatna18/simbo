// Tab (All + 3 berat terbanyak) dan pagination inventaris: 4 baris x 6 kolom = 24 kotak per halaman.
(function () {
  const PER_PAGE = 24;
  const UNIT_LABEL = { gram: 'g', kilogram: 'kg', ounce: 'oz' };
  const GRAMS_PER_UNIT = { gram: 1, kilogram: 1000, ounce: 28.349523125 };
  const section = document.querySelector('.items > section');
  const tabList = document.querySelectorAll('.tabs > div[data-tab]');
  const prev = document.getElementById('pager-prev');
  const next = document.getElementById('pager-next');
  const label = document.getElementById('pager-label');
  let page = 0;
  let activeTab = 1;

  const isFilled = (cell) => Boolean(cell.querySelector('path'));
  const itemOf = (cell) => cell.firstElementChild;
  const weightLabel = (cell) => itemOf(cell).dataset.weight + UNIT_LABEL[itemOf(cell).dataset.unit];

  function addCells(count) {
    for (let i = 0; i < count; i++) {
      section.insertAdjacentHTML('beforeend', '<div><div><svg></svg></div></div>');

      const item = section.lastElementChild.firstElementChild;
      item.draggable = true;
      item.classList.add('draggable');
      item.addEventListener('dragstart', dragStart);
      item.addEventListener('dragenter', dragEnter);
      item.addEventListener('dragover', dragOver);
      item.addEventListener('dragleave', dragLeave);
      item.addEventListener('drop', drop);
    }
  }

  function addPage() {
    addCells(PER_PAGE);
  }

  // Kapasitas tidak dibatasi: satu halaman kotak kosong ditambahkan saat semua kotak sudah penuh
  function ensureEmptySlot() {
    if (!Array.from(section.children).some((cell) => !isFilled(cell))) {
      addPage();
    }
  }

  // Tab 2-4: tiga berat (berat+unit) dengan jumlah item terbanyak. Urut dari jumlah terbanyak; jika sama, yang terberat (setelah konversi ke gram) didahulukan
  function refreshTabs() {
    const counts = new Map();
    Array.from(section.children)
      .filter((cell) => itemOf(cell).dataset.id)
      .forEach((cell) => {
        const key = weightLabel(cell);
        const entry = counts.get(key) ?? { key, count: 0, grams: Number(itemOf(cell).dataset.weight) * GRAMS_PER_UNIT[itemOf(cell).dataset.unit] };
        entry.count++;
        counts.set(key, entry);
      });

    const top = Array.from(counts.values())
      .sort((a, b) => b.count - a.count || b.grams - a.grams)
      .slice(0, 3);

    tabList.forEach((tab) => {
      const index = Number(tab.dataset.tab);
      if (index === 1) {
        return;
      }

      const entry = top[index - 2];
      tab.style.display = entry ? '' : 'none';
      tab.dataset.filter = entry ? entry.key : '';
      tab.querySelector('.tab-label').textContent = entry ? entry.key : '';
    });

    // Tab aktif yang sudah tidak punya data kembali ke All
    const active = document.querySelector(`.tabs > div[data-tab="${activeTab}"]`);
    if (activeTab !== 1 && !active.dataset.filter) {
      selectTab(1);
    }
  }

  function selectTab(number) {
    activeTab = number;
    tabList.forEach((tab) => tab.classList.toggle('selected', Number(tab.dataset.tab) === number));
  }

  function render() {
    refreshTabs();

    let list = Array.from(section.children);
    let pages;

    if (activeTab === 1) {
      // Halaman baru baru muncul jika ada item yang melewati halaman sebelumnya
      pages = Math.max(1, Math.ceil((list.findLastIndex(isFilled) + 1) / PER_PAGE));
    } else {
      const filter = document.querySelector(`.tabs > div[data-tab="${activeTab}"]`).dataset.filter;
      const matching = list.filter((cell) => itemOf(cell).dataset.id && weightLabel(cell) === filter);
      pages = Math.max(1, Math.ceil(matching.length / PER_PAGE));

      // Kotak kosong melengkapi halaman agar tinggi inventory tetap
      const padding = pages * PER_PAGE - matching.length;
      while (list.filter((cell) => !isFilled(cell)).length < padding) {
        addPage();
        list = Array.from(section.children);
      }

      list = [...matching, ...list.filter((cell) => !isFilled(cell)).slice(0, padding)];
    }

    page = Math.min(page, pages - 1);

    const shown = new Set(list.slice(page * PER_PAGE, (page + 1) * PER_PAGE));
    Array.from(section.children).forEach((cell) => {
      cell.style.display = shown.has(cell) ? '' : 'none';
    });

    label.textContent = `${page + 1}/${pages}`;
    prev.disabled = page === 0;
    next.disabled = page === pages - 1;
  }

  prev.addEventListener('click', () => {
    page--;
    render();
  });

  next.addEventListener('click', () => {
    page++;
    render();
  });

  // Pindah tab selalu kembali ke halaman pertama
  tabList.forEach((tab) =>
    tab.addEventListener('click', () => {
      selectTab(Number(tab.dataset.tab));
      page = 0;
      render();
    }),
  );

  // Setelah kotak ditukar lewat drag and drop, tampilan halaman dihitung ulang
  document.addEventListener('drop', () => setTimeout(render, 0));

  // Item baru ditambahkan oleh inventory.js saat tombol ditekan
  document.getElementById('add-item').addEventListener('click', render);
  window.addEventListener('load', () => {
    updateInventory();
    render();
  });

  window.inventoryPager = { ensureEmptySlot, addCells, render };

  render();
})();

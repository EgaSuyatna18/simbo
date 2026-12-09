// Sort item inventory (sementara hanya di front end): berat dan tanggal beli, naik atau turun.
(function () {
  const GRAMS_PER_UNIT = { gram: 1, kilogram: 1000, ounce: 28.349523125 };
  const sectionList = document.querySelectorAll('.items > section');
  const radios = document.querySelectorAll('input[name="sort"]');
  let current = null;

  const grams = (item) => Number(item.dataset.weight) * (GRAMS_PER_UNIT[item.dataset.unit] ?? 1);
  const time = (item) => (item.dataset.tanggal_beli ? new Date(item.dataset.tanggal_beli).getTime() : 0);

  const comparators = {
    'weight-asc': (a, b) => grams(a) - grams(b),
    'weight-desc': (a, b) => grams(b) - grams(a),
    'date-asc': (a, b) => time(a) - time(b),
    'date-desc': (a, b) => time(b) - time(a),
  };

  // Item terisi diurutkan lalu ditaruh di depan; kotak kosong tetap di belakang
  function reapply() {
    if (!current) {
      return;
    }

    sectionList.forEach((section) => {
      const cells = Array.from(section.children);
      const filled = cells.filter((cell) => cell.firstElementChild.dataset.id);
      const empty = cells.filter((cell) => !cell.firstElementChild.dataset.id);

      filled.sort((a, b) => comparators[current](a.firstElementChild, b.firstElementChild));
      [...filled, ...empty].forEach((cell) => section.appendChild(cell));
    });

    window.inventoryPager.render();
  }

  radios.forEach((radio) =>
    radio.addEventListener('change', () => {
      current = radio.value;
      radios.forEach((other) => other.closest('.sort-option').classList.toggle('checked', other === radio));
      reapply();

      // menu (dari inventory.js) ditutup setelah memilih
      menuList.classList.remove('show');
      menu.classList.remove('selected');
    }),
  );

  window.inventorySort = { reapply };
})();

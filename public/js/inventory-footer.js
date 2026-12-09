// Footer inventory: total harga pasar (harga emas per polling), total harga beli (berat x price), dan total berat.
const FOOTER_GRAMS_PER_UNIT = { gram: 1, kilogram: 1000, ounce: 28.349523125 };
const footerNumber = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

const goldCells = () => Array.from(document.querySelectorAll('.items .gold-item'));
const gramsOf = (cell) => Number(cell.dataset.weight) * FOOTER_GRAMS_PER_UNIT[cell.dataset.unit];
const formatRupiah = (value) => 'Rp. ' + new Intl.NumberFormat('id-ID').format(Math.round(value));

function totalGrams() {
  return goldCells().reduce((sum, cell) => sum + gramsOf(cell), 0);
}

// Total berat (gram) dikali kolom price tiap item
function totalCost() {
  return goldCells().reduce((sum, cell) => sum + gramsOf(cell) * Number(cell.dataset.price), 0);
}

// Dipanggil inventory.js, inventory-modal.js dan inventory-pagination.js setiap isi inventory berubah,
// serta oleh gold.js pada setiap polling harga
function updateInventory() {
  const grams = totalGrams();
  const pricePerGram = window.goldPricePerGram ?? 0;

  document.getElementById('inventory-value').textContent = formatRupiah(grams * pricePerGram);
  document.getElementById('inventory-cost').textContent = formatRupiah(totalCost());
  document.getElementById('inventory-weight').textContent = grams >= 1000 ? footerNumber.format(grams / 1000) + 'kg' : footerNumber.format(grams) + 'g';
}

document.addEventListener('gold-price', updateInventory);
updateInventory();

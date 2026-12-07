// Modal Eksport: unduh data MBO dan lembur sebagai Excel
const exportModal = document.getElementById('export-modal');
const exportForm = document.getElementById('export-form');
const { dari, sampai } = exportForm.elements;

// Tanggal akhir tidak boleh sebelum tanggal awal
dari.addEventListener('change', () => (sampai.min = dari.value));

document.getElementById('export-buka').addEventListener('click', () => {
  // Rentang bawaan: satu bulan penuh yang sedang ditampilkan di kalender
  dari.value = formatTanggal(viewed);
  sampai.value = formatTanggal(new Date(viewed.getFullYear(), viewed.getMonth() + 1, 0));
  sampai.min = dari.value;
  exportModal.showModal();
});

exportForm.addEventListener('submit', () => exportModal.close());
document.getElementById('export-batal').addEventListener('click', () => exportModal.close());

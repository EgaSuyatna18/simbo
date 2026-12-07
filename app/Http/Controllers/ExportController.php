<?php

namespace App\Http\Controllers;

use App\Models\Mbo;
use App\Models\Overtime;
use App\Support\SimpleXlsx as X;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExportController extends Controller
{
    public function __invoke(Request $request): BinaryFileResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'jabatan' => ['required', 'string', 'max:100'],
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ]);
        $range = [$data['dari'], $data['sampai']];
        $format = fn (string $date) => date('d/m/Y', strtotime($date));

        $xlsx = new X([6, 14, 20, 45, 14, 14, 10, 14]);

        $xlsx->row([['LAPORAN MBO DAN LEMBUR', X::JUDUL]]);
        $xlsx->row();
        $xlsx->row([['Nama', X::TEBAL], ['', X::POLOS], [$data['nama'], X::POLOS]]);
        $xlsx->row([['Jabatan', X::TEBAL], ['', X::POLOS], [$data['jabatan'], X::POLOS]]);
        $xlsx->row([['Periode', X::TEBAL], ['', X::POLOS], [$format($range[0]).' - '.$format($range[1]), X::POLOS]]);

        $this->tabelMbo($xlsx, $range);
        $this->tabelLembur($xlsx, $range);

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $xlsx->save($path);

        $nama = Str::slug($data['nama']) ?: 'karyawan';

        return response()
            ->download($path, "laporan-{$nama}-{$range[0]}_{$range[1]}.xlsx")
            ->deleteFileAfterSend();
    }

    private function judulTabel(X $xlsx, string $judul, array $kolom): void
    {
        $xlsx->row();
        $xlsx->row([[$judul, X::TEBAL]]);
        $xlsx->row(array_map(fn (string $nama) => [$nama, X::KEPALA], $kolom));
    }

    private function tabelMbo(X $xlsx, array $range): void
    {
        $this->judulTabel($xlsx, 'DATA MBO', ['No', 'Tanggal', 'Lokasi', 'Keterangan', 'Nilai']);

        $rows = Mbo::whereBetween('tanggal', $range)->orderBy('tanggal')->get();
        $first = $last = 0;

        foreach ($rows as $i => $mbo) {
            $last = $xlsx->row([
                [$i + 1, X::TEKS],
                [X::tanggal($mbo->tanggal), X::TANGGAL],
                [$mbo->lokasi, X::TEKS],
                [$mbo->keterangan, X::TEKS],
                [$mbo->nilai, X::ANGKA],
            ]);
            $first = $first ?: $last;
        }

        if ($rows->isEmpty()) {
            $xlsx->row([['Tidak ada data', X::POLOS]]);

            return;
        }

        $xlsx->row([
            ['', X::TOTAL_TEKS], ['', X::TOTAL_TEKS], ['', X::TOTAL_TEKS], ['Total', X::TOTAL_TEKS],
            [['f' => "SUM(E{$first}:E{$last})"], X::TOTAL_ANGKA],
        ]);
    }

    private function tabelLembur(X $xlsx, array $range): void
    {
        $this->judulTabel($xlsx, 'DATA LEMBUR', ['No', 'Tanggal', 'Jenis Hari', 'Keterangan', 'Jam Mulai', 'Jam Selesai', 'Durasi', 'Ijin']);

        $rows = Overtime::whereBetween('tanggal', $range)->orderBy('tanggal')->get();
        $first = $last = 0;

        foreach ($rows as $i => $ot) {
            $mulai = X::jam($ot->jam_mulai);
            $selesai = X::jam($ot->jam_selesai);

            $last = $xlsx->row([
                [$i + 1, X::TEKS],
                [X::tanggal($ot->tanggal), X::TANGGAL],
                [$ot->hari_libur ? 'Hari libur' : 'Hari kerja', X::TEKS],
                [$ot->keterangan, X::TEKS],
                [$mulai, X::JAM],
                [$selesai, X::JAM],
                // Ditambah 1 hari jika lembur melewati tengah malam
                [fmod($selesai - $mulai + 1, 1), X::DURASI],
                [$ot->ijin ? 'Sudah' : 'Belum', X::TEKS],
            ]);
            $first = $first ?: $last;
        }

        if ($rows->isEmpty()) {
            $xlsx->row([['Tidak ada data', X::POLOS]]);

            return;
        }

        $xlsx->row([
            ['', X::TOTAL_TEKS], ['', X::TOTAL_TEKS], ['', X::TOTAL_TEKS], ['', X::TOTAL_TEKS], ['', X::TOTAL_TEKS],
            ['Total', X::TOTAL_TEKS],
            [['f' => "SUM(G{$first}:G{$last})"], X::TOTAL_DURASI],
            ['', X::TOTAL_TEKS],
        ]);
    }
}

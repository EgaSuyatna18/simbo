<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;
use ZipArchive;

/**
 * Penulis file .xlsx sederhana (satu sheet) memakai ZipArchive bawaan PHP.
 * Setiap sel berupa [nilai, gaya].
 */
class SimpleXlsx
{
    // Indeks gaya, sesuai urutan <cellXfs> di styles()
    public const POLOS = 0;
    public const TEBAL = 1;
    public const KEPALA = 2;
    public const TEKS = 3;
    public const TANGGAL = 4;
    public const JAM = 5;
    public const ANGKA = 6;
    public const TOTAL_ANGKA = 7;
    public const TOTAL_TEKS = 8;
    public const DURASI = 9;
    public const TOTAL_DURASI = 10;
    public const JUDUL = 11;

    private array $rows = [];

    public function __construct(private array $widths) {}

    public function row(array $cells = []): int
    {
        $this->rows[] = $cells;

        return count($this->rows);
    }

    // Tanggal 'Y-m-d' menjadi nomor seri Excel
    public static function tanggal(string $date): int
    {
        $utc = new DateTimeZone('UTC');

        return (new DateTimeImmutable('1899-12-30', $utc))->diff(new DateTimeImmutable($date, $utc))->days;
    }

    // Jam 'H:i[:s]' menjadi pecahan hari
    public static function jam(string $time): float
    {
        [$h, $m] = explode(':', $time);

        return ($h * 60 + $m) / 1440;
    }

    // Rumus ditandai dengan array ['f' => '...']; string biasa tidak pernah dianggap rumus
    private function cell(string $ref, mixed $value, int $style): string
    {
        $attr = "r=\"{$ref}\" s=\"{$style}\"";

        if ($value === null || $value === '') {
            return "<c {$attr}/>";
        }
        if (is_array($value)) {
            return "<c {$attr}><f>{$value['f']}</f></c>";
        }
        if (is_int($value) || is_float($value)) {
            return "<c {$attr}><v>{$value}</v></c>";
        }

        // Buang karakter kontrol yang tidak boleh ada di XML
        $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value);
        $text = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');

        return "<c {$attr} t=\"inlineStr\"><is><t xml:space=\"preserve\">{$text}</t></is></c>";
    }

    private function sheet(): string
    {
        $cols = '';
        foreach ($this->widths as $i => $width) {
            $n = $i + 1;
            $cols .= "<col min=\"{$n}\" max=\"{$n}\" width=\"{$width}\" customWidth=\"1\"/>";
        }

        $data = '';
        foreach ($this->rows as $r => $cells) {
            $n = $r + 1;
            $data .= "<row r=\"{$n}\">";
            foreach ($cells as $c => [$value, $style]) {
                $data .= $this->cell(chr(65 + $c).$n, $value, $style);
            }
            $data .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            ."<cols>{$cols}</cols><sheetData>{$data}</sheetData>"
            .'<pageMargins left="0.4" right="0.4" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
            .'<pageSetup paperSize="9" orientation="landscape" fitToHeight="0"/>'
            .'</worksheet>';
    }

    private function styles(): string
    {
        // [numFmtId, fontId, fillId, borderId]
        $xfs = [
            [0, 0, 0, 0], [0, 1, 0, 0], [0, 1, 2, 1], [0, 0, 0, 1],
            [164, 0, 0, 1], [165, 0, 0, 1], [3, 0, 0, 1], [3, 1, 0, 1],
            [0, 1, 0, 1], [166, 0, 0, 1], [166, 1, 0, 1], [0, 2, 0, 0],
        ];
        $cellXfs = '';
        foreach ($xfs as [$num, $font, $fill, $border]) {
            $cellXfs .= "<xf numFmtId=\"{$num}\" fontId=\"{$font}\" fillId=\"{$fill}\" borderId=\"{$border}\" xfId=\"0\""
                .' applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1">'
                .'<alignment vertical="top" wrapText="'.($border ? 1 : 0).'"/></xf>';
        }
        $side = fn (string $name) => "<{$name} style=\"thin\"><color rgb=\"FF999999\"/></{$name}>";

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="3"><numFmt numFmtId="164" formatCode="dd/mm/yyyy"/>'
            .'<numFmt numFmtId="165" formatCode="hh:mm"/><numFmt numFmtId="166" formatCode="[h]:mm"/></numFmts>'
            .'<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFDDD6FE"/></patternFill></fill></fills>'
            .'<borders count="2"><border/><border>'.$side('left').$side('right').$side('top').$side('bottom').'</border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="'.count($xfs)."\">{$cellXfs}</cellXfs>"
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    public function save(string $path): void
    {
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pkg = 'http://schemas.openxmlformats.org/package/2006';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';

        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak bisa membuat file Excel.');
        }

        $zip->addFromString('[Content_Types].xml', "{$head}<Types xmlns=\"{$pkg}/content-types\">"
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            ."<Override PartName=\"/xl/workbook.xml\" ContentType=\"{$type}.sheet.main+xml\"/>"
            ."<Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"{$type}.worksheet+xml\"/>"
            ."<Override PartName=\"/xl/styles.xml\" ContentType=\"{$type}.styles+xml\"/>"
            .'</Types>');
        $zip->addFromString('_rels/.rels', "{$head}<Relationships xmlns=\"{$pkg}/relationships\">"
            ."<Relationship Id=\"rId1\" Type=\"{$rel}/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>");
        $zip->addFromString('xl/workbook.xml', "{$head}<workbook xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" xmlns:r=\"{$rel}\">"
            .'<sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', "{$head}<Relationships xmlns=\"{$pkg}/relationships\">"
            ."<Relationship Id=\"rId1\" Type=\"{$rel}/worksheet\" Target=\"worksheets/sheet1.xml\"/>"
            ."<Relationship Id=\"rId2\" Type=\"{$rel}/styles\" Target=\"styles.xml\"/></Relationships>");
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheet());
        $zip->close();
    }
}

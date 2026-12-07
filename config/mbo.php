<?php

return [

    // Isian bawaan pada form "Hari Ini", diatur lewat *_MBO di .env
    'lokasi' => env('LOKASI_MBO', ''),
    'keterangan' => env('KETERANGAN_MBO', ''),
    'nilai' => (int) env('NILAI_MBO', 0),

];

<?php

/*
 * Dipanggil oleh GenerasiNomorSuratB30Test dua kali secara bersamaan.
 * Setiap proses memakai koneksi SQLite ke file yang sama, lalu menarik
 * nomor surat untuk surat yang diberikan. Barrier sederhana memastikan
 * kedua proses benar-benar berjalan bersamaan.
 */

$base = dirname(__DIR__, 3);

require $base . '/vendor/autoload.php';

$app = require $base . '/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

config([
    'database.connections.sqlite.busy_timeout' => 5000,
    'database.connections.sqlite.transaction_mode' => 'DEFERRED',
]);
\Illuminate\Support\Facades\DB::purge('sqlite');

$suratId = (int) ($argv[1] ?? 0);
$readyDir = (string) ($argv[2] ?? '');
$index = (string) ($argv[3] ?? '0');

if ($readyDir !== '') {
    file_put_contents($readyDir . '/ready-' . $index, '1');
    $deadline = microtime(true) + 10;

    while (count(glob($readyDir . '/ready-*') ?: []) < 2 && microtime(true) < $deadline) {
        usleep(10000);
    }
}

$surat = \App\Models\SuratPengajuan::findOrFail($suratId);
$nomor = generateNomorSurat($surat, \Carbon\Carbon::parse('2026-12-11 10:00:00'));

echo $nomor ?? 'NULL';

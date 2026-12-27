<?php

namespace App\Modules\NusaNet\ReportingOperations\Console;

use App\Modules\NusaNet\ReportingOperations\Infrastructure\Seeders\LifecycleExampleSeeder;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use LogicException;
use Throwable;

class SeedLifecycleCommand extends Command
{
    protected $signature = 'nusanet:seed-lifecycle {--operator= : Wajib LATIHAN-NUSANET} {--confirm-training : Tegaskan bahwa target khusus pelatihan}';

    protected $description = 'Mengisi satu alur pelanggan fiktif untuk pelatihan tanpa mengubah akun, hak akses atau perangkat';

    public function handle(LifecycleExampleSeeder $seeder): int
    {
        try {
            $result = $seeder->run((string) $this->option('operator'), (bool) $this->option('confirm-training'));
        } catch (LogicException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        } catch (AuthorizationException) {
            $this->error('Owner atau modul belum berhak menjalankan seluruh alur. Periksa akses melalui aplikasi; tidak ada hak yang diubah.');

            return self::FAILURE;
        } catch (ValidationException $exception) {
            $this->error('Pengisian dibatalkan: '.collect($exception->errors())->flatten()->first());

            return self::FAILURE;
        } catch (Throwable) {
            $this->error('Pengisian dibatalkan karena prasyarat basis data atau proses belum terpenuhi. Periksa instalasi pelatihan; rincian koneksi tidak ditampilkan.');

            return self::FAILURE;
        }
        $this->info($result['reused'] ? 'Contoh sudah lengkap; tidak ada data baru yang ditambahkan.' : 'Satu alur pelatihan selesai dan tersimpan.');
        $this->table(['Bagian', 'Hasil'], [
            ['Operator latihan', 'LATIHAN-NUSANET'], ['Pelanggan', 'LATIHAN-001 — Siti Pelanggan Latihan — Diarsipkan'],
            ['Langganan', 'LATIHAN-20 — Diakhiri'], ['Periode', CarbonImmutable::createFromFormat('!Y-m', $result['period'])->locale('id')->translatedFormat('F Y')],
            ['Tagihan', $result['invoice_number'].' — Lunas — Rp150.000'], ['Pembayaran', 'Rp100.000 + Rp50.000 = Rp150.000'],
            ['Sisa', 'Rp0'], ['Kuitansi', implode(', ', $result['receipts'])],
        ]);
        $this->line('Buka Pelanggan > filter Diarsipkan, lalu cari LATIHAN-001. Panduan: docs/training/LIFECYCLE_EXAMPLE.md');
        $this->line('Penangguhan/pengaktifan hanya administratif. Tidak ada perintah ke router atau perubahan role/permission.');

        return self::SUCCESS;
    }
}

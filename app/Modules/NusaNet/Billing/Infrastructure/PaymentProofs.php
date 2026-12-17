<?php

namespace App\Modules\NusaNet\Billing\Infrastructure;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PaymentProofs
{
    public function store(string $operator, string $payment, UploadedFile $file): array
    {
        $mime = $file->getMimeType();
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'][$mime];
        $path = 'billing-proofs/'.$operator.'/'.$payment.'/'.Str::uuid().'.'.$extension;
        DB::afterRollBack(function () use ($path) {
            Storage::disk('local')->delete($path);
        });
        if (! $file->storeAs(dirname($path), basename($path), 'local')) {
            throw new \RuntimeException('Bukti pembayaran belum dapat disimpan.');
        }

        return ['proof_path' => $path, 'proof_sha256' => hash_file('sha256', $file->getRealPath()), 'proof_mime' => $mime];
    }

    public function download(string $operator, string $payment, string $path, string $mime)
    {
        abort_unless(preg_match('~^billing-proofs/'.preg_quote($operator, '~').'/'.preg_quote($payment, '~').'/[a-f0-9-]{36}\.(jpg|png|webp|pdf)$~D', $path) === 1, 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path, 'bukti-pembayaran.'.pathinfo($path, PATHINFO_EXTENSION), ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}

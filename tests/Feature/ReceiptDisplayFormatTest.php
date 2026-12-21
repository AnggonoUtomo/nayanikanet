<?php

namespace Tests\Feature;

use Tests\TestCase;

class ReceiptDisplayFormatTest extends TestCase
{
    public function test_downloaded_receipt_formats_dates_and_rupiah_without_changing_values(): void
    {
        $payment = [
            'receipt_number' => 'KWT-UJI', 'paid_at' => '2026-12-21', 'customer_name' => '<script>Nama</script>',
            'invoice_number' => 'INV-UJI', 'method' => 'cash', 'amount' => 150000,
            'receipt_snapshot' => ['operator_name' => 'Operator Contoh', 'operator_address' => 'Alamat contoh', 'operator_phone' => '000',
                'customer_number' => 'PLG-UJI', 'period' => '2026-12', 'outstanding_after' => 50000, 'received_by' => 'Kasir', 'footer' => 'Contoh'],
        ];
        $before = $payment;
        $html = view('billing.receipt', ['payment' => $payment])->render();
        foreach (['21 Desember 2026', 'Desember 2026', 'Rp150.000', 'Rp50.000', '&lt;script&gt;Nama&lt;/script&gt;'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('2026-12-21', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertSame($before, $payment);
    }
}

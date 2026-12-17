<?php

namespace App\Console\Commands;

use App\Models\Payment;
use Illuminate\Console\Command;

class ReconcileSamplePayments extends Command
{
    protected $signature = 'kanovi:rekonsiliasi';

    protected $description = 'Bandingkan seluruh riwayat kasir di basis data uji dengan 20 transaksi acuan KANOVI';

    public function handle(): int
    {
        if (! app()->environment('testing') && (! app()->environment('local') || env('KANOVI_DATA_MODE') !== 'testing')) {
            $this->error('Gunakan basis data uji terpisah dengan KANOVI_DATA_MODE=testing.');

            return self::FAILURE;
        }

        $file = fopen(base_path('docs/data-uji/transaksi-acuan.csv'), 'r');
        $header = fgetcsv($file, escape: '');
        $expected = [];
        while ($fields = fgetcsv($file, escape: '')) {
            $row = array_combine($header, $fields);
            $code = $row['id_transaksi'];
            if (isset($expected[$code])) {
                $this->error('ID acuan ganda.');

                return self::FAILURE;
            }
            $expected[$code] = [
                'pesanan' => $row['id_pesanan'],
                'metode' => match ($row['metode']) {
                    'Tunai' => 'cash',
                    'QRIS Manual' => 'qris_manual',
                },
                'status' => match ($row['status_akhir']) {
                    'Terkonfirmasi' => 'paid',
                    'Menunggu' => 'pending',
                    'Dibatalkan' => 'cancelled',
                },
                'nominal' => (int) $row['total_rp'],
            ];
        }
        fclose($file);
        if (count($expected) !== 20 || count(array_unique(array_column($expected, 'pesanan'))) !== 20) {
            $this->error('Acuan harus memuat 20 transaksi dan 20 pesanan unik.');

            return self::FAILURE;
        }

        $history = Payment::query()->join('orders', 'orders.id', '=', 'payments.order_id')
            ->select('transaction_code', 'client_order_id', 'payment_method', 'payment_status', 'amount', 'total_amount')
            ->orderBy('payments.id')->get();
        $actual = [];
        $issues = [];
        foreach ($history as $p) {
            $code = $p->transaction_code;
            if (isset($actual[$code])) {
                $issues[] = [$code, 'ID ganda', 1, '>1'];

                continue;
            }
            $actual[$code] = [
                'pesanan' => $p->client_order_id,
                'metode' => $p->payment_method,
                'status' => $p->payment_status,
                'nominal' => (int) $p->amount,
            ];
            if ((int) $p->total_amount !== (int) $p->amount) {
                $issues[] = [$code, 'total pesanan', $p->total_amount, $p->amount];
            }
        }
        foreach ($expected as $code => $ref) {
            if (! isset($actual[$code])) {
                $issues[] = [$code, 'transaksi hilang', $ref['pesanan'], '—'];

                continue;
            }
            foreach ($ref as $field => $value) {
                if ($value !== $actual[$code][$field]) {
                    $issues[] = [$code, $field, $value, $actual[$code][$field]];
                }
            }
        }
        foreach (array_diff_key($actual, $expected) as $code => $extra) {
            $issues[] = [$code, 'di luar acuan', '—', $extra['pesanan']];
        }

        $rows = [];
        foreach (['cash' => 'Tunai', 'qris_manual' => 'QRIS manual'] as $method => $label) {
            foreach (['paid', 'pending', 'cancelled'] as $status) {
                $select = fn (array $a) => collect($a)->where('metode', $method)->where('status', $status);
                $ref = $select($expected);
                $seen = $select($actual);
                $rows[] = [$label, $status, $ref->count(), $seen->count(), $ref->sum('nominal'),
                    $seen->sum('nominal'), $seen->sum('nominal') - $ref->sum('nominal')];
            }
        }
        $this->table(['Metode', 'Status', 'n acuan', 'n aktual', 'Acuan Rp', 'Aktual Rp', 'Selisih Rp'], $rows);
        $paid = collect($actual)->where('status', 'paid');
        $this->line("Penerimaan bersih: {$paid->count()} transaksi, Rp ".$paid->sum('nominal'));
        if ($issues) {
            $this->table(['ID', 'Periksa', 'Acuan', 'Aktual'], $issues);
            $this->error('Selidiki data sumber dan ulangi rekonsiliasi. Data tidak diubah.');

            return self::FAILURE;
        }
        $this->info('20 transaksi cocok hingga tingkat pesanan, metode, status dan nominal.');

        return self::SUCCESS;
    }
}

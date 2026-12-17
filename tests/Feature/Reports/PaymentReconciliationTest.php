<?php

namespace Tests\Feature\Reports;

use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCashierHistory;
use Tests\TestCase;

class PaymentReconciliationTest extends TestCase
{
    use BuildsCashierHistory, RefreshDatabase;

    public function test_reference_reconciles_without_modifying_cashier_history(): void
    {
        $this->prepareHistory();
        $before = Payment::orderBy('id')->get()->toArray();
        $this->artisan('kanovi:rekonsiliasi')->expectsOutputToContain('17 transaksi, Rp 869000')
            ->expectsOutputToContain('20 transaksi cocok')->assertSuccessful();
        $this->assertSame($before, Payment::orderBy('id')->get()->toArray());
    }

    public function test_bad_amount_and_status_are_reported_even_if_net_difference_is_zero(): void
    {
        $this->prepareHistory();
        Payment::where('transaction_code', 'TRX-T01')->increment('amount', 500);
        Payment::where('transaction_code', 'TRX-T02')->decrement('amount', 500);
        Payment::where('transaction_code', 'TRX-Q09')->update(['payment_status' => 'cancelled']);
        $this->artisan('kanovi:rekonsiliasi')->expectsOutputToContain('TRX-T01')
            ->expectsOutputToContain('TRX-T02')->expectsOutputToContain('TRX-Q09')->assertFailed();
    }

    public function test_wrong_method_missing_and_extra_ids_are_reported(): void
    {
        $this->prepareHistory();
        Payment::where('transaction_code', 'TRX-T03')->update(['payment_method' => 'qris_manual']);
        Payment::where('transaction_code', 'TRX-Q08')->update(['transaction_code' => 'TRX-EXTRA']);
        $this->artisan('kanovi:rekonsiliasi')->expectsOutputToContain('TRX-T03')
            ->expectsOutputToContain('transaksi hilang')->expectsOutputToContain('TRX-EXTRA')->assertFailed();
    }

    public function test_database_rejects_second_payment_for_same_order(): void
    {
        $this->prepareHistory();
        $second = Payment::where('transaction_code', 'TRX-Q02')->firstOrFail()->replicate();
        $second->transaction_code = 'TRX-Q02-ULANG';
        $this->expectException(QueryException::class);
        $second->save();
    }
}

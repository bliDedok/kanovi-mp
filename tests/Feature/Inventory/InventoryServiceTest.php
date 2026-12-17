<?php

namespace Tests\Feature\Inventory;

use App\Models\Ingredient;
use App\Models\Payment;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\BuildsCashierHistory;
use Tests\TestCase;

class InventoryServiceTest extends TestCase
{
    use BuildsCashierHistory, RefreshDatabase;

    public function test_replay_and_correction_use_original_quantity_once(): void
    {
        $this->prepareHistory();
        $actor = User::where('role', 'kasir')->firstOrFail();
        $inventory = app(InventoryService::class);
        $inventory->deductForTransaction(Payment::where('transaction_code', 'TRX-Q09')->firstOrFail(), $actor);
        $this->assertDatabaseCount('stock_mutations', 0);
        $p = Payment::where('transaction_code', 'TRX-T02')->firstOrFail();
        $beans = Ingredient::where('code', 'BHN-01')->firstOrFail();
        for ($i = 0; $i < 2; $i++) {
            $inventory->deductForTransaction($p, $actor);
        }
        $this->assertSame('964.00', $beans->fresh()->current_stock);
        $beans->recipes()->update(['quantity_required' => 15]);
        $p->update(['payment_status' => 'cancelled']);
        for ($i = 0; $i < 2; $i++) {
            $inventory->recordCancellationCorrection($p, $actor);
        }
        $this->assertSame('1000.00', $beans->fresh()->current_stock);
        $this->assertDatabaseCount('stock_mutations', 8);
    }
}

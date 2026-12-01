<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ResetTransactions extends Command
{
    protected $signature = 'ais:reset-transactions {--force : Run without the confirmation prompt}';

    protected $description = 'Clear local AIS order and payment transactions and restore stock consumed by active orders';

    public function handle(): int
    {
        if (! $this->isSafeDevelopmentDatabase()) {
            $this->error('This command is restricted to the local AIS SQLite development database. No data was changed.');

            return self::FAILURE;
        }

        $database = DB::connection()->getDatabaseName();
        $this->info('Target database: '.$database);
        $this->line('This clears orders, order items, tracking, payments, receipts, refunds, order-linked notifications, and associated payment proofs. It restores stock consumed by non-cancelled orders. Accounts, products, settings, saved payment methods, carts, favourites, and non-transaction notifications are retained.');
        $this->warn('Create a database backup before continuing. For this SQLite project, copy database/database.sqlite to a dated backup file outside active storage.');

        if (! $this->option('force') && ! $this->confirm('Reset transaction data in this local database?')) {
            $this->info('Reset cancelled.');

            return self::SUCCESS;
        }

        $proofs = [];
        $deleted = [];
        $stock = [];

        DB::transaction(function () use (&$proofs, &$deleted, &$stock): void {
            $orderIds = DB::table('orders')->pluck('id');
            $nonCancelledIds = DB::table('orders')->where('status', '!=', 'cancelled')->pluck('id');

            if (Schema::hasTable('order_items') && $nonCancelledIds->isNotEmpty()) {
                $quantities = DB::table('order_items')->whereIn('order_id', $nonCancelledIds)
                    ->select('product_id')->selectRaw('SUM(quantity) AS quantity')->groupBy('product_id')->get();
                foreach ($quantities as $row) {
                    $product = DB::table('products')->where('id', $row->product_id)->lockForUpdate()->first();
                    if (! $product) {
                        throw new RuntimeException("Cannot restore stock for missing product #{$row->product_id}; reset aborted.");
                    }

                    $stock[$product->sku] = ['before' => (int) $product->stock, 'restored' => (int) $row->quantity];
                    DB::table('products')->where('id', $product->id)->increment('stock', (int) $row->quantity);
                }
            }

            if (Schema::hasTable('payments')) {
                foreach (DB::table('payments')->whereNotNull('receipt_path')->get(['receipt_path', 'proof_disk']) as $payment) {
                    $path = (string) $payment->receipt_path;
                    $disk = (string) ($payment->proof_disk ?: 'public');
                    if (in_array($disk, ['local', 'public'], true)
                        && preg_match('#^(payment-proofs|receipts)/[^/\\\\]+(?:/[^/\\\\]+)*$#', $path)
                        && ! str_contains($path, '..')) {
                        $proofs[$disk.'|'.$path] = [$disk, $path];
                    }
                }
            }

            $tables = [
                'activity_notifications' => fn () => $orderIds->isEmpty() ? 0 : DB::table('activity_notifications')->whereIn('order_id', $orderIds)->delete(),
                'refund_events' => fn () => DB::table('refund_events')->delete(),
                'refund_requests' => fn () => DB::table('refund_requests')->delete(),
                'receipts' => fn () => DB::table('receipts')->delete(),
                'payments' => fn () => DB::table('payments')->delete(),
                'order_tracking_updates' => fn () => DB::table('order_tracking_updates')->delete(),
                'order_items' => fn () => DB::table('order_items')->delete(),
                'orders' => fn () => DB::table('orders')->delete(),
            ];

            foreach ($tables as $table => $delete) {
                if (Schema::hasTable($table)) {
                    $deleted[$table] = (int) $delete();
                }
            }
        }, 3);

        foreach ($proofs as [$disk, $path]) {
            try {
                if (Storage::disk($disk)->exists($path) && ! Storage::disk($disk)->delete($path)) {
                    $this->warn("Could not remove payment proof {$path} from {$disk} storage.");
                }
            } catch (\Throwable $exception) {
                $this->warn("Could not remove payment proof {$path} from {$disk} storage: {$exception->getMessage()}");
            }
        }

        $this->newLine();
        $this->info('Transaction reset completed. Deleted records:');
        foreach ($deleted as $table => $count) {
            $this->line("  {$table}: {$count}");
        }
        if ($stock === []) {
            $this->line('  stock: no stock was consumed by non-cancelled orders');
        } else {
            $this->line('Stock restoration:');
            foreach ($stock as $sku => $details) {
                $this->line("  {$sku}: {$details['before']} + {$details['restored']} = ".($details['before'] + $details['restored']));
            }
        }
        $this->line('Payment proof files queued for cleanup: '.count($proofs));

        return self::SUCCESS;
    }

    private function isSafeDevelopmentDatabase(): bool
    {
        if (! app()->environment(['local', 'testing']) || DB::connection()->getDriverName() !== 'sqlite') {
            return false;
        }

        $database = DB::connection()->getDatabaseName();
        if (app()->environment('testing')) {
            return $database === ':memory:' || $database === '' || $database === database_path('database.sqlite');
        }

        $expected = realpath(database_path('database.sqlite'));
        $target = realpath($database);
        $configured = realpath((string) config('database.connections.sqlite.database'));

        return $expected !== false && $target !== false && $configured !== false
            && $target === $expected && $configured === $expected;
    }
}

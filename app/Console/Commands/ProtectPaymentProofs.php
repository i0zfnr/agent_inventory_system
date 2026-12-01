<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProtectPaymentProofs extends Command
{
    protected $signature = 'payments:protect-proofs';

    protected $description = 'Move legacy payment proofs to private storage while preserving their contents';

    public function handle(): int
    {
        $failed = false;
        DB::table('payments')->whereNotNull('receipt_path')->orderBy('id')->chunkById(100, function ($payments) use (&$failed): void {
            foreach ($payments as $payment) {
                $path = $payment->receipt_path;
                if (! str_starts_with($path, 'receipts/') || str_contains($path, '..')) {
                    continue;
                }
                $public = Storage::disk('public');
                $private = Storage::disk('local');
                if (! $public->exists($path)) {
                    if ($payment->proof_disk === 'public') {
                        $this->warn("Proof missing for payment #{$payment->id}; record retained.");
                        $failed = true;
                    }

                    continue;
                }
                $contents = $public->get($path);
                if (! $private->put($path, $contents) || ! hash_equals(hash('sha256', $contents), hash('sha256', $private->get($path)))) {
                    $this->error("Could not verify private copy for payment #{$payment->id}.");
                    $failed = true;

                    continue;
                }
                DB::table('payments')->where('id', $payment->id)->update(['proof_disk' => 'local']);
                if (! $public->delete($path)) {
                    $this->error("Could not remove public copy for payment #{$payment->id}. Run this command again.");
                    $failed = true;
                }
            }
        });
        $this->info('Payment proof privacy check finished.');

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}

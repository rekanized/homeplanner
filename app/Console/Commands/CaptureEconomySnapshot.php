<?php

namespace App\Console\Commands;

use App\Models\EconomySnapshot;
use App\Models\SavingsSnapshot;
use App\Models\Setting;
use App\Services\EconomySnapshotService;
use Illuminate\Console\Command;

class CaptureEconomySnapshot extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'economy:capture-snapshot {--force : Force the snapshot even if not the current day}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically capture the current economy state as a monthly snapshot.';

    /**
     * Execute the console command.
     */
    public function handle(EconomySnapshotService $service)
    {
        if (! $this->option('force') && ! filter_var(Setting::get('module_economy_enabled', true), FILTER_VALIDATE_BOOLEAN)) {
            return;
        }

        $snapshotDay = (int) Setting::get('economy_snapshot_day', 25);
        $effectiveSnapshotDay = min($snapshotDay, now()->daysInMonth);
        $today = now()->day;
        $month = now()->month;
        $year = now()->year;

        if ($this->option('force') || $today === $effectiveSnapshotDay) {
            // Check if we already have a snapshot for this month
            $exists = EconomySnapshot::where('month', $month)
                ->where('year', $year)
                ->exists();

            if ($exists && ! $this->option('force')) {
                $this->info("Snapshot already exists for {$month}/{$year}.");
            } else {
                $service->capture();
                $this->info("Economy snapshot captured successfully for {$month}/{$year}.");
            }

            // Savings Snapshot
            $savingsExists = SavingsSnapshot::where('month', $month)
                ->where('year', $year)
                ->exists();

            if (! $savingsExists || $this->option('force')) {
                $service->captureSavingsSnapshot();
                $this->info("Savings snapshot captured successfully for {$month}/{$year}.");
            }
        } else {
            $this->info("Today is not the snapshot day ({$effectiveSnapshotDay}). Skipping...");
        }
    }
}

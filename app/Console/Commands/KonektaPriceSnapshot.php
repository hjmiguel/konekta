<?php

namespace App\Console\Commands;

use App\Support\KonektaPriceHistory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KonektaPriceSnapshot extends Command
{
    protected $signature = 'konekta:price-snapshot';
    protected $description = 'Save the published Konekta listing prices for the daily price history.';

    public function handle(): int
    {
        $today = now()->toDateString();
        $saved = 0;
        foreach (KonektaPriceHistory::TABLES as $model => $table) {
            if (!Schema::hasTable($table)) continue;
            $query = DB::table($table)->select('id')->orderBy('id');
            if (Schema::hasColumn($table, 'status')) $query->where('status', 'publish');
            if (Schema::hasColumn($table, 'deleted_at')) $query->whereNull('deleted_at');
            $query->chunkById(250, function ($rows) use ($model, $today, &$saved) {
                foreach ($rows as $row) {
                    $price = KonektaPriceHistory::currentPrice($model, (int) $row->id);
                    if ($price <= 0) continue;
                    DB::table('kn_price_history')->updateOrInsert(
                        ['object_model' => $model, 'object_id' => $row->id, 'date' => $today],
                        ['price' => $price, 'created_at' => now()]
                    );
                    $saved++;
                }
            });
        }
        $this->info("Saved {$saved} Konekta price snapshots for {$today}.");
        return self::SUCCESS;
    }
}

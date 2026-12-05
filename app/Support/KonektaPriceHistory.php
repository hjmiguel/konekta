<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class KonektaPriceHistory
{
    public const TABLES = [
        'hotel' => 'bc_hotels',
        'space' => 'bc_spaces',
        'tour' => 'bc_tours',
        'boat' => 'bc_boats',
        'event' => 'bc_events',
        'car' => 'bc_cars',
    ];

    public static function currentPrice(string $model, int $id): float
    {
        $table = self::TABLES[$model] ?? null;
        if (!$table || !Schema::hasTable($table)) return 0.0;
        $row = DB::table($table)->where('id', $id)->first();
        if (!$row) return 0.0;

        if ($model === 'hotel' && Schema::hasTable('bc_hotel_rooms')) {
            $roomQuery = DB::table('bc_hotel_rooms')->where('parent_id', $id)->whereNull('deleted_at');
            if (Schema::hasColumn('bc_hotel_rooms', 'status')) $roomQuery->where('status', 'publish');
            $roomPrice = (float) ($roomQuery->where('price', '>', 0)->min('price') ?? 0);
            if ($roomPrice > 0) return $roomPrice;
        }

        if ($model === 'space' && Schema::hasTable('bc_space_dates')) {
            $dateQuery = DB::table('bc_space_dates')->where('target_id', $id)->where('price', '>', 0);
            if (Schema::hasColumn('bc_space_dates', 'start_date')) $dateQuery->where('start_date', '>=', now()->startOfDay());
            $datePrice = (float) ($dateQuery->min('price') ?? 0);
            if ($datePrice > 0) return $datePrice;
        }

        if ($model === 'tour' && Schema::hasTable('bc_tour_dates')) {
            $dateQuery = DB::table('bc_tour_dates')->where('target_id', $id)->where('price', '>', 0);
            if (Schema::hasColumn('bc_tour_dates', 'start_date')) $dateQuery->where('start_date', '>=', now()->startOfDay());
            $datePrice = (float) ($dateQuery->min('price') ?? 0);
            if ($datePrice > 0) return $datePrice;
        }

        if ($model === 'boat') {
            foreach (['min_price', 'price_per_hour', 'price_per_day'] as $field) {
                $price = (float) ($row->{$field} ?? 0);
                if ($price > 0) return $price;
            }
        }

        $price = (float) ($row->price ?? 0);
        $sale = (float) ($row->sale_price ?? 0);
        if ($sale > 0 && ($price <= 0 || $sale < $price)) return $sale;
        return max(0, $price);
    }
}

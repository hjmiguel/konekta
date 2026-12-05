<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('bc_bookings') && !Schema::hasColumn('bc_bookings', 'nif')) {
            Schema::table('bc_bookings', function (Blueprint $table) {
                $table->string('nif', 14)->nullable();
            });
        }
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'nif')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('nif', 14)->nullable();
            });
        }

        if (Schema::hasTable('bc_bookings') && Schema::hasColumn('bc_bookings', 'customer_notes')) {
            DB::table('bc_bookings')->select('id', 'customer_notes', 'nif')
                ->whereNotNull('customer_notes')->where('customer_notes', 'like', 'NIF:%')
                ->orderBy('id')->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        if (!preg_match('/^NIF:\s*([A-Za-z0-9]{9,14})(?:\r?\n|$)/i', (string)$row->customer_notes, $match)) continue;
                        $remaining = preg_replace('/^NIF:\s*[A-Za-z0-9]{9,14}(?:\r?\n)?/i', '', (string)$row->customer_notes, 1);
                        DB::table('bc_bookings')->where('id', $row->id)->update([
                            'nif' => $row->nif ?: strtoupper($match[1]),
                            'customer_notes' => trim($remaining) !== '' ? trim($remaining) : null,
                        ]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('bc_bookings', 'nif')) {
            DB::table('bc_bookings')->select('id', 'nif', 'customer_notes')->whereNotNull('nif')->orderBy('id')->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $prefix = 'NIF: '.$row->nif;
                    $notes = trim((string)$row->customer_notes);
                    DB::table('bc_bookings')->where('id', $row->id)->update([
                        'customer_notes' => $notes !== '' ? $prefix."\n".$notes : $prefix,
                    ]);
                }
            });
            Schema::table('bc_bookings', fn (Blueprint $table) => $table->dropColumn('nif'));
        }
        if (Schema::hasColumn('users', 'nif')) Schema::table('users', fn (Blueprint $table) => $table->dropColumn('nif'));
    }
};

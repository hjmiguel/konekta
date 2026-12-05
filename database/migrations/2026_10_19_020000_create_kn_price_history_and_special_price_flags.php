<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['bc_hotels', 'bc_spaces', 'bc_tours', 'bc_boats', 'bc_events', 'bc_cars'];

    public function up(): void
    {
        if (!Schema::hasTable('kn_price_history')) {
            Schema::create('kn_price_history', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('object_model', 20);
                $table->unsignedBigInteger('object_id');
                $table->date('date');
                $table->decimal('price', 12, 2);
                $table->timestamp('created_at')->nullable();
                $table->unique(['object_model', 'object_id', 'date'], 'kn_price_history_listing_day_unique');
                $table->index(['object_model', 'date'], 'kn_price_history_model_date_index');
            });
        }
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'kn_special_price')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->boolean('kn_special_price')->default(false)->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'kn_special_price')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('kn_special_price');
                });
            }
        }
        Schema::dropIfExists('kn_price_history');
    }
};

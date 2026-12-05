<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddStructuredEventDate extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('bc_events', 'event_date')) {
            Schema::table('bc_events', function (Blueprint $table) {
                $table->dateTime('event_date')->nullable()->index();
            });
        }
        $months = ['janeiro'=>1,'fevereiro'=>2,'março'=>3,'marco'=>3,'abril'=>4,'maio'=>5,'junho'=>6,'julho'=>7,'agosto'=>8,'setembro'=>9,'outubro'=>10,'novembro'=>11,'dezembro'=>12];
        DB::table('bc_events')->select('id','content','event_date')->whereNull('event_date')->orderBy('id')->chunkById(100, function ($rows) use ($months) {
            foreach ($rows as $row) {
                $text = html_entity_decode(strip_tags((string)$row->content), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $text = preg_replace('/[\x{00a0}\s]+/u', ' ', $text);
                if (!preg_match('/Data\s+e\s+hora\s*:\s*(\d{1,2})\s+(?:de\s+)?([[:alpha:]çãé]+)\s+(?:de\s+)?(\d{4})\s*,?\s*(\d{1,2}:\d{2})/iu', $text, $m)) continue;
                $month = $months[mb_strtolower($m[2], 'UTF-8')] ?? null;
                if (!$month || !checkdate($month, (int)$m[1], (int)$m[3]) || !preg_match('/^(\d{1,2}):(\d{2})$/', $m[4], $time) || (int)$time[1] > 23 || (int)$time[2] > 59) continue;
                $value = sprintf('%04d-%02d-%02d %02d:%02d:00', (int)$m[3], $month, (int)$m[1], (int)$time[1], (int)$time[2]);
                DB::table('bc_events')->where('id', $row->id)->whereNull('event_date')->update(['event_date'=>$value]);
            }
        });
    }

    public function down()
    {
        if (Schema::hasColumn('bc_events', 'event_date')) {
            Schema::table('bc_events', function (Blueprint $table) { $table->dropIndex(['event_date']); $table->dropColumn('event_date'); });
        }
    }
}

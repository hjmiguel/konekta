<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KonektaExpireEvents extends Command
{
    protected $signature = 'konekta:expire-events {--dry-run : Show how many events would be marked finished}';
    protected $description = 'Mark published events that have already started as finished';

    public function handle()
    {
        $now = Carbon::now('Africa/Luanda');
        $candidates = DB::table('bc_events')->where('status', 'publish')->whereNotNull('event_date')->where('event_date', '<', $now->format('Y-m-d H:i:s'))->orderBy('id')->get(['id']);
        $ids = [];
        foreach ($candidates as $candidate) {
            $event = \Modules\Event\Models\Event::find($candidate->id);
            if ($event && !count($event->getEventSessionOptions())) $ids[] = $event->id;
        }
        $count = count($ids);
        if ($this->option('dry-run')) {
            $this->info($count.' event(s) would be marked finished.');
            return self::SUCCESS;
        }
        if ($count) DB::table('bc_events')->whereIn('id', $ids)->update(['status'=>'finished','updated_at'=>now()]);
        $this->info($count.' event(s) marked finished.');
        return self::SUCCESS;
    }
}

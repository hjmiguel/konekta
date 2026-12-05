<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class SeedDefaultEventTickets extends Migration
{
    public function up()
    {
        DB::table('bc_events')->select('id','ticket_types','price','sale_price')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $existing = json_decode($row->ticket_types, true);
                if (is_array($existing) && count($existing)) continue;
                $price = (float)$row->price;
                if (!empty($row->sale_price) && $row->sale_price > 0 && $row->sale_price < $row->price) $price = (float)$row->sale_price;
                $tickets = [[ 'code'=>'normal', 'name'=>'Bilhete normal', 'name_en'=>'Regular ticket', 'name_fr'=>'Billet standard', 'price'=>$price, 'number'=>100 ]];
                DB::table('bc_events')->where('id',$row->id)->where(function($q){$q->whereNull('ticket_types')->orWhere('ticket_types','')->orWhere('ticket_types','[]');})->update(['ticket_types'=>json_encode($tickets, JSON_UNESCAPED_UNICODE)]);
            }
        });
    }
    public function down() { /* Preserve ticket data so later admin edits are never lost. */ }
}

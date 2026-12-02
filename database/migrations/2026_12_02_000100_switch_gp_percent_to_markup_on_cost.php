<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * gp_percent changes meaning from margin on sell (GP / sell) to markup on cost (GP / cost).
 * Prices already on quotes and orders stay exactly as they are; only the stored % is
 * recalculated so it shows the markup those prices actually give. Setup is now always
 * built into the unit price for new pricing; existing quotes keep their layout until re-priced.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['quote_lines', 'sales_order_lines'] as $table) {
            DB::table($table)->where('total_cost', '>', 0)
                ->update(['gp_percent' => DB::raw('ROUND(gp_amount / total_cost * 100, 2)')]);
        }
        foreach (['quotes', 'sales_orders'] as $table) {
            DB::table($table)->where('cost_total', '>', 0)
                ->update(['gp_percent' => DB::raw('ROUND(gp_amount / cost_total * 100, 2)')]);
        }
    }

    public function down(): void
    {
        foreach (['quote_lines' => 'line_total', 'sales_order_lines' => 'line_total', 'quotes' => 'subtotal', 'sales_orders' => 'subtotal'] as $table => $sell) {
            DB::table($table)->where($sell, '>', 0)
                ->update(['gp_percent' => DB::raw("ROUND(gp_amount / {$sell} * 100, 2)")]);
        }
    }
};

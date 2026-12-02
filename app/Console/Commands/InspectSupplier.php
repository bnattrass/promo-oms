<?php

namespace App\Console\Commands;

use App\Models\Supplier;
use Illuminate\Console\Command;

class InspectSupplier extends Command
{
    protected $signature = 'suppliers:inspect
        {supplier : Supplier code, e.g. AMROD}
        {module : Endpoint key, e.g. products, stock, prices, categories, inclusive_brandings}
        {--limit=1 : Number of records}
        {--code= : Only records mentioning this product code, e.g. PEN-1285}';

    protected $description = 'Print raw sample records from a supplier API, to check the field mapping';

    public function handle(): int
    {
        $supplier = Supplier::where('code', strtoupper($this->argument('supplier')))->firstOrFail();
        $connector = $supplier->connector();
        $module = $this->argument('module');
        $code = $this->option('code');

        if ($code && method_exists($connector, 'client')) {
            $limit = max(1, (int) $this->option('limit')) * 50;
            $rows = str_starts_with($module, 'products') ? $connector->client()->stream($module) : $connector->client()->get($module);
            $records = [];
            foreach ($rows as $row) {
                if (stripos(json_encode($row), $code) !== false) {
                    $records[] = $row;
                    if (count($records) >= $limit) {
                        break;
                    }
                }
            }
        } else {
            $records = $connector->sample($module, (int) $this->option('limit'));
        }

        $this->line(json_encode($records, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return self::SUCCESS;
    }
}

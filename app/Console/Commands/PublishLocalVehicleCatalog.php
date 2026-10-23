<?php

namespace App\Console\Commands;

use App\Mobile\Trips\CanonicalVehicleCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PublishLocalVehicleCatalog extends Command
{
    protected $signature = 'mobile:catalog-vehicles {--publish : Insert missing canonical vehicles; otherwise dry run}';

    protected $description = 'Inspect or publish real vehicles from the explicitly approved local Core database';

    public function handle(CanonicalVehicleCatalog $catalog): int
    {
        $name = config('core.connection') ?? config('database.default');
        $config = is_string($name) ? config('database.connections.'.$name) : null;
        // Validate configuration before asking Laravel for any connection.
        if (! app()->environment('local') || ! is_array($config)
            || ($config['driver'] ?? null) !== 'mysql'
            || ($config['host'] ?? null) !== '127.0.0.1'
            || (string) ($config['port'] ?? '') !== '3306'
            || ($config['database'] ?? null) !== 'escobarelux-drivers'
            || ! empty($config['url']) || ! empty($config['unix_socket'])
            || isset($config['read']) || isset($config['write'])) {
            $this->error('Refusing catalog publication outside the approved local Core target.');

            return self::FAILURE;
        }
        try {
            $result = $catalog->sync(DB::connection($name), (bool) $this->option('publish'));
        } catch (\Throwable) {
            $this->error('Catalog synchronization failed; no partial publication was committed. Review source/catalog metadata.');

            return self::FAILURE;
        }
        $this->line(json_encode(['mode' => $this->option('publish') ? 'publish' : 'dry-run'] + $result, JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}

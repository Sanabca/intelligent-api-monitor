<?php

namespace App\Console\Commands;

use App\Jobs\CheckEndpointJob;
use App\Models\MonitoredEndpoint;
use Illuminate\Console\Command;

class DispatchEndpointChecks extends Command
{
    protected $signature = 'monitor:dispatch-checks';

    protected $description = 'Dispatch health check jobs for all active endpoints that are due';

    public function handle(): int
    {
        $dispatched = 0;

        MonitoredEndpoint::active()
            ->chunkById(100, function ($endpoints) use (&$dispatched): void {
                foreach ($endpoints as $endpoint) {
                    if ($endpoint->isDue()) {
                        CheckEndpointJob::dispatch($endpoint);
                        $dispatched++;
                    }
                }
            });

        $this->info("Dispatched {$dispatched} endpoint check(s).");

        return self::SUCCESS;
    }
}

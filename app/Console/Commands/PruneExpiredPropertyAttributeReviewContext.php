<?php

namespace App\Console\Commands;

use App\Services\PropertyAttributeReviewContextStore;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class PruneExpiredPropertyAttributeReviewContext extends Command
{
    protected $signature = 'property-attributes:prune-review-context';

    protected $description = 'Remove expired dynamic attribute review samples from the database cache';

    public function handle(): int
    {
        $store = config('cache.stores.database', []);
        $connection = $store['connection'] ?? config('database.default');
        $table = $store['table'] ?? 'cache';

        if (! Schema::connection($connection)->hasTable($table)) {
            $this->info('No database cache table is available.');

            return self::SUCCESS;
        }

        $prefix = (string) config('cache.prefix', '').PropertyAttributeReviewContextStore::CACHE_KEY_PREFIX;
        $connection = DB::connection($connection);
        $expiredKeys = $connection->table($table)
            ->where('expiration', '<=', now()->timestamp)
            ->pluck('key')
            ->filter(fn (string $key): bool => str_starts_with($key, $prefix))
            ->values();

        foreach ($expiredKeys->chunk(500) as $keys) {
            $connection->table($table)->whereIn('key', $keys)->delete();
        }

        $this->info('Removed '.$expiredKeys->count().' expired review context entr'.($expiredKeys->count() === 1 ? 'y.' : 'ies.'));

        return self::SUCCESS;
    }
}

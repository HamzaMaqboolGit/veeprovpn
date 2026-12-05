<?php

namespace App\Services;

use Closure;
use Illuminate\Support\Facades\DB;

/** Shared transaction/counting boundary for admin bulk actions. */
class AdminBulkActionService
{
    public function delete(array $ids, Closure $exists, Closure $process): array
    {
        $deleted = 0;
        $skipped = 0;

        DB::transaction(function () use ($ids, $exists, $process, &$deleted, &$skipped): void {
            foreach ($ids as $id) {
                if (! $exists($id)) {
                    $skipped++;
                    continue;
                }
                $process($id);
                $deleted++;
            }
        });

        return compact('deleted', 'skipped');
    }

    public function status(array $ids, Closure $process): array
    {
        $changed = 0;
        $skipped = 0;

        DB::transaction(function () use ($ids, $process, &$changed, &$skipped): void {
            foreach ($ids as $id) {
                if (! $process($id)) {
                    $skipped++;
                    continue;
                }
                $changed++;
            }
        });

        return compact('changed', 'skipped');
    }
}

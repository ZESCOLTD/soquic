<?php

namespace App\Console\Commands;

use App\Models\PhrisUserDetails;
use App\Models\User;
use App\Services\PhrisVerificationService;
use Illuminate\Console\Command;

/**
 * Bulk-sync active employees from PHRIS into the local users table.
 * Filters mirror the original CCIVR command — adjust to your needs.
 */
class LoadEmployees extends Command
{
    protected $signature = 'employees:load
                            {--grades=ML0,ML1,ML2,ML3,ML4,ML5 : comma-separated grade filter (empty = all)}';

    protected $description = 'Sync active employees from PHRIS into the users table';

    public function handle(PhrisVerificationService $phris): int
    {
        if (! $phris->enabled()) {
            $this->error('PHRIS verification is disabled. Set PHRIS_VERIFICATION=true in .env.');
            return self::FAILURE;
        }

        $active = config('auth.phris.active_status', 'ACT');
        $grades = array_filter(array_map('trim', explode(',', (string) $this->option('grades'))));

        $query = PhrisUserDetails::where('con_st_code', $active);

        if (! empty($grades)) {
            $query->whereIn('grade', $grades);
        }

        $count = 0;
        $query->orderBy('con_per_no')->chunk(100, function ($rows) use ($phris, &$count) {
            foreach ($rows as $row) {
                $attrs = $phris->mapToUserAttributes($row);
                if (empty($attrs['employee_no'])) {
                    continue;
                }
                User::updateOrCreate(['employee_no' => $attrs['employee_no']], $attrs);
                $count++;
            }
        });

        $this->info("Synced {$count} employees from PHRIS.");
        return self::SUCCESS;
    }
}

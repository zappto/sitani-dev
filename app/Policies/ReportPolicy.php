<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function handle(User $actor, Report $report): bool
    {
        return $actor->isAdmin();
    }
}

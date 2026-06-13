<?php

declare(strict_types=1);

namespace App\Services\Dashboard;

interface DashboardServiceInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getStats(): array;
}

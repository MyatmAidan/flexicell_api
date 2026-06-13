<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramServiceInterface;
use Illuminate\Console\Command;

class TelegramDailySalesSummaryCommand extends Command
{
    protected $signature = 'telegram:daily-sales-summary';

    protected $description = 'Send Flexicell daily order count and revenue to Telegram';

    public function handle(TelegramServiceInterface $telegram): int
    {
        $result = $telegram->runDailySalesSummary();

        if ($result['ok']) {
            $this->info($result['message']);
        } else {
            $this->warn($result['message']);
        }

        return self::SUCCESS;
    }
}

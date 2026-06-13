<?php

namespace App\Console\Commands;

use App\Services\Telegram\TelegramServiceInterface;
use Illuminate\Console\Command;

class TelegramDailyStockReportCommand extends Command
{
    protected $signature = 'telegram:daily-stock-report';

    protected $description = 'Send Flexicell product variant stock and price list to Telegram';

    public function handle(TelegramServiceInterface $telegram): int
    {
        $result = $telegram->runDailyStockReport();

        if ($result['ok']) {
            $this->info($result['message']);
        } else {
            $this->warn($result['message']);
        }

        return self::SUCCESS;
    }
}

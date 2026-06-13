<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Services\Telegram\TelegramServiceInterface;

class SendOrderPlacedTelegramNotification
{
    public function __construct(
        private readonly TelegramServiceInterface $telegram
    ) {}

    public function handle(OrderPlaced $event): void
    {
        $this->telegram->notifyNewOrder($event->order);
    }
}

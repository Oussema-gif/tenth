<?php

namespace App\Listeners;

use App\Events\LoyaltyNotice;
use App\Models\User;
use App\Notifications\CardUpdate;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;

class DeliverLoyaltyNotice implements ShouldQueueAfterCommit
{
    public function handle(LoyaltyNotice $event): void
    {
        User::where('active', true)->find($event->customerId)?->notify(new CardUpdate($event->title, $event->message));
    }
}

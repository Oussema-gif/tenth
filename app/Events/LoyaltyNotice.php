<?php

namespace App\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

class LoyaltyNotice implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $customerId, public string $title, public string $message) {}
}

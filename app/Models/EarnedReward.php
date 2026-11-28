<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EarnedReward extends Model
{
    protected $table = 'earned_rewards';

    protected $guarded = ['id'];

    protected $hidden = ['demo_group'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'redeemed_at' => 'datetime', 'voided_at' => 'datetime'];
    }
}

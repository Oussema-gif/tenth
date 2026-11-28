<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    protected $table = 'memberships';

    protected $guarded = ['id'];

    protected $hidden = ['demo_group'];

    protected function casts(): array
    {
        return ['last_award_at' => 'datetime', 'balance_expires_at' => 'datetime'];
    }
}

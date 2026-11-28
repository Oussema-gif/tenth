<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RewardOption extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function available(): bool
    {
        $today = today()->toDateString();

        return $this->active && (! $this->starts_at || $this->starts_at <= $today) && (! $this->ends_at || $this->ends_at >= $today);
    }
}

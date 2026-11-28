<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $table = 'businesses';

    protected $guarded = ['id'];

    protected $hidden = ['demo_group'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }
}

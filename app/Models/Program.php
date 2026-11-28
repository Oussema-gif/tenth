<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Program extends Model
{
    protected $table = 'programs';

    protected $guarded = ['id'];

    protected $hidden = ['demo_group'];

    protected function casts(): array
    {
        return ['catalog_points' => 'boolean', 'design' => 'array', 'eligible_branches' => 'array'];
    }

    public function recordVersion(int $actor): void
    {
        $versions = DB::table('program_versions');
        $next = (int) (clone $versions)->where('program_id', $this->id)->max('version') + 1;
        $configuration = $this->refresh()->getAttributes();
        unset($configuration['id'], $configuration['created_at'], $configuration['updated_at']);
        $versions->insert(['program_id' => $this->id, 'user_id' => $actor, 'version' => $next,
            'configuration' => json_encode($configuration, JSON_THROW_ON_ERROR), 'created_at' => now()]);
    }
}

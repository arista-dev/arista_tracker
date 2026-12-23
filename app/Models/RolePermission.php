<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolePermission extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
    protected $table = 'role_permission';

    public $timestamps = false;

    protected $fillable = ['role_id', 'permission'];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }
}

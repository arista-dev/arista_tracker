<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A user's membership in one company, with the role they have there.
 */
class UserDetail extends Pivot
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
    use SoftDeletes;

    protected $table = 'users_detail';

    public $incrementing = true;

    protected $fillable = ['user_id', 'company_id', 'branch_id', 'role_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** The branch the user works at in this company (nullable). */
    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }
}

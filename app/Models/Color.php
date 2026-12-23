<?php

namespace App\Models;

use App\Models\Concerns\HasDeletedFlag;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Color extends Model
{
    use \App\Models\Concerns\FlushesAccessCache;   // memberships / pickers are cached (App\Support\AccessCache)
    use HasDeletedFlag;

    protected $table = 'color';

    protected $fillable = ['unit_type_id', 'name', 'deleted'];

    public function unitType(): BelongsTo
    {
        return $this->belongsTo(UnitType::class);
    }
}

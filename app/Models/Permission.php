<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Spatie\Permission\Models\Permission as SpatiePermission;

/**
 * @property string $id
 */
class Permission extends SpatiePermission
{
    use HasUlids;
}

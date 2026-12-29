<?php

namespace App\Models;

use App\Enums\OperationType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['badge_name', 'description', 'icon_path', 'xp_threshold', 'operation_type'])]
class Badge extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'xp_threshold' => 'integer',
            'operation_type' => OperationType::class,
        ];
    }
}

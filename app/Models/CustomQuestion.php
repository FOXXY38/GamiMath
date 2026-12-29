<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['left_number', 'right_number', 'position'])]
class CustomQuestion extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'left_number' => 'integer',
            'right_number' => 'integer',
            'position' => 'integer',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}

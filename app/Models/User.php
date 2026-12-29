<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** `role` dan `google_id` sengaja tidak fillable: pengguna tidak boleh menetapkannya sendiri. */
#[Fillable(['name', 'email', 'year_level', 'class_name'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected $attributes = ['role' => 'murid', 'xp_points' => 0, 'current_level' => 1];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'year_level' => 'integer',
            'xp_points' => 'integer',
            'current_level' => 'integer',
        ];
    }

    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class, 'created_by');
    }

    public function quizSessions(): HasMany
    {
        return $this->hasMany(QuizSession::class);
    }

    public function badges(): BelongsToMany
    {
        return $this->belongsToMany(Badge::class, 'user_badges')->withPivot('awarded_at');
    }

    public function isGuru(): bool
    {
        return $this->role === Role::Guru;
    }

    public function hasCompleteProfile(): bool
    {
        return $this->isGuru() || ($this->year_level !== null && filled($this->class_name));
    }

    /** Nama murid tanpa nama bapa: "MUHAMMAD AIMAN BIN ALI" menjadi "Muhammad Aiman". */
    public function firstName(): string
    {
        return str($this->name)->squish()->replaceMatches('~ (bin|binti|bt|bte|a/l|a/p|anak)\.? .*$~iu', '')->title()->toString();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'starts_on', 'ends_on', 'is_active'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date', 'is_active' => 'boolean', 'closed_at' => 'datetime'];
    }

    public function internships(): HasMany
    {
        return $this->hasMany(Internship::class);
    }

    public static function active(): ?self
    {
        return static::query()->where('is_active', true)->first();
    }
}

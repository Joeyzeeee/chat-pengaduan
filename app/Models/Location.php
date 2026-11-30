<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['gedung', 'ruang', 'aktif'])]
class Location extends Model
{
    protected function casts(): array
    {
        return [
            'aktif' => 'boolean',
        ];
    }

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'location_id');
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->gedung} - {$this->ruang}";
    }
}

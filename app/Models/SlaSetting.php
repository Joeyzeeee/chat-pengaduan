<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['prioritas', 'batas_jam'])]
class SlaSetting extends Model
{
    protected function casts(): array
    {
        return [
            'batas_jam' => 'integer',
        ];
    }

    /**
     * Return priority => batas_jam map from database.
     *
     * @return array<string, int>
     */
    public static function mapByPriority(): array
    {
        return static::query()->pluck('batas_jam', 'prioritas')->map(fn ($hours) => (int) $hours)->all();
    }
}

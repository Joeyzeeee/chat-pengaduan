<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'location_id',
    'category_id',
    'deskripsi',
    'prioritas_usulan',
])]
class Report extends Model
{
    public const STATUS_BARU = 'Baru';
    public const STATUS_DITUGASKAN = 'Ditugaskan';
    public const STATUS_DIPROSES = 'Diproses';
    public const STATUS_SELESAI = 'Selesai';
    public const STATUS_DITOLAK = 'Ditolak';

    public const STATUSES = [
        self::STATUS_BARU,
        self::STATUS_DITUGASKAN,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
        self::STATUS_DITOLAK,
    ];

    public const OPEN_STATUSES = [
        self::STATUS_BARU,
        self::STATUS_DITUGASKAN,
        self::STATUS_DIPROSES,
    ];

    public const PRIORITY_RENDAH = 'rendah';
    public const PRIORITY_SEDANG = 'sedang';
    public const PRIORITY_TINGGI = 'tinggi';

    public const PRIORITIES = [
        self::PRIORITY_RENDAH,
        self::PRIORITY_SEDANG,
        self::PRIORITY_TINGGI,
    ];

    protected function casts(): array
    {
        return [
            'reopen_count' => 'integer',
            'ditugaskan_at' => 'datetime',
            'selesai_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teknisi_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReportPhoto::class, 'report_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class, 'report_id')->orderBy('created_at');
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(StatusLog::class, 'report_id')->orderBy('created_at');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(Rating::class, 'report_id');
    }

    /**
     * Compute overdue indicator dynamically at runtime without storing it.
     *
     * @param  array<string, int>|null  $slaMap
     */
    public function isLate(?array $slaMap = null): bool
    {
        if (in_array($this->status, [self::STATUS_SELESAI, self::STATUS_DITOLAK], true)) {
            return false;
        }

        if ($this->ditugaskan_at === null || $this->prioritas === null) {
            return false;
        }

        $slaMap ??= SlaSetting::mapByPriority();
        $hours = $slaMap[$this->prioritas] ?? null;

        if ($hours === null) {
            return false;
        }

        return $this->ditugaskan_at->copy()->addHours($hours)->lt(now());
    }

    /**
     * Scope reports that are currently past their SLA deadline.
     *
     * @param  array<string, int>  $slaMap
     */
    public function scopeLate(Builder $query, array $slaMap): Builder
    {
        return $query
            ->whereNotIn('status', [self::STATUS_SELESAI, self::STATUS_DITOLAK])
            ->whereNotNull('ditugaskan_at')
            ->whereNotNull('prioritas')
            ->where(function (Builder $sub) use ($slaMap) {
                foreach ($slaMap as $priority => $hours) {
                    $cutoff = now()->subHours((int) $hours);
                    $sub->orWhere(function (Builder $branch) use ($priority, $cutoff) {
                        $branch->where('prioritas', $priority)
                            ->where('ditugaskan_at', '<', $cutoff);
                    });
                }
            });
    }
}

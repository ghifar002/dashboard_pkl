<?php

namespace App\Models;

use App\Enums\Priority;
use App\Enums\VideoStatus;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    /**
     * Hanya field yang boleh diisi SVP lewat form. Status, link hasil, dan
     * timestamp alur kerja diubah lewat VideoWorkflow saja.
     */
    protected $fillable = [
        'title',
        'brief',
        'drive_link',
        'priority',
        'deadline',
        'assigned_to',
    ];

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'status' => VideoStatus::class,
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Deadline disimpan sebagai tanggal murni (Y-m-d), bukan tanggal+jam,
     * agar perbandingan tanggal di database selalu tepat.
     */
    protected function deadline(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ? Carbon::parse($value)->startOfDay() : null,
            set: fn ($value) => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }

    // ---------- Relasi ----------

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(VideoLog::class)->orderBy('created_at')->orderBy('id');
    }

    // ---------- Scope ----------

    /** Video yang belum di-ACC. */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', '!=', VideoStatus::Selesai->value);
    }

    /**
     * Urutan kerja yang disarankan untuk Editor:
     * 1) yang sudah lewat deadline, 2) prioritas tertinggi, 3) deadline terdekat.
     */
    public function scopeOrderByUrgency(Builder $query): Builder
    {
        return $query
            ->orderByRaw('CASE WHEN deadline < ? THEN 0 ELSE 1 END', [Carbon::today()->toDateString()])
            ->orderByRaw("CASE priority WHEN 'tinggi' THEN 0 WHEN 'sedang' THEN 1 ELSE 2 END")
            ->orderBy('deadline')
            ->orderBy('id');
    }

    /**
     * Jumlah selesai dan total video per tanggal deadline (dari semua video, bukan hanya yang difilter).
     *
     * @param  array<int, string>  $dates  format Y-m-d
     * @return \Illuminate\Support\Collection<string, object{total: int, done: int}>
     */
    public static function dateTotals(array $dates): \Illuminate\Support\Collection
    {
        return static::query()
            ->whereIn('deadline', $dates)
            ->selectRaw("deadline, count(*) as total, sum(case when status = 'selesai' then 1 else 0 end) as done")
            ->groupBy('deadline')
            ->get()
            ->keyBy(fn ($row) => Carbon::parse($row->getRawOriginal('deadline'))->toDateString());
    }

    // ---------- Helper tampilan ----------

    /** Selisih hari ke deadline: negatif = terlambat, 0 = hari ini. */
    public function daysLeft(): int
    {
        return (int) Carbon::today()->diffInDays($this->deadline->copy()->startOfDay(), false);
    }

    public function isOverdue(): bool
    {
        return $this->status !== VideoStatus::Selesai && $this->daysLeft() < 0;
    }

    /** @return array{text: string, classes: string}|null */
    public function deadlineChip(): ?array
    {
        if ($this->status === VideoStatus::Selesai) {
            return null;
        }

        $days = $this->daysLeft();

        return match (true) {
            $days < 0 => ['text' => 'Terlambat '.abs($days).' hari', 'classes' => 'bg-error text-on-error'],
            $days === 0 => ['text' => 'Deadline hari ini', 'classes' => 'bg-warning-container text-on-warning-container'],
            $days === 1 => ['text' => 'Deadline besok', 'classes' => 'bg-warning-container text-on-warning-container'],
            default => null,
        };
    }

    public function deadlineLabel(): string
    {
        return $this->deadline->translatedFormat('d M Y');
    }
}

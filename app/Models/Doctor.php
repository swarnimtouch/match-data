<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'doctor_name',
        'mobile_number',
        'degree',
        'city',
        'score',
        'attempts',
        'time_taken_seconds',
        'game_completed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'game_completed_at' => 'datetime',
        ];
    }

    /**
     * Get all completed game rounds played by this doctor.
     */
    public function gamePlays(): HasMany
    {
        return $this->hasMany(GamePlay::class)->orderBy('play_number');
    }

    /**
     * Format game duration cleanly as MM:SS or HH:MM:SS.
     */
    public function getFormattedDurationAttribute(): string
    {
        if ($this->time_taken_seconds === null) {
            return '-';
        }

        $total = max(0, (int) $this->time_taken_seconds);
        $hours = intdiv($total, 3600);
        $mins = intdiv($total % 3600, 60);
        $secs = $total % 60;

        return $hours > 0
            ? sprintf('%02d:%02d:%02d', $hours, $mins, $secs)
            : sprintf('%02d:%02d', $mins, $secs);
    }

    /**
     * Scope a query to filter doctors by search term.
     */
    public function scopeSearch($query, ?string $search)
    {
        $search = trim((string) $search);

        return $query->when($search !== '', function ($q) use ($search) {
            $escaped = addcslashes($search, '%_\\');
            $q->where(function ($subQuery) use ($escaped) {
                $subQuery->where('doctor_name', 'like', "%{$escaped}%")
                    ->orWhere('mobile_number', 'like', "%{$escaped}%")
                    ->orWhere('degree', 'like', "%{$escaped}%")
                    ->orWhere('city', 'like', "%{$escaped}%");
            });
        });
    }
}

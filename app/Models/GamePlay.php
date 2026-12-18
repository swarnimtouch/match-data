<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GamePlay extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'doctor_id',
        'play_number',
        'score',
        'attempts',
        'time_taken_seconds',
        'completed_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
        ];
    }

    /**
     * Get the doctor that owns this game play.
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * Format game duration cleanly as MM:SS or HH:MM:SS.
     */
    public function getFormattedDurationAttribute(): string
    {
        $total = max(0, (int) $this->time_taken_seconds);
        $hours = intdiv($total, 3600);
        $mins = intdiv($total % 3600, 60);
        $secs = $total % 60;

        return $hours > 0
            ? sprintf('%02d:%02d:%02d', $hours, $mins, $secs)
            : sprintf('%02d:%02d', $mins, $secs);
    }
}

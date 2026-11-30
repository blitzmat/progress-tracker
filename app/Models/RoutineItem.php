<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutineItem extends Model
{
    use HasFactory;

    protected $fillable = ['routine_id', 'activity_id', 'position', 'bars', 'count_in_bars', 'tempo', 'time_signature'];

    public function routine(): BelongsTo
    {
        return $this->belongsTo(Routine::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    /**
     * Whole minutes (at least one) that a number of bars lasts at the given tempo.
     */
    public static function minutesForBars(int $bars, string $timeSignature, int $tempo): int
    {
        [$numerator, $denominator] = array_map('intval', explode('/', $timeSignature)) + [4, 4];
        $secondsPerBar = ($numerator * (4 / max(1, $denominator)) * 60) / max(1, $tempo);

        return max(1, (int) ceil($bars * $secondsPerBar / 60));
    }
}

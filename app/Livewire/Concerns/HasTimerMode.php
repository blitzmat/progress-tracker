<?php

namespace App\Livewire\Concerns;

use App\Models\RoutineItem;

trait HasTimerMode
{
    public string $timerMode = 'duration';

    public int $timerBars = 8;

    /**
     * Bars mode only makes sense for activities with notation.
     */
    protected function normalizeTimerMode(): void
    {
        if (! in_array($this->timerMode, ['duration', 'bars'], true) || ! $this->hasAlphaTab) {
            $this->timerMode = 'duration';
        }

        $this->timerBars = max(1, min(500, $this->timerBars));
    }

    /**
     * Minutes to log for the session; bars mode derives it from tempo and time signature.
     */
    protected function sessionMinutes(): int
    {
        if ($this->timerMode !== 'bars') {
            return (int) $this->timerDuration;
        }

        return RoutineItem::minutesForBars($this->timerBars, $this->alphaTabTimeSignature, $this->alphaTabTempo);
    }
}

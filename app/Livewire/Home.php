<?php

namespace App\Livewire;

use App\Enums\WidgetType;
use App\Livewire\Concerns\HasTimerMode;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\On;
use Livewire\Component;

class Home extends Component
{
    use HasTimerMode;

    public bool $timerActive = false;

    public bool $timerReady = false;

    public int $timerDuration = 1;

    public int $timerRemaining = 0;

    public ?int $selectedActivityForTimer = null;

    public string $timerNotes = '';

    public string $selectedActivityName = '';

    // AlphaTab widget settings
    public bool $hasAlphaTab = false;

    public string $alphaTabTex = '';

    public int $alphaTabTempo = 120;

    public float $alphaTabVolume = 0.5;

    public string $alphaTabTimeSignature = '4/4';

    public function selectActivity(int $id): void
    {
        $activity = Activity::whereNull('user_id')->find($id);

        if (! $activity) {
            return;
        }

        $this->selectedActivityForTimer = $activity->id;
        $this->selectedActivityName = $activity->name;
        $this->timerDuration = 1;
        $this->timerNotes = '';
        $this->timerMode = 'duration';

        $alpha = $activity->getAlphaTabSetting('tex');
        $this->hasAlphaTab = ! empty($alpha);

        if ($this->hasAlphaTab) {
            $this->alphaTabTex = $alpha;
            $this->alphaTabTempo = $activity->getAlphaTabSetting('default_tempo', 120);
            $this->alphaTabVolume = $activity->getAlphaTabSetting('default_volume', 0.5);
            $this->alphaTabTimeSignature = $activity->getAlphaTabSetting('default_time_signature', '4/4');
        } else {
            $this->alphaTabTex = '';
            $this->alphaTabTempo = 120;
            $this->alphaTabVolume = 0.5;
            $this->alphaTabTimeSignature = '4/4';
        }

        $this->timerReady = true;
    }

    public function startTimer(): void
    {
        if (! $this->timerReady || ! $this->selectedActivityForTimer) {
            return;
        }

        $this->normalizeTimerMode();

        $this->timerReady = false;
        $this->timerActive = true;
    }

    public function cancelSelection(): void
    {
        $this->timerReady = false;
    }

    public function stopTimer(): void
    {
        $this->timerActive = false;
        $this->timerReady = false;
        $this->timerRemaining = 0;
        $this->dispatch('stop-timer');
        session()->flash('message', 'Session cancelled.');
    }

    #[On('timer-completed')]
    public function timerCompleted(): void
    {
        $this->timerActive = false;

        if (Auth::check()) {
            try {
                $this->saveEntry();
                $this->dispatch('play-notification-sound');
            } catch (\Exception $e) {
                session()->flash('error', 'Failed to save session: '.$e->getMessage());

                return;
            }
        }

        session()->flash('message', 'Practice session complete!');
    }

    private function saveEntry(): void
    {
        $this->validate([
            'selectedActivityForTimer' => 'required|exists:activities,id',
            'timerDuration' => $this->timerMode === 'bars' ? 'nullable' : 'required|integer|min:1|max:240',
        ]);

        /** @var User $user */
        $user = Auth::user();

        $entry = $user->entries()->create([
            'activity_id' => $this->selectedActivityForTimer,
            'duration' => $this->sessionMinutes(),
            'notes' => $this->timerNotes ?: null,
            'date' => now()->format('Y-m-d'),
        ]);

        if ($this->hasAlphaTab) {
            $entry->widgets()->create([
                'type' => WidgetType::AlphaTab,
                'label' => 'AlphaTab Exercise',
                'settings' => [
                    'tex' => $this->alphaTabTex,
                    'tempo' => $this->alphaTabTempo,
                    'volume' => $this->alphaTabVolume,
                    'time_signature' => $this->alphaTabTimeSignature,
                ],
                'position' => 0,
            ]);
        }

        $this->reset(['hasAlphaTab', 'alphaTabTex', 'alphaTabTempo', 'alphaTabVolume', 'alphaTabTimeSignature']);
    }

    public function render(): View
    {
        $activities = Activity::whereNull('user_id')
            ->with('goal')
            ->orderBy('name')
            ->get();

        return view('livewire.home', [
            'activities' => $activities,
        ])->layout('layouts.app');
    }
}

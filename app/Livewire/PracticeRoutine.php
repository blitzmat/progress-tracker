<?php

namespace App\Livewire;

use App\Models\Activity;
use App\Models\Routine;
use App\Models\RoutineItem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PracticeRoutine extends Component
{
    public ?int $selectedRoutineId = null;

    public string $newRoutineName = '';

    // New item form
    public ?int $itemActivityId = null;

    public int $itemBars = 8;

    public ?int $itemTempo = null;

    public ?string $itemTimeSignature = null;

    // Inline item edit form
    public ?int $editingItemId = null;

    public ?int $editingActivityId = null;

    public int $editingBars = 8;

    public ?int $editingTempo = null;

    public ?string $editingTimeSignature = null;

    // Run state
    public ?int $startTempo = null;

    #[Locked]
    public ?int $startTempoRoutineId = null;

    #[Locked]
    public bool $startTempoEdited = false;

    public bool $running = false;

    public bool $timerActive = false;

    /**
     * Every routine item flattened into one continuous score.
     *
     * @var array<int, array{activity_id: int, name: string, tex: string, bars: int, tempo: int, time_signature: string, volume: float}>
     */
    #[Locked]
    public array $routineSegments = [];

    /**
     * @var array<int, int>
     */
    #[Locked]
    public array $completedSegments = [];

    /**
     * @return array<int, string>
     */
    public static function timeSignatures(): array
    {
        return ['2/4', '3/4', '4/4', '6/8'];
    }

    public function createRoutine(): void
    {
        if (! Auth::check()) {
            return;
        }

        $this->validate(['newRoutineName' => 'required|string|max:100']);

        $routine = Auth::user()->routines()->create(['name' => $this->newRoutineName]);

        $this->newRoutineName = '';
        $this->selectedRoutineId = $routine->id;
        $this->redirectRoute('practice-routine', ['routine' => $routine->id], navigate: true);
    }

    public function mount(?int $routine = null): mixed
    {
        $legacy = request()->query('routine');

        if ($routine === null && $legacy !== null && ctype_digit((string) $legacy)) {
            return $this->redirectRoute('practice-routine', ['routine' => (int) $legacy], navigate: true);
        }

        if ($routine !== null) {
            abort_unless($this->findViewableRoutine($routine), 404);
            $this->selectedRoutineId = $routine;
        }

        return null;
    }

    public function copyRoutine(int $id): void
    {
        $source = $this->findViewableRoutine($id);

        if (! $source || $this->running || ! Auth::check()) {
            return;
        }

        $copy = Auth::user()->routines()->create(['name' => $source->name.' (copy)']);

        foreach ($source->items as $item) {
            $copy->items()->create($item->only(['activity_id', 'position', 'bars', 'tempo', 'time_signature']));
        }

        $this->selectedRoutineId = $copy->id;
        session()->flash('message', 'Routine copied to your routines.');
        $this->redirectRoute('practice-routine', ['routine' => $copy->id], navigate: true);
    }

    public function deleteRoutine(int $id): void
    {
        $this->findRoutine($id)?->delete();

        if ($this->selectedRoutineId === $id) {
            $this->selectedRoutineId = null;
            $this->cancelEditItem();
            $this->redirectRoute('practice-routine', navigate: true);
        }
    }

    public function addItem(): void
    {
        $routine = $this->selectedRoutine();

        if ($routine?->isShared()) {
            return;
        }

        if (! $routine) {
            return;
        }

        $this->validate([
            'itemActivityId' => ['required', Rule::in($this->availableActivities()->pluck('id'))],
            'itemBars' => 'required|integer|min:1|max:500',
            'itemTempo' => 'nullable|integer|min:40|max:240',
            'itemTimeSignature' => ['nullable', Rule::in(self::timeSignatures())],
        ]);

        $activity = Activity::find($this->itemActivityId);

        $routine->items()->create([
            'activity_id' => $activity->id,
            'position' => ((int) $routine->items()->max('position')) + 1,
            'bars' => $this->itemBars,
            'tempo' => $this->itemTempo ?: null,
            'time_signature' => $this->itemTimeSignature ?: null,
        ]);

        $this->reset(['itemActivityId', 'itemTempo', 'itemTimeSignature']);
    }

    public function removeItem(int $itemId): void
    {
        $this->findItem($itemId)?->delete();

        if ($this->editingItemId === $itemId) {
            $this->cancelEditItem();
        }
    }

    public function editItem(int $itemId): void
    {
        if ($this->running) {
            return;
        }

        $item = $this->findItem($itemId);

        if (! $item) {
            return;
        }

        $this->resetErrorBag();
        $this->editingItemId = $item->id;
        $this->editingActivityId = $item->activity_id;
        $this->editingBars = $item->bars;
        $this->editingTempo = $item->tempo;
        $this->editingTimeSignature = $item->time_signature;
    }

    public function updateItem(): void
    {
        $item = $this->editingItemId ? $this->findItem($this->editingItemId) : null;

        if (! $item || $this->running) {
            return;
        }

        $this->validate([
            'editingActivityId' => ['required', Rule::in($this->availableActivities()->pluck('id'))],
            'editingBars' => 'required|integer|min:1|max:500',
            'editingTempo' => 'nullable|integer|min:40|max:240',
            'editingTimeSignature' => ['nullable', Rule::in(self::timeSignatures())],
        ]);

        $item->update([
            'activity_id' => $this->editingActivityId,
            'bars' => $this->editingBars,
            'tempo' => $this->editingTempo ?: null,
            'time_signature' => $this->editingTimeSignature ?: null,
        ]);

        $this->cancelEditItem();
        session()->flash('message', 'Activity updated.');
    }

    public function cancelEditItem(): void
    {
        $this->reset(['editingItemId', 'editingActivityId', 'editingTempo', 'editingTimeSignature', 'editingBars']);
        $this->resetErrorBag();
    }

    public function moveItem(int $itemId, string $direction): void
    {
        $item = $this->findItem($itemId);

        if (! $item) {
            return;
        }

        $neighbour = RoutineItem::where('routine_id', $item->routine_id)
            ->where('position', $direction === 'up' ? '<' : '>', $item->position)
            ->orderBy('position', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbour) {
            [$item->position, $neighbour->position] = [$neighbour->position, $item->position];
            $item->save();
            $neighbour->save();
        }
    }

    public function updatedStartTempo(): void
    {
        $this->startTempoEdited = true;
    }

    public function startRoutine(): void
    {
        $routine = $this->selectedRoutine();

        if (! $routine || $routine->items()->doesntExist()) {
            return;
        }

        $this->cancelEditItem();

        // an untouched field keeps each item's own tempo; an edited value applies to every item
        $override = $this->startTempoEdited && $this->startTempo
            ? max(20, min(300, $this->startTempo))
            : null;

        $this->routineSegments = $this->runItems()->map(function (RoutineItem $item) use ($override): array {
            $activity = $item->activity;

            return [
                'activity_id' => $activity->id,
                'name' => $activity->name,
                'tex' => (string) $activity->getAlphaTabSetting('tex', ''),
                'bars' => $item->bars,
                'tempo' => $override ?? (int) ($item->tempo ?: $activity->getAlphaTabSetting('default_tempo', 120)),
                'time_signature' => (string) ($item->time_signature ?: $activity->getAlphaTabSetting('default_time_signature', '4/4')),
                'volume' => (float) $activity->getAlphaTabSetting('default_volume', 0.5),
                'count_in_bars' => max(0, (int) $item->count_in_bars),
            ];
        })->values()->all();

        $this->completedSegments = [];
        $this->running = true;
        $this->timerActive = true;
    }

    public function stopTimer(): void
    {
        $this->endRun();
        $this->dispatch('stop-timer');
        session()->flash('message', 'Routine stopped.');
    }

    /**
     * Called by the client when playback has moved past an item of the combined score.
     */
    public function itemCompleted(int $index): void
    {
        $segment = $this->routineSegments[$index] ?? null;

        if (! $this->running || ! $segment || in_array($index, $this->completedSegments, true)) {
            return;
        }

        $this->completedSegments[] = $index;

        if (Auth::check()) {
            try {
                Auth::user()->entries()->create([
                    'activity_id' => $segment['activity_id'],
                    'duration' => RoutineItem::minutesForBars($segment['bars'], $segment['time_signature'], $segment['tempo']),
                    'date' => now()->format('Y-m-d'),
                ]);
            } catch (\Exception $e) {
                session()->flash('error', 'Failed to save session: '.$e->getMessage());
            }
        }

        if (count($this->completedSegments) === count($this->routineSegments)) {
            $this->endRun();
            $this->dispatch('play-notification-sound');
            session()->flash('message', 'Routine complete!');
        }
    }

    protected function endRun(): void
    {
        $this->running = false;
        $this->timerActive = false;
        $this->routineSegments = [];
        $this->completedSegments = [];
    }

    protected function selectedRoutine(): ?Routine
    {
        return $this->selectedRoutineId ? $this->findViewableRoutine($this->selectedRoutineId) : null;
    }

    /**
     * Own routines or shared (user_id IS NULL) ones; only own routines may be changed.
     */
    protected function findViewableRoutine(int $id): ?Routine
    {
        return Routine::whereKey($id)
            ->where(function ($q) {
                $q->where('user_id', Auth::id())->orWhereNull('user_id');
            })
            ->first();
    }

    protected function findRoutine(int $id): ?Routine
    {
        return Auth::user()?->routines()->find($id);
    }

    protected function findItem(int $itemId): ?RoutineItem
    {
        if (! Auth::check()) {
            return null;
        }

        return RoutineItem::whereKey($itemId)
            ->whereIn('routine_id', Auth::user()->routines()->select('id'))
            ->first();
    }

    /**
     * @return Collection<int, RoutineItem>
     */
    protected function runItems(): Collection
    {
        return $this->selectedRoutine()?->items()->with('activity')->get() ?? collect();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, Activity>
     */
    protected function availableActivities(): \Illuminate\Database\Eloquent\Collection
    {
        return Activity::with('goal')
            ->where(function ($q) {
                $q->where('user_id', Auth::id())->orWhereNull('user_id');
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Tempo of the first item, which pre-fills the start tempo.
     */
    protected function defaultTempo(): int
    {
        $first = $this->runItems()->first();

        return (int) ($first?->tempo ?: $first?->activity->getAlphaTabSetting('default_tempo', 120) ?: 120);
    }

    public function render(): View
    {
        $routine = $this->selectedRoutine();

        if ($this->startTempoRoutineId !== $this->selectedRoutineId) {
            $this->startTempoRoutineId = $this->selectedRoutineId;
            $this->startTempoEdited = false;
        }

        if (! $this->startTempoEdited) {
            $this->startTempo = $routine ? $this->defaultTempo() : null;
        }

        return view('livewire.practice-routine', [
            'routines' => Routine::where(function ($q) {
                $q->where('user_id', Auth::id())->orWhereNull('user_id');
            })->get()->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'routine' => $routine,
            'items' => $routine ? $routine->items()->with('activity')->get() : collect(),
            'activities' => $this->availableActivities(),
        ])->layout('layouts.app');
    }
}

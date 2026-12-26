<div>
    <div class="py-8">
        <div class="mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session()->has('message'))
                <div class="px-4 py-3 bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 rounded-lg">
                    {{ session('message') }}
                </div>
            @endif
            @if (session()->has('error'))
                <div class="px-4 py-3 bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            @if ($timerActive)
                {{-- One continuous score for the whole routine --}}
                <div wire:key="routine-run">
                    <div x-data="routineTimerData($wire)" x-init="init()">
                        <div
                            class="bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700 p-6">
                            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                                {{ $routine?->name }} — <span x-text="currentIndex + 1"></span> / <span
                                    x-text="segments.length"></span>
                            </h2>
                            <div class="text-center">
                                <div class="mb-6 p-4 bg-white dark:bg-gray-700 rounded-lg">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-1">Now practising:
                                    </p>
                                    <p class="text-lg text-blue-600 dark:text-blue-400 font-semibold"
                                        x-text="current.name"></p>
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                        Bar <span x-text="Math.min(currentBar + 1, current.bars)"></span> / <span
                                            x-text="current.bars"></span>
                                        · <span x-text="current.tempo"></span> bpm · <span
                                            x-text="current.time_signature"></span>
                                    </p>
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-2" x-show="upcoming">
                                        Up next: <span x-text="upcoming?.name"></span>
                                    </p>
                                </div>

                                <div class="mt-4 border-t pt-4 border-purple-200 dark:border-purple-700 text-left">
                                    {{-- Count-in / metronome --}}
                                    <div class="flex items-center justify-between mb-2 text-sm">
                                        <span x-show="countingIn" x-cloak class="font-semibold text-blue-600 dark:text-blue-400">Count-in…</span>
                                        <span x-show="!countingIn"></span>
                                        <button type="button" @click="toggleMetronome()"
                                            class="px-3 py-1 rounded-md border text-gray-700 dark:text-gray-200 border-gray-300 dark:border-gray-600"
                                            :class="metronomeOn ? 'bg-blue-100 dark:bg-blue-900/40' : ''">
                                            Metronome: <span x-text="metronomeOn ? 'On' : 'Off'"></span>
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-3 mb-2 text-sm">
                                        <button type="button" @click="togglePlay()"
                                            class="px-3 py-1 rounded-md border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200"
                                            x-text="playing ? '⏸ Pause' : '▶ Play'"></button>
                                        <label class="flex items-center gap-2 text-gray-700 dark:text-gray-200">Volume
                                            <input type="range" min="0" max="1" step="0.05" :value="volume"
                                                @input="setVolume($event.target.value)">
                                        </label>
                                    </div>
                                    <div class="at-wrap">
                                        <div class="at-viewport">
                                            <div wire:ignore id="alphaTab-container"
                                                class="w-full relative overflow-x-auto h-full max-h-min min-h-[200px] bg-white">
                                            </div>
                                        </div>
                                    </div>
                                    <ul class="mt-4 divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                                        <template x-for="(segment, i) in segments" :key="i">
                                            <li>
                                                <button type="button" @click="jumpTo(i)"
                                                    class="w-full flex justify-between px-3 py-2 text-left text-gray-900 dark:text-white hover:bg-blue-100 dark:hover:bg-blue-900/40"
                                                    :class="i === currentIndex ? 'bg-blue-100 dark:bg-blue-900/40 font-semibold' : ''">
                                                    <span x-text="`${i + 1}. ${segment.name}`"></span>
                                                    <span class="text-gray-500 dark:text-white"
                                                        x-text="`${segment.bars} bars · ${segment.tempo} bpm`"></span>
                                                </button>
                                            </li>
                                        </template>
                                    </ul>
                                </div>

                                <button @click="stopTimer()"
                                    class="w-full mt-6 px-6 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 font-medium">
                                    Stop Routine
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            @else
                <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                    <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100 mb-4">Practice Routine</h1>

                    @auth
                    <form wire:submit="createRoutine" class="flex gap-2 mb-4">
                        <input wire:model="newRoutineName" type="text" placeholder="New routine name"
                            class="flex-1 border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white">
                        <button type="submit"
                            class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Create</button>
                    </form>
                    @error('newRoutineName')
                        <p class="text-sm text-red-600 mb-2">{{ $message }}</p>
                    @enderror
                    @endauth

                    <div class="flex flex-wrap gap-2">
                        @forelse ($routines as $r)
                            <div class="flex items-center" wire:key="routine-{{ $r->id }}">
                                <a href="{{ route('practice-routine', $r->id) }}" wire:navigate
                                    class="px-3 py-1 {{ $r->isShared() ? 'rounded-md' : 'rounded-l-md' }} border {{ $selectedRoutineId === $r->id ? 'bg-blue-600 text-white border-blue-600' : 'bg-white dark:bg-gray-700 text-gray-800 dark:text-gray-200 border-gray-300 dark:border-gray-600' }}">
                                    {{ $r->name }}
                                    @if ($r->isShared())
                                        <span class="ml-1 text-xs opacity-70">(shared)</span>
                                    @endif
                                </a>
                                @unless ($r->isShared())
                                    <button wire:click="deleteRoutine({{ $r->id }})"
                                        wire:confirm="Delete this routine?"
                                        class="px-2 py-1 rounded-r-md border border-l-0 border-gray-300 dark:border-gray-600 text-red-600 bg-white dark:bg-gray-700">✕</button>
                                @endunless
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No routines yet. Create one above.</p>
                        @endforelse
                    </div>
                </div>

                @if ($routine)
                    <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">{{ $routine->name }}</h2>
                            @if ($routine->isShared() && auth()->check())
                                <button wire:click="copyRoutine({{ $routine->id }})"
                                    class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-md text-sm text-gray-700 dark:text-gray-300">Copy
                                    to my routines</button>
                            @endif
                        </div>

                        <ul class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($items as $item)
                                <li class="py-2" wire:key="item-{{ $item->id }}">
                                    @if ($editingItemId === $item->id)
                                        <div class="grid grid-cols-2 md:grid-cols-5 gap-2 items-end">
                                            <div class="col-span-2">
                                                <label class="text-xs text-gray-500">Activity</label>
                                                <select wire:model="editingActivityId"
                                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                                                    @foreach ($activities as $activity)
                                                        <option value="{{ $activity->id }}">
                                                            {{ $activity->hasAlphaTab() ? '🎼 ' : '' }}[{{ $activity->goal->name }}]
                                                            {{ $activity->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-500">Bars</label>
                                                <input wire:model="editingBars" type="number" min="1" max="500"
                                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-500">Tempo</label>
                                                <input wire:model="editingTempo" type="number" min="40" max="240"
                                                    placeholder="default"
                                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-500">Time Sig.</label>
                                                <select wire:model="editingTimeSignature"
                                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                                                    <option value="">default</option>
                                                    @foreach (\App\Livewire\PracticeRoutine::timeSignatures() as $sig)
                                                        <option value="{{ $sig }}">{{ $sig }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        @foreach (['editingActivityId', 'editingBars', 'editingTempo', 'editingTimeSignature'] as $field)
                                            @error($field)
                                                <p class="text-sm text-red-600">{{ $message }}</p>
                                            @enderror
                                        @endforeach
                                        <div class="flex gap-2 mt-2">
                                            <button wire:click="updateItem"
                                                class="px-3 py-1 bg-blue-600 text-white rounded-md hover:bg-blue-700 text-sm">Save</button>
                                            <button wire:click="cancelEditItem"
                                                class="px-3 py-1 border border-gray-300 dark:border-gray-600 rounded-md text-sm text-gray-700 dark:text-gray-300">Cancel</button>
                                        </div>
                                    @else
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="text-sm text-gray-800 dark:text-gray-200">
                                                <span class="font-medium">{{ $item->activity->name }}</span>
                                                <span class="text-gray-500">
                                                    · {{ $item->bars }} bars
                                                    @if ($item->tempo)
                                                        · {{ $item->tempo }} bpm
                                                    @endif
                                                    @if ($item->time_signature)
                                                        · {{ $item->time_signature }}
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="flex gap-1 shrink-0" @if ($routine->isShared()) hidden @endif>
                                                <button wire:click="editItem({{ $item->id }})" class="px-2"
                                                    title="Edit">✎</button>
                                                <button wire:click="moveItem({{ $item->id }}, 'up')"
                                                    class="px-2">↑</button>
                                                <button wire:click="moveItem({{ $item->id }}, 'down')"
                                                    class="px-2">↓</button>
                                                <button wire:click="removeItem({{ $item->id }})"
                                                    class="px-2 text-red-600">✕</button>
                                            </div>
                                        </div>
                                    @endif
                                </li>
                            @empty
                                <li class="py-2 text-sm text-gray-500">No activities yet. Add one below.</li>
                            @endforelse
                        </ul>

                        @unless ($routine->isShared())
                        <div
                            class="grid grid-cols-2 md:grid-cols-5 gap-2 items-end border-t pt-4 border-gray-200 dark:border-gray-700">
                            <div class="col-span-2">
                                <label class="text-xs text-gray-500">Activity</label>
                                <select wire:model="itemActivityId"
                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                                    <option value="">Select…</option>
                                    @foreach ($activities as $activity)
                                        <option value="{{ $activity->id }}">
                                            {{ $activity->hasAlphaTab() ? '🎼 ' : '' }}[{{ $activity->goal->name }}]
                                            {{ $activity->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">Bars</label>
                                <input wire:model="itemBars" type="number" min="1" max="500"
                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">Tempo</label>
                                <input wire:model="itemTempo" type="number" min="40" max="240"
                                    placeholder="default"
                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                            </div>
                            <div>
                                <label class="text-xs text-gray-500">Time Sig.</label>
                                <select wire:model="itemTimeSignature"
                                    class="w-full border-gray-300 dark:border-gray-600 rounded-md dark:bg-gray-600 dark:text-white text-sm">
                                    <option value="">default</option>
                                    @foreach (\App\Livewire\PracticeRoutine::timeSignatures() as $sig)
                                        <option value="{{ $sig }}">{{ $sig }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        @foreach (['itemActivityId', 'itemBars', 'itemTempo', 'itemTimeSignature'] as $field)
                            @error($field)
                                <p class="text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        @endforeach

                        @endunless

                        <div class="flex gap-2">
                            @unless ($routine->isShared())
                                <button wire:click="addItem"
                                    class="px-4 py-2 bg-gray-700 text-white rounded-md hover:bg-gray-800">Add
                                    activity</button>
                            @endunless
                            @if ($items->isNotEmpty())
                                <label class="flex items-center gap-1 text-sm text-gray-700 dark:text-gray-300">Tempo
                                    <input type="number" wire:model="startTempo" min="20" max="300" step="1"
                                        class="w-20 rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-600 dark:text-white text-sm">bpm</label>
                                <button wire:click="startRoutine"
                                    class="px-4 py-2 bg-green-600 text-white rounded-md hover:bg-green-700">Start
                                    routine</button>
                            @endif
                        </div>
                    </div>
                @endif
            @endif
        </div>
    </div>
</div>

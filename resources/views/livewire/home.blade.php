<div>
    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Flash messages --}}
            @if (session()->has('message'))
                <div class="mb-6 px-4 py-3 bg-green-100 dark:bg-green-900 text-green-700 dark:text-green-300 rounded-lg">
                    {{ session('message') }}
                </div>
            @endif
            @if (session()->has('error'))
                <div class="mb-6 px-4 py-3 bg-red-100 dark:bg-red-900 text-red-700 dark:text-red-300 rounded-lg">
                    {{ session('error') }}
                </div>
            @endif

            @if ($timerReady)
                {{-- Ready to start --}}
                <div
                    class="mx-auto max-w-xl bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700 p-6 text-center">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Practice Timer</h2>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Ready to practise:</p>
                    <p class="text-lg text-blue-600 dark:text-blue-400 font-semibold mb-6">{{ $selectedActivityName }}</p>
                    @if ($hasAlphaTab)
                        <div class="mb-6 grid grid-cols-2 gap-3 text-left">
                            <div>
                                <label class="text-xs text-gray-500">Session length</label>
                                <select wire:model.live="timerMode"
                                    class="w-full border rounded px-2 py-1 dark:bg-gray-600 dark:text-white text-sm">
                                    <option value="duration">Duration</option>
                                    <option value="bars">Bars</option>
                                </select>
                            </div>
                            @if ($timerMode === 'bars')
                                <div>
                                    <label class="text-xs text-gray-500">Bars</label>
                                    <input wire:model.live="timerBars" type="number" min="1" max="500"
                                        class="w-full border rounded px-2 py-1 dark:bg-gray-600 dark:text-white text-sm">
                                </div>
                            @else
                                <div>
                                    <label class="text-xs text-gray-500">Duration (min)</label>
                                    <input wire:model.live="timerDuration" type="number" min="1" max="240"
                                        class="w-full border rounded px-2 py-1 dark:bg-gray-600 dark:text-white text-sm">
                                </div>
                            @endif
                        </div>
                    @endif
                    <button wire:click="startTimer"
                        class="w-full px-6 py-2 bg-green-600 text-white rounded-md hover:bg-green-700 font-medium">
                        Start Timer
                    </button>
                    <button wire:click="cancelSelection"
                        class="w-full mt-3 px-6 py-2 text-gray-600 dark:text-gray-300 hover:underline">
                        Back to list
                    </button>
                </div>
            @elseif (!$timerActive)
                @if (! $goal)
                    {{-- Goal cards --}}
                    <div class="mb-6">
                        <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Choose a Goal</h1>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Pick a goal to see its activities.</p>
                    </div>

                    @if ($goals->isEmpty())
                        <div class="text-center py-16 text-gray-500 dark:text-gray-400">
                            No goals available yet.
                        </div>
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($goals as $availableGoal)
                                <a href="{{ route('home.goal', $availableGoal->id) }}" wire:navigate wire:key="goal-{{ $availableGoal->id }}"
                                    class="text-left p-5 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 hover:border-blue-400 dark:hover:border-blue-500 hover:shadow-md transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 truncate">
                                        {{ $availableGoal->name }}
                                    </h3>
                                    @if ($availableGoal->description)
                                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400 line-clamp-2">
                                            {{ $availableGoal->description }}
                                        </p>
                                    @endif
                                    <p class="mt-3 text-xs text-blue-600 dark:text-blue-400">
                                        {{ trans_choice('{1} :count activity|[2,*] :count activities', $availableGoal->activities_count) }}
                                    </p>
                                </a>
                            @endforeach
                        </div>
                    @endif

                    @if ($routines->isNotEmpty())
                        {{-- Routine cards --}}
                        <div class="mt-16 mb-6">
                            <h2 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Choose a Routine</h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Or pick a ready-made routine to practise.</p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($routines as $availableRoutine)
                                <a href="{{ route('practice-routine', ['routine' => $availableRoutine->id]) }}" wire:navigate
                                    class="block text-left p-5 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 hover:border-blue-400 dark:hover:border-blue-500 hover:shadow-md transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 truncate">
                                        {{ $availableRoutine->name }}
                                    </h3>
                                    <p class="mt-3 text-xs text-blue-600 dark:text-blue-400">
                                        {{ trans_choice('{1} :count item|[0,*] :count items', $availableRoutine->items_count) }}
                                    </p>
                                </a>
                            @endforeach
                        </div>
                    @endif
                @else
                    {{-- Activity cards --}}
                    <div class="mb-6">
                        <a href="{{ route('home') }}" wire:navigate
                            class="text-sm text-blue-600 dark:text-blue-400 hover:underline">&larr; Back to goals</a>
                        <h1 class="mt-2 text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $goal->name }}</h1>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Choose an activity, then press Start Timer
                            to begin a 1-minute practice session.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($activities as $activity)
                            <button wire:click="selectActivity({{ $activity->id }})"
                                class="text-left p-5 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 hover:border-blue-400 dark:hover:border-blue-500 hover:shadow-md transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1 min-w-0">
                                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 truncate">
                                            {{ $activity->name }}
                                        </h3>
                                        @if ($activity->description)
                                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400 line-clamp-2">
                                                {{ $activity->description }}
                                            </p>
                                        @endif
                                    </div>
                                    @if ($activity->hasAlphaTab())
                                        <span class="ml-2 shrink-0 text-lg" title="Includes music notation">🎼</span>
                                    @endif
                                </div>
                            </button>
                        @endforeach
                    </div>
                @endif
            @else
                {{-- Active timer --}}
                <div wire:ignore>
                    <div x-data="timerComponentData($wire)" x-init="init()">
                        <div
                            class="mx-auto bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700 p-6">
                            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Practice Timer</h2>

                            <div class="text-center">
                                <div class="mb-6">
                                    <div class="text-4xl font-bold text-blue-600 dark:text-blue-400 mb-2"
                                        x-text="Math.floor(secondsRemaining / 60) + ':' + (secondsRemaining % 60).toString().padStart(2, '0')">
                                    </div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400"
                                        x-text="barsMode ? totalBars + ' bars' : 'Time remaining'">Time remaining</p>
                                </div>

                                <div class="mb-6 p-4 bg-white dark:bg-gray-700 rounded-lg">
                                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100 mb-1">Now
                                        practising:</p>
                                    <p class="text-lg text-blue-600 dark:text-blue-400 font-semibold">
                                        {{ $selectedActivityName }}
                                    </p>
                                </div>

                                {{-- AlphaTab container --}}
                                @if ($hasAlphaTab)
                                    <div class="mt-4 border-t pt-4 border-purple-200 dark:border-purple-700 text-left">
                                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                            AlphaTab Exercise</h3>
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
                                        <div class="at-wrap">
                                            <div class="at-viewport">
                                                <div wire:ignore id="alphaTab-container"
                                                    class="w-full relative overflow-x-auto h-full max-h-min min-h-[200px] bg-white">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-3 grid grid-cols-3 gap-2">
                                            <div>
                                                <label class="text-xs text-gray-500">Tempo</label>
                                                <input wire:model.live="alphaTabTempo" type="number" min="40"
                                                    max="240"
                                                    class="w-full border rounded px-2 py-1 dark:bg-gray-600 dark:text-white text-sm">
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-500">Volume</label>
                                                <input wire:model.live="alphaTabVolume" type="range" min="0"
                                                    max="1" step="0.01" class="w-full">
                                            </div>
                                            <div>
                                                <label class="text-xs text-gray-500">Time Sig.</label>
                                                <select wire:model.live="alphaTabTimeSignature"
                                                    class="w-full border rounded px-2 py-1 dark:bg-gray-600 dark:text-white text-sm">
                                                    <option value="2/4">2/4</option>
                                                    <option value="3/4">3/4</option>
                                                    <option value="4/4">4/4</option>
                                                    <option value="6/8">6/8</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <button @click="stopTimer()"
                                    class="w-full mt-6 px-6 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 font-medium">
                                    Stop Timer
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            @endif

        </div>
    </div>
</div>

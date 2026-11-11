<div>
    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">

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

            @if (!$timerActive)
                {{-- Activity cards --}}
                <div class="mb-6">
                    <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Choose an Activity</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Click any activity to start a 1-minute
                        practice session.</p>
                </div>

                @if ($activities->isEmpty())
                    <div class="text-center py-16 text-gray-500 dark:text-gray-400">
                        No activities available yet.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($activities as $activity)
                            <button wire:click="selectActivity({{ $activity->id }})"
                                class="text-left p-5 bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 hover:border-blue-400 dark:hover:border-blue-500 hover:shadow-md transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-medium text-blue-600 dark:text-blue-400 uppercase tracking-wide truncate">
                                            {{ $activity->goal->name ?? '—' }}
                                        </p>
                                        <h3 class="mt-1 text-base font-semibold text-gray-900 dark:text-gray-100 truncate">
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
                            class="max-w-md mx-auto bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-700 p-6">
                            <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Practice Timer</h2>

                            <div class="text-center">
                                <div class="mb-6">
                                    <div class="text-4xl font-bold text-blue-600 dark:text-blue-400 mb-2"
                                        x-text="Math.floor(secondsRemaining / 60) + ':' + (secondsRemaining % 60).toString().padStart(2, '0')">
                                    </div>
                                    <p class="text-sm text-gray-600 dark:text-gray-400">Time remaining</p>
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
                                    <div
                                        class="mt-4 border-t pt-4 border-purple-200 dark:border-purple-700 text-left">
                                        <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">
                                            AlphaTab Exercise</h3>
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

                        {{-- Countdown overlay --}}
                        <div x-show="showCountdown" x-cloak x-transition.opacity
                            class="fixed inset-0 z-50 flex items-center justify-center bg-black/70">
                            <div class="text-center select-none">
                                <div x-text="countdownNumber > 0 ? countdownNumber : 'GO!'"
                                    class="text-8xl md:text-9xl font-bold text-white drop-shadow-lg"></div>
                                <p class="mt-4 text-white text-lg tracking-widest uppercase">Get Ready</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</div>

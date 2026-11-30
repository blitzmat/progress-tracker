window.timerComponentData = function ($wire) {
    return {
        timerActive: true,
        barsMode: false,
        totalBars: 0,
        secondsRemaining: 0,
        interval: null,

        hasAlphaTab: $wire.entangle('hasAlphaTab'),
        alphaTabTex: $wire.entangle('alphaTabTex'),
        alphaTabTempo: $wire.entangle('alphaTabTempo'),
        alphaTabVolume: $wire.entangle('alphaTabVolume'),
        alphaTabTimeSignature: $wire.entangle('alphaTabTimeSignature'),

        countingIn: false,
        metronomeOn: true,
        hasRenderedAlphaTab: false,

        async init() {
            if (this.initialized) return;
            this.initialized = true;

            this.barsMode = this.hasAlphaTab && this.$wire.get('timerMode') === 'bars';
            this.totalBars = this.barsMode ? Number(this.$wire.get('timerBars')) || 0 : 0;
            this.secondsRemaining = this.barsMode
                ? Math.ceil(this.totalBars * this.barSeconds())
                : this.$wire.get('timerDuration') * 60 || 0;

            if (this.hasAlphaTab) {
                try {
                    // don't block the timer forever if the player never becomes ready
                    await Promise.race([
                        this.renderAlphaTab(),
                        new Promise(resolve => setTimeout(resolve, 15000)),
                    ]);
                } catch (e) {
                    console.error('[AlphaTab] Failed to initialize:', e);
                }
                this.startTimers();
            } else {
                this.startTimers();
            }

            this.$wire.$on('stop-timer', () => this.cleanUp());

            this.$watch('alphaTabTempo', value => {
                const api = window.alphaTabEngine?.api;
                if (api) api.playbackSpeed = value / 120;
            });

            this.$watch('alphaTabVolume', value => {
                const api = window.alphaTabEngine?.api;
                if (api) api.masterVolume = value;
            });

        },

        async renderAlphaTab() {
            if (!this.hasAlphaTab || this.hasRenderedAlphaTab) return;

            this.hasRenderedAlphaTab = true;

            const settings = {
                tex: this.alphaTabTex,
                tempo: this.alphaTabTempo,
                volume: this.alphaTabVolume,
                timeSignature: this.alphaTabTimeSignature,
                durationSeconds: this.barsMode ? 0 : this.secondsRemaining,
                bars: this.barsMode ? this.totalBars : 0,
            };

            await window.alphaTabEngine.render(
                '#alphaTab-container',
                settings
            );
        },

        barSeconds() {
            const [num, den] = (this.alphaTabTimeSignature || '4/4').split('/').map(Number);
            return (num * (4 / den) * 60) / this.alphaTabTempo;
        },

        finish() {
            this.cleanUp();
            this.$wire.dispatch('timer-completed');
        },

        toggleMetronome() {
            this.metronomeOn = !this.metronomeOn;
            window.alphaTabEngine?.setMetronome(this.metronomeOn);
        },

        startTimers() {
            this.clearIntervals();

            const startClock = () => {
                this.countingIn = false;

                if (!this.barsMode) {
                    this.interval = setInterval(() => {
                        this.secondsRemaining--;

                        if (this.secondsRemaining <= 0) {
                            this.finish();
                        }
                    }, 1000);
                }
            };

            if (!this.hasAlphaTab) {
                startClock();
                return;
            }

            const engine = window.alphaTabEngine;
            // session ends when the generated bars finish playing
            if (this.barsMode) engine.onFinished = () => this.finish();
            // the clock only runs once the count-in is over
            engine.onFirstBeat = startClock;
            engine.metronomeOn = this.metronomeOn;
            this.countingIn = true;

            // ONLY PLAY HERE
            engine.playOnce(this.alphaTabVolume);
        },

        stopTimer() {
            this.$wire.stopTimer();
        },

        cleanUp() {
            if (this.cleanedUp) return;
            this.cleanedUp = true;

            this.clearIntervals();
            const api = window.alphaTabEngine?.api;
            if (api) {
                api.pause();
            }
            window.alphaTabEngine?.destroy();
            this.timerActive = false;
        },

        clearIntervals() {
            if (this.interval) {
                clearInterval(this.interval);
                this.interval = null;
            }
        },

        destroy() {
            this.cleanUp();
        },
    };
};

// One continuous AlphaTab score for a whole routine; Livewire is only told when each item has finished.
window.routineTimerData = function ($wire) {
    return {
        timerActive: true,
        segments: [],
        starts: [],
        currentIndex: 0,
        currentBar: 0,
        finishedCount: 0,
        lastBar: -1,
        totalBars: 0,

        countingIn: false,
        metronomeOn: true,
        playing: false,
        volume: 0.5,
        cleanedUp: false,

        get current() {
            return this.segments[this.currentIndex] ?? {};
        },

        get upcoming() {
            return this.segments[this.currentIndex + 1] ?? null;
        },

        async init() {
            if (this.initialized) return;
            this.initialized = true;

            this.segments = JSON.parse(JSON.stringify($wire.get('routineSegments') ?? []));

            console.log('ROUTINE INIT', this.segments);

            if (this.segments.length === 0) return;

            let offset = 0;
            this.starts = this.segments.map((segment) => {
                const start = offset;
                offset += (segment.count_in_bars || 0) + segment.bars;
                return start;
            });
            this.totalBars = offset;

            $wire.$on('stop-timer', () => this.cleanUp());

            try {
                // don't block the routine forever if the player never becomes ready
                await Promise.race([
                    window.alphaTabEngine.renderSequence('#alphaTab-container', this.segments),
                    new Promise(resolve => setTimeout(resolve, 15000)),
                ]);
            } catch (e) {
                console.error('[AlphaTab] Failed to initialize:', e);
                const container = document.querySelector('#alphaTab-container');
                if (container) {
                    container.textContent = 'Could not render the routine notation. See the console for details.';
                }
            }

            this.play();
        },

        togglePlay() {
            window.alphaTabEngine?.playPause();
        },

        setVolume(value) {
            this.volume = Number(value);
            window.alphaTabEngine?.setVolume(this.volume);
        },

        // Skipped items are not logged; going back never re-logs finished ones
        jumpTo(index) {
            if (this.cleanedUp || !this.segments[index]) return;
            this.finishedCount = Math.max(this.finishedCount, index);
            this.currentIndex = index;
            this.currentBar = 0;
            this.countingIn = false;
            window.alphaTabEngine?.seekToBar(this.starts[index]);
            if (!this.playing) window.alphaTabEngine?.play();
        },

        toggleMetronome() {
            this.metronomeOn = !this.metronomeOn;
            window.alphaTabEngine?.setMetronome(this.metronomeOn);
        },

        play() {
            if (this.cleanedUp) return;

            const engine = window.alphaTabEngine;
            this.countingIn = true;
            engine.metronomeOn = this.metronomeOn;
            engine.onFirstBeat = () => {
                this.countingIn = false;
            };
            engine.onPlayState = (playing) => {
                this.playing = playing;
            };
            engine.onBarChanged = (bar) => this.onBar(bar);
            engine.onFinished = () => {
                // a stop before the last bar means the player quit early; keep the score visible instead of tearing it down
                if (this.lastBar < this.totalBars - 1) {
                    console.warn('[Routine] playback ended early at bar', this.lastBar, 'of', this.totalBars);
                    return;
                }
                this.completeThrough(this.segments.length - 1);
            };
            this.volume = this.segments.find(s => s.volume)?.volume ?? 0.5;
            engine.playOnce(this.volume);
        },

        onBar(bar) {
            this.lastBar = Math.max(this.lastBar, bar);
            let index = this.currentIndex;
            while (index + 1 < this.segments.length && bar >= this.starts[index + 1]) {
                index++;
            }
            while (index > 0 && bar >= 0 && bar < this.starts[index]) {
                index--;
            }

            const leadIn = this.segments[index].count_in_bars || 0;
            this.currentBar = Math.max(0, bar - this.starts[index] - leadIn);
            this.countingIn = bar >= 0 && bar < this.starts[index] + leadIn;

            if (index > this.currentIndex) {
                this.completeThrough(index - 1);
            }
            this.currentIndex = index;
        },

        // Reports every item up to and including `last` that has not been reported yet
        completeThrough(last) {
            while (this.finishedCount <= last) {
                const index = this.finishedCount++;
                $wire.itemCompleted(index);
            }

            if (this.finishedCount >= this.segments.length) {
                this.cleanUp();
            }
        },

        stopTimer() {
            $wire.stopTimer();
        },

        cleanUp() {
            if (this.cleanedUp) return;
            this.cleanedUp = true;
            console.trace('[Routine] cleanUp');

            window.alphaTabEngine?.api?.pause();
            window.alphaTabEngine?.destroy();
            this.timerActive = false;
        },

        destroy() {
            this.cleanUp();
        },
    };
};

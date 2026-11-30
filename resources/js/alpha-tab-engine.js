import * as alphaTab from '@coderline/alphatab';

console.log('alphaTabEngine loaded');

const engine = {
    api: null,
    _playRequested: false,   // prevents duplicate play calls
    _playerReady: false,     // true once playerReady has fired
    onFinished: null,        // called when playback reaches the end of the score
    onBarChanged: null,      // called with the (zero-based) bar index being played; negative while counting in
    onFirstBeat: null,       // called once the count-in is over and the real score starts
    onPlayState: null,       // called with true/false when playback starts or pauses
    metronomeOn: true,
    _started: false,
    leadInBars: new Set(),   // zero-based real-score bars that are count-ins before a routine item
    countInBars: 1,          // silent rest bars prepended to the score; AlphaTab adds its own bar of clicks on top

    // One rest bar per count-in bar
    countInTex(timeSignature) {
        const [num, den] = (timeSignature || '4/4').split('/').map(Number);
        const bar = `:${den} ` + Array(num).fill('r').join(' ');
        return Array(this.countInBars).fill(`${bar} |`).join(' ');
    },

    secondsPerBar(settings) {
        const [num, den] = (settings.timeSignature || '4/4').split('/').map(Number);
        return (num * (4 / den) * 60) / settings.tempo;
    },

    // Builds the tex body: exactly `bars` bars, or enough repeats to cover `durationSeconds` (+1 repeat margin)
    buildBody(settings) {
        const base = settings.tex.trim().replace(/\|\s*$/, '').trim();
        const unit = base.split('|').map(b => b.trim()).filter(b => b !== '');
        if (unit.length === 0) return settings.tex;

        if (settings.bars) {
            const out = [];
            for (let i = 0; i < settings.bars; i++) out.push(unit[i % unit.length]);
            return out.join(' | ') + ' |';
        }

        if (!settings.durationSeconds) return settings.tex;

        const repeats = Math.ceil(settings.durationSeconds / (unit.length * this.secondsPerBar(settings))) + 1;
        return Array(repeats).fill(unit.join(' | ')).join(' | ') + ' |';
    },

    // Builds one continuous score from consecutive segments: { tex|null, bars, tempo, timeSignature }.
    // Each segment sets its own tempo/time signature on its first bar; segments without notation become rests.
    // A segment with `count_in_bars` gets that many silent, clicking rest bars in front of it (score bars after the start count-in).
    buildSequenceTex(segments) {
        this.leadInBars = new Set();
        let scoreBar = 0;

        const bars = segments.map((segment, index) => {
            // the first segment's tempo lives in the score header, later ones are set on their first bar
            const timeSignature = segment.time_signature || segment.timeSignature || '4/4';
            const [num, den] = timeSignature.split('/').map(Number);
            const meta = `${index === 0 ? '' : `\\tempo ${segment.tempo} `}\\ts ${num} ${den}`;
            const tex = (segment.tex || '').trim();
            const rest = `:${den} ` + Array(num).fill('r').join(' ');
            const leadIn = Math.max(0, Number(segment.count_in_bars) || 0);

            const leadInTex = Array.from({ length: leadIn }, (_, i) => {
                this.leadInBars.add(scoreBar + i);
                return i === 0 ? `${meta} ${rest}` : rest;
            });
            scoreBar += leadIn + segment.bars;
            const withLeadIn = (body) => [...leadInTex, body].join(' | ');

            if (tex === '') {
                return withLeadIn(Array.from({ length: segment.bars }, (_, i) => (i === 0 && leadIn === 0 ? `${meta} ${rest}` : rest)).join(' | '));
            }

            const unit = this.buildBody({ tex, bars: segment.bars, tempo: segment.tempo, timeSignature })
                .replace(/\|\s*$/, '')
                .split('|')
                .map(b => b.trim());
            // bars inherit their note value from earlier bars, so restate it for the segment's first bar
            const firstDuration = tex.match(/:\d+/)?.[0];
            // bars also inherit the count-in's note value, so fall back to the alphaTex default (quarter)
            const first = unit[0].startsWith(':') ? unit[0] : `${firstDuration ?? ':4'} ${unit[0]}`;
            unit[0] = `${meta} ${first}`;

            return withLeadIn(unit.join(' | '));
        });

        const first = segments[0].time_signature || segments[0].timeSignature || '4/4';

        return `\\tempo ${segments[0].tempo} \\track "Guitar" \\staff \\ts ${first.replace('/', ' ')} ${this.countInTex(first)} ${bars.join(' | ')} |`;
    },

    async render(container, settings) {
        console.log('RENDER CALLED');

        this.leadInBars = new Set();

        const body = this.buildBody(settings);
        const timeSignature = settings.timeSignature || '4/4';
        const tex = `\\tempo ${settings.tempo} \\track "Guitar" \\staff \\ts ${timeSignature.replace('/', ' ')} ${this.countInTex(timeSignature)} ${body.startsWith(':') ? '' : ':4 '}${body}`;

        return this.mount(container, tex);
    },

    async renderSequence(container, segments) {
        const tex = this.buildSequenceTex(segments);
        console.log('ROUTINE TEX', tex);

        return this.mount(container, tex);
    },

    async mount(container, tex) {
        // destroy old instance completely
        this.destroy();
        this._started = false;

        const containerEl = document.querySelector(container);
        if (!containerEl) return;

        this.api = new alphaTab.AlphaTabApi(containerEl, {
            core: {
                engine: 'html5',            // required for audio
            },
            display: {
                layoutMode: 'Horizontal',
                staveProfile: 'Default',
            },
            player: {
                enablePlayer: true,
                enableCursor: true,
                soundFont: '/font/sonivox.sf2',
                scrollElement: containerEl,   // ← this makes the cursor move
            },
            fontDirectory: window.location.origin + '/font/',
        });

        return new Promise((resolve, reject) => {
            // notation rendered
            this.api.renderFinished.on(() => {
                console.log('RENDER FINISHED', {
                    width: containerEl.offsetWidth,
                    height: containerEl.offsetHeight,
                    children: containerEl.childElementCount,
                    canvases: containerEl.querySelectorAll('canvas, svg').length,
                });
            });

            // audio/player fully ready (soundfont decoded + score loaded)
            this.api.playerReady.on(() => {
                console.log('PLAYER READY');
                this._playerReady = true;
                resolve();
            });

            this.api.playerFinished.on(() => {
                if (this.onFinished) this.onFinished();
            });

            this.api.playedBeatChanged.on((beat) => {
                const bar = beat.voice.bar.index - this.countInBars;

                if (bar >= 0 && !this._started) {
                    this._started = true;
                    if (this.onFirstBeat) this.onFirstBeat();
                }

                // lead-in bars between routine items always click, like the start count-in
                if (bar >= 0) {
                    this.api.metronomeVolume = this.metronomeOn || this.leadInBars.has(bar) ? 1 : 0;
                }

                if (this.onBarChanged) this.onBarChanged(bar);
            });

            this.api.soundFontLoad.on((args) => {
                console.log('SOUNDFONT LOADING', args);
            });

            this.api.playerStateChanged.on((s) => {
                console.log('PLAYER STATE:', s);
                if (this.onPlayState) this.onPlayState(s.state === 1);
            });

            this.api.error.on((error) => {
                console.error('[AlphaTab Error]', error);
                reject(error);
            });

            // IMPORTANT:
            // use tex() AFTER all listeners registered
            this.api.tex(tex);
        });
    },

    // Call this instead of play() – it waits for the player to be ready
    playOnce(volume) {
        console.log('playOnce called', 'api:', !!this.api, '_playRequested:', this._playRequested, '_playerReady:', this._playerReady);
        if (!this.api || this._playRequested) return;
        this._playRequested = true;

        this.api.masterVolume = volume ?? 0.8;
        // count-in bars always click; the metronome setting applies once the real score starts
        this.api.countInVolume = 1;
        this.api.metronomeVolume = 1;

        // If the player is already fully ready, start immediately
        if (this._playerReady) {
            this.api.play();
            return;
        }

        // Otherwise wait for the player to become ready
        const listener = () => {
            if (this.api) {
                this.api.play();
            }
        };
        this.api.playerReady.on(listener);
    },

    setMetronome(on) {
        this.metronomeOn = on;
        if (this.api && this._started) this.api.metronomeVolume = on ? 1 : 0;
    },

    playPause() {
        if (this.api) this.api.playPause();
    },

    setVolume(volume) {
        if (this.api) this.api.masterVolume = volume;
    },

    // Jumps playback to a zero-based bar of the real score (after the count-in)
    seekToBar(bar) {
        const masterBar = this.api?.score?.masterBars[bar + this.countInBars];
        if (!masterBar) return;
        this.api.tickPosition = masterBar.start;
        this._started = true;
    },

    // Basic controls
    play() {
        if (!this.api) return;
        if (!this.api.isPlaying) this.api.play();
    },

    stop() {
        if (!this.api) return;
        this.api.stop();
        this._playRequested = false;
    },

    destroy() {
        if (!this.api) return;
        this.api.destroy();
        this.api = null;
        this._playRequested = false;
        this._playerReady = false;
        this.onFinished = null;
        this.onBarChanged = null;
        this.onFirstBeat = null;
        this.onPlayState = null;
        this._started = false;
    },
};

window.alphaTabEngine = engine;

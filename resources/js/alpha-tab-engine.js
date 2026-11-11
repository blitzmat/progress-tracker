import * as alphaTab from '@coderline/alphatab';

console.log('alphaTabEngine loaded');

const engine = {
    api: null,
    _playRequested: false,   // prevents duplicate play calls
    _playerReady: false,     // true once playerReady has fired

    async render(container, settings) {
        console.log('RENDER CALLED');

        const tex = `\\tempo ${settings.tempo} \\track "Guitar" \\staff \\ts ${settings.timeSignature.replace('/', ' ')} ${settings.tex}`;

        // destroy old instance completely
        this.destroy();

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
                console.log('RENDER FINISHED');
            });

            // audio/player fully ready (soundfont decoded + score loaded)
            this.api.playerReady.on(() => {
                console.log('PLAYER READY');
                this._playerReady = true;
                resolve();
            });

            this.api.soundFontLoad.on((args) => {
                console.log('SOUNDFONT LOADING', args);
            });

            this.api.playerStateChanged.on((s) => {
                console.log('PLAYER STATE:', s);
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
    },
};

window.alphaTabEngine = engine;

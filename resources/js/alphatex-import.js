const STRING = '"(?:[^"\\\\]|\\\\.)*"|\'(?:[^\'\\\\]|\\\\.)*\'';
const GROUP = '\\([^)]*\\)|\\{[^}]*\\}';

// Directives the app controls itself (the engine adds its own track, staff, tempo and time signature).
const STRIPPED_DIRECTIVES = [
    new RegExp(`\\\\(?:title|subtitle|artist|album|words|music|copyright|tab|instructions|notices)\\b\\s*(?:${STRING})`, 'g'),
    new RegExp(`\\\\track\\b\\s*(?:(?:${STRING})\\s*)*(?:${GROUP})?`, 'g'),
    new RegExp(`\\\\staff\\b\\s*(?:${GROUP})?`, 'g'),
    new RegExp(`\\\\instrument\\b[ \\t]*(?:${GROUP}|[A-Za-z]+|\\d+)?`, 'g'),
    new RegExp(`\\\\tuning\\b\\s*(?:${GROUP}|(?:[A-Ga-g][#b]?\\d+[ \\t]*)+|[A-Za-z]+)`, 'g'),
    /\\capo\b[ \t]*\d+/g,
];

const COMMENTS = [/\/\*[\s\S]*?\*\//g, /\/\/[^\n]*/g];

function cleanBody(tex) {
    let body = tex;
    [...COMMENTS, ...STRIPPED_DIRECTIVES].forEach((pattern) => {
        body = body.replace(pattern, ' ');
    });

    // the tempo of the first bar is returned separately and set on the form; the time signature stays in the code
    const barEnd = body.indexOf('|');
    const first = (barEnd === -1 ? body : body.slice(0, barEnd))
        .replace(/\\tempo\b[ \t]*\d+(?:\.\d+)?(?:[ \t]*(?:"[^"]*"|\w+))?/g, ' ');

    return (first + (barEnd === -1 ? '' : body.slice(barEnd)))
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line !== '' && line !== '.')
        .join('\n');
}

/**
 * Converts a Guitar Pro or MusicXML file into alphaTex bars for the first staff of the first track.
 *
 * @param {File} file
 * @returns {Promise<{tex: string, tempo: number|null}>}
 */
window.importScoreAsAlphaTex = async function (file) {
    const alphaTab = await import('@coderline/alphatab');
    const settings = new alphaTab.Settings();

    let score;
    try {
        score = alphaTab.importer.ScoreLoader.loadScoreFromBytes(new Uint8Array(await file.arrayBuffer()), settings);
    } catch (error) {
        throw new Error('This file could not be read. Use a Guitar Pro (.gp3, .gp4, .gp5, .gp) or MusicXML file.');
    }

    if (!score.tracks.length || !score.tracks[0].staves.length) {
        throw new Error('This file does not contain any notation.');
    }

    const tempo = Math.round(score.tempo) || null;

    score.tracks = [score.tracks[0]];
    score.tracks[0].staves = [score.tracks[0].staves[0]];

    const tex = cleanBody(new alphaTab.exporter.AlphaTexExporter().exportToString(score, settings));

    // make sure the engine can parse what we hand back
    try {
        const importer = new alphaTab.importer.AlphaTexImporter();
        importer.initFromString(`\\track "Guitar" \\staff ${tex}`, settings);
        importer.readScore();
    } catch (error) {
        throw new Error('The notation in this file could not be converted to alphaTex. Edit the code by hand instead.');
    }

    if (tex === '') {
        throw new Error('This file does not contain any notation.');
    }

    return { tex, tempo };
};

window.alphaTexFileImport = function ($wire) {
    return {
        error: '',
        loading: false,

        async pick(event) {
            const input = event.target;
            const file = input.files[0];
            if (!file) {
                return;
            }

            this.error = '';
            this.loading = true;

            try {
                const { tex, tempo } = await window.importScoreAsAlphaTex(file);
                $wire.set('alphaTabTex', tex);
                if (tempo >= 40 && tempo <= 300) {
                    $wire.set('alphaTabTempo', tempo);
                }
            } catch (error) {
                this.error = error.message;
            } finally {
                this.loading = false;
                input.value = '';
            }
        },
    };
};

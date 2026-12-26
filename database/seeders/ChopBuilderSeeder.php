<?php

namespace Database\Seeders;

use App\Models\Activity;
use App\Models\Goal;
use App\Models\Routine;
use Illuminate\Database\Seeder;

class ChopBuilderSeeder extends Seeder
{
    private const DEFAULT_TEMPO = 120;

    private const DEFAULT_VOLUME = 1.0;

    private const BONUS_ROUND = 11;

    private const BONUS_FIRST_BOOK_EXAMPLE = 8;

    /**
     * Examples the book only notates in 16ths, also played in 8ths first: round => [example => [8th-note cycles, 16th-note cycles]].
     *
     * @var array<int, array<int, array{int, int}>>
     */
    private const EIGHTH_NOTE_EXAMPLES = [5 => [1 => [1, 4], 2 => [1, 4], 3 => [2, 8], 4 => [2, 4]]];

    /**
     * Examples whose first bars are played twice as a block before continuing: round => [example number => bars in the block].
     *
     * @var array<int, array<int, int>>
     */
    private const DOUBLED_INTRO_BARS = [10 => [2 => 4]];

    private const ROUTINE_REPEATS = 8;

    private const ROUTINE_TARGET_BARS = 16;

    /**
     * Routine bars per example, overriding the default looping: round => [example number => bars].
     *
     * @var array<int, array<int, int>>
     */
    private const ROUTINE_BARS = [1 => [6 => 8, 7 => 8], 7 => [4 => 8]];

    /**
     * Fixed number of times every example of a round loops in its routine, instead of looping up to the target bars: round => repeats.
     *
     * @var array<int, int>
     */
    private const ROUND_REPEATS = [10 => 2];

    /**
     * Count-in bars (one 4/4 bar of clicks each) played before an example in a routine: round => [example number => bars].
     *
     * @var array<int, array<int, int>>
     */
    private const ROUTINE_COUNT_IN = [7 => [2 => 2, 6 => 2], 9 => [3 => 2, 5 => 2, 7 => 2], 10 => [2 => 2, 3 => 2]];

    /**
     * Play order of the examples in a routine when it is not simply book order: round => [example numbers].
     *
     * @var array<int, array<int, int>>
     */
    private const ROUTINE_ORDER = [2 => [1, 2, 3, 4, 5, 6, 7, 8, 6, 7, 8, 9]];

    /**
     * @var array<int, array{name: string, focus: string, feel: string}>
     */
    private const ROUND_META = [
        1 => ['name' => 'Warm-Up', 'focus' => 'Alternate Picking (Triplets)', 'feel' => 'Eighth-note triplets at 120 BPM'],
        2 => ['name' => 'Warm-Up', 'focus' => 'Alternate Picking (16th Notes)', 'feel' => '16th notes at 120 BPM'],
        3 => ['name' => 'Combination', 'focus' => 'Triplets & 16th-Note Rhythms', 'feel' => 'Shifting between triplets & 16th notes at 120 BPM'],
        4 => ['name' => 'Scale Workout', 'focus' => 'Major Scale Modes & Sequences', 'feel' => '16th notes across the Major scale modes'],
        5 => ['name' => 'Interval Scales', 'focus' => '3rds, 4ths, 5ths, & 6ths', 'feel' => '16th-note intervallic jumps'],
        6 => ['name' => 'Chromatic', 'focus' => 'Chromatic Patterns', 'feel' => '16th-note linear runs'],
        7 => ['name' => 'String Skipping', 'focus' => 'Wide Intervallic Arpeggios', 'feel' => '16th-note string-skipping shapes'],
        8 => ['name' => 'Sweep Picking', 'focus' => 'Triad Arpeggios', 'feel' => 'Sextuplets / 16th-note sweep sweeps'],
        9 => ['name' => 'Legato', 'focus' => 'Hammer-ons & Pull-offs', 'feel' => 'Triplets and 16th-note legato runs'],
        10 => ['name' => 'Cool Down', 'focus' => 'Stretch Voicings & Chords', 'feel' => 'Half notes, quarter notes, & slow arpeggiated stretches'],
        11 => ['name' => 'Bonus Minor Modes & Diminished', 'focus' => 'Melodic & Harmonic Minor Modes, Diminished & Whole-Tone Scales', 'feel' => '16th notes at 120 BPM'],
    ];

    public function run(): void
    {
        Goal::whereNull('user_id')
            ->where('name', 'Frank Gambale – Chop Builder')
            ->update(['name' => 'Chop Builder']);

        $goal = Goal::firstOrCreate(
            ['user_id' => null, 'name' => 'Chop Builder'],
            ['description' => 'Exercises from Frank Gambale\'s Chop Builder – The Ultimate Guitar Workout.'],
        );

        $this->renameActivitiesMovedToRoundEleven($goal);

        foreach ($this->rounds() as $round) {
            $activities = [];

            foreach ($round['examples'] as $example) {
                $activity = Activity::firstOrNew([
                    'user_id' => null,
                    'goal_id' => $goal->id,
                    'name' => $example['name'],
                ]);

                $activity->description = $example['description'];
                $activity->widget_settings = [
                    'alpha_tab' => [
                        'tex' => $example['tex'],
                        'default_tempo' => $round['tempo'] ?? self::DEFAULT_TEMPO,
                        'default_volume' => self::DEFAULT_VOLUME,
                        'default_time_signature' => $example['time_signature'],
                    ],
                ];
                $activity->save();

                $activities[] = [$activity, $example];
            }

            $this->seedRoutine($round, $activities);
        }
    }

    /**
     * Round 4 Examples 8+ now live in Round 11. Rename their existing activities in place (keeping ids and logged entries)
     * and drop the old Bonus Round routine, which is rebuilt as Round 11.
     */
    private function renameActivitiesMovedToRoundEleven(Goal $goal): void
    {
        Routine::whereNull('user_id')->where('name', 'like', 'Chop Builder – Bonus Round:%')->delete();

        Activity::whereNull('user_id')
            ->where('goal_id', $goal->id)
            ->where(fn ($q) => $q->where('name', 'like', 'Round 4 – Example %')->orWhere('name', 'like', 'Bonus Round – Example %'))
            ->get()
            ->each(function (Activity $a): void {
                if (str_starts_with($a->name, 'Bonus Round')) {
                    $a->update(['name' => preg_replace('/^Bonus Round/', 'Round 11', $a->name)]);

                    return;
                }

                $number = (int) preg_replace('/^Round 4 – Example (\\d+).*/', '$1', $a->name);
                if ($number >= self::BONUS_FIRST_BOOK_EXAMPLE) {
                    $new = $number - (self::BONUS_FIRST_BOOK_EXAMPLE - 1);
                    $a->update(['name' => preg_replace('/^Round 4 – Example \\d+/', "Round 11 – Example {$new}", $a->name)]);
                }
            });
    }

    /**
     * One shared routine per round: every example loops up to ROUTINE_REPEATS times, aiming for ROUTINE_TARGET_BARS bars (longer examples play once).
     *
     * @param  array{round: int, title: string, tempo: int|null}  $round
     * @param  array<int, array{0: Activity, 1: array<string, mixed>}>  $activities
     */
    private function seedRoutine(array $round, array $activities): void
    {
        $prefix = "Chop Builder – Round {$round['round']}:";
        $routine = Routine::firstOrCreate([
            'user_id' => null,
            'name' => "{$prefix} {$round['title']}",
        ]);

        Routine::whereNull('user_id')
            ->where('name', 'like', "{$prefix}%")
            ->where('id', '!=', $routine->id)
            ->delete();

        $routine->items()->delete();

        $byNumber = [];
        foreach ($activities as [$activity, $example]) {
            $byNumber[$example['number']] = [$activity, $example];
        }

        $order = self::ROUTINE_ORDER[$round['round']] ?? array_keys($byNumber);

        foreach (array_values(array_filter($order, fn (int $n) => isset($byNumber[$n]))) as $position => $number) {
            [$activity, $example] = $byNumber[$number];

            $routine->items()->create([
                'activity_id' => $activity->id,
                'position' => $position,
                'count_in_bars' => self::ROUTINE_COUNT_IN[$round['round']][$number] ?? 0,
                'bars' => self::ROUTINE_BARS[$round['round']][$number]
                    ?? $example['bars'] * (self::ROUND_REPEATS[$round['round']] ?? max(1, min(self::ROUTINE_REPEATS, intdiv(self::ROUTINE_TARGET_BARS, $example['bars'])))),
                'tempo' => $round['tempo'] ?? self::DEFAULT_TEMPO,
                'time_signature' => $example['time_signature'],
            ]);
        }
    }

    /**
     * All rounds in book order: the hand-built Round 1 triplet exercises merged with
     * the transcriptions in database/seeders/data/chop-builder/*.json (generated from the book scans).
     *
     * @return array<int, array{round: int, title: string, tempo: int|null, examples: array<int, array{number: int, name: string, description: string, tex: string, time_signature: string, bars: int}>}>
     */
    public function rounds(): array
    {
        $rounds = [];

        foreach ($this->triplets() as $exercise) {
            $rounds[1]['round'] = 1;
            $rounds[1]['title'] = 'Warm Up Alternate Picking - Triplets';
            $rounds[1]['tempo'] = null;
            $rounds[1]['examples'][$exercise['number']] = $this->example(
                1, $exercise['number'], $exercise['label'] ?? '', 'Warm Up Alternate Picking - Triplets', $exercise['chord'].($exercise['note'] !== '' ? ', '.$exercise['note'] : ''),
                $this->tripletTex($exercise['bars']), '4/4',
            );
        }

        foreach (glob(database_path('seeders/data/chop-builder/*.json')) ?: [] as $file) {
            $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

            foreach ($data['rounds'] as $round) {
                $number = (int) $round['round'];
                $rounds[$number]['round'] = $number;
                $rounds[$number]['title'] ??= $round['title'];
                $rounds[$number]['tempo'] ??= $round['tempo'] ?? null;

                foreach ($round['examples'] as $example) {
                    $target = $number;
                    $exampleNumber = (int) $example['number'];

                    if ($number === 4 && $exampleNumber >= self::BONUS_FIRST_BOOK_EXAMPLE) {
                        $target = self::BONUS_ROUND;
                        $exampleNumber -= self::BONUS_FIRST_BOOK_EXAMPLE - 1;
                        $rounds[$target]['round'] = $target;
                        $rounds[$target]['title'] ??= 'Bonus Minor Modes & Diminished';
                        $rounds[$target]['tempo'] ??= null;
                    }

                    $rounds[$target]['examples'][$exampleNumber] ??= $this->example(
                        $target, $exampleNumber, $example['label'] ?? '', $rounds[$target]['title'], $example['chord'] ?? '',
                        $example['tex'], $example['time_signature'] ?? '4/4',
                    );
                }
            }
        }

        ksort($rounds);

        return array_values(array_map(function (array $round): array {
            $meta = self::ROUND_META[$round['round']] ?? null;
            if ($meta !== null) {
                $round['title'] = $meta['name'];
                $round['detail'] = "{$meta['focus']}. {$meta['feel']}";
                $round['examples'] = array_map(
                    fn (array $e): array => [...$e, 'description' => trim("Round {$round['round']} – {$meta['name']}. {$round['detail']}. ".(explode('. ', $e['description'], 2)[1] ?? ''))],
                    $round['examples'],
                );
            }
            $round['tempo'] = 120;
            ksort($round['examples']);
            $round['examples'] = array_values($round['examples']);

            return $round;
        }, $rounds));
    }

    /**
     * @return array{number: int, name: string, description: string, tex: string, time_signature: string, bars: int}
     */
    /**
     * Re-notate a 16th-note tex as 8ths, regrouped to eight notes per bar.
     */
    private function eighthNoteVersion(string $tex): string
    {
        $notes = preg_split('/\s+/', trim(str_replace(['|', ':16'], ' ', $tex)), -1, PREG_SPLIT_NO_EMPTY);

        return ':8 '.collect($notes)->chunk(8)->map(fn ($bar) => $bar->implode(' '))->implode(' | ').' |';
    }

    private function example(int $round, int $number, string $label, string $title, string $detail, string $tex, string $timeSignature): array
    {
        if (isset(self::EIGHTH_NOTE_EXAMPLES[$round][$number])) {
            [$eighthCycles, $sixteenthCycles] = self::EIGHTH_NOTE_EXAMPLES[$round][$number];
            $tex = implode(' ', array_fill(0, $eighthCycles, $this->eighthNoteVersion($tex))).' '.implode(' ', array_fill(0, $sixteenthCycles, trim($tex)));
        }

        $introBars = self::DOUBLED_INTRO_BARS[$round][$number] ?? 0;
        if ($introBars > 0) {
            $bars = array_values(array_filter(array_map('trim', explode('|', $tex)), fn (string $bar) => $bar !== ''));
            $tex = implode(' | ', [...array_slice($bars, 0, $introBars), ...$bars]).' |';
        }

        $name = "Round {$round} – Example {$number}".($label !== '' ? " ({$label})" : '');

        return [
            'number' => $number,
            'name' => $name,
            'description' => trim("Round {$round} – {$title}. {$detail}"),
            'tex' => trim($tex),
            'time_signature' => $timeSignature,
            'bars' => count(array_filter(explode('|', $tex), fn (string $bar) => trim($bar) !== '')),
        ];
    }

    /**
     * Each bar is a list of triplet groups written as 'fret.string' notes,
     * where 'f.s*3' repeats a note three times.
     *
     * @return array<int, array{number: int, label?: string, chord: string, note: string, bars: array<int, array<int, string>>}>
     */
    private function triplets(): array
    {
        $bar12 = '5.3*3 5.3*3 5.3*3 5.3*3';

        return [
            [
                'number' => 1,
                'label' => 'Key of C',
                'chord' => 'Am7',
                'note' => 'accented first note of each triplet, alternate picking.',
                'bars' => [[$bar12], [$bar12]],
            ],
            [
                'number' => 2,
                'chord' => 'Am7',
                'note' => '',
                'bars' => [['2.3*3 1.2*3 4.3*3 3.2*3'], ['5.3*3 5.2*3 3.2*3 4.3*3']],
            ],
            [
                'number' => 3,
                'chord' => 'Am7',
                'note' => '',
                'bars' => [
                    ['2.4*3 2.3*3 1.2*3 2.3*3'],
                    ['5.4*3 4.3*3 3.2*3 4.3*3'],
                    ['7.4*3 5.3*3 5.2*3 7.3*3'],
                    ['5.4*3 4.3*3 3.2*3 5.3*3'],
                ],
            ],
            [
                'number' => 4,
                'chord' => 'Am7',
                'note' => '',
                'bars' => [
                    ['10.4*3 9.3*3 8.2*3 8.1*3'],
                    ['7.1*3 8.2*3 7.3*3 9.4*3'],
                    ['7.4*3 5.3*3 5.2*3 5.1*3'],
                    ['3.1*3 3.2*3 4.3*3 5.4*3'],
                ],
            ],
            [
                'number' => 5,
                'chord' => 'Am7',
                'note' => 'arpeggio.',
                'bars' => [
                    ['5.6*3 8.6*3 7.5*3 7.4*3'],
                    ['5.3*3 5.2*3 5.1*3 8.1*3'],
                    ['7.1*3 3.1*3 3.2*3 4.3*3'],
                    ['5.4*3 5.5*3 7.6*3 3.6*3'],
                ],
            ],
            [
                'number' => 6,
                'chord' => 'Am7',
                'note' => 'scale in triplets.',
                'bars' => [
                    ['5.4 7.4 9.4 5.3 7.3 9.3 5.4 7.4 9.4 5.3 7.3 9.3'],
                    ['5.4 7.4 9.4 5.3 7.3 9.3 5.4 7.4 9.4 5.3 7.3 9.3'],
                ],
            ],
            [
                'number' => 7,
                'chord' => 'Am7',
                'note' => 'scale in triplets with chromatic passing tones.',
                'bars' => [
                    ['5.4 7.4 9.4 5.3 7.3 9.3 8.2 7.2 6.2 9.3 7.3 5.3'],
                    ['5.4 7.4 9.4 5.3 7.3 9.3 8.2 7.2 6.2 9.3 7.3 5.3'],
                ],
            ],
        ];
    }

    /**
     * @param  array<int, array<int, string>>  $bars
     */
    private function tripletTex(array $bars): string
    {
        $barTex = array_map(function (array $groups): string {
            $notes = [];
            foreach ($groups as $group) {
                foreach (explode(' ', $group) as $token) {
                    [$note, $repeat] = array_pad(explode('*', $token), 2, '1');
                    array_push($notes, ...array_fill(0, (int) $repeat, "{$note} {tu 3}"));
                }
            }

            return implode(' ', $notes);
        }, $bars);

        return ':8 '.implode(" |\n", $barTex).' |';
    }
}

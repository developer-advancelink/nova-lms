<?php

namespace App\Support\Profiling;

use App\Models\PsychologicalProfile;

/**
 * The seven needs a plan is built from, and the programmes that answer them.
 *
 * The needs are the counsellor's own structured assessment, rated from the
 * records and the interview. The profile only ever *points*: where a scale
 * says something the records do not, this says so and leaves the rating
 * where the counsellor put it. Nothing here rates anybody automatically,
 * which is the whole reason a counsellor confirms the list before a plan
 * exists at all.
 */
class Needs
{
    public const HIGH = 'High';

    public const MODERATE = 'Moderate';

    public const LOW = 'Low';

    public const LEVELS = [self::HIGH, self::MODERATE, self::LOW];

    /** @var array<string, string> key => label */
    public const ALL = [
        'edu' => 'Education & employment',
        'sub' => 'Substance use',
        'emo' => 'Emotional regulation',
        'peer' => 'Peer associations',
        'att' => 'Attitudes to offending',
        'fin' => 'Financial management',
        'fam' => 'Family & relationships',
    ];

    /**
     * Where the profile disagrees with a starting assumption.
     *
     * Only two needs have anything in the questionnaire that bears on them,
     * and only when that scale lands in "Work on". Everything else is the
     * counsellor's to rate, and this says nothing about it rather than
     * inventing a hint to fill the column.
     *
     * @return array<string, string> need key => what the profile says
     */
    public static function hints(?PsychologicalProfile $profile): array
    {
        if ($profile === null || ! $profile->isComplete()) {
            return [];
        }

        $reading = $profile->reading();
        $hints = [];

        if ($reading->moodFlag()) {
            $hints['emo'] = __('Profile points high · Q10 · Q11');
        }

        if ($reading->peerFlag()) {
            $hints['peer'] = __('Profile points high · Q6 · Q9');
        }

        return $hints;
    }

    /**
     * What a counsellor sees before they have rated anything.
     *
     * Everything starts Moderate except where the profile points high. A
     * blank form would be faster to fill in by agreeing with it, and a form
     * pre-filled with somebody's guess is the same problem wearing a
     * different hat — Moderate is the rating that commits to nothing.
     *
     * @return array<string, string>
     */
    public static function defaults(?PsychologicalProfile $profile): array
    {
        $hints = self::hints($profile);
        $out = [];

        foreach (array_keys(self::ALL) as $key) {
            $out[$key] = isset($hints[$key]) ? self::HIGH : self::MODERATE;
        }

        return $out;
    }

    /** Keep only real needs set to real levels. */
    public static function clean(array $needs): array
    {
        $out = [];

        foreach (self::ALL as $key => $label) {
            $value = $needs[$key] ?? null;

            if (in_array($value, self::LEVELS, true)) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /**
     * The programmes a set of needs calls for, each carrying its reason.
     *
     * Order matters and is not alphabetical: wellbeing first where the mood
     * screen is positive, because nothing else should start before a
     * psychologist has looked; then the needs rated High, then Moderate;
     * then the things every plan carries. A counsellor reading down this
     * list is reading it in the order the work happens.
     *
     * @return array<int, array{name: string, need: string, why: string, length: string, required: bool}>
     */
    public static function programmesFor(array $needs, ?PsychologicalProfile $profile): array
    {
        $reading = $profile?->isComplete() ? $profile->reading() : null;
        $out = [];

        if ($reading?->moodFlag()) {
            $out[] = [
                'name' => __('Wellbeing review with a psychologist'),
                'need' => __('From the profile: mood screen'),
                'why' => __('Mood screen positive (Q10 · Q11). Required before any programme starts.'),
                'length' => __('2 weeks'),
                'required' => true,
            ];
        }

        $catalogue = [
            'edu' => [__('Literacy & numeracy'), __('6 months')],
            'sub' => [__('Substance awareness group'), __('12 weeks')],
            'emo' => [__('Anger & stress management'), __('12 weeks')],
            'peer' => [__('Pro-social peer group'), __('12 weeks')],
            'att' => [__('Offending behaviour programme'), __('16 weeks')],
            'fin' => [__('Basic money management'), __('8 weeks')],
            'fam' => [__('Family & relationships support'), __('10 weeks')],
        ];

        foreach ([self::HIGH, self::MODERATE] as $level) {
            foreach ($catalogue as $key => [$name, $length]) {
                if (($needs[$key] ?? null) !== $level) {
                    continue;
                }

                $out[] = [
                    'name' => $name,
                    'need' => __(':need (:level)', ['need' => __(self::ALL[$key]), 'level' => __(strtolower($level))]),
                    'why' => self::why($key, $level, $reading),
                    'length' => $length,
                    'required' => false,
                ];
            }
        }

        $out[] = [
            'name' => __('Religious & moral guidance'),
            'need' => __('Part of every plan'),
            'why' => __('Bimbingan agama, or moral education where that is preferred.'),
            'length' => __('Ongoing'),
            'required' => true,
        ];

        return $out;
    }

    private static function why(string $key, string $level, ?Reading $reading): string
    {
        // Where the questionnaire has something to say about this need, it
        // says it here rather than only in the rating. A plan that cannot
        // explain itself is a plan nobody can argue with.
        if ($key === 'peer' && $reading?->peerFlag()) {
            return __('Rated :level, and the profile agrees — goes along with friends (Q6 · Q9).', ['level' => __(strtolower($level))]);
        }

        if ($key === 'emo' && $reading?->moodFlag()) {
            return __('Rated :level, alongside a positive mood screen (Q10 · Q11).', ['level' => __(strtolower($level))]);
        }

        return __('Rated :level from the records and the interview.', ['level' => __(strtolower($level))]);
    }
}

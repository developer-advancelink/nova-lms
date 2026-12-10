<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The record the profile is read against.
 *
 * Deliberately dumb: no scoring, no derived fields, nothing that could be
 * mistaken for an assessment. It is what the institution was told and what
 * it decided, and the only thing this class does is hand it back in the
 * order a counsellor reads it.
 */
class CaseFile extends Model
{
    protected $fillable = [
        'user_id', 'offence', 'plea', 'previous_convictions', 'sentence',
        'expected_release', 'education', 'reading_level', 'family',
        'mental_health', 'risk_level', 'release_district',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The file as label/value rows, skipping whatever is not known.
     *
     * An empty row would read as "none" -- no previous convictions, no
     * mental health history -- when it means nobody has written it down
     * yet, and those are opposite things to a reader.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public function rows(): array
    {
        $fields = [
            'offence' => __('Offence'),
            'plea' => __('Plea'),
            'previous_convictions' => __('Previous'),
            'sentence' => __('Sentence'),
            'expected_release' => __('Expected release'),
            'education' => __('Education'),
            'reading_level' => __('Reading level'),
            'family' => __('Family'),
            'mental_health' => __('Mental health'),
            'risk_level' => __('Risk of reoffending'),
            'release_district' => __('Release address'),
        ];

        $rows = [];

        foreach ($fields as $column => $label) {
            if (filled($this->{$column})) {
                $rows[] = ['label' => $label, 'value' => $this->{$column}];
            }
        }

        return $rows;
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One read of one person's psychological profile.
 *
 * Written by ProfileAccess::record() and never by anything else. There is
 * deliberately no update or delete path: a log somebody can tidy is not a
 * log, and the value of this table is entirely in nobody being able to
 * take a row out of it.
 */
class ProfileAccess extends Model
{
    public const UPDATED_AT = null;

    public const PROFILE = 'profile';

    public const PLAN = 'plan';

    protected $fillable = ['subject_id', 'reader_id', 'context'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(User::class, 'subject_id');
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reader_id');
    }

    /**
     * Note that someone opened a profile.
     *
     * Reading your own is not logged. The log exists so that a person can
     * be told who else has looked, and filling it with their own visits
     * would bury exactly the entries it was built to show.
     */
    public static function record(User $subject, ?User $reader, string $context): void
    {
        if ($reader === null || $reader->is($subject)) {
            return;
        }

        self::create([
            'subject_id' => $subject->id,
            'reader_id' => $reader->id,
            'context' => $context,
        ]);
    }
}

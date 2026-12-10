<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One person's plan: the needs a counsellor rated, and what follows.
 *
 * A draft is a suggestion and says so everywhere it is shown. Approval is
 * the line, and it is a person's name and the time they put it there rather
 * than a boolean, so a plan can always answer who decided this and when.
 */
class RehabilitationPlan extends Model
{
    protected $fillable = [
        'user_id',
        'needs',
        'programmes',
        'drafted_by',
        'drafted_at',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'needs' => 'array',
            'programmes' => 'array',
            'drafted_at' => 'datetime',
            'approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function draftedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'drafted_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function isDraft(): bool
    {
        return $this->drafted_at !== null && ! $this->isApproved();
    }

    public function status(): string
    {
        return match (true) {
            $this->isApproved() => __('Active'),
            $this->isDraft() => __('Awaiting approval'),
            default => __('Not started'),
        };
    }

    /**
     * Revising the needs pulls approval back.
     *
     * A plan approved against one assessment is not approved against a
     * different one, and silently keeping the signature would leave a plan
     * nobody actually agreed to looking exactly like one somebody did.
     */
    public function revise(array $needs, array $programmes, User $counsellor): void
    {
        $this->forceFill([
            'needs' => $needs,
            'programmes' => $programmes,
            'drafted_by' => $counsellor->id,
            'drafted_at' => now(),
            'approved_by' => null,
            'approved_at' => null,
        ])->save();
    }

    public function approve(User $counsellor): void
    {
        $this->forceFill([
            'approved_by' => $counsellor->id,
            'approved_at' => now(),
        ])->save();
    }
}

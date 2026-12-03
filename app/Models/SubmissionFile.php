<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * One file within a submission.
 *
 * Stored under a random 40-character name, which keeps uploads unguessable
 * and sidesteps collisions and unsafe characters; original_name is the only
 * record of what the student called it, and it is what the download sends.
 */
class SubmissionFile extends Model
{
    protected $fillable = [
        'submission_id',
        'file_url',
        'original_name',
        'size',
    ];

    protected $casts = [
        'size' => 'integer',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /**
     * Lower-case extension of the stored file, or null.
     */
    public function extension(): ?string
    {
        $ext = strtolower(pathinfo($this->file_url, PATHINFO_EXTENSION));

        return $ext === '' ? null : $ext;
    }

    /**
     * Rounded for a person standing next to a filename, not for arithmetic.
     */
    public function sizeLabel(): ?string
    {
        if ($this->size === null) {
            return null;
        }

        if ($this->size < 1024) {
            return $this->size.' B';
        }

        if ($this->size < 1024 * 1024) {
            return round($this->size / 1024).' KB';
        }

        return round($this->size / 1024 / 1024, 1).' MB';
    }

    /**
     * Remove the row and the file it points at.
     *
     * The row goes first: a row with no file behind it renders as a broken
     * download, while a file with no row is invisible and merely wastes
     * space until someone sweeps it.
     */
    public function deleteWithFile(): void
    {
        $path = $this->file_url;

        $this->delete();

        Storage::disk('public')->delete($path);
    }
}

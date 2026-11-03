<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CourseMaterial extends Model
{
    protected $fillable = ['course_id', 'title', 'type', 'week', 'file_url'];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    /*
    |--------------------------------------------------------------------------
    | File presentation
    |--------------------------------------------------------------------------
    | Every material downloads, whatever the format, so it opens in the
    | application it belongs to — Acrobat, PowerPoint, Word. The extension is
    | still exposed for the format badge beside the link.
    */

    public function extension(): ?string
    {
        if (! $this->file_url) {
            return null;
        }

        $ext = strtolower(pathinfo($this->file_url, PATHINFO_EXTENSION));

        return $ext === '' ? null : $ext;
    }

    /**
     * Short format badge — "PDF", "PPTX", "DOCX".
     */
    public function formatLabel(): ?string
    {
        $ext = $this->extension();

        return $ext === null ? null : strtoupper($ext);
    }
}
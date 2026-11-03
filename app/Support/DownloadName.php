<?php

namespace App\Support;

/**
 * Turns something a person typed into something safe to put in a
 * Content-Disposition header.
 *
 * Uploads are stored under a random 40-character name — that is deliberate: it
 * keeps stored files unguessable and sidesteps collisions and unsafe
 * characters. But that name is an implementation detail, and it is what the
 * recipient saw when they saved the file. Both the course materials and the
 * chat attachments send the human name back instead, so the rule for making one
 * safe lives here rather than in each controller.
 */
class DownloadName
{
    /**
     * @param  string       $title     the lecturer's title, or an uploaded filename
     * @param  string|null  $extension appended when $title has none of its own
     * @param  string       $fallback  used when nothing usable survives
     */
    public static function safe(?string $title, ?string $extension = null, string $fallback = 'file'): string
    {
        $name = static::clean((string) $title);

        if ($name === '') {
            $name = $fallback;
        }

        // Leave room for the extension within the usual 255-byte limit.
        $name = mb_strimwidth($name, 0, 200, '');

        if ($extension === null || $extension === '') {
            return $name;
        }

        // Don't end up with "notes.pdf.pdf" when the title already carries it.
        if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) === strtolower($extension)) {
            return $name;
        }

        return $name.'.'.$extension;
    }

    /**
     * Strip what Windows and POSIX both reject, collapse whitespace, and drop
     * leading dots so the result cannot become a hidden or relative path.
     * Spaces, dashes and unicode are kept — this is for humans.
     */
    private static function clean(string $title): string
    {
        $name = preg_replace('/[\x00-\x1F\x7F]+/u', '', trim($title));
        $name = preg_replace('#[\\\\/:*?"<>|]+#u', '', (string) $name);
        $name = preg_replace('/\s+/u', ' ', (string) $name);

        return trim((string) $name, " .\t\n\r\0\x0B");
    }
}

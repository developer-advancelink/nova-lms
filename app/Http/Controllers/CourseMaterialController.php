<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Support\DownloadName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves a course material under the name the lecturer gave it.
 *
 * Uploads are stored under a random 40-character name — that is deliberate and
 * stays: it keeps stored files unguessable and sidesteps collisions and unsafe
 * characters. But that name is an implementation detail, and it is what the
 * student saw when they opened or saved the file. Serving through this
 * controller keeps the safe name on disk while sending a Content-Disposition
 * that carries the material's title, so the browser and the desktop app both
 * show something meaningful.
 *
 * Going through a controller also means the same department and enrolment rules
 * that guard the rest of the app apply to the file itself.
 */
class CourseMaterialController extends Controller
{
    public function show(Request $request, CourseMaterial $material): StreamedResponse
    {
        // Same predicate as every other course query: the material's course
        // must be one this user can actually see.
        abort_unless(
            Course::visibleTo($request->user())->whereKey($material->course_id)->exists(),
            404
        );

        abort_unless($material->file_url && Storage::disk('public')->exists($material->file_url), 404);

        // Every format is sent as an attachment, PDFs included: the link says
        // "Download", so it downloads. Materials then open in the application
        // they belong to — Acrobat, PowerPoint, Word — rather than a browser
        // tab. To bring back in-browser PDF preview, switch this to 'inline'
        // for PDFs and change the label to match.
        return Storage::disk('public')->download(
            $material->file_url,
            DownloadName::safe($material->title, $material->extension(), 'material')
        );
    }
}

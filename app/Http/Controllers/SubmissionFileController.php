<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\SubmissionFile;
use App\Support\DownloadName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * One file within a student's submission: reading it, and taking it back.
 *
 * Reading is shared by the student who wrote it and the staff who mark it,
 * so this sits outside both role groups and does its own checking.
 *
 * Course::visibleTo() alone is NOT enough. For a student it returns the
 * modules they are enrolled in, which their classmates are enrolled in too —
 * so a student may read their own work and nobody else's, while staff who
 * can see the module may read any of it. That asymmetry is the whole point
 * of this controller and is why it is not a one-line gate.
 */
class SubmissionFileController extends Controller
{
    public function show(Request $request, SubmissionFile $file): StreamedResponse
    {
        $submission = $file->submission;
        $user = $request->user();

        $isOwner = $submission->user_id === $user->id;

        $isStaffWhoCanSeeIt = ! $user->isStudent()
            && Course::visibleTo($user)
                ->whereKey($submission->assignment->course_id)
                ->exists();

        abort_unless($isOwner || $isStaffWhoCanSeeIt, 404);

        abort_unless(Storage::disk('public')->exists($file->file_url), 404);

        // Sent under the name the student chose, not the random one it is
        // stored under. A marker opening thirty of these needs to know
        // whose work they have without reading the file.
        return Storage::disk('public')->download(
            $file->file_url,
            DownloadName::safe(
                $file->original_name ?: $submission->user->name,
                $file->extension(),
                'submission'
            )
        );
    }

    /**
     * The student taking one file back out.
     *
     * Owner only — a lecturer who disagrees with a submission marks it
     * accordingly, they do not delete it — and only while the work is still
     * open, by the same rule that governs adding to it.
     */
    public function destroy(Request $request, SubmissionFile $file): RedirectResponse
    {
        $submission = $file->submission;

        abort_unless($submission->user_id === $request->user()->id, 404);
        abort_unless($submission->isOpenToReplacement(), 403);

        $file->deleteWithFile();

        // Nothing left, and nothing a lecturer has written about it: the
        // row is an empty shell, and leaving it would have the page claim
        // work was handed in when none was.
        if (! $submission->hasFiles() && ! $submission->hasScore() && blank($submission->feedback)) {
            $submission->delete();
        }

        return back()->with('success', __('File removed.'));
    }
}

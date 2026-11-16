<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Submission;
use App\Support\DownloadName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves one student's handed-in work.
 *
 * Shared by the student who wrote it and the staff who mark it, so it sits
 * outside both role groups and does its own checking.
 *
 * Course::visibleTo() alone is NOT enough here. For a student it returns the
 * modules they are enrolled in, which their classmates are enrolled in too —
 * so a student may read their own submission and nobody else's, while staff
 * who can see the module may read any of them. That asymmetry is the whole
 * point of this controller and is why it is not a one-line gate.
 */
class SubmissionFileController extends Controller
{
    public function show(Request $request, Submission $submission): StreamedResponse
    {
        $user = $request->user();

        $isOwner = $submission->user_id === $user->id;

        $isStaffWhoCanSeeIt = ! $user->isStudent()
            && Course::visibleTo($user)
                ->whereKey($submission->assignment->course_id)
                ->exists();

        abort_unless($isOwner || $isStaffWhoCanSeeIt, 404);

        abort_unless(
            $submission->hasFile() && Storage::disk('public')->exists($submission->file_url),
            404
        );

        // Sent under the name the student chose, not the random one it is
        // stored under. A marker opening thirty of these needs to know
        // whose work they have without reading the file.
        return Storage::disk('public')->download(
            $submission->file_url,
            DownloadName::safe(
                $submission->original_name ?: $submission->user->name,
                $submission->extension(),
                'submission'
            )
        );
    }
}

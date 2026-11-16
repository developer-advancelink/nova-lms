<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitAssignmentRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;

/**
 * Handing work in.
 *
 * One submission per student per assignment, replaced in place rather than
 * added to: a second upload is the same piece of work again, and keeping
 * both would leave the lecturer guessing which one to mark.
 *
 * Nothing here checks who the student is. {course} resolves through their
 * own enrolments and {assignment} is scoped to that course, so an id
 * belonging to another module, another department, or a module they are not
 * on has already 404'd before this method runs.
 */
class SubmissionController extends Controller
{
    public function store(
        SubmitAssignmentRequest $request,
        Course $course,
        Assignment $assignment,
    ): RedirectResponse {
        $user = $request->user();

        $submission = Submission::firstOrNew([
            'assignment_id' => $assignment->id,
            'user_id' => $user->id,
        ]);

        // Marked work is closed. The mark refers to a particular piece of
        // work, and swapping it out underneath would leave the two
        // describing different things.
        abort_unless($submission->isOpenToReplacement(), 403);

        $previous = $submission->file_url;

        $file = $request->file('file');

        $submission->fill([
            'file_url' => $file->store('submissions', 'public'),
            'original_name' => $file->getClientOriginalName(),
            // Reset on every hand-in: the time that matters is when the
            // work NOVA holds arrived, not when a first attempt did.
            'submitted_at' => now(),
        ])->save();

        // Only once the row is safely saved. Doing it first would lose the
        // student's work if the write failed.
        if ($previous && $previous !== $submission->file_url) {
            Storage::disk('public')->delete($previous);
        }

        $late = $assignment->due_date && $submission->submitted_at->gt($assignment->due_date);

        return back()->with('success', $late
            ? __('Handed in. This was after the deadline, and your lecturer will see that.')
            : __('Handed in.'));
    }
}

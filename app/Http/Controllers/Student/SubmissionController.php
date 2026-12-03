<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\SubmitAssignmentRequest;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use Illuminate\Http\RedirectResponse;

/**
 * Handing work in.
 *
 * A submission is a set of files, not one: coursework arrives in pieces, and
 * a report without its appendix is not the work. Uploading ADDS to what is
 * there rather than replacing it — removing is its own deliberate act, on
 * SubmissionFileController, so nothing disappears as a side effect of
 * handing in more.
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

        // firstOrNew, not firstOrCreate: the row must not exist until the
        // checks below have passed, or a refused upload would leave an
        // empty submission behind and the page would report that work had
        // been handed in when none had.
        $submission = Submission::firstOrNew(
            ['assignment_id' => $assignment->id, 'user_id' => $user->id],
        );

        // Marked work is closed. The mark refers to a particular set of
        // files, and adding to it afterwards would leave the two describing
        // different things.
        abort_unless($submission->isOpenToReplacement(), 403);

        $files = $request->file('files', []);

        // Checked here rather than in the rules because it depends on what
        // is already stored, not only on what was posted.
        if (count($files) > $submission->remainingFileSlots()) {
            return back()->withErrors([
                'files' => trans_choice(
                    'You can attach :count more file.|You can attach :count more files.',
                    $submission->remainingFileSlots(),
                    ['count' => $submission->remainingFileSlots()],
                ),
            ]);
        }

        // Safe to exist now. submitted_at is the moment the work as it
        // stands arrived, reset on every addition, because that is what a
        // deadline is measured against.
        $submission->submitted_at = now();
        $submission->save();

        foreach ($files as $file) {
            $submission->files()->create([
                'file_url' => $file->store('submissions', 'public'),
                'original_name' => $file->getClientOriginalName(),
                'size' => $file->getSize(),
            ]);
        }

        $late = $assignment->due_date && $submission->submitted_at->gt($assignment->due_date);

        return back()->with('success', $late
            ? trans_choice(
                ':count file handed in. This was after the deadline, and your lecturer will see that.|:count files handed in. This was after the deadline, and your lecturer will see that.',
                count($files),
                ['count' => count($files)],
            )
            : trans_choice(
                ':count file handed in.|:count files handed in.',
                count($files),
                ['count' => count($files)],
            ));
    }
}

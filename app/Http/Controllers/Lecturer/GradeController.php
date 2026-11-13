<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Submission;
use App\Support\GradeScale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GradeController extends Controller
{
    /**
     * The route is /courses/{course}/assignments/{assignment}/grade/{studentId}.
     *
     * {studentId} is deliberately a plain id, NOT a User type-hint. Under the
     * group's scopeBindings() each parameter resolves through the PREVIOUS one,
     * so a User hint would make Laravel look for Assignment::students(), which
     * does not exist. Resolving it through the course's own roster instead both
     * finds the student and authorises them in one step — this is the only
     * hand-written ownership check in the app.
     */
    public function store(Request $request, Course $course, Assignment $assignment, $studentId): RedirectResponse
    {
        $student = $course->students()->find($studentId);

        abort_unless($student, 403);

        $maxMarks = $assignment->marksTotal();

        $request->validate([
            // Marked out of the assignment's own total, so a typo above the
            // maximum is rejected rather than silently producing >100%.
            'score'    => ['nullable', 'numeric', 'min:0', 'max:'.$maxMarks],
            'feedback' => ['nullable', 'string'],
        ], [
            'score.max' => "Score cannot exceed this assignment's total of {$maxMarks} marks.",
        ]);

        $score = $request->filled('score') ? (float) $request->input('score') : null;

        $submission = Submission::firstOrNew([
            'assignment_id' => $assignment->id,
            'user_id'       => $student->id,
        ]);

        $submission->score = $score;
        // Snapshot the denominator, so changing the assignment total later does
        // not retroactively move already-marked work.
        $submission->max_score = $score === null ? null : $maxMarks;
        $submission->feedback = $request->input('feedback');

        // Keep `grade` in step with the score rather than letting a lecturer
        // type a letter that contradicts the marks.
        $submission->grade = $score === null
            ? null
            : GradeScale::letterFor(round(($score / $maxMarks) * 100, 1));

        $submission->save();

        return redirect()->back()->with('success', __('Grade saved for :name.', ['name' => $student->name]));
    }
}

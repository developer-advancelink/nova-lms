<?php

namespace App\Http\Controllers\Profiling;

use App\Http\Controllers\Controller;
use App\Models\ProfileAccess;
use App\Models\PsychologicalProfile;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Reading a profile — your own, or one you are the counsellor for.
 *
 * Two screens from one set of answers, and they are not the same screen.
 * The person who answered gets their result in their own words: what they
 * said, what happens next, and that none of it decides anything. The
 * counsellor gets the banded chart, the reliability checks and the guidance
 * on how to read them, because a dot sitting in "Work on" means something
 * different with a trained reader beside it than it does alone in a cell.
 */
class ResultsController extends Controller
{
    /** Your own answers, in plain words. */
    public function show()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $profile = PsychologicalProfile::where('user_id', $user->id)->orderByDesc('id')->first()
            ?? PsychologicalProfile::create(['user_id' => $user->id, 'round' => 1]);

        return view('pages.student.profiling.results', [
            'profile' => $profile,
            'reading' => $profile->reading(),
            'comparison' => $profile->comparison(),
            // Shown to them so the promise on this page is visible as kept,
            // not merely made.
            'readBy' => $user->profileAccesses()->with('reader')->take(5)->get(),
        ]);
    }

    /**
     * Write down what the person said about their own result.
     *
     * The participant's page promises this and has done since the feature
     * shipped; until now there was nowhere to put it. A counsellor records
     * it because the sitting itself is closed, and because the promise is
     * that saying so to a person has an effect.
     */
    public function note(\Illuminate\Http\Request $request, User $student)
    {
        /** @var \App\Models\User $counsellor */
        $counsellor = Auth::user();

        abort_unless($counsellor->teaches($student), 404);

        $request->validate(['note' => ['nullable', 'string', 'max:2000']]);

        $profile = $student->psychologicalProfile;

        abort_if($profile === null || ! $profile->isComplete(), 404);

        $profile->recordNote($request->input('note'), $counsellor);

        return redirect()->route('profiling.review', $student)
            ->with('status', filled($request->input('note'))
                ? __('Written down next to the result. :name can see it on their own page.', ['name' => $student->name])
                : __('Note removed.'));
    }

    /**
     * A counsellor's reading of one of their students.
     *
     * 404 rather than 403 for a student they do not teach: whether a
     * particular person has a profile is itself something a lecturer with
     * no part in their care should not learn from a status code.
     */
    public function review(User $student)
    {
        /** @var \App\Models\User $counsellor */
        $counsellor = Auth::user();

        abort_unless($counsellor->teaches($student), 404);

        $profile = $student->psychologicalProfile;

        // Logged before the page is built, so a read is recorded even if
        // rendering then fails. An access log that only captures successful
        // page loads is one somebody can defeat by closing the tab.
        if ($profile?->isComplete()) {
            ProfileAccess::record($student, $counsellor, ProfileAccess::PROFILE);
        }

        return view('pages.lecturer.profiling.review', [
            'student' => $student,
            'profile' => $profile,
            'reading' => $profile?->reading(),
            'comparison' => $profile?->comparison(),
            'sittings' => $student->completedProfiles,
            'caseFile' => $student->caseFile,
            'readBy' => $student->profileAccesses()->with('reader')->take(5)->get(),
        ]);
    }
}

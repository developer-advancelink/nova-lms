<?php

namespace App\Http\Controllers\Profiling;

use App\Http\Controllers\Controller;
use App\Models\PsychologicalProfile;
use App\Support\Profiling\Instrument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Taking the questionnaire.
 *
 * Five parts, each saved as it is finished, so a closed tab costs one part
 * rather than the whole sitting. Nothing here can be failed and nothing is
 * compulsory: every statement can be skipped, and the whole thing can be
 * put aside with a button that records that it was offered and declined.
 */
class QuestionnaireController extends Controller
{
    /** What the questionnaire is for, before anybody answers anything. */
    public function intro()
    {
        $sitting = $this->openSitting();

        // Nothing open means they have answered and nobody has asked them
        // again. Their own result is the only thing left to show them.
        if ($sitting === null) {
            return redirect()->route('profiling.results');
        }

        return view('pages.student.profiling.intro', [
            'profile' => $sitting,
            'resumeAt' => $sitting->isInProgress() ? $sitting->nextUnansweredPart() : null,
        ]);
    }

    public function show(int $part)
    {
        abort_unless(Instrument::isPart($part), 404);

        $profile = $this->openSitting();

        if ($profile === null) {
            return redirect()->route('profiling.results');
        }

        return view('pages.student.profiling.part', [
            'profile' => $profile,
            'part' => $part,
            'title' => Instrument::PARTS[$part],
            'statements' => Instrument::part($part),
            'reading' => $profile->reading(),
            'isLast' => $part === Instrument::lastPart(),
        ]);
    }

    public function store(Request $request, int $part)
    {
        abort_unless(Instrument::isPart($part), 404);

        $statements = array_keys(Instrument::part($part));

        // Every statement on the page is optional, and a missing one is
        // left missing rather than defaulted: "not answered" is a state the
        // reading knows how to handle, and inventing a middle answer would
        // put a dot on a chart that nobody put there.
        $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'in:1,2,3,4,5,'.Instrument::SKIPPED],
        ]);

        $answers = array_intersect_key(
            $request->input('answers', []),
            array_flip($statements),
        );

        $profile = $this->openSitting();

        if ($profile === null) {
            return redirect()->route('profiling.results');
        }

        $profile->recordAnswers(array_filter($answers, fn ($v) => $v !== null && $v !== ''));

        if ($part < Instrument::lastPart()) {
            return redirect()->route('profiling.part', $part + 1);
        }

        $profile->markComplete();

        return redirect()->route('profiling.results')
            ->with('status', __('Thank you. Your counsellor will go through this with you.'));
    }

    /**
     * Put it aside.
     *
     * Recorded, because refusing is allowed and the record has to be able to
     * tell "asked and declined" apart from "never asked" — otherwise the
     * only way to look willing is to answer.
     */
    public function defer()
    {
        $this->openSitting()?->defer();

        return redirect()->to(Auth::user()->homePath())
            ->with('status', __('Put aside. Your counsellor will raise it at your next session.'));
    }

    /**
     * The sitting currently open to be answered.
     *
     * A finished sitting is never reopened. Somebody who has answered has
     * answered, and letting them edit it afterwards would make the record
     * of what they said on the day into a document they could be leaned on
     * to revise. The next sitting is opened by a counsellor, which is also
     * what makes a reassessment an appointment rather than a form sitting
     * there inviting another go.
     */
    private function openSitting(): ?PsychologicalProfile
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Queried rather than read off the relation: a cached `hasOne` that
        // was loaded before the first sitting existed still reads null, and
        // this method would answer that by creating another one. Five parts
        // posted in a row is exactly the shape that happens in.
        $latest = PsychologicalProfile::where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        if ($latest !== null && $latest->isComplete()) {
            return null;
        }

        return $latest ?? PsychologicalProfile::create([
            'user_id' => $user->id,
            'round' => 1,
        ]);
    }
}

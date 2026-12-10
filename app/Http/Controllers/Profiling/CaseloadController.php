<?php

namespace App\Http\Controllers\Profiling;

use App\Http\Controllers\Controller;
use App\Models\PsychologicalProfile;
use App\Models\RehabilitationPlan;
use App\Models\User;
use App\Support\Profiling\Needs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The counsellor's side: a caseload, and the plans drawn up from it.
 *
 * Everything here answers "who needs me next", which is why the dashboard
 * opens on work outstanding rather than on totals. The totals are there,
 * but underneath: a counsellor arriving in the morning wants the two drafts
 * waiting for a signature, not the fact that 46 plans are running fine.
 */
class CaseloadController extends Controller
{
    public function dashboard()
    {
        $students = $this->caseload();

        return view('pages.lecturer.profiling.caseload', [
            'rows' => $students,
            'attention' => $this->attention($students),
            'awaiting' => $students->filter(fn ($r) => $r['plan']?->isDraft())->count(),
            'active' => $students->filter(fn ($r) => $r['plan']?->isApproved())->count(),
            'profiled' => $students->filter(fn ($r) => $r['profile']?->isComplete())->count(),
            'declined' => $students->filter(fn ($r) => $r['profile']?->isDeferred())->count(),
            'readiness' => $this->readinessMix($students),
        ]);
    }

    /** Every participant, filterable by what is outstanding. */
    public function plans(Request $request)
    {
        $filter = $request->query('show', 'all');

        // Loaded once and filtered in memory. This used to ask the database
        // for every participant, profile and plan a second time purely to
        // put four numbers on the filter chips.
        $all = $this->caseload();

        $matches = fn (array $r, string $f) => match ($f) {
            'awaiting' => (bool) $r['plan']?->isDraft(),
            'active' => (bool) $r['plan']?->isApproved(),
            'no-profile' => ! $r['profile']?->isComplete(),
            default => true,
        };

        return view('pages.lecturer.profiling.plans', [
            'rows' => $all->filter(fn ($r) => $matches($r, $filter))->values(),
            'filter' => $filter,
            'counts' => [
                'all' => $all->count(),
                'awaiting' => $all->filter(fn ($r) => $matches($r, 'awaiting'))->count(),
                'active' => $all->filter(fn ($r) => $matches($r, 'active'))->count(),
                'no-profile' => $all->filter(fn ($r) => $matches($r, 'no-profile'))->count(),
            ],
        ]);
    }

    /** One person's plan: the needs behind it and what they produced. */
    public function plan(User $student)
    {
        abort_unless($student->isStudent(), 404);

        \App\Models\ProfileAccess::record($student, Auth::user(), \App\Models\ProfileAccess::PLAN);

        return view('pages.lecturer.profiling.plan', [
            'student' => $student,
            'plan' => $student->rehabilitationPlan,
            'profile' => $student->psychologicalProfile,
        ]);
    }

    /**
     * Confirm the needs, and draft what follows from them.
     *
     * The programmes are derived here and stored, not derived again on the
     * way out: a plan has to keep saying why it was drawn up this way after
     * somebody revises the assessment behind it.
     */
    public function draft(Request $request, User $student)
    {
        abort_unless($student->isStudent(), 404);

        $request->validate([
            'needs' => ['required', 'array'],
            'needs.*' => ['required', 'in:'.implode(',', Needs::LEVELS)],
        ]);

        $needs = Needs::clean($request->input('needs'));
        $profile = $student->psychologicalProfile;

        $plan = RehabilitationPlan::firstOrCreate(['user_id' => $student->id]);
        $plan->revise($needs, Needs::programmesFor($needs, $profile), Auth::user());

        return redirect()->route('profiling.plan', $student)
            ->with('status', __('Needs confirmed. The draft plan is below — nothing starts until you approve it.'));
    }

    public function approve(User $student)
    {
        abort_unless($student->isStudent(), 404);

        $plan = $student->rehabilitationPlan;

        abort_if($plan === null || $plan->programmes === null, 404);

        $plan->approve(Auth::user());

        return redirect()->route('profiling.plan', $student)
            ->with('status', __('Plan approved. :name has been added to the caseload.', ['name' => $student->name]));
    }

    /**
     * Open the next sitting for somebody.
     *
     * A counsellor's act, not a button on the participant's own screen.
     * Reassessment is an appointment -- the questionnaire is meant to be
     * offered, with somebody there to read the result -- and a form sitting
     * permanently open would turn "answer again in six months" into "answer
     * again whenever you feel like it", which is not the same instrument.
     */
    public function reassess(User $student)
    {
        abort_unless($student->isStudent(), 404);

        $latest = $student->psychologicalProfile;

        // One sitting open at a time. Without this, a second click would
        // abandon a half-finished questionnaire and start a third.
        abort_if($latest !== null && ! $latest->isComplete(), 409);

        PsychologicalProfile::create([
            'user_id' => $student->id,
            'round' => ($latest?->round ?? 0) + 1,
        ]);

        return redirect()->route('profiling.review', $student)
            ->with('status', __('Reassessment opened. :name will be invited on their dashboard.', ['name' => $student->name]));
    }

    /** The whole cohort, in aggregate: needs, programmes and pathways. */
    public function programmes()
    {
        $rows = $this->caseload();

        $needTally = [];
        foreach (array_keys(Needs::ALL) as $key) {
            $needTally[$key] = ['High' => 0, 'Moderate' => 0];
        }

        $programmeTally = [];

        foreach ($rows as $row) {
            foreach ($row['plan']?->needs ?? [] as $key => $level) {
                if (isset($needTally[$key][$level])) {
                    $needTally[$key][$level]++;
                }
            }

            foreach ($row['plan']?->programmes ?? [] as $programme) {
                $name = $programme['name'];
                $programmeTally[$name] ??= ['enrolled' => 0, 'approved' => 0];
                $programmeTally[$name]['enrolled']++;

                if ($row['plan']->isApproved()) {
                    $programmeTally[$name]['approved']++;
                }
            }
        }

        arsort($programmeTally);

        return view('pages.lecturer.profiling.programmes', [
            'needTally' => $needTally,
            'programmeTally' => $programmeTally,
            'pathways' => $this->pathways($rows),
            'total' => $rows->count(),
        ]);
    }

    /**
     * Every student in this institution, with their profile and plan.
     *
     * Eager-loaded rather than walked: a caseload screen that asks the
     * database twice per person is fine at twenty and unusable at four
     * hundred, and the prison this was built for is nearer the latter.
     */
    private function caseload()
    {
        // Not memoised on the controller. The router caches the controller
        // instance on the Route object, which outlives the request in any
        // long-lived process -- a test run, or Octane -- so a property
        // cache here served a second request the first one's data, and a
        // plan drafted in between simply did not appear. The screens that
        // need this twice pass it along instead.
        return User::query()
            ->where('role', 'student')
            // `courses` is eager-loaded for the pathways tally, which
            // otherwise asked once per participant: 49 queries for 30
            // people, and linear from there.
            ->with(['psychologicalProfile', 'rehabilitationPlan', 'courses'])
            ->orderBy('name')
            ->get()
            ->map(fn (User $student) => [
                'student' => $student,
                'profile' => $student->psychologicalProfile,
                'plan' => $student->rehabilitationPlan,
                'reading' => $student->psychologicalProfile?->isComplete()
                    ? $student->psychologicalProfile->reading()
                    : null,
            ]);
    }

    /**
     * What is waiting, worst first.
     *
     * A positive mood screen outranks a draft awaiting signature, because
     * one of them is a person who said they have felt low most days for a
     * fortnight and the other is paperwork.
     */
    private function attention($rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            if ($row['reading']?->moodFlag()) {
                $out[] = [
                    'student' => $row['student'],
                    'title' => __('Positive mood screen'),
                    'detail' => __('A psychologist should review within 48 hours.'),
                    'urgent' => true,
                    'action' => __('Open profile'),
                    'route' => route('profiling.review', $row['student']),
                ];
            }
        }

        foreach ($rows as $row) {
            if ($row['plan']?->isDraft()) {
                $out[] = [
                    'student' => $row['student'],
                    'title' => __('Draft plan ready'),
                    'detail' => trans_choice(':count programme to review|:count programmes to review',
                        count($row['plan']->programmes ?? []), ['count' => count($row['plan']->programmes ?? [])]),
                    'urgent' => false,
                    'action' => __('Review'),
                    'route' => route('profiling.plan', $row['student']),
                ];
            }
        }

        foreach ($rows as $row) {
            if ($row['reading'] !== null && $row['reading']->hasLowConfidence() && $row['plan'] === null) {
                $out[] = [
                    'student' => $row['student'],
                    'title' => __('Low confidence profile'),
                    'detail' => $row['reading']->confidenceReason().'. '.__('Rely on the interview.'),
                    'urgent' => false,
                    'action' => __('Open profile'),
                    'route' => route('profiling.review', $row['student']),
                ];
            }
        }

        return $out;
    }

    private function readinessMix($rows): array
    {
        $mix = [__('Ready to act') => 0, __('Getting ready') => 0, __('Not yet') => 0, __('Not answered') => 0];

        foreach ($rows as $row) {
            $stage = $row['reading']?->readinessStage() ?? __('Not answered');
            $mix[$stage] = ($mix[$stage] ?? 0) + 1;
        }

        return $mix;
    }

    /**
     * Which trade each person is heading for, taken from what they study.
     *
     * The modules are the pathway. A separate list of "pathways" maintained
     * beside the course catalogue would be the same information written
     * twice, and the second copy is the one that goes stale.
     */
    private function pathways($rows): array
    {
        $out = [];

        foreach ($rows as $row) {
            foreach ($row['student']->courses as $course) {
                $out[$course->name] ??= 0;
                $out[$course->name]++;
            }
        }

        arsort($out);

        return $out;
    }
}

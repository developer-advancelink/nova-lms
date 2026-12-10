<?php

namespace App\Services;

use App\Models\Announcement;
use App\Models\Assignment;
use App\Models\PsychologicalProfile;
use App\Models\RehabilitationPlan;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What is waiting for one person, from the records that already say so.
 *
 * There is no notifications table and nothing is written when an event
 * happens. Alerts are derived on the way out from the same rows the
 * dashboards read — an unmarked submission, a notice posted to your
 * department, a deadline three days off — so a bell can never disagree with
 * the screen it sits above, and nothing has to be backfilled for the
 * feature to work on data that already exists.
 *
 * The cost of that choice is a handful of queries per page rather than one,
 * and no record of having dismissed a single alert: you have seen them or
 * you have not. For a caseload of hundreds that is the right trade. For
 * tens of thousands it would not be, and the answer then is to write rows
 * when things happen rather than to make this cleverer.
 */
class AlertService
{
    /** A deadline further out than this is not news yet. */
    private const DUE_WITHIN_DAYS = 7;

    /** Notices older than this have stopped being an alert. */
    private const NOTICE_DAYS = 14;

    private const MAX = 12;

    public function __construct(private InboxService $inbox) {}

    /**
     * Everything waiting for this person, newest first.
     *
     * @return Collection<int, array{kind: string, title: string, detail: string, href: string, at: \Illuminate\Support\Carbon, urgent: bool}>
     */
    public function for(User $user): Collection
    {
        $alerts = collect()
            ->concat($this->unreadMessages($user))
            ->concat($this->notices($user));

        if ($user->isStudent()) {
            $alerts = $alerts
                ->concat($this->dueSoon($user))
                ->concat($this->markedWork($user));
        }

        if ($user->isLecturer()) {
            $alerts = $alerts->concat($this->awaitingMarking($user));
        }

        if ($user->isCounsellor() && config('tenant.features.profiling', false)) {
            $alerts = $alerts->concat($this->caseload($user));
        }

        return $alerts->sortByDesc('at')->values()->take(self::MAX);
    }

    /** How many of those the person has not already seen. */
    public function unseenCount(User $user): int
    {
        $since = $user->alerts_seen_at;

        return $this->for($user)
            ->filter(fn (array $a) => $since === null || $a['at']->greaterThan($since))
            ->count();
    }

    public function markSeen(User $user): void
    {
        $user->forceFill(['alerts_seen_at' => now()])->save();
    }

    /**
     * One line for the lot rather than one per conversation.
     *
     * The Chats rail already carries a per-conversation count, and a bell
     * that repeats it five times buries everything else under whichever
     * group chat is busiest today.
     */
    private function unreadMessages(User $user): array
    {
        $total = $this->inbox->unreadTotal($user);

        if ($total === 0) {
            return [];
        }

        $latest = \App\Models\Message::query()
            ->whereHas('conversation.participants', fn ($q) => $q->where('users.id', $user->id))
            ->where('user_id', '!=', $user->id)
            ->latest('created_at')
            ->first();

        return [[
            'kind' => 'chat',
            'title' => trans_choice(':count unread message|:count unread messages', $total, ['count' => $total]),
            'detail' => __('In your chats'),
            'href' => $user->inboxPath(),
            'at' => $latest?->created_at ?? now(),
            'urgent' => false,
        ]];
    }

    private function notices(User $user): array
    {
        return Announcement::visibleTo($user)
            // Not your own. An admin who has just posted to their
            // department does not need telling about it, and their bell
            // would otherwise fill with their own work.
            ->where(fn ($q) => $q->whereNull('posted_by')->orWhere('posted_by', '!=', $user->id))
            ->where('created_at', '>=', now()->subDays(self::NOTICE_DAYS))
            ->with('course')
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (Announcement $notice) => [
                'kind' => 'notice',
                'title' => $notice->title,
                'detail' => $notice->course?->code ?? __('Announcement'),
                'href' => $user->homePath(),
                'at' => $notice->created_at,
                'urgent' => false,
            ])
            ->all();
    }

    /** Work due within the week that this student has not handed in. */
    private function dueSoon(User $user): array
    {
        $courseIds = $user->courses()->pluck('courses.id');

        return Assignment::whereIn('course_id', $courseIds)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [now(), now()->addDays(self::DUE_WITHIN_DAYS)])
            ->whereDoesntHave('submissions', fn ($q) => $q->where('user_id', $user->id))
            ->with('course')
            ->orderBy('due_date')
            ->take(5)
            ->get()
            ->map(fn (Assignment $assignment) => [
                'kind' => 'deadline',
                'title' => $assignment->title,
                'detail' => __('Due :when', ['when' => $assignment->due_date->diffForHumans()]),
                'href' => route('student.assignments.show', [$assignment->course, $assignment]),
                // Sorted by when it is due, not when it was set: a deadline
                // becomes news as it approaches.
                'at' => $assignment->due_date,
                'urgent' => $assignment->due_date->isToday(),
            ])
            ->all();
    }

    private function markedWork(User $user): array
    {
        return Submission::where('user_id', $user->id)
            ->whereNotNull('grade')
            ->with('assignment.course')
            ->latest('updated_at')
            ->take(3)
            ->get()
            ->filter(fn (Submission $s) => $s->assignment !== null)
            ->map(fn (Submission $s) => [
                'kind' => 'grade',
                'title' => __('Marked: :title', ['title' => $s->assignment->title]),
                'detail' => $s->grade,
                'href' => route('student.assignments.show', [$s->assignment->course, $s->assignment]),
                'at' => $s->updated_at,
                'urgent' => false,
            ])
            ->all();
    }

    private function awaitingMarking(User $user): array
    {
        $courseIds = $user->taughtCourses()->pluck('courses.id');

        $count = Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->whereNull('grade')
            ->count();

        if ($count === 0) {
            return [];
        }

        $latest = Submission::whereHas('assignment', fn ($q) => $q->whereIn('course_id', $courseIds))
            ->whereNull('grade')
            ->latest('submitted_at')
            ->first();

        return [[
            'kind' => 'marking',
            'title' => trans_choice(':count submission to mark|:count submissions to mark', $count, ['count' => $count]),
            'detail' => __('Across your modules'),
            'href' => '/lecturer/courses',
            'at' => $latest?->submitted_at ?? now(),
            'urgent' => false,
        ]];
    }

    /**
     * The two things on a counsellor's caseload that will not wait.
     *
     * A positive mood screen is marked urgent and a draft plan is not,
     * which is the same ordering the caseload dashboard uses: one is a
     * person who said they have felt low most days for a fortnight, the
     * other is a signature.
     */
    private function caseload(User $user): array
    {
        $out = [];

        $flagged = PsychologicalProfile::whereNotNull('completed_at')
            ->with('user')
            ->latest('completed_at')
            ->take(20)
            ->get()
            ->filter(fn (PsychologicalProfile $p) => $p->reading()->moodFlag())
            ->take(3);

        foreach ($flagged as $profile) {
            $out[] = [
                'kind' => 'wellbeing',
                'title' => __('Positive mood screen: :name', ['name' => $profile->user->name]),
                'detail' => __('A psychologist should review within 48 hours.'),
                'href' => route('profiling.review', $profile->user),
                'at' => $profile->completed_at,
                'urgent' => true,
            ];
        }

        $drafts = RehabilitationPlan::whereNull('approved_at')
            ->whereNotNull('drafted_at')
            ->with('user')
            ->latest('drafted_at')
            ->take(3)
            ->get();

        foreach ($drafts as $plan) {
            $out[] = [
                'kind' => 'plan',
                'title' => __('Draft plan ready: :name', ['name' => $plan->user->name]),
                'detail' => __('Waiting for your approval'),
                'href' => route('profiling.plan', $plan->user),
                'at' => $plan->drafted_at,
                'urgent' => false,
            ];
        }

        return $out;
    }
}

{{-- WHERE ONE STUDENT STANDS ON ONE ASSIGNMENT

     Expects:
       $assignment
       $submission  this student's submission, or null

     Three places on the course page ask this question — the home card, the
     module outline and the assignments tab — and they used to answer it three
     different ways: only the module outline looked at the submission, so work
     already handed in still read as "Closed" on the other two.
     App\Enums\AssignmentStatus is the one answer, and this is the one way of
     showing it.
--}}
@php
    $status = \App\Enums\AssignmentStatus::of($assignment, $submission);

    // Covers a score and a letter typed before scores existed.
    $letter = $submission?->letterGrade();
@endphp

<div class="flex items-center gap-2 flex-shrink-0">

    @if($letter)
        {{-- The mark itself says more than the word "Graded" would. --}}
        <span class="text-xs font-medium {{ $submission->gradePillClasses() }} rounded-full px-2.5 py-0.5">
            {{ $submission->scoreLabel() ? $submission->scoreLabel().' · '.$letter : $letter }}
        </span>
    @else
        <span class="text-xs font-medium border rounded-full px-2.5 py-0.5 {{ $status->pillClasses() }}">
            {{ $status->label() }}
        </span>
    @endif

    {{-- Still open but the clock runs out today, which is worth saying more
         loudly than "Ongoing" on its own does. --}}
    @if($status === \App\Enums\AssignmentStatus::Ongoing && $assignment->due_date?->isToday())
        <span class="text-xs font-medium text-amber-800 bg-amber-100 border border-amber-300 rounded-full px-2.5 py-0.5">
            {{ __('Due today') }}
        </span>
    @endif

</div>

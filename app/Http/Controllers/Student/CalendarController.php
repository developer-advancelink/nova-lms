<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\CourseDirectory;
use App\Support\CalendarFilter;
use App\Support\CalendarMonth;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CalendarController extends Controller
{
    public function __invoke(Request $request, CourseDirectory $courses): View
    {
        $enrolledCourses = $courses->visibleTo($request->user());

        // The filter intersects its ?courses[] against these ids, so it cannot
        // reach past what this student is enrolled in.
        $filter = CalendarFilter::fromRequest($request, $enrolledCourses->pluck('id'));
        $calendar = new CalendarMonth($filter);

        return view('pages.student.calendar.index', [
            'filter'          => $filter,
            'currentMonth'    => $filter->month,
            'events'          => $calendar->events(),
            'upcoming'        => $calendar->agenda(),
            'filterCourses'   => $enrolledCourses,
            'enrolledCourses' => $enrolledCourses,
        ]);
    }
}

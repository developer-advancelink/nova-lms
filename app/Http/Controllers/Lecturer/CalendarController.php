<?php

namespace App\Http\Controllers\Lecturer;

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
        $courseList = $courses->visibleTo($request->user(), ['students']);

        $filter = CalendarFilter::fromRequest($request, $courseList->pluck('id'));
        $calendar = new CalendarMonth($filter);

        return view('pages.lecturer.calendar.index', [
            'filter'        => $filter,
            'currentMonth'  => $filter->month,
            'events'        => $calendar->events(),
            'upcoming'      => $calendar->agenda(),
            'filterCourses' => $courseList,
            'courses'       => $courseList,
        ]);
    }
}

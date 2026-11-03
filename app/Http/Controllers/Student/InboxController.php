<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\CourseDirectory;
use App\Services\InboxService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function __invoke(Request $request, InboxService $inbox, CourseDirectory $courses): View
    {
        $user = $request->user();
        $enrolledCourses = $courses->visibleTo($user);

        // Opened first, because it marks the conversation read — count the
        // unread before that and the chat you are looking at keeps its badge.
        // openFor() returns null for an id that is not this student's, so a
        // hand-typed ?c= lands on the empty state rather than someone else's
        // conversation.
        $active = $inbox->openFor($user, $request->query('c'));
        $conversations = $inbox->conversationsFor($user);

        return view('pages.student.inbox.index', [
            'conversations'   => $conversations,
            'unreadCounts'    => $inbox->unreadCounts($user, $conversations),
            'active'          => $active,
            // Students chat with the lecturers teaching their modules and the
            // classmates enrolled in them.
            'recipients'      => $inbox->recipientsFor($user),
            'inboxCourses'    => $enrolledCourses,
            'enrolledCourses' => $enrolledCourses,
        ]);
    }
}

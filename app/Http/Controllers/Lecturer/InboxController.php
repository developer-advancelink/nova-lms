<?php

namespace App\Http\Controllers\Lecturer;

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
        $courseList = $courses->visibleTo($user, ['students']);

        // Opened first, because it marks the conversation read — count the
        // unread before that and the chat you are looking at keeps its badge.
        $active = $inbox->openFor($user, $request->query('c'));
        $conversations = $inbox->conversationsFor($user);

        return view('pages.lecturer.inbox.index', [
            'conversations' => $conversations,
            'unreadCounts'  => $inbox->unreadCounts($user, $conversations),
            'active'        => $active,
            // Lecturers chat with the students enrolled in their own modules.
            'recipients'    => $inbox->recipientsFor($user),
            'inboxCourses'  => $courseList,
            'courses'       => $courseList,
        ]);
    }
}

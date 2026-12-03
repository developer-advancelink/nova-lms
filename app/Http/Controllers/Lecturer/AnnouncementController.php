<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        $request->validate([
            'title' => ['required', 'string'],
            'body'  => ['required', 'string'],
        ]);

        $course->announcements()->create([
            'posted_by' => $request->user()->id,
            'title'     => $request->input('title'),
            'body'      => $request->input('body'),
        ]);

        return redirect()->back()->with('success', __('Announcement posted.'));
    }

    /**
     * Take one back down.
     *
     * There was no way to: a module notice could be posted and never removed,
     * by anyone. The admin screens cannot reach these either — Announcement::
     * scopeManageableBy() excludes anything with a course on it, on the
     * grounds that a module's notices are the lecturer's to manage. This is
     * the screen that was supposed to let them.
     *
     * {announcement} resolves as $course->announcements()->find(...) under the
     * route group's scopeBindings, so the course segment is load-bearing: a
     * lecturer cannot pass their own module's id and delete a notice from
     * somebody else's. That is the exact trap the materials route fell into
     * before it was scoped.
     */
    public function destroy(Course $course, Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return redirect()->back()->with('success', __('Announcement deleted.'));
    }
}

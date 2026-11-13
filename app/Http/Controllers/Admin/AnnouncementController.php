<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAnnouncementRequest;
use App\Models\Announcement;
use App\Services\AdminDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Announcements an admin posts — to a department, or to everyone.
 *
 * Open to all three kinds of admin, unlike the module screens, because the
 * system admin's maintenance notices are exactly the kind of thing only they
 * should be sending. What differs between them is the audience they may pick,
 * which AdminDirectory decides. How far they may narrow it within that
 * audience - everyone, staff, students - does not differ: that is a property
 * of the message, not of the sender.
 *
 * Course announcements are not managed here. They belong to the lecturer who
 * posted them and stay on the course page, which is why manageableBy() only
 * ever returns the ones with no course.
 */
class AnnouncementController extends Controller
{
    public function __construct(private AdminDirectory $admins)
    {
    }

    public function index(Request $request): View
    {
        $admin = $request->user();

        return view('pages.admin.announcements.index', [
            'announcements' => Announcement::manageableBy($admin)
                ->with('poster')
                ->latest()
                ->paginate(20),

            'audiences'   => $this->admins->announcementAudiences($admin),
            'roles'       => $this->admins->announcementRoles($admin),
            'defaultRole' => $this->admins->defaultAnnouncementRole($admin),
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        $announcement = Announcement::create([
            'course_id'     => null,
            'department'    => $request->audience(),
            'audience_role' => $request->audienceRole(),
            'posted_by'     => $request->user()->id,
            'title'         => $request->validated()['title'],
            'body'          => $request->validated()['body'],
        ]);

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', __('Announcement posted to :audience.', ['audience' => $announcement->audienceLabel()]));
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        // Bound from the whole table, so it has to be checked against the same
        // scope the listing uses. 404 rather than 403, as everywhere else.
        abort_unless(
            Announcement::manageableBy($request->user())->whereKey($announcement->id)->exists(),
            404
        );

        $announcement->delete();

        return redirect()
            ->route('admin.announcements.index')
            ->with('success', __('Announcement withdrawn.'));
    }
}

{{-- ADMIN NOTICES — the department and system-wide announcements

     Course announcements stay on the course page, where their context is.
     These two kinds have no course to sit under, so the dashboard is where
     they land: the one screen everybody opens.

     Expects $notices, an Announcement collection already filtered by
     Announcement::visibleTo().
--}}
@if(($notices ?? collect())->isNotEmpty())
    <div class="space-y-3">
        @foreach($notices as $notice)
            @include('partials.announcement-card', ['announcement' => $notice])
        @endforeach
    </div>
@endif

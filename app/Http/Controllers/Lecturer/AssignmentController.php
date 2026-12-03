<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        $request->validate([
            'title'       => ['required', 'string'],
            'description' => ['nullable', 'string'],
            'week'        => ['nullable', 'string', 'max:30'],
            'total_marks' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'due_date'    => ['required', 'date'],
            'file'        => ['nullable', 'file', 'mimes:pdf,docx,pptx', 'max:10240'],
        ]);

        $course->assignments()->create(
            $request->only('title', 'description', 'week', 'total_marks', 'due_date')
        );

        return redirect()->back()->with('success', __('Assignment created successfully.'));
    }
}

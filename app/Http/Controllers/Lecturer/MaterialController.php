<?php

namespace App\Http\Controllers\Lecturer;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Support\ModuleOutline;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    public function store(Request $request, Course $course): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string'],
            'file'  => ['required', 'file', 'mimes:pdf,docx,pptx', 'max:10240'],
            'type'  => ['nullable', 'string'],
            'week'  => ['nullable', 'string'],
            // Only asked for when the lecturer chose to name their own type.
            // 'assignment' is refused: assignments are not materials, and a
            // module filed under that word would land in the week's
            // assignment block, which does not know how to draw it.
            'custom_type' => [
                'required_if:type,other',
                'nullable',
                'string',
                'max:40',
                'not_in:assignment,Assignment,assignments,Assignments',
            ],
        ], [], [
            'custom_type' => __('type'),
        ]);

        // 'other' is the choice, not the answer: what gets stored is the word
        // the lecturer typed, so the outline can group and head it like any
        // other type.
        $type = ($validated['type'] ?? 'notes') === 'other'
            ? $validated['custom_type']
            : ($validated['type'] ?? 'notes');

        $course->materials()->create([
            'title'    => $validated['title'],
            'type'     => ModuleOutline::normaliseType($type),
            'week'     => $request->input('week'),
            'file_url' => $request->file('file')->store('materials', 'public'),
        ]);

        return redirect()->back()->with('success', __('Module uploaded successfully.'));
    }

    /**
     * {material} is resolved as $course->materials()->find(...) by the route
     * group's scopeBindings(), so the course segment is load-bearing. Before
     * that it was accepted and ignored entirely, which let any lecturer delete
     * any material in the system by passing their own course id.
     */
    public function destroy(Course $course, CourseMaterial $material): RedirectResponse
    {
        if ($material->file_url) {
            Storage::disk('public')->delete($material->file_url);
        }

        $material->delete();

        return redirect()->back()->with('success', __('Module deleted.'));
    }
}

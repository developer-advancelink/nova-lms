<?php

namespace App\Http\Requests;

use App\Models\Submission;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A student handing work in.
 *
 * Authorisation is the route's job, not this class's: {course} resolves
 * through the student's own enrolments and {assignment} is scoped to that
 * course, so anything they are not entitled to has already 404'd by the time
 * this runs.
 */
class SubmitAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:'.Submission::MAX_FILES],
            'files.*' => [
                'file',
                // Coursework is not only documents: a zip is how code and
                // anything multi-file arrives, and a photograph is how
                // practical and workshop evidence does.
                'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,zip,png,jpg,jpeg',
                // Per file, and the same ceiling the lecturer's own uploads
                // use.
                'max:10240',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'files.required' => __('Choose a file to hand in.'),
            'files.max' => trans_choice(
                'You can attach at most :count file.|You can attach at most :count files.',
                Submission::MAX_FILES,
                ['count' => Submission::MAX_FILES],
            ),
            'files.*.mimes' => __('That file type cannot be handed in. Use a document, a spreadsheet, a slide deck, a zip or an image.'),
            'files.*.max' => __('Each file must be 10 MB or smaller.'),
        ];
    }
}

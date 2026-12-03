<?php

namespace App\Http\Requests;

use App\Services\CourseDirectory;
use App\Services\InboxService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Starting a chat — direct or group.
 *
 * Every named person is checked against InboxService::recipientsFor(), the same
 * list the picker renders. That is what stops a hand-posted participants[]
 * from pulling someone out of the other department into a group.
 */
class StartConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $user = $this->user();
        $allowed = app(InboxService::class)->allowedRecipientIds($user);
        $courseIds = app(CourseDirectory::class)->visibleIds($user)->all();

        return [
            'type'           => ['required', Rule::in(['direct', 'group'])],

            'recipient_id'   => ['required_if:type,direct', 'nullable', Rule::in($allowed)],

            'name'           => ['required_if:type,group', 'nullable', 'string', 'max:80'],
            'participants'   => ['required_if:type,group', 'array', 'min:1'],
            'participants.*' => [Rule::in($allowed)],

            'course_id'      => ['nullable', Rule::in($courseIds)],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_id.in'   => __('You cannot message that person.'),
            'participants.*.in' => __('One of those people is not someone you can message.'),
            'participants.min'  => __('Add at least one other person to the group.'),
            'name.required_if'  => __('Give the group a name.'),
            'course_id.in'      => __('That module is not one of yours.'),
        ];
    }
}

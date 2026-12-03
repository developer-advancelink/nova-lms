<?php

namespace App\Http\Requests\Admin;

use App\Services\AdminDirectory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Posting an announcement, bounded by who is posting.
 *
 * The audience allow-list is the whole guard: a department admin can only
 * name their own department, and only the system admin can name the empty
 * audience that means everyone. Both come from AdminDirectory, the same
 * method the form renders from, so the picker and the validation cannot
 * drift apart.
 */
class StoreAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $admins = app(AdminDirectory::class);

        $allowed = array_column($admins->announcementAudiences($this->user()), 'value');
        $allowedRoles = $admins->announcementRoleValues($this->user());

        return [
            // '' is system-wide; a department value is that department. Not
            // nullable: an absent audience must fail rather than quietly
            // become the widest one.
            'department' => ['present', Rule::in($allowed)],

            // Nullable where the audience is 'present', and not by
            // oversight: a missing role can only ever mean "do not narrow",
            // which is the audience that was just validated above. It cannot
            // reach anyone the audience does not already cover, so failing
            // open here widens nothing.
            'audience_role' => ['nullable', Rule::in($allowedRoles)],

            'title' => ['required', 'string', 'max:120'],
            'body'  => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'department.present' => __('Choose who this announcement is for.'),
            'department.in'      => __('You cannot announce to that audience.'),
            'audience_role.in'   => __('That is not a group you can narrow this to.'),
        ];
    }

    /**
     * The audience as the table stores it: null for everyone.
     */
    public function audience(): ?string
    {
        return $this->input('department') ?: null;
    }

    /**
     * The narrowing as the table stores it: null for no narrowing.
     */
    public function audienceRole(): ?string
    {
        return $this->input('audience_role') ?: null;
    }
}

<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminScope;
use App\Enums\Gender;
use App\Models\User;
use App\Services\AdminDirectory;
use App\Support\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Creating an account, bounded by who is doing the creating.
 *
 * This is the escalation guard. A department admin may appoint another admin —
 * the client asked for that — which is only safe because the role and
 * department allow-lists come from AdminDirectory and offer them their own
 * department and nothing else. Hand-posting department=PE, or omitting it to
 * try for a department-less super admin, fails here rather than in the view.
 */
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Reaching this request already means passing the 'admin' middleware.
        return true;
    }

    public function rules(): array
    {
        $admins = app(AdminDirectory::class);
        $acting = $this->user();

        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],

            'role'  => ['required', Rule::in($admins->assignableRoles($acting))],

            // How far a new admin's authority reaches. Bounded by the
            // appointer's own, so nobody can create an admin wider than
            // themselves. Ignored for students and lecturers.
            'admin_scope' => [
                'required_if:role,admin',
                'nullable',
                Rule::in($admins->assignableScopeValues($acting)),
            ],

            // Required for everyone except the two admin scopes that belong to
            // no single department.
            'department' => [
                Rule::requiredIf(fn () => ! $this->belongsToNoDepartment()),
                'nullable',
                Rule::in($admins->assignableDepartmentValues($acting)),
            ],

            'id_number' => ['nullable', 'string', 'max:50'],

            // Drives which portrait the account shows and nothing else,
            // so it stays optional: an account without one falls back to
            // the drawn placeholder rather than being refused.
            'gender' => ['nullable', Rule::in(Gender::values())],

            // The "must not contain the holder's name" check needs the name
            // being submitted, not the admin's own.
            'password' => PasswordPolicy::rules(new User(['name' => $this->input('name')])),
        ];
    }

    public function messages(): array
    {
        return PasswordPolicy::messages() + [
            'department.required'    => __('Choose a department for this account.'),
            'department.in'          => __('You cannot create accounts in that department.'),
            'role.in'                => __('You cannot create an account with that role.'),
            'admin_scope.required_if' => __('Choose how far this admin\'s authority reaches.'),
            'admin_scope.in'          => __('You cannot create an admin with more reach than your own.'),
        ];
    }


    /**
     * True when the account being saved is an admin whose scope spans no
     * single department — the system admin, or one running all of them.
     */
    private function belongsToNoDepartment(): bool
    {
        return $this->input('role') === 'admin'
            && in_array($this->input('admin_scope'), [
                AdminScope::System->value,
                AdminScope::AllDepartments->value,
            ], true);
    }

    protected function prepareForValidation(): void
    {
        // Select elements post an empty string rather than omitting the field.
        $this->merge([
            'department'  => $this->input('department') ?: null,
            // "Not set" posts an empty string; the column is nullable and
            // every view branches on null, so it has to arrive as null.
            'gender'      => $this->input('gender') ?: null,
            // Scope means nothing for a student or lecturer; clearing it keeps
            // a stale value from a switched role out of the database.
            'admin_scope' => $this->input('role') === 'admin'
                ? ($this->input('admin_scope') ?: null)
                : null,
        ]);

        // An admin who runs no single department has no department.
        if ($this->belongsToNoDepartment()) {
            $this->merge(['department' => null]);
        }
    }
}

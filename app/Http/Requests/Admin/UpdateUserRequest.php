<?php

namespace App\Http\Requests\Admin;

use App\Enums\AdminScope;
use App\Enums\Gender;
use App\Services\AdminDirectory;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Editing an account, bounded the same way as creating one.
 *
 * Whether this admin may touch the account at all is decided before the
 * request runs, by UserController::guard(). What is left here is what they may
 * change it into — which is where an admin could otherwise escalate by
 * editing rather than creating.
 */
class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $admins = app(AdminDirectory::class);
        $acting = $this->user();
        $user = $this->route('user');

        return [
            'name'  => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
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
            'bio'       => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'department.required'    => __('Choose a department for this account.'),
            'department.in'          => __('You cannot move accounts into that department.'),
            'role.in'                => __('You cannot give an account that role.'),
            'admin_scope.required_if' => __('Choose how far this admin\'s authority reaches.'),
            'admin_scope.in'          => __('You cannot give an admin more reach than your own.'),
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

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $user = $this->route('user');

            if (! $user->is($this->user())) {
                return;
            }

            // There is no artisan recovery path, so an admin editing their own
            // account could otherwise lock every admin out of these screens.
            if ($this->input('role') !== $user->role) {
                $validator->errors()->add('role', 'You cannot change your own role.');
            }

            // Moving yourself to the other department would hand your account
            // to an admin team you are not part of, and take you out of the
            // one you were running.
            if ($this->input('department') !== $user->department) {
                $validator->errors()->add('department', 'You cannot change your own department.');
            }

            // Narrowing your own reach has the same shape as demoting
            // yourself: there is no artisan recovery path to widen it back.
            if ($this->input('admin_scope') !== $user->admin_scope) {
                $validator->errors()->add('admin_scope', 'You cannot change your own level of access.');
            }
        });
    }
}

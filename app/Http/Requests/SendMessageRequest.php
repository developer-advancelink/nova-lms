<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Posting into a conversation.
 *
 * Who may post is not decided here — that is participation, checked against the
 * bound conversation in the controller. This only governs what a message may
 * contain.
 */
class SendMessageRequest extends FormRequest
{
    /**
     * What may be dropped on a chat. Wider than course materials, which are
     * documents only: a chat attachment is as likely to be a screenshot of the
     * thing someone is asking about.
     */
    public const ALLOWED = 'pdf,doc,docx,ppt,pptx,xls,xlsx,txt,csv,zip,png,jpg,jpeg,gif,webp';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'body' => ['nullable', 'string', 'max:5000'],
            'file' => ['nullable', 'file', 'mimes:'.self::ALLOWED, 'max:10240'],
        ];
    }

    /**
     * Either half may be empty, but not both — a file with no words is a
     * perfectly ordinary chat message, and so is a message with no file.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (trim((string) $this->input('body')) === '' && ! $this->hasFile('file')) {
                $validator->errors()->add('body', 'Write something or attach a file.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'file.mimes' => __('That file type is not allowed here.'),
            'file.max'   => __('Attachments are limited to 10 MB.'),
        ];
    }
}

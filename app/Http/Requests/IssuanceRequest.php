<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Adds or edits an issuance. The PDF is required when adding; when editing,
 * a new one replaces the old.
 */
class IssuanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('edit-records') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:1024'],
            'issued_on' => ['required', 'date_format:Y-m-d'],
            'file' => [$this->isMethod('post') ? 'required' : 'nullable', 'file', 'extensions:pdf', 'mimetypes:application/pdf', 'max:10240'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.extensions' => 'Only PDF files are allowed.',
            'file.mimetypes' => 'The uploaded file is not a valid PDF.',
            'file.max' => 'The file exceeds the 10 MB limit.',
            'file.required' => 'Upload the issuance as a PDF.',
        ];
    }
}

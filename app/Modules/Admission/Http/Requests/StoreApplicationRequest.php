<?php

namespace App\Modules\Admission\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'dob' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:male,female,other'],
            'class_applying_for' => ['required', 'string', 'max:64'],
            'term' => ['nullable', 'string', 'max:64'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_phone' => [
                'required',
                'string',
                'regex:/^(?:\+234|234|0)[789][01]\d{8}$/',
            ],
            'guardian_email' => ['required', 'email', 'max:150'],
            'guardian_relationship' => ['nullable', 'in:father,mother,guardian,other'],
            'previous_school' => ['nullable', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'guardian_phone.regex' => 'The guardian phone must be a valid Nigerian phone number (e.g. 08012345678 or +2348012345678).',
            'dob.before' => 'The date of birth must be a date before today.',
            'documents.max' => 'You may upload at most 5 supporting documents.',
            'documents.*.max' => 'Each uploaded document must not exceed 2MB.',
        ];
    }
}

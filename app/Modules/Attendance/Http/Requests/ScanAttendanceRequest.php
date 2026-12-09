<?php

namespace App\Modules\Attendance\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ScanAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'qr' => ['required', 'string'],
            'status' => ['sometimes', 'in:present,absent,late,excused'],
            'date' => ['sometimes', 'date', 'before_or_equal:today'],
        ];
    }
}

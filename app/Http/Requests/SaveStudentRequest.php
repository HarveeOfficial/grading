<?php

namespace App\Http\Requests;

use App\Models\Student;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SaveStudentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-students') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = self::studentFields();
        $rules['student_number'][] = Rule::unique(Student::class, 'student_number')->ignore($this->route('student'));
        $departmentId = $this->user()->isDepartmentAdmin() ? $this->user()->department_id : $this->input('department_id');
        $rules['department_id'] = ['nullable', 'integer', Rule::exists('departments', 'id')];
        $rules['section_id'] = ['nullable', 'integer', Rule::exists('sections', 'id')->where('department_id', $departmentId)];
        if ($this->isMethod('put') || $this->isMethod('patch')) {
            $rules['password'] = ['nullable', 'string', 'confirmed', Password::defaults(), function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value)) {
                    return;
                }
                $studentNumber = $this->input('student_number');
                if (is_string($studentNumber) && hash_equals($studentNumber, $value)) {
                    $fail('The new password must be different from the student number.');
                }
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('The password must be at most 72 bytes and cannot contain null characters.');
                }
            }];
        }

        return $rules;
    }

    /**
     * @return array<string, list<string>>
     */
    public static function studentFields(): array
    {
        return [
            'student_number' => ['required', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
        ];
    }
}

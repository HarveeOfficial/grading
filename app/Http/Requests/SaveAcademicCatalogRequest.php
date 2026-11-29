<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAcademicCatalogRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-academics') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $id = $this->route('record');

        return match ($this->route('catalog')) {
            'academic-years' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('academic_years', 'name')->ignore($id)],
                'starts_on' => ['required', 'date_format:Y-m-d'],
                'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            ],
            'semesters' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('semesters', 'name')->ignore($id)],
            ],
            'courses' => [
                'code' => ['required', 'string', 'max:50', Rule::unique('courses', 'code')->ignore($id)],
                'name' => ['required', 'string', 'max:255'],
            ],
            'year-levels' => [
                'name' => ['required', 'string', 'max:255', Rule::unique('year_levels', 'name')->ignore($id)],
            ],
            'sections' => [
                'name' => $this->sectionNameRules($id),
                'course_id' => ['required', 'integer', Rule::exists('courses', 'id')],
                'year_level_id' => ['required', 'integer', Rule::exists('year_levels', 'id')],
            ],
            'subjects' => [
                'code' => ['required', 'string', 'max:50', Rule::unique('subjects', 'code')->ignore($id)],
                'title' => ['required', 'string', 'max:255'],
                'units' => ['required', 'numeric', 'min:0.01', 'max:999.99', 'regex:/^\d+(\.\d{1,2})?$/'],
            ],
            default => abort(404),
        };
    }

    private function sectionNameRules(?string $id): array
    {
        $rules = ['required', 'string', 'max:100'];
        $courseId = filter_var($this->input('course_id'), FILTER_VALIDATE_INT);
        $yearLevelId = filter_var($this->input('year_level_id'), FILTER_VALIDATE_INT);

        if ($courseId !== false && $yearLevelId !== false) {
            $rules[] = Rule::unique('sections', 'name')->ignore($id)
                ->where('course_id', $courseId)
                ->where('year_level_id', $yearLevelId);
        }

        return $rules;
    }
}

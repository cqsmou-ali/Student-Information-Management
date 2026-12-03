<?php

namespace App\Http\Requests\Staff;

use App\Models\Section;
use App\Models\Student;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Shared by the register and enrollment forms: course / year level / section / status rules. */
trait ChecksEnrollment
{
    /** True when a section name was chosen that the chosen course and year level do not have. */
    private bool $sectionNotFound = false;

    /**
     * The forms only ask for the section letter (A, B, ...). The course and year level are chosen
     * separately, so the letter is turned into that course and year level's section here (BSIT + 3rd Year + A = 3-A).
     */
    protected function prepareForValidation(): void
    {
        if (! $this->has('section')) {
            return; // no section name sent: section_id (if any) is used as before
        }
        $name = trim((string) $this->input('section'));
        if ($name === '') {
            $this->merge(['section_id' => null]);
            return;
        }
        $id = preg_match('/^[A-Za-z0-9]{1,10}$/', $name) !== 1 ? null : Section::withLetter($name)
            ->where('course_id', (int) $this->input('course_id'))
            ->where('year_level_id', (int) $this->input('year_level_id'))
            ->orderBy('id')->value('id');
        $this->sectionNotFound = $id === null;
        $this->merge(['section_id' => $id]);
    }

    protected function enrollmentRules(): array
    {
        return [
            'course_id'         => ['required', 'integer', 'exists:courses,id'],
            'year_level_id'     => ['required', 'integer', 'exists:year_levels,id'],
            'section_id'        => ['nullable', 'integer', 'exists:sections,id'],
            'enrollment_status' => ['required', Rule::in(Student::STATUSES)],
            'date_enrolled'     => ['required', 'date', 'before_or_equal:today', 'after:1990-01-01'],
        ];
    }

    /** A section belongs to one course and year level, so the three choices must agree. */
    protected function checkSection(Validator $validator): void
    {
        $errors = $validator->errors();
        if ($this->sectionNotFound && ! $errors->hasAny(['course_id', 'year_level_id'])) {
            $errors->add('section', 'The chosen course and year level have no section ' . trim((string) $this->input('section')) . '.');
            return;
        }
        if ($errors->hasAny(['course_id', 'year_level_id', 'section_id']) || ! $this->filled('section_id')) {
            return; // only check once the three values are individually valid
        }

        $ok = Section::where('id', $this->integer('section_id'))
            ->where('course_id', $this->integer('course_id'))
            ->where('year_level_id', $this->integer('year_level_id'))->exists();
        if (! $ok) {
            $errors->add('section_id', 'That section does not belong to the chosen course and year level.');
        }
    }
}
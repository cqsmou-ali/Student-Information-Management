<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Section;
use App\Models\YearLevel;
use Illuminate\Database\Seeder;

/**
 * Gives every course and year level its sections (1-A, 1-B, 2-A, 2-B, ... 4-B).
 * Safe to run on a database that already has data: existing sections and students are left as they are.
 *
 *   php artisan db:seed --class=SectionSeeder
 */
class SectionSeeder extends Seeder
{
    /** Section letters created for each course and year level. */
    private const LETTERS = ['A', 'B'];

    public function run(): void
    {
        $years = YearLevel::orderBy('id')->get()->values();

        foreach (Course::orderBy('id')->get() as $course) {
            foreach ($years as $i => $year) {
                foreach (self::LETTERS as $letter) {
                    Section::firstOrCreate([
                        'section_name'  => ($i + 1) . '-' . $letter,
                        'course_id'     => $course->id,
                        'year_level_id' => $year->id,
                    ]);
                }
            }
        }
    }
}
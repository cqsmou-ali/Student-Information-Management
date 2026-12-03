<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    public $timestamps = false;

    protected $table = 'sections';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /** Convert a stored label such as "3-A" to the letter used in section selectors. */
    public static function letterOf(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }

        $dash = strrpos($name, '-');

        return $dash === false ? $name : substr($name, $dash + 1);
    }

    /** Every section letter once, for selectors where course and year level are selected separately. */
    public static function letters()
    {
        return static::pluck('section_name')
            ->map(fn ($name) => static::letterOf($name))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->mapWithKeys(fn ($letter) => [$letter => $letter]);
    }

    /** Match sections whose stored label ends in the requested section letter. */
    public function scopeWithLetter($query, string $letter)
    {
        return $query->where(fn ($query) => $query
            ->where('section_name', $letter)
            ->orWhere('section_name', 'like', '%-'.$letter));
    }

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function yearLevel()
    {
        return $this->belongsTo(YearLevel::class);
    }

    public function students()
    {
        return $this->hasMany(Student::class);
    }
}

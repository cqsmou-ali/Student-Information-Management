<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    public $timestamps = false;

    protected $table = 'sections';

    protected $guarded = ['id'];

<<<<<<< HEAD
    /**
     * Shown everywhere as the letter only ("3-A" is shown as "A"): the year level is already shown next to it.
     * The database keeps "3-A"; queries on section_name still use the stored value.
     */
    protected function sectionName(): Attribute
    {
        return Attribute::get(fn (?string $value) => static::letterOf($value));
    }

    /** "3-A" -> "A". The number is the year level, which has its own dropdown, so the forms only ask for the letter. */
    public static function letterOf(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }
        $dash = strrpos($name, '-');

        return $dash === false ? $name : substr($name, $dash + 1);
    }

    /** Every section letter once, for the dropdowns: A, B, ... */
    public static function letters()
    {
        return static::pluck('section_name')->map(fn ($n) => static::letterOf($n))->filter()->unique()->sort()->values()
            ->mapWithKeys(fn ($l) => [$l => $l]);
    }

    /** Sections whose letter is $letter (1-A, 2-A, ... for "A"). */
    public function scopeWithLetter($query, string $letter)
    {
        return $query->where(fn ($q) => $q->where('section_name', $letter)->orWhere('section_name', 'like', '%-' . $letter));
    }
}
=======
    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function course() { return $this->belongsTo(Course::class); }
    public function yearLevel() { return $this->belongsTo(YearLevel::class); }
    public function students() { return $this->hasMany(Student::class); }
}
>>>>>>> origin/admin

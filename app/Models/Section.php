<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    public $timestamps = false;

    protected $table = 'sections';

    protected $guarded = ['id'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function course() { return $this->belongsTo(Course::class); }
    public function yearLevel() { return $this->belongsTo(YearLevel::class); }
    public function students() { return $this->hasMany(Student::class); }
}

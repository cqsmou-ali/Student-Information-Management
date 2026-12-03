<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    public $timestamps = false;

    protected $table = 'courses';

    protected $guarded = ['id'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function sections() { return $this->hasMany(Section::class); }
    public function students() { return $this->hasMany(Student::class); }
}

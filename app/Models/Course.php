<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    protected $guarded = [];

    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('role');
    }

    public function teachers()
    {
        return $this->users()->wherePivot('role', 'teacher');
    }

    public function students()
    {
        return $this->users()->wherePivot('role', 'student');
    }

    public function materials()
    {
        return $this->hasMany(Material::class);
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }
}

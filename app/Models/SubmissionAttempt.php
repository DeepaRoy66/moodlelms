<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubmissionAttempt extends Model
{
    protected $guarded = [];

    protected $casts = ['submitted_at' => 'datetime'];

    public function submission()
    {
        return $this->belongsTo(Submission::class);
    }
}

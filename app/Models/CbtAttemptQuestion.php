<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CbtAttemptQuestion extends Model
{
    protected $fillable = [
        'cbt_attempt_id',
        'cbt_question_id',
        'selected_option_id',
        'position',
        'is_correct',
    ];

    protected $casts = [
        'position' => 'integer',
        'is_correct' => 'boolean',
    ];

    public function attempt()
    {
        return $this->belongsTo(CbtAttempt::class, 'cbt_attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(CbtQuestion::class, 'cbt_question_id');
    }

    public function selectedOption()
    {
        return $this->belongsTo(CbtOption::class, 'selected_option_id');
    }
}

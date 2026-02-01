<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Option extends Model
{
    protected $keyType = 'uuid';
    public $incrementing = false;
    public $timestamps = false;

    protected $fillable = [
        'id',
        'question_id',
        'label',
        'is_correct',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function answers()
    {
        return $this->hasMany(Answer::class, 'option_id');
    }
}

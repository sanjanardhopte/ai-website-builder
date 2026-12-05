<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Question extends Model
{
    public const NONE = '[none]';   // stored as the answer when the owner chooses "don't show this"
    protected $fillable = [
        'site_id',
        'fact_key',
        'question',
        'options',
        'answer',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
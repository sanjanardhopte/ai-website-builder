<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Source extends Model
{
    protected $fillable = [
        'site_id',
        'type',
        'url',
        'path',
        'raw_text',
        'status',
        'error',
        'extracted_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_at' => 'datetime',
            ];
            }
            
    public function label(): string
    {
        if ($this->url) {
            return $this->url;
            }

            return $this->path ? basename($this->path) : 'your notes';
            }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function facts(): HasMany
    {
        return $this->hasMany(Fact::class);
    }
}
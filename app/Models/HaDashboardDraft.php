<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HaDashboardDraft extends Model
{
    protected $fillable = [
        'project_id',
        'title',
        'url_path',
        'icon',
        'document',
        'lovelace_config',
        'published_at',
        'last_error',
    ];

    protected function casts(): array
    {
        return [
            'document' => 'array',
            'lovelace_config' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}

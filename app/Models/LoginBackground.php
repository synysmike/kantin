<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoginBackground extends Model
{
    protected $fillable = [
        'judul',
        'source_type',
        'file_path',
        'image_url',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function resolvedUrl(): string
    {
        if ($this->source_type === 'file' && $this->file_path) {
            return '/storage/'.$this->file_path;
        }

        return trim((string) ($this->image_url ?? ''));
    }
}

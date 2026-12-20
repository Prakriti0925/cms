<?php

namespace App\Content\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Media extends Model
{
    use SoftDeletes;

    protected $table = 'media';

    protected $fillable = [
        'folder_id',
        'disk',
        'path',
        'filename',
        'mime_type',
        'size_bytes',
        'checksum_sha256',
        'alt_text',
        'metadata',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'folder_id' => 'integer',
            'size_bytes' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}

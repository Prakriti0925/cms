<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductAsset extends Model
{
    protected $fillable = [
        'product_version_id',
        'disk',
        'path',
        'filename',
        'size_bytes',
        'sha256_checksum',
        'signing_kid',
        'ed25519_sig',
        'min_cms_version',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
        ];
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(ProductVersion::class, 'product_version_id');
    }
}

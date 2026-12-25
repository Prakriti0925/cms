<?php

declare(strict_types=1);

namespace App\PageBuilder\Models;

use App\Content\Concerns\HasUniqueSlug;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageTemplate extends Model
{
    use HasUniqueSlug;

    public const CATEGORY_PAGE = 'page';

    public const CATEGORY_SECTION = 'section';

    public const CATEGORY_HEADER = 'header';

    public const CATEGORY_FOOTER = 'footer';

    public const CATEGORY_COMPONENT = 'component';

    /**
     * @var array<int, string>
     */
    public const CATEGORIES = [
        self::CATEGORY_SECTION,
        self::CATEGORY_PAGE,
        self::CATEGORY_HEADER,
        self::CATEGORY_FOOTER,
        self::CATEGORY_COMPONENT,
    ];

    protected $fillable = [
        'name',
        'slug',
        'description',
        'category',
        'schema_version',
        'document',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'schema_version' => 'integer',
            'document' => 'array',
        ];
    }

    public function getSlugSourceColumn(): string
    {
        return 'name';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function blocks(): array
    {
        $blocks = $this->document['blocks'] ?? [];

        return is_array($blocks) ? array_values($blocks) : [];
    }
}

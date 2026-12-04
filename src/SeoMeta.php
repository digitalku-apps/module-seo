<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Translatable\HasTranslations;

/**
 * SEO overrides of one record (page, post, ...).
 *
 * @property int $id
 * @property string $seoable_type
 * @property string $seoable_id
 * @property string|null $image
 * @property string|null $canonical
 * @property bool $noindex
 */
class SeoMeta extends Model
{
    use HasTranslations;

    protected $table = 'dk_seo_meta';

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['title', 'description'];

    protected function casts(): array
    {
        return ['noindex' => 'boolean'];
    }

    /** @return MorphTo<Model, $this> */
    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function isEmpty(): bool
    {
        return array_filter((array) $this->getTranslations('title')) === []
            && array_filter((array) $this->getTranslations('description')) === []
            && blank($this->image) && blank($this->canonical) && ! $this->noindex;
    }
}

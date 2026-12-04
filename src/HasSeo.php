<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * SEO fields for a model. Override seoDefaults() to give fallbacks
 * (e.g. the post title and excerpt), then call $post->applySeo() in the
 * controller that shows it.
 *
 * @mixin Model
 */
trait HasSeo
{
    public static function bootHasSeo(): void
    {
        static::deleted(function (Model $model) {
            if (! method_exists($model, 'isForceDeleting') || $model->isForceDeleting()) {
                SeoMeta::query()->where(['seoable_type' => $model->getMorphClass(), 'seoable_id' => (string) $model->getKey()])->delete();
            }
        });
    }

    /** @return MorphOne<SeoMeta, $this> */
    public function seoMeta(): MorphOne
    {
        return $this->morphOne(SeoMeta::class, 'seoable');
    }

    /**
     * Values used when no override was entered.
     *
     * @return array{title?: ?string, description?: ?string, image?: ?string, type?: string, published?: ?\DateTimeInterface, modified?: ?\DateTimeInterface}
     */
    public function seoDefaults(): array
    {
        return [];
    }

    /** Fill page_meta() for the page showing this record. */
    public function applySeo(): void
    {
        app(Seo::class)->applyModel($this);
    }
}

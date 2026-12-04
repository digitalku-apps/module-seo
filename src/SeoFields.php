<?php

declare(strict_types=1);

namespace Digitalku\Modules\Seo;

use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Section;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * SEO section for a model form (DrawerForm/Form):
 *   schema():  [..., SeoFields::section()]
 *   load():    $values + SeoFields::values($record)
 *   save():    SeoFields::save($record, $data)
 */
class SeoFields
{
    public const PREFIX = 'seo_';

    /** @param  Model|null  $record  the record being edited (adds "remove image" when it has one) */
    public static function section(?Model $record = null): Section
    {
        return Section::make('seo::seo.fields.section', self::fields($record))->description('seo::seo.fields.section_help');
    }

    /** @return list<Field> */
    public static function fields(?Model $record = null): array
    {
        $l = fn (string $key) => 'seo::seo.fields.'.$key;
        $hasImage = $record !== null && method_exists($record, 'seoMeta') && filled($record->seoMeta()->value('image'));

        return [
            Field::text(self::PREFIX.'title')->label($l('title'))->help($l('title_help'))->translatable()->rules('nullable|string|max:70'),
            Field::textarea(self::PREFIX.'description')->label($l('description'))->help($l('description_help'))->translatable()->rules('nullable|string|max:300'),
            Field::image(self::PREFIX.'image')->label($l('image'))->help($l('image_help'))->disk('public', 'seo'),
            ...($hasImage ? [Field::toggle(self::PREFIX.'image_remove')->label($l('image_remove'))] : []),
            Field::url(self::PREFIX.'canonical')->label($l('canonical'))->help($l('canonical_help'))->rules('nullable|url|max:2048'),
            Field::toggle(self::PREFIX.'noindex')->label($l('noindex'))->help($l('noindex_help')),
        ];
    }

    /** @return array<string, mixed> form values for the record */
    public static function values(?Model $record): array
    {
        $meta = $record !== null && method_exists($record, 'seoMeta') ? $record->seoMeta()->first() : null;

        return [
            self::PREFIX.'title' => $meta instanceof SeoMeta ? $meta->getTranslations('title') : [],
            self::PREFIX.'description' => $meta instanceof SeoMeta ? $meta->getTranslations('description') : [],
            self::PREFIX.'image' => $meta?->image,
            self::PREFIX.'canonical' => $meta?->canonical,
            self::PREFIX.'noindex' => $meta instanceof SeoMeta && $meta->noindex,
        ];
    }

    /** @param  array<string, mixed>  $data  values from the form (only uploaded/picked images are present) */
    public static function save(Model $record, array $data): void
    {
        /** @var SeoMeta $meta */
        $meta = SeoMeta::query()->firstOrNew(['seoable_type' => $record->getMorphClass(), 'seoable_id' => (string) $record->getKey()]);
        $meta->setTranslations('title', array_filter((array) ($data[self::PREFIX.'title'] ?? []), 'filled'));
        $meta->setTranslations('description', array_filter((array) ($data[self::PREFIX.'description'] ?? []), 'filled'));
        $meta->canonical = filled($data[self::PREFIX.'canonical'] ?? null) ? (string) $data[self::PREFIX.'canonical'] : null;
        $meta->noindex = (bool) ($data[self::PREFIX.'noindex'] ?? false);

        $image = $data[self::PREFIX.'image'] ?? null;
        if (is_string($image) && $image !== '') {
            $meta->image = MediaPicker::isUrl($image) ? $image : Storage::disk('public')->url($image);
        } elseif ((bool) ($data[self::PREFIX.'image_remove'] ?? false)) {
            $meta->image = null;
        }

        if ($meta->isEmpty()) {
            $meta->exists && $meta->delete();

            return;
        }
        $meta->save();
    }
}

<?php

namespace Digitalku\Modules\Seo\Tests\Fixtures;

use Digitalku\Modules\Seo\HasSeo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $title
 * @property string|null $body
 * @property Carbon|null $created_at
 */
class Page extends Model
{
    use HasSeo;

    protected $table = 'pages';

    protected $guarded = [];

    /** @return array{title: string, description: ?string, type: string, published: ?\DateTimeInterface} */
    public function seoDefaults(): array
    {
        return ['title' => $this->title, 'description' => $this->body, 'type' => 'article', 'published' => $this->created_at];
    }
}

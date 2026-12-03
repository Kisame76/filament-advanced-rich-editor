<?php

declare(strict_types=1);

namespace Kisame76\FilamentAdvancedRichEditor\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

/**
 * A record whose documents sit inside JSON columns rather than having a column each.
 *
 * `content` holds one document per locale, `{"en": …, "de": …}` - the way
 * `spatie/laravel-translatable` stores a translated attribute, which it casts to `array` as
 * well. `summary` holds the items of a repeater. Either way the field is not named after the
 * column it is stored in.
 *
 * @property array<string, mixed>|null $content
 * @property array<int|string, mixed>|null $summary
 */
class JsonMediaPost extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $table = 'posts';

    protected $guarded = [];

    public $timestamps = false;

    protected $casts = [
        'content' => 'array',
        'summary' => 'array',
    ];
}

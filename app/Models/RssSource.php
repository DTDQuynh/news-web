<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RssSource extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'logo_url',
        'url',
        'category_id',
        'publish_mode',
        'title_selector',
        'summary_selector',
        'content_selector',
        'image_selector',
        'strip_selectors',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);

    }

    public function isAutoPublish():bool
    {
        return in_array($this->publish_mode,['auto','published','auto_publish','1', true], true);
    }
}

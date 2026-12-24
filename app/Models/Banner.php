<?php

namespace App\Models;

use App\Models\Concerns\ExposesHiddenAttributesInAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use ExposesHiddenAttributesInAdmin;
    use HasFactory;

    protected $fillable = [
        'image',
        'short_desc_ar',
        'short_desc_en',
        'title_ar',
        'title_en',
    ];

    protected $appends = ['title', 'desc', 'image_path'];

    protected $hidden = [
        "short_desc_ar",
        "short_desc_en",
        "title_ar",
        "title_en"
    ];

    public function getImagePathAttribute()
    {
        return asset('storage/banners/' . $this->image);
    }
    public function getDescAttribute(): ?string
    {
        $locale = app()->getLocale();
        $localized = $this->{"short_desc_{$locale}"} ?? null;

        if (filled($localized)) {
            return (string) $localized;
        }

        return filled($this->short_desc_en)
            ? (string) $this->short_desc_en
            : (filled($this->short_desc_ar) ? (string) $this->short_desc_ar : null);
    }

    public function getTitleAttribute(): ?string
    {
        $locale = app()->getLocale();
        $localized = $this->{"title_{$locale}"} ?? null;

        if (filled($localized)) {
            return (string) $localized;
        }

        return filled($this->title_en)
            ? (string) $this->title_en
            : (filled($this->title_ar) ? (string) $this->title_ar : null);
    }

}
<?php

namespace App\Models;

use App\Models\Concerns\ExposesHiddenAttributesInAdmin;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductBanner extends Model
{
    use ExposesHiddenAttributesInAdmin;
    use HasFactory;
    protected $fillable =[
        'title_ar',
        'title_en',
        'desc_ar',
        'desc_en',
        "price",
        "image"
    ];
    protected $appends = ['title', 'desc', 'image_path'];
        protected $hidden = ['title_ar', 'title_en', 'desc_en', 'desc_ar'];

    public function getImagePathAttribute()
    {
        return asset('storage/advertisements/' . $this->image);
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

    public function getDescAttribute(): ?string
    {
        $locale = app()->getLocale();
        $localized = $this->{"desc_{$locale}"} ?? null;

        if (filled($localized)) {
            return (string) $localized;
        }

        return filled($this->desc_en)
            ? (string) $this->desc_en
            : (filled($this->desc_ar) ? (string) $this->desc_ar : null);
    }
}
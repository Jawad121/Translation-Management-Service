<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Translation extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'translation_key_id',
        'language_id',
        'content',
    ];

    /**
     * Get the translation key that owns this translation.
     */
    public function translationKey(): BelongsTo
    {
        return $this->belongsTo(TranslationKey::class);
    }

    /**
     * Get the language that owns this translation.
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    /**
     * Scope a query to filter by language code.
     */
    public function scopeForLanguage($query, string $languageCode)
    {
        return $query->whereHas('language', function ($q) use ($languageCode) {
            $q->where('code', $languageCode);
        });
    }

    /**
     * Scope a query to search content using fulltext.
     */
    public function scopeSearchContent($query, string $search)
    {
        return $query->whereRaw('MATCH(content) AGAINST(? IN NATURAL LANGUAGE MODE)', [$search]);
    }
}

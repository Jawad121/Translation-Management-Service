<?php

namespace App\Repositories;

use App\Models\Language;
use App\Models\Translation;
use App\Models\TranslationKey;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TranslationRepository
{
    /**
     * Get all translations with optimized query.
     */
    public function getAll(array $filters = [], int $perPage = 50)
    {
        $query = TranslationKey::with(['translations.language', 'tags']);

        if (! empty($filters['tags'])) {
            $query->withTags($filters['tags']);
        }

        if (! empty($filters['search_key'])) {
            $query->searchByKey($filters['search_key']);
        }

        if (! empty($filters['search_content'])) {
            $query->whereHas('translations', function ($q) use ($filters) {
                $q->searchContent($filters['search_content']);
            });
        }

        if (! empty($filters['language'])) {
            $query->whereHas('translations.language', function ($q) use ($filters) {
                $q->where('code', $filters['language']);
            });
        }

        return $query->paginate($perPage);
    }

    /**
     * Create a new translation key with translations.
     */
    public function create(array $data): TranslationKey
    {
        return DB::transaction(function () use ($data) {
            $translationKey = TranslationKey::create([
                'key' => $data['key'],
                'description' => $data['description'] ?? null,
            ]);

            if (! empty($data['tags'])) {
                $translationKey->tags()->attach($data['tags']);
            }

            if (! empty($data['translations'])) {
                foreach ($data['translations'] as $translation) {
                    Translation::create([
                        'translation_key_id' => $translationKey->id,
                        'language_id' => $translation['language_id'],
                        'content' => $translation['content'],
                    ]);
                }
            }

            $this->clearCache();

            return $translationKey->load(['translations.language', 'tags']);
        });
    }

    /**
     * Update a translation key.
     */
    public function update(TranslationKey $translationKey, array $data): TranslationKey
    {
        return DB::transaction(function () use ($translationKey, $data) {
            if (isset($data['key'])) {
                $translationKey->update(['key' => $data['key']]);
            }

            if (isset($data['description'])) {
                $translationKey->update(['description' => $data['description']]);
            }

            if (isset($data['tags'])) {
                $translationKey->tags()->sync($data['tags']);
            }

            if (! empty($data['translations'])) {
                foreach ($data['translations'] as $translation) {
                    Translation::updateOrCreate(
                        [
                            'translation_key_id' => $translationKey->id,
                            'language_id' => $translation['language_id'],
                        ],
                        [
                            'content' => $translation['content'],
                        ]
                    );
                }
            }

            $this->clearCache();

            return $translationKey->load(['translations.language', 'tags']);
        });
    }

    /**
     * Delete a translation key.
     */
    public function delete(TranslationKey $translationKey): bool
    {
        $this->clearCache();

        return $translationKey->delete();
    }

    /**
     * Get translations for export (optimized for large datasets).
     */
    public function getTranslationsForExport(string $languageCode): array
    {
        $cacheKey = "translations_export_{$languageCode}";

        return Cache::remember($cacheKey, 3600, function () use ($languageCode) {
            $language = Language::where('code', $languageCode)->firstOrFail();

            $translations = DB::table('translations')
                ->join('translation_keys', 'translations.translation_key_id', '=', 'translation_keys.id')
                ->where('translations.language_id', $language->id)
                ->select('translation_keys.key', 'translations.content')
                ->get();

            $result = [];
            foreach ($translations as $translation) {
                $result[$translation->key] = $translation->content;
            }

            return $result;
        });
    }

    /**
     * Get translations with tags for export.
     */
    public function getTranslationsForExportWithTags(string $languageCode, array $tagSlugs = []): array
    {
        $cacheKey = "translations_export_{$languageCode}_".implode('_', $tagSlugs);

        return Cache::remember($cacheKey, 3600, function () use ($languageCode, $tagSlugs) {
            $language = Language::where('code', $languageCode)->firstOrFail();

            $query = DB::table('translations')
                ->join('translation_keys', 'translations.translation_key_id', '=', 'translation_keys.id')
                ->where('translations.language_id', $language->id);

            if (! empty($tagSlugs)) {
                $query->join('translation_tag', 'translation_keys.id', '=', 'translation_tag.translation_key_id')
                    ->join('tags', 'translation_tag.tag_id', '=', 'tags.id')
                    ->whereIn('tags.slug', $tagSlugs);
            }

            $translations = $query->select('translation_keys.key', 'translations.content')
                ->distinct()
                ->get();

            $result = [];
            foreach ($translations as $translation) {
                $result[$translation->key] = $translation->content;
            }

            return $result;
        });
    }

    /**
     * Clear all translation caches.
     */
    public function clearCache(): void
    {
        $languages = Language::pluck('code');

        foreach ($languages as $code) {
            Cache::forget("translations_export_{$code}");
        }

        // Clear tagged cache patterns (this is a simple approach)
        Cache::flush();
    }

    /**
     * Get translation by key and language.
     */
    public function findByKeyAndLanguage(string $key, string $languageCode): ?Translation
    {
        return Translation::whereHas('translationKey', function ($q) use ($key) {
            $q->where('key', $key);
        })->forLanguage($languageCode)->first();
    }
}

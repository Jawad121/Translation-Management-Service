<?php

namespace App\Services;

use App\Models\Language;
use App\Models\Tag;
use App\Models\TranslationKey;
use App\Repositories\TranslationRepository;

class TranslationService
{
    public function __construct(
        protected TranslationRepository $repository
    ) {}

    /**
     * Get all translations with filters.
     */
    public function getAllTranslations(array $filters = [], int $perPage = 50)
    {
        return $this->repository->getAll($filters, $perPage);
    }

    /**
     * Create a new translation.
     */
    public function createTranslation(array $data): TranslationKey
    {
        $this->validateLanguages($data['translations'] ?? []);

        return $this->repository->create($data);
    }

    /**
     * Update an existing translation.
     */
    public function updateTranslation(int $id, array $data): TranslationKey
    {
        $translationKey = TranslationKey::findOrFail($id);

        if (! empty($data['translations'])) {
            $this->validateLanguages($data['translations']);
        }

        return $this->repository->update($translationKey, $data);
    }

    /**
     * Delete a translation.
     */
    public function deleteTranslation(int $id): bool
    {
        $translationKey = TranslationKey::findOrFail($id);

        return $this->repository->delete($translationKey);
    }

    /**
     * Get a single translation by ID.
     */
    public function getTranslation(int $id): TranslationKey
    {
        return TranslationKey::with(['translations.language', 'tags'])->findOrFail($id);
    }

    /**
     * Export translations for a specific language.
     */
    public function exportTranslations(string $languageCode, array $tagSlugs = []): array
    {
        if (empty($tagSlugs)) {
            return $this->repository->getTranslationsForExport($languageCode);
        }

        return $this->repository->getTranslationsForExportWithTags($languageCode, $tagSlugs);
    }

    /**
     * Search translations by key or content.
     */
    public function searchTranslations(string $query, ?string $searchIn = 'key'): array
    {
        $filters = [];

        if ($searchIn === 'key') {
            $filters['search_key'] = $query;
        } elseif ($searchIn === 'content') {
            $filters['search_content'] = $query;
        }

        return $this->repository->getAll($filters)->items();
    }

    /**
     * Get all available languages.
     */
    public function getAllLanguages()
    {
        return Language::active()->get();
    }

    /**
     * Get all available tags.
     */
    public function getAllTags()
    {
        return Tag::all();
    }

    /**
     * Create a new language.
     */
    public function createLanguage(array $data): Language
    {
        return Language::create($data);
    }

    /**
     * Create a new tag.
     */
    public function createTag(array $data): Tag
    {
        return Tag::create($data);
    }

    /**
     * Validate that language IDs exist.
     */
    protected function validateLanguages(array $translations): void
    {
        $languageIds = array_column($translations, 'language_id');
        $existingCount = Language::whereIn('id', $languageIds)->count();

        if ($existingCount !== count($languageIds)) {
            throw new \InvalidArgumentException('One or more language IDs are invalid.');
        }
    }
}

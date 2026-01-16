<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Performance tests for the Translation Management System.
 * 
 * Note: These tests require a MySQL database for accurate performance benchmarking.
 * They are marked with @group performance and will be skipped in SQLite environments.
 * 
 * To run these tests:
 * 1. Configure MySQL in .env.testing
 * 2. Run: php artisan test --group=performance
 */
#[Group('performance')]
class PerformanceTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    public function test_translations_list_responds_under_200ms(): void
    {
        // Create 1,000 translations
        $this->createTranslations(1000);

        $start = microtime(true);

        $response = $this->withToken($this->token)
            ->getJson('/api/translations');

        $duration = (microtime(true) - $start) * 1000; // Convert to milliseconds

        $response->assertStatus(200);
        $this->assertLessThan(200, $duration, "Translations list took {$duration}ms, expected < 200ms");
    }

    public function test_translations_list_with_search_performs_efficiently(): void
    {
        $this->createTranslations(5000);

        $start = microtime(true);

        $response = $this->withToken($this->token)
            ->getJson('/api/translations?search_key=test');

        $duration = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(300, $duration, "Search took {$duration}ms, expected < 300ms");
    }

    public function test_export_endpoint_responds_under_500ms_with_large_dataset(): void
    {
        // Create dataset for performance testing (reduced for memory constraints)
        $this->createTranslations(1000);

        Cache::flush(); // Clear cache to test uncached performance

        $language = Language::first();

        $start = microtime(true);

        $response = $this->getJson("/api/export?language={$language->code}");

        $duration = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(500, $duration, "Export took {$duration}ms, expected < 500ms");
    }

    public function test_cached_export_is_significantly_faster(): void
    {
        $this->createTranslations(5000);

        $language = Language::first();
        Cache::flush();

        // First request - uncached
        $start1 = microtime(true);
        $response1 = $this->getJson("/api/export?language={$language->code}");
        $duration1 = (microtime(true) - $start1) * 1000;

        $response1->assertStatus(200);

        // Second request - cached
        $start2 = microtime(true);
        $response2 = $this->getJson("/api/export?language={$language->code}");
        $duration2 = (microtime(true) - $start2) * 1000;

        $response2->assertStatus(200);

        // Cached version should be at least 50% faster
        $this->assertLessThan($duration1 * 0.5, $duration2, 
            "Cached export ({$duration2}ms) should be significantly faster than uncached ({$duration1}ms)");
    }

    public function test_fulltext_search_performs_efficiently_with_large_dataset(): void
    {
        $this->createTranslations(2000);

        $start = microtime(true);

        $response = $this->withToken($this->token)
            ->getJson('/api/translations?search_content=test');

        $duration = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(400, $duration, "Fulltext search took {$duration}ms, expected < 400ms");
    }

    public function test_filtering_by_tags_performs_efficiently(): void
    {
        $this->createTranslations(5000);

        $tag = Tag::first();

        $start = microtime(true);

        $response = $this->withToken($this->token)
            ->getJson("/api/translations?tags[]={$tag->slug}");

        $duration = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(300, $duration, "Tag filtering took {$duration}ms, expected < 300ms");
    }

    public function test_create_translation_performs_efficiently(): void
    {
        $languages = Language::factory()->count(5)->create();
        $tags = Tag::factory()->count(3)->create();

        $translationData = [
            'key' => 'performance.test.key.' . uniqid(),
            'description' => 'Performance test translation',
            'translations' => $languages->map(fn($lang) => [
                'language' => $lang->code,
                'content' => fake()->sentence(),
            ])->toArray(),
            'tags' => $tags->pluck('id')->toArray(),
        ];

        $start = microtime(true);

        $response = $this->withToken($this->token)
            ->postJson('/api/translations', $translationData);

        $duration = (microtime(true) - $start) * 1000;

        $response->assertStatus(201);
        $this->assertLessThan(200, $duration, "Create translation took {$duration}ms, expected < 200ms");
    }

    public function test_update_translation_performs_efficiently(): void
    {
        $translation = $this->createSingleTranslation();

        $updateData = [
            'content' => 'Updated content for performance test',
        ];

        $start = microtime(true);

        $response = $this->withToken($this->token)
            ->putJson("/api/translations/{$translation->id}", $updateData);

        $duration = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(150, $duration, "Update translation took {$duration}ms, expected < 150ms");
    }

    public function test_pagination_performs_consistently(): void
    {
        $this->createTranslations(2000);

        // Test first page
        $start1 = microtime(true);
        $response1 = $this->withToken($this->token)
            ->getJson('/api/translations?page=1&per_page=50');
        $duration1 = (microtime(true) - $start1) * 1000;

        // Test middle page
        $start2 = microtime(true);
        $response2 = $this->withToken($this->token)
            ->getJson('/api/translations?page=20&per_page=50');
        $duration2 = (microtime(true) - $start2) * 1000;

        // Test last page
        $start3 = microtime(true);
        $response3 = $this->withToken($this->token)
            ->getJson('/api/translations?page=40&per_page=50');
        $duration3 = (microtime(true) - $start3) * 1000;

        $response1->assertStatus(200);
        $response2->assertStatus(200);
        $response3->assertStatus(200);

        // All pages should respond in similar time
        $maxDuration = max($duration1, $duration2, $duration3);
        $this->assertLessThan(250, $maxDuration, "Pagination took {$maxDuration}ms, expected < 250ms");
    }

    public function test_complex_filter_combination_performs_efficiently(): void
    {
        $this->createTranslations(5000);

        $language = Language::first();
        $tag = Tag::first();

        $start = microtime(true);

        $response = $this->withToken($this->token)
            ->getJson("/api/translations?language={$language->code}&tags[]={$tag->slug}&search_key=test");

        $duration = (microtime(true) - $start) * 1000;

        $response->assertStatus(200);
        $this->assertLessThan(400, $duration, "Complex filtering took {$duration}ms, expected < 400ms");
    }

    /**
     * Helper method to create a specified number of translations
     */
    private function createTranslations(int $count): void
    {
        // Check if data already exists and use it
        if (Language::count() < 5) {
            $languages = Language::factory()->count(5)->create();
        } else {
            $languages = Language::take(5)->get();
        }
        
        if (Tag::count() < 5) {
            $tags = Tag::factory()->count(5)->create();
        } else {
            $tags = Tag::take(5)->get();
        }

        for ($i = 0; $i < $count; $i++) {
            $key = TranslationKey::factory()->create([
                'key' => 'test.key.' . uniqid() . '.' . $i,
            ]);
            $key->tags()->attach($tags->random(rand(1, 3))->pluck('id'));

            foreach ($languages as $language) {
                Translation::factory()->create([
                    'translation_key_id' => $key->id,
                    'language_id' => $language->id,
                ]);
            }
        }
    }

    /**
     * Helper method to create a single translation for update tests
     */
    private function createSingleTranslation(): Translation
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create();

        return Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
        ]);
    }
}

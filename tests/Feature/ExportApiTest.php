<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ExportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_export_translations_without_authentication(): void
    {
        $language = Language::factory()->create(['code' => 'en']);
        $key = TranslationKey::factory()->create(['key' => 'test.key']);
        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
            'content' => 'Test content',
        ]);

        $response = $this->getJson('/api/export?language=en');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'language',
                'translations',
                'count',
            ])
            ->assertJson([
                'language' => 'en',
                'translations' => [
                    'test.key' => 'Test content',
                ],
                'count' => 1,
            ]);
    }

    public function test_export_requires_language_parameter(): void
    {
        $response = $this->getJson('/api/export');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['language']);
    }

    public function test_export_validates_language_exists(): void
    {
        $response = $this->getJson('/api/export?language=invalid');

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['language']);
    }

    public function test_export_returns_all_translations_for_language(): void
    {
        $language = Language::factory()->create(['code' => 'en']);
        $keys = TranslationKey::factory()->count(10)->create();

        foreach ($keys as $key) {
            Translation::factory()->create([
                'translation_key_id' => $key->id,
                'language_id' => $language->id,
            ]);
        }

        $response = $this->getJson('/api/export?language=en');

        $response->assertStatus(200)
            ->assertJsonPath('count', 10);
    }

    public function test_can_export_translations_filtered_by_tags(): void
    {
        $language = Language::factory()->create(['code' => 'en']);
        $tag = Tag::factory()->create(['slug' => 'mobile']);
        $key1 = TranslationKey::factory()->create();
        $key2 = TranslationKey::factory()->create();

        $key1->tags()->attach($tag->id);

        Translation::factory()->create([
            'translation_key_id' => $key1->id,
            'language_id' => $language->id,
        ]);
        Translation::factory()->create([
            'translation_key_id' => $key2->id,
            'language_id' => $language->id,
        ]);

        $response = $this->getJson('/api/export?language=en&tags[]=mobile');

        $response->assertStatus(200)
            ->assertJsonPath('count', 1);
    }

    public function test_can_export_with_multiple_tags(): void
    {
        $language = Language::factory()->create(['code' => 'en']);
        $tag1 = Tag::factory()->create(['slug' => 'mobile']);
        $tag2 = Tag::factory()->create(['slug' => 'web']);
        $key1 = TranslationKey::factory()->create();
        $key2 = TranslationKey::factory()->create();
        $key3 = TranslationKey::factory()->create();

        $key1->tags()->attach($tag1->id);
        $key2->tags()->attach($tag2->id);

        Translation::factory()->create([
            'translation_key_id' => $key1->id,
            'language_id' => $language->id,
        ]);
        Translation::factory()->create([
            'translation_key_id' => $key2->id,
            'language_id' => $language->id,
        ]);
        Translation::factory()->create([
            'translation_key_id' => $key3->id,
            'language_id' => $language->id,
        ]);

        $response = $this->getJson('/api/export?language=en&tags[]=mobile&tags[]=web');

        $response->assertStatus(200)
            ->assertJsonPath('count', 2);
    }

    public function test_export_returns_empty_for_language_without_translations(): void
    {
        Language::factory()->create(['code' => 'fr']);

        $response = $this->getJson('/api/export?language=fr');

        $response->assertStatus(200)
            ->assertJson([
                'language' => 'fr',
                'translations' => [],
                'count' => 0,
            ]);
    }

    public function test_export_returns_correct_format(): void
    {
        $language = Language::factory()->create(['code' => 'en']);
        $key = TranslationKey::factory()->create(['key' => 'app.title']);
        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
            'content' => 'My Application',
        ]);

        $response = $this->getJson('/api/export?language=en');

        $response->assertStatus(200)
            ->assertExactJson([
                'language' => 'en',
                'translations' => [
                    'app.title' => 'My Application',
                ],
                'count' => 1,
            ]);
    }

    public function test_export_uses_caching(): void
    {
        Cache::flush();

        $language = Language::factory()->create(['code' => 'en']);
        $key = TranslationKey::factory()->create(['key' => 'cached.key']);
        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
            'content' => 'Cached content',
        ]);

        // First request - should populate cache
        $response1 = $this->getJson('/api/export?language=en');
        $response1->assertStatus(200);

        // Verify cache is populated
        $this->assertTrue(Cache::has('translations_export_en'));

        // Second request - should use cache
        $response2 = $this->getJson('/api/export?language=en');
        $response2->assertStatus(200)
            ->assertJson($response1->json());
    }

    public function test_export_handles_special_characters_in_content(): void
    {
        $language = Language::factory()->create(['code' => 'en']);
        $key = TranslationKey::factory()->create(['key' => 'special.chars']);
        $content = 'Special chars: é, ñ, ü, 中文';
        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
            'content' => $content,
        ]);

        $response = $this->getJson('/api/export?language=en');

        $response->assertStatus(200);
        $data = $response->json();
        $this->assertEquals($content, $data['translations']['special.chars']);
    }

    public function test_export_validates_tag_exists(): void
    {
        Language::factory()->create(['code' => 'en']);

        $response = $this->getJson('/api/export?language=en&tags[]=nonexistent');

        $response->assertStatus(422);
    }
}

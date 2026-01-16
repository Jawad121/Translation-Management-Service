<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TranslationApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test')->plainTextToken;
    }

    public function test_can_list_translations(): void
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create();
        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'key', 'translations', 'tags'],
                ],
            ]);
    }

    public function test_translations_are_paginated(): void
    {
        $language = Language::factory()->create();
        $keys = TranslationKey::factory()->count(60)->create();

        foreach ($keys as $key) {
            Translation::factory()->create([
                'translation_key_id' => $key->id,
                'language_id' => $language->id,
            ]);
        }

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations?per_page=50');

        $response->assertStatus(200)
            ->assertJsonCount(50, 'data')
            ->assertJsonPath('total', 60);
    }

    public function test_can_create_translation(): void
    {
        $language = Language::factory()->create();
        $tag = Tag::factory()->create();

        $data = [
            'key' => 'test.translation.key',
            'description' => 'Test description',
            'tags' => [$tag->id],
            'translations' => [
                [
                    'language_id' => $language->id,
                    'content' => 'Test content',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/translations', $data);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => ['id', 'key', 'translations'],
            ]);

        $this->assertDatabaseHas('translation_keys', [
            'key' => 'test.translation.key',
        ]);

        $this->assertDatabaseHas('translations', [
            'content' => 'Test content',
        ]);
    }

    public function test_can_create_translation_with_multiple_languages(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $fr = Language::factory()->create(['code' => 'fr']);

        $data = [
            'key' => 'multi.lang.key',
            'translations' => [
                ['language_id' => $en->id, 'content' => 'Hello'],
                ['language_id' => $fr->id, 'content' => 'Bonjour'],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/translations', $data);

        $response->assertStatus(201);

        $this->assertDatabaseCount('translations', 2);
    }

    public function test_cannot_create_duplicate_translation_key(): void
    {
        $language = Language::factory()->create();
        $existing = TranslationKey::factory()->create(['key' => 'duplicate.key']);

        $data = [
            'key' => 'duplicate.key',
            'translations' => [
                ['language_id' => $language->id, 'content' => 'Content'],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/translations', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['key']);
    }

    public function test_translation_key_is_required(): void
    {
        $language = Language::factory()->create();

        $data = [
            'translations' => [
                ['language_id' => $language->id, 'content' => 'Content'],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/translations', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['key']);
    }

    public function test_translations_array_is_required(): void
    {
        $data = [
            'key' => 'test.key',
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->postJson('/api/translations', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['translations']);
    }

    public function test_can_get_single_translation(): void
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create();
        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson("/api/translations/{$key->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => ['id', 'key', 'translations', 'tags'],
            ]);
    }

    public function test_returns_404_for_nonexistent_translation(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations/9999');

        $response->assertStatus(404);
    }

    public function test_can_update_translation(): void
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create();
        $translation = Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
        ]);

        $data = [
            'translations' => [
                [
                    'language_id' => $language->id,
                    'content' => 'Updated content',
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson("/api/translations/{$key->id}", $data);

        $response->assertStatus(200)
            ->assertJson(['message' => 'Translation updated successfully']);

        $this->assertDatabaseHas('translations', [
            'translation_key_id' => $key->id,
            'content' => 'Updated content',
        ]);
    }

    public function test_can_update_translation_key(): void
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create(['key' => 'old.key']);
        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
        ]);

        $data = [
            'key' => 'new.key',
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->putJson("/api/translations/{$key->id}", $data);

        $response->assertStatus(200);

        $this->assertDatabaseHas('translation_keys', [
            'id' => $key->id,
            'key' => 'new.key',
        ]);
    }

    public function test_can_delete_translation(): void
    {
        $key = TranslationKey::factory()->create();

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/translations/{$key->id}");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Translation deleted successfully']);

        $this->assertDatabaseMissing('translation_keys', ['id' => $key->id]);
    }

    public function test_deleting_translation_key_cascades_to_translations(): void
    {
        $language = Language::factory()->create();
        $key = TranslationKey::factory()->create();
        $translation = Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $language->id,
        ]);

        $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->deleteJson("/api/translations/{$key->id}");

        $this->assertDatabaseMissing('translations', ['id' => $translation->id]);
    }

    public function test_can_search_translations_by_key(): void
    {
        $language = Language::factory()->create();
        $key1 = TranslationKey::factory()->create(['key' => 'auth.login.title']);
        $key2 = TranslationKey::factory()->create(['key' => 'app.welcome.message']);

        Translation::factory()->create([
            'translation_key_id' => $key1->id,
            'language_id' => $language->id,
        ]);
        Translation::factory()->create([
            'translation_key_id' => $key2->id,
            'language_id' => $language->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations?search_key=auth');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_can_filter_translations_by_language(): void
    {
        $en = Language::factory()->create(['code' => 'en']);
        $fr = Language::factory()->create(['code' => 'fr']);
        $key = TranslationKey::factory()->create();

        Translation::factory()->create([
            'translation_key_id' => $key->id,
            'language_id' => $en->id,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson('/api/translations?language=en');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_can_filter_translations_by_tags(): void
    {
        $language = Language::factory()->create();
        $tag = Tag::factory()->create();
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

        $response = $this->withHeader('Authorization', 'Bearer '.$this->token)
            ->getJson("/api/translations?tags[]={$tag->id}");

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data');
    }

    public function test_unauthenticated_user_cannot_access_translations(): void
    {
        $response = $this->getJson('/api/translations');
        $response->assertStatus(401);
    }

    public function test_unauthenticated_user_cannot_create_translation(): void
    {
        $response = $this->postJson('/api/translations', [
            'key' => 'test.key',
            'translations' => [],
        ]);
        $response->assertStatus(401);
    }

    public function test_unauthenticated_user_cannot_update_translation(): void
    {
        $key = TranslationKey::factory()->create();
        $response = $this->putJson("/api/translations/{$key->id}", []);
        $response->assertStatus(401);
    }

    public function test_unauthenticated_user_cannot_delete_translation(): void
    {
        $key = TranslationKey::factory()->create();
        $response = $this->deleteJson("/api/translations/{$key->id}");
        $response->assertStatus(401);
    }
}

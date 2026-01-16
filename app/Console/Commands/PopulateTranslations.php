<?php

namespace App\Console\Commands;

use App\Models\Language;
use App\Models\Tag;
use App\Models\Translation;
use App\Models\TranslationKey;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PopulateTranslations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'translations:populate {count=100000 : Number of translation keys to create}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate database with test translation data (default: 100,000 keys)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $count = (int) $this->argument('count');

        $this->info("Starting to populate {$count} translation keys...");

        DB::transaction(function () use ($count) {
            // Create languages
            $this->info('Creating languages...');
            $languages = [
                ['code' => 'en', 'name' => 'English', 'is_active' => true],
                ['code' => 'fr', 'name' => 'French', 'is_active' => true],
                ['code' => 'es', 'name' => 'Spanish', 'is_active' => true],
                ['code' => 'de', 'name' => 'German', 'is_active' => true],
                ['code' => 'it', 'name' => 'Italian', 'is_active' => true],
                ['code' => 'pt', 'name' => 'Portuguese', 'is_active' => true],
                ['code' => 'ar', 'name' => 'Arabic', 'is_active' => true],
                ['code' => 'zh', 'name' => 'Chinese', 'is_active' => true],
                ['code' => 'ja', 'name' => 'Japanese', 'is_active' => true],
                ['code' => 'ko', 'name' => 'Korean', 'is_active' => true],
            ];

            foreach ($languages as $language) {
                Language::firstOrCreate(['code' => $language['code']], $language);
            }

            $languageIds = Language::pluck('id')->toArray();
            $this->info('Languages created: '.count($languageIds));

            // Create tags
            $this->info('Creating tags...');
            $tagNames = ['mobile', 'desktop', 'web', 'api', 'admin', 'user', 'general', 'settings', 'notifications', 'errors'];
            foreach ($tagNames as $tagName) {
                Tag::firstOrCreate(
                    ['slug' => $tagName],
                    ['name' => ucfirst($tagName)]
                );
            }

            $tagIds = Tag::pluck('id')->toArray();
            $this->info('Tags created: '.count($tagIds));

            // Create translation keys and translations in chunks
            $this->info("Creating {$count} translation keys with translations...");
            $chunkSize = 1000;
            $chunks = ceil($count / $chunkSize);

            $bar = $this->output->createProgressBar($chunks);
            $bar->start();

            for ($i = 0; $i < $chunks; $i++) {
                $keysToCreate = min($chunkSize, $count - ($i * $chunkSize));

                $translationKeysData = [];
                for ($j = 0; $j < $keysToCreate; $j++) {
                    $prefix = ['app', 'auth', 'validation', 'messages', 'buttons', 'labels', 'errors', 'success'][array_rand(['app', 'auth', 'validation', 'messages', 'buttons', 'labels', 'errors', 'success'])];
                    $word1 = bin2hex(random_bytes(4));
                    $word2 = bin2hex(random_bytes(4));

                    $translationKeysData[] = [
                        'key' => "{$prefix}.{$word1}.{$word2}",
                        'description' => null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                // Bulk insert translation keys
                DB::table('translation_keys')->insert($translationKeysData);

                // Get the IDs of the keys we just inserted
                $lastId = DB::table('translation_keys')->max('id');
                $firstId = $lastId - $keysToCreate + 1;

                // Create translations for each key and language
                $translationsData = [];
                for ($keyId = $firstId; $keyId <= $lastId; $keyId++) {
                    foreach ($languageIds as $languageId) {
                        $translationsData[] = [
                            'translation_key_id' => $keyId,
                            'language_id' => $languageId,
                            'content' => $this->generateRandomSentence(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }

                // Bulk insert translations
                foreach (array_chunk($translationsData, 5000) as $translationChunk) {
                    DB::table('translations')->insert($translationChunk);
                }

                // Attach random tags to translation keys
                $tagAttachments = [];
                for ($keyId = $firstId; $keyId <= $lastId; $keyId++) {
                    // Attach 1-3 random tags to each key
                    $numTags = rand(1, 3);
                    $randomTags = array_rand(array_flip($tagIds), $numTags);
                    if (! is_array($randomTags)) {
                        $randomTags = [$randomTags];
                    }

                    foreach ($randomTags as $tagId) {
                        $tagAttachments[] = [
                            'translation_key_id' => $keyId,
                            'tag_id' => $tagId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }

                // Bulk insert tag attachments
                foreach (array_chunk($tagAttachments, 5000) as $tagChunk) {
                    DB::table('translation_tag')->insert($tagChunk);
                }

                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
        });

        $this->info('✓ Database populated successfully!');
        $this->info('Translation keys: '.TranslationKey::count());
        $this->info('Translations: '.Translation::count());
        $this->info('Languages: '.Language::count());
        $this->info('Tags: '.Tag::count());

        return Command::SUCCESS;
    }

    /**
     * Generate a random sentence for translation content.
     */
    private function generateRandomSentence(): string
    {
        $words = ['hello', 'world', 'welcome', 'user', 'settings', 'logout', 'login', 'password', 'email', 'name', 'save', 'cancel', 'delete', 'edit', 'create', 'update', 'success', 'error', 'warning', 'info'];
        $length = rand(3, 8);
        $sentence = [];

        for ($i = 0; $i < $length; $i++) {
            $sentence[] = $words[array_rand($words)];
        }

        return ucfirst(implode(' ', $sentence)).'.';
    }
}

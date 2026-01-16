<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExportController extends Controller
{
    public function __construct(
        protected TranslationService $translationService
    ) {}

    /**
     * @OA\Get(
     *     path="/api/export",
     *     summary="Export all translations for a specific language",
     *     description="Export translations in JSON format. Optimized for large datasets with caching. Returns translations as key-value pairs. Performance target: < 500ms for 100k+ records.",
     *     tags={"Export"},
     *     @OA\Parameter(
     *         name="language",
     *         in="query",
     *         required=true,
     *         description="Language code (e.g., 'en', 'fr', 'es')",
     *         @OA\Schema(type="string", example="en")
     *     ),
     *     @OA\Parameter(
     *         name="tags[]",
     *         in="query",
     *         required=false,
     *         description="Filter translations by tag slugs (can be multiple)",
     *         @OA\Schema(type="array", @OA\Items(type="string", example="mobile"))
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Translations exported successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="language", type="string", example="en"),
     *             @OA\Property(property="translations", type="object",
     *                 @OA\Property(property="app.welcome", type="string", example="Welcome to our application!"),
     *                 @OA\Property(property="app.title", type="string", example="My Application"),
     *                 @OA\Property(property="button.submit", type="string", example="Submit")
     *             ),
     *             @OA\Property(property="count", type="integer", example=3)
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The language field is required."),
     *             @OA\Property(property="errors", type="object")
     *         )
     *     )
     * )
     */
    public function export(Request $request): JsonResponse
    {
        $request->validate([
            'language' => 'required|string|exists:languages,code',
            'tags' => 'nullable|array',
            'tags.*' => 'string|exists:tags,slug',
        ]);

        $languageCode = $request->input('language');
        $tags = $request->input('tags', []);

        $translations = $this->translationService->exportTranslations($languageCode, $tags);

        return response()->json([
            'language' => $languageCode,
            'translations' => $translations,
            'count' => count($translations),
        ]);
    }
}

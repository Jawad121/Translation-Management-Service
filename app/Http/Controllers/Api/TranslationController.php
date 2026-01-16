<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTranslationRequest;
use App\Http\Requests\UpdateTranslationRequest;
use App\Services\TranslationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TranslationController extends Controller
{
    public function __construct(
        protected TranslationService $translationService
    ) {}

    /**
     * @OA\Get(
     *     path="/translations",
     *     summary="List all translations",
     *     description="Retrieve paginated list of translations with optional filters",
     *     operationId="getTranslations",
     *     tags={"Translations"},
     *     security={{"sanctum":{}}},
     *     @OA\Parameter(name="page", in="query", description="Page number", @OA\Schema(type="integer", example=1)),
     *     @OA\Parameter(name="per_page", in="query", description="Items per page", @OA\Schema(type="integer", example=50)),
     *     @OA\Parameter(name="search_key", in="query", description="Search by translation key", @OA\Schema(type="string", example="auth")),
     *     @OA\Parameter(name="search_content", in="query", description="Search in translation content (fulltext)", @OA\Schema(type="string")),
     *     @OA\Parameter(name="language", in="query", description="Filter by language code", @OA\Schema(type="string", example="en")),
     *     @OA\Parameter(name="tags[]", in="query", description="Filter by tag IDs", @OA\Schema(type="array", @OA\Items(type="integer"))),
     *     @OA\Response(response=200, description="Translations retrieved successfully"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $filters = [
            'tags' => $request->input('tags', []),
            'search_key' => $request->input('search_key'),
            'search_content' => $request->input('search_content'),
            'language' => $request->input('language'),
        ];

        $perPage = $request->input('per_page', 50);
        $translations = $this->translationService->getAllTranslations($filters, $perPage);

        return response()->json($translations);
    }

    /**
     * @OA\Post(
     *     path="/translations",
     *     summary="Create a new translation",
     *     description="Create a translation key with multiple language translations",
     *     operationId="createTranslation",
     *     tags={"Translations"},
     *     security={{"sanctum":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"key","translations"},
     *             @OA\Property(property="key", type="string", example="app.welcome.message"),
     *             @OA\Property(property="description", type="string", example="Welcome message on homepage"),
     *             @OA\Property(property="tags", type="array", @OA\Items(type="integer", example=1)),
     *             @OA\Property(property="translations", type="array", @OA\Items(
     *                 @OA\Property(property="language_id", type="integer", example=1),
     *                 @OA\Property(property="content", type="string", example="Welcome to our application!")
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=201, description="Translation created successfully"),
     *     @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(StoreTranslationRequest $request): JsonResponse
    {
        $translation = $this->translationService->createTranslation($request->validated());

        return response()->json([
            'message' => 'Translation created successfully',
            'data' => $translation,
        ], 201);
    }

    /**
     * @OA\Get(
     *     path="/api/translations/{id}",
     *     summary="Get a specific translation",
     *     tags={"Translations"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Translation ID",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Translation details retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="translation_key_id", type="integer", example=1),
     *                 @OA\Property(property="language_id", type="integer", example=1),
     *                 @OA\Property(property="content", type="string", example="Welcome to our application!"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="updated_at", type="string", format="date-time")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Translation not found"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function show(int $id): JsonResponse
    {
        $translation = $this->translationService->getTranslation($id);

        return response()->json([
            'data' => $translation,
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/translations/{id}",
     *     summary="Update a translation",
     *     tags={"Translations"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Translation ID",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="content", type="string", example="Updated translation content")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Translation updated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Translation updated successfully"),
     *             @OA\Property(property="data", type="object")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Translation not found"),
     *     @OA\Response(response=422, description="Validation error"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function update(UpdateTranslationRequest $request, int $id): JsonResponse
    {
        $translation = $this->translationService->updateTranslation($id, $request->validated());

        return response()->json([
            'message' => 'Translation updated successfully',
            'data' => $translation,
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/translations/{id}",
     *     summary="Delete a translation",
     *     tags={"Translations"},
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Translation ID",
     *         @OA\Schema(type="integer", example=1)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Translation deleted successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Translation deleted successfully")
     *         )
     *     ),
     *     @OA\Response(response=404, description="Translation not found"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $this->translationService->deleteTranslation($id);

        return response()->json([
            'message' => 'Translation deleted successfully',
        ]);
    }

    /**
     * Search translations.
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate([
            'query' => 'required|string',
            'search_in' => 'nullable|in:key,content',
        ]);

        $results = $this->translationService->searchTranslations(
            $request->input('query'),
            $request->input('search_in', 'key')
        );

        return response()->json([
            'data' => $results,
        ]);
    }
}

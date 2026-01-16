<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTranslationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $translationKeyId = $this->route('translation');

        return [
            'key' => 'sometimes|string|max:255|unique:translation_keys,key,'.$translationKeyId,
            'description' => 'nullable|string',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:tags,id',
            'translations' => 'sometimes|array',
            'translations.*.language_id' => 'required|exists:languages,id',
            'translations.*.content' => 'required|string',
        ];
    }
}

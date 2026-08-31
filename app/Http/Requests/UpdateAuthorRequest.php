<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateAuthorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $nameRule = [
            'string',
            'max:255',
            Rule::unique('authors', 'name')->ignore($this->route('author')),
        ];

        if ($this->isMethod('PUT')) {
            $nameRule[] = 'required';
        } else {
            $nameRule[] = 'sometimes';
        }

        return [
            'name' => $nameRule,
            'bio' => [
                'nullable',
                'string',
            ],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422)
        );
    }
}
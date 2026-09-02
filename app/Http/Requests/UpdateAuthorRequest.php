<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateAuthorRequest extends BaseFormRequest
{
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
}

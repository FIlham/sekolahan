<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeeTypeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255',
                Rule::unique('fee_types')->ignore($this->route('fee_type'))],
            'amount' => 'required|integer|min:0',
            'frequency' => ['required', Rule::in(['monthly', 'once'])],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'school' => 'required_without:modules|array:name,npsn,address,phone',
            'school.name' => 'nullable|string|max:255',
            'school.npsn' => 'nullable|digits:8',
            'school.address' => 'nullable|string|max:500',
            'school.phone' => 'nullable|string|max:30',
            'modules' => 'array:attendance,billing',
            'modules.*' => 'boolean:strict',
        ];
    }
}

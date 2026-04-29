<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class ProfileCustomizationUpdateRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $hex = $this->input('accent_color');
        if (! is_string($hex) || $hex === '') {
            return;
        }
        $hex = trim($hex);
        if ($hex !== '' && ! str_starts_with($hex, '#')) {
            $hex = '#'.$hex;
        }
        $this->merge(['accent_color' => $hex]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'ui_theme' => ['nullable', 'string', 'in:light,black'],
            'white_label_name' => ['nullable', 'string', 'max:120'],
            'white_label_logo' => ['nullable', 'image', 'max:4096'],
            'favicon' => [
                'nullable',
                (new File())->extensions(['ico', 'png', 'svg', 'webp', 'jpg', 'jpeg'])->max(512),
            ],
            'server_name' => ['nullable', 'string', 'max:160'],
            'server_description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}

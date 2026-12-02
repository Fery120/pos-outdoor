<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRentalPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('uploadPhotos', $this->route('rental')) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['out_condition', 'return_condition'])],
            'photos' => ['required', 'array', 'min:1', 'max:4'],
            'photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Pilih jenis foto kondisi.',
            'type.in' => 'Jenis foto kondisi tidak valid.',
            'photos.required' => 'Pilih minimal satu foto kondisi.',
            'photos.min' => 'Pilih minimal satu foto kondisi.',
            'photos.max' => 'Foto kondisi maksimal empat file.',
            'photos.*.image' => 'Setiap file harus berupa gambar.',
            'photos.*.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'photos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Rental;
use Illuminate\Foundation\Http\FormRequest;

class ExtendRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('extend', $this->route('rental')) ?? false;
    }

    public function rules(): array
    {
        return [
            'additional_days' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'additional_days.required' => 'Jumlah hari perpanjangan wajib diisi.',
            'additional_days.integer' => 'Jumlah hari harus berupa bilangan bulat.',
            'additional_days.min' => 'Perpanjangan minimal satu hari.',
        ];
    }
}

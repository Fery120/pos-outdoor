<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-users') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'code' => ['required', 'string', 'max:255', Rule::unique('items', 'code')->ignore($this->route('item'))],
            'name' => ['required', 'string', 'max:255'],
            'daily_price' => ['required', 'integer', 'min:0'],
            'stock_total' => ['required', 'integer', 'min:0'],
            'replacement_cost' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string', 'max:10000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.required' => 'Pilih kategori alat.',
            'category_id.exists' => 'Kategori alat tidak valid.',
            'code.required' => 'Kode alat wajib diisi.',
            'code.unique' => 'Kode alat sudah digunakan.',
            'name.required' => 'Nama alat wajib diisi.',
            'daily_price.required' => 'Harga sewa per hari wajib diisi.',
            'daily_price.integer' => 'Harga sewa harus berupa bilangan bulat rupiah.',
            'daily_price.min' => 'Harga sewa tidak boleh negatif.',
            'stock_total.required' => 'Stok total wajib diisi.',
            'stock_total.integer' => 'Stok total harus berupa bilangan bulat.',
            'stock_total.min' => 'Stok total tidak boleh negatif.',
            'replacement_cost.required' => 'Biaya ganti rugi wajib diisi.',
            'replacement_cost.integer' => 'Biaya ganti rugi harus berupa bilangan bulat rupiah.',
            'replacement_cost.min' => 'Biaya ganti rugi tidak boleh negatif.',
            'photo.image' => 'Foto alat harus berupa gambar.',
            'photo.mimes' => 'Foto alat harus berformat JPG, PNG, atau WebP.',
            'photo.extensions' => 'Ekstensi foto alat harus JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto alat maksimal 5 MB.',
            'is_active.required' => 'Pilih status alat.',
            'is_active.boolean' => 'Status alat tidak valid.',
        ];
    }
}

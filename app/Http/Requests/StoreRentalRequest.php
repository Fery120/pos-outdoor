<?php

namespace App\Http\Requests;

use App\Enums\CollateralType;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('use-cashier-tools') ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('items', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'start_at' => ['required', 'date_format:Y-m-d\TH:i', 'before_or_equal:now'],
            'discount' => ['nullable', 'integer', 'min:0'],
            'deposit_amount' => ['nullable', 'integer', 'min:0'],
            'collateral_type' => ['required', Rule::enum(CollateralType::class)],
            'collateral_note' => ['nullable', 'string', 'max:5000'],
            'collateral_photos' => ['required', 'array', 'min:1', 'max:4'],
            'collateral_photos.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'consent' => ['accepted'],
            'payment_amount' => ['required', 'integer', 'min:0'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pilih pelanggan terlebih dahulu.',
            'customer_id.exists' => 'Pelanggan tidak ditemukan atau sudah tidak aktif.',
            'items.required' => 'Tambahkan minimal satu alat ke keranjang.',
            'items.min' => 'Tambahkan minimal satu alat ke keranjang.',
            'items.*.item_id.required' => 'Alat tidak valid.',
            'items.*.item_id.distinct' => 'Alat yang sama tidak boleh ditambahkan dua kali.',
            'items.*.item_id.exists' => 'Alat tidak ditemukan atau sudah tidak aktif.',
            'items.*.qty.required' => 'Jumlah alat wajib diisi.',
            'items.*.qty.integer' => 'Jumlah alat harus berupa bilangan bulat.',
            'items.*.qty.min' => 'Jumlah alat minimal satu.',
            'duration_days.required' => 'Durasi sewa wajib diisi.',
            'duration_days.integer' => 'Durasi sewa harus berupa bilangan bulat.',
            'duration_days.min' => 'Durasi sewa minimal satu hari.',
            'start_at.required' => 'Tanggal dan jam mulai wajib diisi.',
            'start_at.date_format' => 'Format tanggal dan jam mulai tidak valid.',
            'start_at.before_or_equal' => 'Sewa baru tidak dapat dimulai di waktu mendatang.',
            'discount.integer' => 'Diskon harus berupa bilangan bulat rupiah.',
            'discount.min' => 'Diskon tidak boleh negatif.',
            'deposit_amount.integer' => 'Deposit harus berupa bilangan bulat rupiah.',
            'deposit_amount.min' => 'Deposit tidak boleh negatif.',
            'collateral_type.required' => 'Pilih jenis jaminan.',
            'collateral_type.enum' => 'Jenis jaminan tidak valid.',
            'collateral_note.max' => 'Catatan jaminan maksimal 5000 karakter.',
            'collateral_photos.required' => 'Unggah minimal satu foto jaminan.',
            'collateral_photos.min' => 'Unggah minimal satu foto jaminan.',
            'collateral_photos.max' => 'Foto jaminan maksimal empat file.',
            'collateral_photos.*.image' => 'Setiap file jaminan harus berupa gambar.',
            'collateral_photos.*.mimes' => 'Foto jaminan harus berformat JPG, JPEG, PNG, atau WEBP.',
            'collateral_photos.*.max' => 'Ukuran setiap foto jaminan maksimal 5 MB.',
            'consent.accepted' => 'Persetujuan pelanggan wajib dicentang.',
            'payment_amount.required' => 'Nominal pembayaran wajib diisi, masukkan 0 jika belum ada pembayaran.',
            'payment_amount.integer' => 'Nominal pembayaran harus berupa bilangan bulat rupiah.',
            'payment_amount.min' => 'Nominal pembayaran tidak boleh negatif.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.enum' => 'Metode pembayaran tidak valid.',
        ];
    }
}

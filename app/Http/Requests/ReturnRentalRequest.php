<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Rental;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReturnRentalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('returnRental', $this->route('rental')) ?? false;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array'],
            'items.*.lost_qty' => ['required', 'integer', 'min:0'],
            'items.*.damage_fee' => ['required', 'integer', 'min:0'],
            'items.*.lost_fee' => ['nullable', 'integer', 'min:0'],
            'items.*.note' => ['nullable', 'string', 'max:2000'],
            'late_fee_override' => ['nullable', 'integer', 'min:0'],
            'late_fee_override_reason' => ['required_with:late_fee_override', 'nullable', 'string', 'max:2000'],
            'payment_amount' => ['required', 'integer', 'min:0'],
            'payment_method' => ['required', 'in:cash,transfer,qris'],
            'collateral_returned' => ['accepted'],
            'waive_balance' => ['sometimes', 'accepted'],
            'waiver_reason' => ['required_if:waive_balance,1,on,yes,true', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $rental = $this->route('rental');

                if (! $rental instanceof Rental) {
                    return;
                }

                $submittedLineIds = collect($this->input('items', []))
                    ->keys()
                    ->map(fn (string|int $id): int => (int) $id)
                    ->sort()
                    ->values()
                    ->all();
                $actualLineIds = $rental->rentalItems()
                    ->orderBy('id')
                    ->pluck('id')
                    ->map(fn (int $id): int => $id)
                    ->all();

                if ($submittedLineIds !== $actualLineIds) {
                    $validator->errors()->add('items', 'Data alat pengembalian tidak sesuai dengan transaksi.');
                }

                if ($this->user()?->role !== UserRole::Admin) {
                    if ($this->filled('late_fee_override')) {
                        $validator->errors()->add('late_fee_override', 'Hanya admin yang dapat mengubah denda keterlambatan.');
                    }

                    if ($this->input('waive_balance')) {
                        $validator->errors()->add('waive_balance', 'Hanya admin yang dapat menghapuskan sisa tagihan.');
                    }

                    foreach (array_keys($this->input('items', [])) as $lineId) {
                        if ($this->exists("items.{$lineId}.lost_fee")) {
                            $validator->errors()->add("items.{$lineId}.lost_fee", 'Hanya admin yang dapat mengubah saran biaya kehilangan.');
                        }
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Data alat wajib diisi.',
            'items.*.lost_qty.required' => 'Jumlah alat hilang wajib diisi.',
            'items.*.lost_qty.integer' => 'Jumlah alat hilang harus berupa bilangan bulat.',
            'items.*.lost_qty.min' => 'Jumlah alat hilang tidak boleh negatif.',
            'items.*.damage_fee.required' => 'Biaya kerusakan wajib diisi.',
            'items.*.damage_fee.integer' => 'Biaya kerusakan harus berupa bilangan rupiah bulat.',
            'items.*.damage_fee.min' => 'Biaya kerusakan tidak boleh negatif.',
            'late_fee_override.integer' => 'Denda harus berupa bilangan rupiah bulat.',
            'late_fee_override.min' => 'Denda tidak boleh negatif.',
            'late_fee_override_reason.required_with' => 'Alasan perubahan denda wajib diisi.',
            'payment_amount.required' => 'Nominal pelunasan wajib diisi.',
            'payment_amount.integer' => 'Nominal pelunasan harus berupa bilangan rupiah bulat.',
            'payment_amount.min' => 'Nominal pelunasan tidak boleh negatif.',
            'payment_method.required' => 'Pilih metode pembayaran.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',
            'collateral_returned.accepted' => 'Konfirmasi pengembalian jaminan wajib dicentang.',
            'waive_balance.accepted' => 'Konfirmasi penghapusan sisa tagihan tidak valid.',
            'waiver_reason.required_if' => 'Alasan penghapusan sisa tagihan wajib diisi.',
        ];
    }
}

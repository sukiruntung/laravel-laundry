<?php

namespace App\Http\Requests\Api\V1\Expense;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreExpenseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kategori' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0'],
            'description' => ['required', 'string', 'max:1000'],
            'date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'kategori.required' => 'Kategori pengeluaran wajib diisi',
            'kategori.string' => 'Kategori pengeluaran harus berupa teks',
            'kategori.max' => 'Kategori pengeluaran maksimal 255 karakter',
            'amount.required' => 'Jumlah pengeluaran wajib diisi',
            'amount.numeric' => 'Jumlah pengeluaran harus berupa angka',
            'amount.min' => 'Jumlah pengeluaran minimal 0',
            'description.required' => 'Deskripsi pengeluaran wajib diisi',
            'description.string' => 'Deskripsi pengeluaran harus berupa teks',
            'description.max' => 'Deskripsi pengeluaran maksimal 1000 karakter',
            'date.required' => 'Tanggal pengeluaran wajib diisi',
            'date.date' => 'Format tanggal tidak valid',
            'date.before_or_equal' => 'Tanggal pengeluaran tidak boleh lebih dari hari ini',
        ];
    }

    /**
     * Handle a failed validation attempt.
     */
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Data yang diberikan tidak valid',
                'data' => null,
                'errors' => $validator->errors(),
                'meta' => null,
            ], 422)
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\Lembaga;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Langkah 2 pendaftaran: data lembaga dan zakat fitrah. */
class DaftarLembagaStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:150'],
            'kode' => [
                'required', 'string', 'min:3', 'max:40',
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                Rule::notIn(Lembaga::KODE_TERLARANG),
                Rule::unique('tenants', 'id'),
            ],
            'tipe' => ['required', Rule::in(array_keys(Lembaga::TIPE))],
            'induk_id' => ['nullable', 'string', Rule::exists('tenants', 'id')],
            'ormas' => ['nullable', Rule::in(array_keys(Lembaga::ORMAS))],
            'sistem_hijriah' => ['required', Rule::in(array_keys(Lembaga::HIJRIAH))],
            'alamat' => ['nullable', 'string', 'max:255'],
            'lintang' => ['nullable', 'numeric', 'between:-90,90'],
            'bujur' => ['nullable', 'numeric', 'between:-180,180'],
            'penyalur' => ['nullable', 'string', 'max:120'],
            'nomor_mandat' => ['nullable', 'string', 'max:60'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'kode.regex' => 'Kode hanya huruf kecil, angka, dan tanda hubung (-).',
            'kode.not_in' => 'Kode ini dipakai sistem. Pilih kode lain.',
        ];
    }
}

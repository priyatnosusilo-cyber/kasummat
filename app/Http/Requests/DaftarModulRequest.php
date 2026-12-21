<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\Modul;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Langkah 3 pendaftaran: pilihan modul dan persetujuan. */
class DaftarModulRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'modul' => ['nullable', 'array'],
            'modul.*' => ['string', Rule::in(Modul::dapatDiatur())],
            'setuju' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'setuju.accepted' => 'Setujui kebijakan privasi untuk mendaftar.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            foreach (Modul::galatSyarat($this->input('modul', []) ?? []) as $galat) {
                $v->errors()->add('modul', $galat);
            }
        });
    }
}

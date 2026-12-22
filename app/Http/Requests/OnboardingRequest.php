<?php

namespace App\Http\Requests;

use App\Models\Property;
use App\Rules\Cpf;
use App\Rules\ImageMagicBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $states = ['AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI', 'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'];

        return [
            'name' => ['required', 'string', 'max:120'],
            'cpf' => ['nullable', 'string', 'max:14', new Cpf],
            'landlord_city' => ['nullable', 'string', 'max:120'],
            'pix_key' => ['nullable', 'string', 'max:140'],
            'nickname' => ['required', 'string', 'max:80'],
            'type' => ['nullable', 'string', 'max:60', Rule::in(Property::TYPES)],
            'address' => ['required', 'string', 'max:255'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'property_city' => ['required', 'string', 'max:120'],
            'state' => ['required', 'string', 'size:2', Rule::in($states)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'tenant_email' => ['nullable', 'email', 'max:255'],
            'tenant_name' => ['nullable', 'string', 'max:120'],
            'monthly_rent_brl' => ['nullable', 'string'],
            'monthly_rent_cents' => ['nullable', 'integer', 'min:1'],
            'due_day' => ['nullable', 'integer', 'min:1', 'max:28'],
            'photo' => ['nullable', 'file', 'max:4096', new ImageMagicBytes],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('monthly_rent_brl')) {
            $clean = preg_replace('/[^\d,.\s]/', '', (string) $this->input('monthly_rent_brl'));
            if ($clean !== null) {
                $clean = str_replace(' ', '', trim($clean));
                if (str_contains($clean, ',')) {
                    $clean = str_replace('.', '', $clean);
                    $clean = str_replace(',', '.', $clean);
                }
                if ($clean !== '' && is_numeric($clean)) {
                    $cents = (int) round(((float) $clean) * 100);
                    if ($cents > 0) {
                        $this->merge(['monthly_rent_cents' => $cents]);
                    }
                }
            }
        }
    }
}

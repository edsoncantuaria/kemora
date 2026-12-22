<?php

namespace App\Http\Requests;

use App\Rules\CpfOrCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContractRequest extends FormRequest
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
        return [
            'tenant_name' => ['required', 'string', 'max:120'],
            'tenant_document' => ['nullable', 'string', 'max:18', new CpfOrCnpj],
            'tenant_phone' => ['nullable', 'string', 'max:30'],
            'tenant_email' => ['nullable', 'string', 'email', 'max:255'],
            'monthly_rent_brl' => ['required', 'string'],
            'monthly_rent_cents' => ['required', 'integer', 'min:1'],
            'due_day' => ['required', 'integer', 'min:1', 'max:28'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'adjustment_note' => ['nullable', 'string', 'max:255'],
            'adjustment_index' => ['nullable', 'string', Rule::in(['IPCA', 'IGPM', 'INPC'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monthly_rent_brl.required' => __('Informe o valor mensal do aluguel.'),
            'monthly_rent_cents.required' => __('Informe um valor válido maior que zero.'),
            'monthly_rent_cents.min' => __('Informe um valor válido maior que zero.'),
            'due_day.max' => 'O dia de vencimento deve ser entre 1 e 28.',
            'due_day.min' => 'O dia de vencimento deve ser entre 1 e 28.',
            'ends_on.after_or_equal' => __('O fim do contrato não pode ser anterior ao início.'),
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('monthly_rent_brl')) {
            $cents = $this->parseBrlToCents((string) $this->input('monthly_rent_brl'));
            $this->merge(['monthly_rent_cents' => $cents]);
        }

        if (! $this->filled('adjustment_note')) {
            $this->merge(['adjustment_note' => __('Reajuste anual; o usuário informa o novo valor.')]);
        }
    }

    private function parseBrlToCents(string $value): ?int
    {
        $clean = preg_replace('/[^\d,.\s]/', '', $value);
        if ($clean === null) {
            return null;
        }
        $clean = str_replace(' ', '', trim($clean));
        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }
        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        $cents = (int) round(((float) $clean) * 100);

        return $cents > 0 ? $cents : null;
    }
}

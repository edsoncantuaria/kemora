<?php

namespace App\Http\Requests;

use App\Domain\Document\Cnpj;
use App\Domain\ServiceContract\ServicePaymentPlan;
use App\Rules\CpfOrCnpj;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ServiceContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('amount_brl')) {
            // A máscara do navegador devolve "R$ 3.000,00" com espaço não-quebrável.
            $clean = preg_replace('/[^\d,.]/', '', (string) $this->input('amount_brl')) ?? '';
            if (str_contains($clean, ',')) {
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            }
            $this->merge([
                'amount_cents' => is_numeric($clean) ? (int) round((float) $clean * 100) : null,
            ]);
        }

        foreach (['contractor_document', 'provider_document'] as $field) {
            if ($this->filled($field)) {
                $this->merge([$field => Cnpj::digits((string) $this->input($field))]);
            }
        }

        foreach (['contractor_address', 'provider_address', 'extra_clause', 'ends_on'] as $field) {
            if ($this->has($field) && trim((string) $this->input($field)) === '') {
                $this->merge([$field => null]);
            }
        }

        if ($this->filled('forum_uf')) {
            $this->merge(['forum_uf' => mb_strtoupper(trim((string) $this->input('forum_uf')))]);
        }

        if ($this->input('payment_mode') === ServicePaymentPlan::AVISTA) {
            $this->merge(['installments_count' => 1]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $mode = (string) $this->input('payment_mode');

        return [
            'contractor_name' => ['required', 'string', 'max:255'],
            'contractor_document' => ['required', new CpfOrCnpj],
            'contractor_address' => ['nullable', 'string', 'max:255'],
            'provider_name' => ['required', 'string', 'max:255'],
            'provider_document' => ['required', new CpfOrCnpj],
            'provider_address' => ['nullable', 'string', 'max:255'],
            'object' => ['required', 'string', 'max:2000'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
            'payment_mode' => ['required', Rule::in(array_keys(ServicePaymentPlan::modes()))],
            'installments_count' => [
                'required', 'integer',
                'min:'.($mode === ServicePaymentPlan::PARCELADO ? 2 : 1),
                'max:24',
            ],
            'first_due_on' => ['required', 'date'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'forum_city' => ['required', 'string', 'max:120'],
            'forum_uf' => ['required', 'string', 'size:2'],
            'extra_clause' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'contractor_name.required' => __('Informe o nome do contratante.'),
            'provider_name.required' => __('Informe o nome do contratado.'),
            'object.required' => __('Descreva o objeto do serviço.'),
            'amount_cents.required' => __('Informe o valor total do contrato.'),
            'amount_cents.min' => 'O valor total deve ser maior que zero.',
            'installments_count.min' => 'Confira a quantidade de parcelas da forma de pagamento escolhida.',
            'ends_on.after_or_equal' => __('O fim da vigência não pode ser anterior ao início.'),
            'forum_city.required' => __('Informe a cidade do foro.'),
            'forum_uf.size' => __('Informe a UF do foro com 2 letras.'),
        ];
    }

    /** @return array<string, mixed> */
    public function contractData(): array
    {
        return $this->only([
            'contractor_name', 'contractor_document', 'contractor_address',
            'provider_name', 'provider_document', 'provider_address',
            'object', 'amount_cents', 'payment_mode', 'installments_count',
            'first_due_on', 'starts_on', 'ends_on', 'forum_city', 'forum_uf',
            'extra_clause',
        ]);
    }
}

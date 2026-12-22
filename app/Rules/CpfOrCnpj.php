<?php

namespace App\Rules;

use App\Domain\Document\Cnpj;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

class CpfOrCnpj implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $length = strlen(Cnpj::digits((string) $value));

        if ($length === 14) {
            if (! Cnpj::isValid((string) $value)) {
                $fail(__('O CNPJ informado é inválido.'));
            }

            return;
        }

        $validator = Validator::make([$attribute => $value], [$attribute => [new Cpf]]);
        if ($validator->fails()) {
            $fail($length === 11 ? __('O CPF informado é inválido.') : __('Informe um CPF (11 dígitos) ou um CNPJ (14 dígitos).'));
        }
    }
}

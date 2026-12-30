<?php

namespace App\Services;

use App\Models\Contract;

/**
 * Confirmação de quem abre um link público: o inquilino informa um dado que o locador
 * já registrou no contrato (documento, telefone ou e-mail, nesta ordem). Sem nenhum deles,
 * vale o PIN criado no compartilhamento, que o locador informa por fora do link.
 */
class TenantIdentity
{
    /** @return array{kind: 'document'|'phone'|'email'|'pin', value: string}|null */
    public function expected(Contract $contract): ?array
    {
        $document = $this->digits($contract->tenant_document);
        if (strlen($document) >= 11) {
            return ['kind' => 'document', 'value' => substr($document, -4)];
        }

        $phone = $this->digits($contract->tenant_phone);
        if (strlen($phone) >= 8) {
            return ['kind' => 'phone', 'value' => substr($phone, -4)];
        }

        $email = mb_strtolower(trim((string) $contract->tenant_email));

        if ($email !== '') {
            return ['kind' => 'email', 'value' => $email];
        }

        return $contract->tenant_pin === null ? null : ['kind' => 'pin', 'value' => $contract->tenant_pin];
    }

    /** Chamado quando o locador compartilha o link: cria o PIN se não há outro dado. */
    public function prepareSharing(Contract $contract): void
    {
        if ($this->expected($contract) !== null) {
            return;
        }

        $contract->forceFill(['tenant_pin' => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)])->save();
    }

    public function matches(Contract $contract, string $input): bool
    {
        $expected = $this->expected($contract);
        if ($expected === null) {
            return false;
        }

        $given = $expected['kind'] === 'email' ? mb_strtolower(trim($input)) : $this->digits($input);

        return hash_equals($expected['value'], $given);
    }

    public function remember(Contract $contract): void
    {
        session()->put($this->sessionKey($contract), $this->stamp($contract));
    }

    public function isConfirmed(Contract $contract): bool
    {
        $stored = session($this->sessionKey($contract));

        return is_string($stored) && hash_equals($this->stamp($contract), $stored);
    }

    private function sessionKey(Contract $contract): string
    {
        return 'tenant_confirmed.'.$contract->id;
    }

    /** Muda quando o dado cadastrado muda, o que invalida confirmações antigas. */
    private function stamp(Contract $contract): string
    {
        return hash_hmac('sha256', implode('|', $this->expected($contract) ?? []), (string) config('app.key'));
    }

    private function digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value) ?? '';
    }
}

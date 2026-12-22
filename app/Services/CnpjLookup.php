<?php

namespace App\Services;

use App\Domain\Document\Cnpj;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Consulta de CNPJ na BrasilAPI (dados públicos da Receita Federal), com cache.
 * Retorna null quando o CNPJ não existe; lança CnpjLookupUnavailable quando o serviço falha.
 */
class CnpjLookup
{
    private const TTL_SECONDS = 86400;

    /**
     * @return array{cnpj: string, razao_social: string, nome_fantasia: string, situacao: string, municipio: string, uf: string, logradouro: string}|null
     */
    public function find(string $cnpj): ?array
    {
        $digits = Cnpj::digits($cnpj);
        $key = "cnpj:{$digits}";

        if (Cache::has($key)) {
            return Cache::get($key) ?: null;
        }

        try {
            $response = Http::timeout(6)->acceptJson()->get(config('kemora.cnpj_api_url')."/{$digits}");
        } catch (ConnectionException) {
            throw new CnpjLookupUnavailable;
        }

        if ($response->status() === 404) {
            Cache::put($key, false, self::TTL_SECONDS);

            return null;
        }

        if (! $response->successful()) {
            throw new CnpjLookupUnavailable;
        }

        $data = $response->json();
        $result = [
            'cnpj' => Cnpj::format($digits),
            'razao_social' => (string) ($data['razao_social'] ?? ''),
            'nome_fantasia' => (string) ($data['nome_fantasia'] ?? ''),
            'situacao' => (string) ($data['descricao_situacao_cadastral'] ?? ''),
            'municipio' => (string) ($data['municipio'] ?? ''),
            'uf' => (string) ($data['uf'] ?? ''),
            'logradouro' => trim(($data['descricao_tipo_de_logradouro'] ?? '').' '.($data['logradouro'] ?? '')),
        ];

        Cache::put($key, $result, self::TTL_SECONDS);

        return $result;
    }
}

<?php

namespace App\Http\Controllers;

use App\Domain\Document\Cnpj;
use App\Services\CnpjLookup;
use App\Services\CnpjLookupUnavailable;
use Illuminate\Http\JsonResponse;

class CnpjController extends Controller
{
    public function show(string $cnpj, CnpjLookup $lookup): JsonResponse
    {
        if (! Cnpj::isValid($cnpj)) {
            return response()->json(['message' => __('O CNPJ informado é inválido.')], 422);
        }

        try {
            $company = $lookup->find($cnpj);
        } catch (CnpjLookupUnavailable $e) {
            return response()->json(['message' => $e->getMessage().' Preencha os dados manualmente.'], 503);
        }

        if ($company === null) {
            return response()->json(['message' => __('CNPJ não encontrado na base da Receita Federal.')], 404);
        }

        return response()->json($company);
    }
}

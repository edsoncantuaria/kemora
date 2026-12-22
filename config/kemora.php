<?php

return [
    // Tentativas por minuto em login, registro e recuperação de senha.
    // Apenas a suíte Playwright sobe o servidor com KEMORA_RATE_LIMIT alto.
    'rate_limit_per_minute' => (int) env('KEMORA_RATE_LIMIT', 5),

    // Consulta pública de CNPJ (dados da Receita Federal). Sobrescreva para apontar a um espelho.
    'cnpj_api_url' => env('KEMORA_CNPJ_API_URL', 'https://brasilapi.com.br/api/cnpj/v1'),

    // Segredo HMAC compartilhado para o webhook de pagamentos (X-Kemora-Signature).
    'webhook_secret' => env('KEMORA_WEBHOOK_SECRET', ''),

    // Permite semear dados de demonstração fora de local/testing (nunca ligar em produção real).
    'allow_demo_seed' => filter_var(env('KEMORA_ALLOW_DEMO_SEED', false), FILTER_VALIDATE_BOOLEAN),

    // Locales suportados pela interface.
    'locales' => ['en', 'pt_BR', 'es'],
];

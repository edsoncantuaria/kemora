<?php

// Endereços do proxy reverso que termina o TLS ("*" quando o acesso direto é bloqueado).
return [
    'proxies' => env('TRUSTED_PROXIES'),
];

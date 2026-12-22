<?php

namespace App\Services;

use RuntimeException;

class CnpjLookupUnavailable extends RuntimeException
{
    public function __construct()
    {
        parent::__construct(__('A consulta de CNPJ está indisponível no momento.'));
    }
}

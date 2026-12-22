<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Valida foto de imóvel pelos magic bytes reais do arquivo (JPEG, PNG ou WebP),
 * sem confiar apenas na extensão ou no Content-Type enviado pelo navegador.
 */
class ImageMagicBytes implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_object($value) || ! method_exists($value, 'getRealPath')) {
            $fail(__('Envie uma imagem válida (JPG, PNG ou WebP).'));

            return;
        }

        $path = $value->getRealPath();
        $bytes = is_string($path) && is_readable($path) ? file_get_contents($path, false, null, 0, 16) : false;

        if (! is_string($bytes) || $bytes === '') {
            $fail(__('Envie uma imagem válida (JPG, PNG ou WebP).'));

            return;
        }

        $isJpeg = str_starts_with($bytes, "\xFF\xD8\xFF");
        $isPng = str_starts_with($bytes, "\x89PNG\r\n\x1A\n");
        $isWebp = str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP';

        if (! $isJpeg && ! $isPng && ! $isWebp) {
            $fail(__('O arquivo não é uma imagem JPG, PNG ou WebP válida.'));
        }
    }
}

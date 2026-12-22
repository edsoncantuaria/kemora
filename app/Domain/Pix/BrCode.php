<?php

namespace App\Domain\Pix;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class BrCode
{
    public static function payload(
        string $pixKey,
        string $merchantName,
        string $merchantCity,
        ?int $amountCents = null,
        string $txid = '***',
    ): string {
        $key = trim($pixKey);
        if ($key === '') {
            return '';
        }

        $name = self::sanitizeText($merchantName, 25) ?: 'LOCADOR';
        $city = self::sanitizeText($merchantCity, 15) ?: 'BRASIL';
        $cleanTxid = self::sanitizeTxid($txid);

        $gui = self::field('00', 'br.gov.bcb.pix');
        $keyField = self::field('01', $key);
        $merchantAccount = self::field('26', $gui.$keyField);

        $body = self::field('00', '01')
            .$merchantAccount
            .self::field('52', '0000')
            .self::field('53', '986');

        if ($amountCents !== null && $amountCents > 0) {
            $body .= self::field('54', number_format($amountCents / 100, 2, '.', ''));
        }

        $body .= self::field('58', 'BR')
            .self::field('59', $name)
            .self::field('60', $city)
            .self::field('62', self::field('05', $cleanTxid))
            .'6304';

        return $body.self::crc16($body);
    }

    /**
     * QR Code legível por aplicativos de banco, em SVG embutido.
     */
    public static function qrSvg(string $payload): string
    {
        $renderer = new ImageRenderer(new RendererStyle(168, 4), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString($payload, 'UTF-8', ErrorCorrectionLevel::M());

        // Sem o prólogo XML o SVG pode ser inserido direto no HTML.
        return trim(substr($svg, (int) strpos($svg, '<svg')));
    }

    private static function field(string $id, string $value): string
    {
        return $id.str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT).$value;
    }

    private static function sanitizeText(string $value, int $max): string
    {
        $trans = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9 ]/', '', $trans !== false ? $trans : $value) ?? '');
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');

        return substr($clean, 0, $max);
    }

    private static function sanitizeTxid(string $txid): string
    {
        if ($txid === '***') {
            return '***';
        }
        $clean = preg_replace('/[^A-Za-z0-9]/', '', $txid) ?? '';

        return $clean !== '' ? substr($clean, 0, 25) : '***';
    }

    private static function crc16(string $payload): string
    {
        $crc = 0xFFFF;
        $length = strlen($payload);

        for ($i = 0; $i < $length; $i++) {
            $crc ^= ord($payload[$i]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}

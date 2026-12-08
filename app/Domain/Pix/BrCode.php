<?php

namespace App\Domain\Pix;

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

    public static function svgMatrix(string $seed): string
    {
        $hash = 7;
        $len = strlen($seed);
        for ($i = 0; $i < $len; $i++) {
            $hash = ($hash * 31 + ord($seed[$i])) % 9973;
        }

        $n = 15;
        $rects = [];
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                $inTopLeft = $x < 4 && $y < 4;
                $inTopRight = $x >= $n - 4 && $y < 4;
                $inBottomLeft = $x < 4 && $y >= $n - 4;
                $finder = $inTopLeft || $inTopRight || $inBottomLeft;

                $border = (($x === 0 || $x === 3 || $y === 0 || $y === 3) && $inTopLeft)
                    || (($x === $n - 4 || $x === $n - 1 || $y === 0 || $y === 3) && $inTopRight)
                    || (($x === 0 || $x === 3 || $y === $n - 4 || $y === $n - 1) && $inBottomLeft);

                $center = ($x === 1 && $y === 1) || ($x === 2 && $y === 2)
                    || ($x === $n - 3 && $y === 1) || ($x === $n - 2 && $y === 2)
                    || ($x === 1 && $y === $n - 3) || ($x === 2 && $y === $n - 2);

                $bit = (($hash + $x * 17 + $y * 29 + $x * $y) % 5) < 2;

                if (($finder && ($border || $center)) || (! $finder && $bit)) {
                    $rx = $x * 4;
                    $ry = $y * 4;
                    $rects[] = "<rect x=\"{$rx}\" y=\"{$ry}\" width=\"4\" height=\"4\" fill=\"#0A1E33\"/>";
                }
            }
        }

        return '<svg width="88" height="88" viewBox="0 0 60 60" aria-hidden="true">'.implode('', $rects).'</svg>';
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

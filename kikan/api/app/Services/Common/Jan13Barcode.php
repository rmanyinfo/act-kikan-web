<?php

declare(strict_types=1);

namespace App\Services\Common;

/**
 * JAN13（EAN-13）バーコードの画像（PNG）を作る（現行 VBReport8.BarCode の BarCodeType.JAN13）
 *
 *   PHP の gd 拡張を使わない（社内サーバーの PHP で gd を有効にしなくてよいように、PNG を自分で組み立てる）。
 *   値は12桁（チェックデジットは計算して付ける）か13桁。
 *
 * 2026-12-02 古屋さん依頼「No.23 請求情報 区切り5（帳票）」：請求書のコンビニ払込用バーコード（現行 barcodeOutput）
 */
final class Jan13Barcode
{
    private const L = ['0001101', '0011001', '0010011', '0111101', '0100011', '0110001', '0101111', '0111011', '0110111', '0001011'];
    private const G = ['0100111', '0110011', '0011011', '0100001', '0011101', '0111001', '0000101', '0010001', '0001001', '0010111'];
    private const R = ['1110010', '1100110', '1101100', '1000010', '1011100', '1001110', '1010000', '1000100', '1001000', '1110100'];
    private const PARITY = ['LLLLLL', 'LLGLGG', 'LLGGLG', 'LLGGGL', 'LGLLGG', 'LGGLLG', 'LGGGLL', 'LGLGLG', 'LGLGGL', 'LGGLGL'];

    /** チェックデジット（12桁の値から） */
    public static function checkDigit(string $d12): int
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += (int) $d12[$i] * ($i % 2 === 0 ? 1 : 3);
        }

        return (10 - $sum % 10) % 10;
    }

    /** 13桁の値 → バー（1 が黒）の並び。左右の余白（quiet zone）を含む */
    public static function modules(string $value): string
    {
        if (! preg_match('/^\d{12,13}$/', $value)) {
            throw new \InvalidArgumentException('JAN13 は12桁か13桁の数字です');
        }
        $d = substr($value, 0, 12);
        $d .= (string) self::checkDigit($d);
        $p = self::PARITY[(int) $d[0]];
        $bits = str_repeat('0', 11) . '101';
        for ($i = 1; $i <= 6; $i++) {
            $bits .= ($p[$i - 1] === 'L' ? self::L : self::G)[(int) $d[$i]];
        }
        $bits .= '01010';
        for ($i = 7; $i <= 12; $i++) {
            $bits .= self::R[(int) $d[$i]];
        }

        return $bits . '101' . str_repeat('0', 7);
    }

    /** PNG（白黒）を作ってファイルに書く。$scale はバー1本の幅（px）、$height は高さ（px） */
    public static function png(string $value, string $path, int $scale = 4, int $height = 160): void
    {
        $bits = self::modules($value);
        $w = strlen($bits) * $scale;
        $row = '';
        for ($i = 0, $n = strlen($bits); $i < $n; $i++) {
            $row .= str_repeat($bits[$i] === '1' ? "\x00" : "\xFF", $scale);
        }
        $raw = '';
        for ($y = 0; $y < $height; $y++) {
            $raw .= "\x00" . $row; // フィルタなし・8bit グレー
        }
        $chunk = fn (string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        $png = "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $w, $height, 8, 0, 0, 0, 0))
            . $chunk('IDAT', (string) gzcompress($raw, 9))
            . $chunk('IEND', '');
        file_put_contents($path, $png);
    }
}

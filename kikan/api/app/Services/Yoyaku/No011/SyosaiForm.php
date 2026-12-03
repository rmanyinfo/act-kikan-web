<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use App\Exceptions\KikanMessageException;
use App\Services\Common\Ryokin\VbMath;

/**
 * No.11 予約詳細の画面の値（現行は画面の部品の値をそのまま読み書きしていた）
 *
 * 画面から送られた tx（テキスト）・sel（コンボ・日付・減免率）・chk（チェック・ラジオ）・memo（メモボタンの色）を持ち、
 * 現行と同じ読み方（Integer.TryParse・CInt など）で値を取り出す。チェックの途中で現行が画面の値を書き換えていた所
 * （使用開始時間・ペナルティ額・合計など）は、ここに書き戻して、最後に画面へ返す。
 * 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
 */
final class SyosaiForm
{
    /**
     * @param array<string, string> $tx
     * @param array<string, string> $sel
     * @param array<string, bool>   $chk
     * @param array{0:bool,1:bool,2:bool} $memo メモボタン（午前・午後・夜間）が色付き（Fuchsia）か
     */
    public function __construct(
        public array $tx,
        public array $sel,
        public array $chk,
        public array $memo,
    ) {
    }

    /** @param array<string, mixed> $in */
    public static function fromRequest(array $in): self
    {
        $s = static fn (mixed $a): array => array_map(static fn ($v) => $v === null ? '' : (string) $v, is_array($a) ? $a : []);
        $b = static fn (mixed $a): array => array_map(static fn ($v) => (bool) $v, is_array($a) ? $a : []);
        $m = is_array($in['memo'] ?? null) ? array_values($in['memo']) : [];

        return new self($s($in['tx'] ?? []), $s($in['sel'] ?? []), $b($in['chk'] ?? []), [(bool) ($m[0] ?? false), (bool) ($m[1] ?? false), (bool) ($m[2] ?? false)]);
    }

    /** @return array{tx: array<string,string>, sel: array<string,string>, chk: array<string,bool>} 画面へ返す値 */
    public function toArray(): array
    {
        return ['tx' => $this->tx, 'sel' => $this->sel, 'chk' => $this->chk];
    }

    public function t(string $k): string
    {
        return $this->tx[$k] ?? '';
    }

    public function set(string $k, string $v): void
    {
        $this->tx[$k] = $v;
    }

    public function s(string $k): string
    {
        return $this->sel[$k] ?? '';
    }

    public function c(string $k): bool
    {
        return $this->chk[$k] ?? false;
    }

    /** 現行 Integer.TryParse(txt.Text, x)（数字でなければ 0） */
    public function i(string $k): int
    {
        return self::tryParse($this->t($k));
    }

    /** 現行 Integer.TryParse(txt.Text.Replace(",", ""), x) */
    public function n(string $k): int
    {
        return self::tryParse(str_replace(',', '', $this->t($k)));
    }

    /** 現行 If txt.Text = "" Then txt.Text = "0" */
    public function zeroIfEmpty(string $k): void
    {
        if ($this->t($k) === '') {
            $this->set($k, '0');
        }
    }

    /** 使用日（yyyyMMdd の数） */
    public function ymd(): int
    {
        return (int) str_replace('-', '', $this->s('dtpSiyoub'));
    }

    /** 使用日の曜日（現行 DayOfWeek：0 日曜 ～ 6 土曜） */
    public function dayOfWeek(): int
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $this->ymd()));

        return $d === false ? 0 : (int) $d->format('w');
    }

    /** 現行 Integer.TryParse（前後の空白・符号は可、カンマ・小数は不可、範囲外は失敗で 0） */
    public static function tryParse(string $s): int
    {
        $s = trim($s);
        if (preg_match('/^[+-]?\d+$/', $s) !== 1) {
            return 0;
        }
        $v = (float) $s;
        if ($v > 2147483647 || $v < -2147483648) {
            return 0;
        }

        return (int) $s;
    }

    /**
     * 現行 CInt(文字)（カンマは桁区切りとして読む。小数は銀行丸め。数でなければ現行は例外）
     */
    public static function cint(string $s): int
    {
        $t = str_replace(',', '', trim($s));
        if ($t === '' || ! is_numeric($t)) {
            // 現行は「型の変換が無効です」の例外画面になる所。Web版はメッセージにする
            throw new KikanMessageException('予約詳細', "数値に変換できない値が入力されています。（{$s}）");
        }

        return VbMath::cint((float) $t);
    }

    /** 現行 ToString("#,##0") */
    public static function n0(int $v): string
    {
        return number_format($v);
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Ichiran;

/**
 * No.62 データ抽出（CSV出力）：現行の DataTable（LoadDataTable で読んだもの）の代わり
 *
 * 現行の CSV は workTable.Columns(N).ToString（列の名前）と workTable.Rows(i).Item("名前").ToString（値）で書くので、
 * 列の並び・名前の付け方・値の文字の形を DataTable と同じにする。
 *   ・同じ名前の列が 2 つ以上あると、2 つめからは「名前1」「名前2」…（DataAdapter.Fill と同じ）
 *   ・名前で探すときは大文字・小文字・全角半角・ひらがなカタカナを区別しない（DataTable と同じ。同じ形の名前が先）
 *   ・値の文字：NULL は空、日付は「yyyy/MM/dd H:mm:ss」、真偽は True / False（.NET の ToString と同じ）
 *   ・行は前から順に 1 行ずつ受け取る（全部の項目を選ぶと何万行×何百列になり、一度に PHP に持つとメモリが足りないため。現行の CSV も前から順に書く）
 * 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
 */
final class No062Table
{
    /** @var list<string> */
    private array $names = [];

    /** @var array<string, int> 名前（そのまま）→ 列 */
    private array $exact = [];

    /** @var array<string, int> 名前（区別しない形）→ 列 */
    private array $loose = [];

    /** @var list<mixed>|null 今の行 */
    private ?array $row = null;

    private int $at = -1;

    /**
     * @param list<string> $dbNames DB が返した列の名前（並びのまま）
     * @param list<string> $types   列の型（pg の native_type）
     * @param int $count 行の数
     * @param \Closure(): (list<mixed>|false) $next 次の行（並びのまま）
     */
    public function __construct(array $dbNames, private readonly array $types, private readonly int $count, private readonly \Closure $next)
    {
        foreach ($dbNames as $i => $n) {
            $name = $n;
            for ($k = 1; isset($this->loose[self::fold($name)]); $k++) {
                $name = $n . $k;
            }
            $this->names[] = $name;
            $this->exact[$name] = $i;
            $this->loose[self::fold($name)] = $i;
        }
    }

    public function count(): int
    {
        return $this->count;
    }

    /** 現行 workTable.Columns(N).ToString（列の名前。列が無ければ現行は例外） */
    public function col(int $n): string
    {
        if (! isset($this->names[$n])) {
            throw new No062Exception('インデックスが範囲を超えています。（列 ' . $n . '）');
        }

        return $this->names[$n];
    }

    /** 現行 workTable.Rows(i).Item("名前").ToString（列が無ければ現行は例外） */
    public function item(int $row, string $name): string
    {
        $i = $this->exact[$name] ?? $this->loose[self::fold($name)] ?? null;
        if ($i === null) {
            throw new No062Exception('列 \'' . $name . '\' はテーブル  に属していません。');
        }

        // 行は前から順に読む（現行の CSV の書き方は前から順なので、戻ることは無い）
        while ($this->at < $row) {
            $r = ($this->next)();
            if ($r === false) {
                throw new No062Exception('行がありません。（' . $row . '）');
            }
            $this->row = $r;
            $this->at++;
        }
        if ($this->at !== $row || $this->row === null) {
            throw new No062Exception('行を前に戻って読むことはできません。（' . $row . '）');
        }

        return self::str($this->row[$i], $this->types[$i] ?? '');
    }

    /** DataTable の名前の比べ方（大文字小文字・全角半角・かなの種類を区別しない） */
    private static function fold(string $s): string
    {
        return mb_strtolower(mb_convert_kana($s, 'asKVC', 'UTF-8'), 'UTF-8');
    }

    /** .NET の ToString（日本の設定）と同じ文字にする */
    private static function str(mixed $v, string $type): string
    {
        if ($v === null) {
            return '';
        }
        if (is_bool($v)) {
            return $v ? 'True' : 'False';
        }
        if ($type === 'bool') {
            return in_array($v, ['t', 'true', '1', 1], true) ? 'True' : 'False';
        }
        if ($type === 'date' || $type === 'timestamp' || $type === 'timestamptz') {
            $d = new \DateTimeImmutable((string) $v);

            return $d->format('Y/m/d G:i:s');
        }

        return (string) $v;
    }
}

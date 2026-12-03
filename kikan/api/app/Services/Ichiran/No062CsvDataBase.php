<?php

declare(strict_types=1);

namespace App\Services\Ichiran;

use App\Repositories\Ichiran\No062CsvDataRepository;
use App\Services\Common\KanriService;

/**
 * No.62 データ抽出（CSV出力）：写した CSV の作り方（No062CsvData）が使う、画面の値・DB・ファイル・メッセージ
 *
 *   ・チェック・コンボの文字・日付は画面から送られたもの（現行の chk○○.Checked・cmb○○.Text・dtp○○.Value）
 *   ・SQL の条件の日付は、現行は文字に埋め込んでいた（「終了日 >= 20261204」）。Web版はバインドにする（前後に空白を入れる）
 *   ・ファイルは現行どおり Shift_JIS（.NET の shift_jis は Windows の CP932 なので SJIS-win）
 * 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
 */
abstract class No062CsvDataBase
{
    /** @var list<array{title: string, message: string, icon: string}> 現行の MessageBox.Show の順 */
    public array $messages = [];

    /** 書いた CSV（Shift_JIS）。書かなかったら null */
    public ?string $csv = null;

    /** 書いた CSV のファイル名（現行の SaveFileDialog の最初の名前） */
    public string $fileName = '';

    /** @var array<string, int> 条件の日付のバインド */
    private array $params = [];

    /**
     * @param array<string, bool>   $checked チェック（名前 → Checked）
     * @param array<string, string> $text    コンボの文字
     * @param array<string, string> $dates   日付（名前 → yyyyMMdd）
     */
    public function __construct(
        private readonly array $checked,
        private readonly array $text,
        private readonly array $dates,
        private readonly No062CsvDataRepository $repo,
    ) {
    }

    /** 現行 chk○○.Checked・rad○○.Checked */
    protected function c(string $name): bool
    {
        return ($this->checked[$name] ?? false) === true;
    }

    /** 現行 cmb○○.Text */
    protected function t(string $name): string
    {
        return $this->text[$name] ?? '';
    }

    /** 現行 dtp○○.Value.ToString("yyyyMMdd")（ファイル名など） */
    protected function dv(string $name): string
    {
        return $this->dates[$name] ?? throw new No062Exception('日付がありません：' . $name);
    }

    /** 現行 dtp○○.Value.ToString("yyyyMMdd")（SQL の条件。バインドの名前にする） */
    protected function dp(string $name): string
    {
        $this->params[$name] = (int) $this->dv($name);

        return ':' . $name . ' ';
    }

    /** 現行 Now.ToString(書式) */
    protected function now(string $format): string
    {
        if ($format !== 'yyyyMMdd') {
            throw new No062Exception('日付の書式：' . $format);
        }

        return (new \DateTimeImmutable())->format('Ymd');
    }

    /** 現行 My.Resources.○○（SQL） */
    protected function res(string $name): string
    {
        return $this->repo->sqlText($name);
    }

    /**
     * 現行 DBUtil.LoadDataTable（0：読めた、1：0 件）
     *
     * @return array{0: int, 1: No062Table}
     */
    protected function load(string $sql, string $where, string $order): array
    {
        $full = KanriService::wrap($sql, $where, $order);
        $params = array_filter($this->params, fn ($k) => preg_match('/:' . preg_quote($k, '/') . '\b/', $full) === 1, ARRAY_FILTER_USE_KEY);
        $table = $this->repo->load($full, $params);

        return [$table->count() > 0 ? 0 : 1, $table];
    }

    /** 現行 MessageBox.Show */
    protected function msg(string $message, string $title, string $icon): void
    {
        $this->messages[] = ['title' => $title, 'message' => $message, 'icon' => $icon];
    }

    /** 現行 StringBuilder.Remove(0, n)（文字が足りなければ現行は例外） */
    protected function remove(string $s, int $n): string
    {
        if (mb_strlen($s) < $n) {
            // 現行：項目が 1 つも選ばれていないと、ここで例外になって止まる
            throw new No062Exception('インデックスおよび長さは文字列内の場所を参照しなければなりません。（出力する項目が選ばれていません）');
        }

        return mb_substr($s, $n);
    }

    /** 現行 File.WriteAllText(ファイル名, 中身, shift_jis) */
    protected function write(string $fileName, string $csv): void
    {
        $this->fileName = $fileName;
        $this->csv = mb_convert_encoding($csv, 'SJIS-win', 'UTF-8');
    }
}

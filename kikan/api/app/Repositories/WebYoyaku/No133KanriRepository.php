<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Exceptions\DbException;

/**
 * No.133〜137 Web管理（職員用）の DB の読み書き（Web予約 DB：tbl_manage・web_mousikomi・web_siji・web_kokyaku）
 *
 * 読んだ行の文字列は、現行（MDB2 の portability＝後ろの空白を消す）と同じに、後ろの空白を消して返す。
 * 書き込みは WEBYOYAKU_ALLOW_WRITE=true のときだけ。
 * SQL は resources/sql/WebYoyaku/Kanri/。
 * 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
 */
class No133KanriRepository extends WebBaseRepository
{
    /** MN0001：管理者の全部（mid で引く） @return list<array<string, mixed>> */
    public function manageAll(): array
    {
        return $this->trimRows($this->select($this->sql('WebYoyaku/Kanri/tbl_manage_ReadAll')));
    }

    /** MN0002：受付休止・休止解除（現行は WHERE なしで全部の行を変えていた） */
    public function updateLock(bool $lock, string $guidelink): void
    {
        $this->transaction(DbException::UPDATE, function () use ($lock, $guidelink) {
            $this->execute(DbException::UPDATE, $this->sql('WebYoyaku/Kanri/tbl_manage_UpdateLock'), [
                'islock' => $lock ? 'true' : 'false', 'guidelink' => $guidelink,
            ]);
        });
    }

    /**
     * MN0002：Web申込の検索（条件の値は No133KanriService::listParams が作る）
     *
     * @param array<string, int|string> $params
     * @return list<array<string, mixed>>
     */
    public function search(array $params): array
    {
        return $this->trimRows($this->select($this->sql('WebYoyaku/Kanri/web_mousikomi_ReadSearch'), $params));
    }

    /** MN0002_select・MN0003_stopcan：申込 1 件と利用者 @return list<array<string, mixed>> */
    public function readOne(int $wentymd, int $wenthms, int $wno): array
    {
        return $this->trimRows($this->select($this->sql('WebYoyaku/Kanri/web_mousikomi_ReadOne'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno]));
    }

    /** MN0003：同じ申込番号の全部の連番（連番の大きい順）と利用者 @return list<array<string, mixed>> */
    public function readHaisin(int $wentymd, int $wenthms): array
    {
        return $this->trimRows($this->select($this->sql('WebYoyaku/Kanri/web_mousikomi_ReadHaisin'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms]));
    }

    /** MN0004：配信した申込（all＝他の連番も） @return list<array<string, mixed>> */
    public function readKanryo(int $wentymd, int $wenthms, int $wno, bool $all): array
    {
        return $this->trimRows($this->select($this->sql('WebYoyaku/Kanri/web_mousikomi_ReadKanryo'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno, 'all_on' => $all ? 1 : 0]));
    }

    /** MN0003：指示DB の受付番号（現行は並べずに 1 行目） */
    public function sijiHaisin(int $wentymd, int $wenthms, int $wno): ?array
    {
        return $this->selectOne($this->sql('WebYoyaku/Kanri/web_siji_ReadHaisin'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno]);
    }

    /** MN0003_stopcan：指示DB の受付番号（いちばん新しいもの） */
    public function sijiStopCancel(int $wentymd, int $wenthms, int $wno): ?array
    {
        return $this->selectOne($this->sql('WebYoyaku/Kanri/web_siji_ReadStopCancel'),
            ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno]);
    }

    /** MN0003_stopcan：受付手続中（0）に戻す */
    public function stopCancel(int $wentymd, int $wenthms, int $wno): void
    {
        $this->transaction(DbException::UPDATE, function () use ($wentymd, $wenthms, $wno) {
            $this->execute(DbException::UPDATE, $this->sql('WebYoyaku/Kanri/web_mousikomi_UpdateStopCancel'),
                ['wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno]);
        });
    }

    /** MN0004：確定（ustatus 0）・キャンセル（ustatus 1）にし、mflg を 1 にする */
    public function haisin(int $wentymd, int $wenthms, int $wno, bool $all, int $ustatus): void
    {
        $this->transaction(DbException::UPDATE, function () use ($wentymd, $wenthms, $wno, $all, $ustatus) {
            $this->execute(DbException::UPDATE, $this->sql('WebYoyaku/Kanri/web_mousikomi_UpdateHaisin'), [
                'ustatus' => $ustatus, 'wentymd' => $wentymd, 'wenthms' => $wenthms, 'wno' => $wno, 'all_on' => $all ? 1 : 0,
            ]);
        });
    }

    /**
     * 文字列の後ろの空白を消す（CHAR の列は後ろが空白で埋まっている。現行の MDB2 は全部の文字列でこれをしていた）
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    private function trimRows(array $rows): array
    {
        return array_map(static fn (array $r) => array_map(static fn ($v) => is_string($v) ? rtrim($v) : $v, $r), $rows);
    }
}

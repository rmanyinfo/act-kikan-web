<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * 見積（No.18 見積照会）の DB 読み書き
 *
 * 現行は値を文字列でつないでいたが、Web版はすべてバインドで渡す。
 * 2026-12-03 古屋さん依頼「見積 No.18 見積照会」
 */
class No018MitumoriRepository extends BaseRepository
{
    private const D = 'Yoyaku/No018/';

    /**
     * 見積一覧（現行 ReadShori：f_mitumori_Ichiran_Read ＋ " ORDER BY 見積番号"）
     *
     * @param array{yoybn?: string, mitubn?: string, kokcd?: string, sta?: int, end?: int, ss?: bool, mitu?: bool, memo?: string} $c
     * @return list<array<string, mixed>>
     */
    public function ichiran(array $c): array
    {
        $w = [];
        $p = [];
        if (($c['yoybn'] ?? '') !== '') {
            $w[] = "AND trim(to_char(f_mitumori.ynendo, '00'))||trim(to_char(f_mitumori.yrenbn, '00000')) = :yoybn";
            $p['yoybn'] = $c['yoybn'];
        }
        if (($c['mitubn'] ?? '') !== '') {
            $w[] = 'AND f_mitumori.mituno = CAST(:mitubn AS integer)';
            $p['mitubn'] = $c['mitubn'];
        }
        if (($c['kokcd'] ?? '') !== '') {
            $w[] = 'AND f_mitumori.kokcd = :kokcd';
            $p['kokcd'] = $c['kokcd'];
        }
        if (isset($c['sta'], $c['end'])) {
            $w[] = 'AND f_mitumori.staymd >= :sta AND f_mitumori.staymd <= :end';
            $p['sta'] = $c['sta'];
            $p['end'] = $c['end'];
        }
        $ss = (bool) ($c['ss'] ?? false);
        $mitu = (bool) ($c['mitu'] ?? false);
        if ($ss && $mitu) {
            $w[] = 'AND ( f_mitumori.syurui = 1 OR  f_mitumori.syurui = 2 )';
        } elseif ($ss) {
            $w[] = 'AND f_mitumori.syurui = 2';
        } elseif ($mitu) {
            $w[] = 'AND f_mitumori.syurui = 1';
        }
        if (($c['memo'] ?? '') !== '') {
            // 現行：LIKE '%…%'（入れた % _ は現行と同じく「何でも」の意味になる）
            $w[] = "AND f_mitumori.memo LIKE '%' || :memo || '%'";
            $p['memo'] = $c['memo'];
        }
        $sql = str_replace('/*WHERE*/', implode("\n  ", $w), $this->sql(self::D . 'ichiran_Read'));

        return $this->select($sql . ' ORDER BY 見積番号', $p);
    }

    /**
     * 見積明細（現行 ReadMeisai：f_mitumori_Syosai_Read ＋ " ORDER BY No"）
     *
     * @return list<array<string, mixed>>
     */
    public function meisai(string $yoybn, string $mitubn): array
    {
        $w = [];
        $p = [];
        if ($yoybn !== '') {
            $w[] = "And trim(to_char(f_mitumori.ynendo, '00'))||trim(to_char(f_mitumori.yrenbn, '00000')) = :yoybn";
            $p['yoybn'] = $yoybn;
        }
        if ($mitubn !== '') {
            $w[] = 'AND f_mitumori.mituno = CAST(:mitubn AS integer)';
            $p['mitubn'] = $mitubn;
        }
        $sql = str_replace('/*WHERE*/', implode("\n  ", $w), $this->sql(self::D . 'syosai_Read'));

        return $this->select($sql . ' ORDER BY No', $p);
    }

    /** @return array<string, mixed>|null 予約共通（現行 SetFormValue の「SELECT dankai,jkcflg,… FROM f_yoyakukyotu」） */
    public function kyotu(string $yoybn): ?array
    {
        return $this->selectOne(
            "SELECT dankai,jkcflg,jksflg,ymcflg,ymsflg,kypymd,jigyob,sinseb FROM f_yoyakukyotu WHERE trim(to_char(f_yoyakukyotu.ynendo, '00'))||trim(to_char(f_yoyakukyotu.yrenbn, '00000'))  = :yoybn",
            ['yoybn' => $yoybn]
        );
    }

    /** 予約段階の名前（現行 m_codeDAO.ReadCode("DANKAI", …).nihong。無ければ空） */
    public function dankaiName(string $cd): string
    {
        $r = $this->selectOne("SELECT nihong FROM m_code WHERE cdsyu = 'DANKAI' AND cd = :cd", ['cd' => $cd]);

        return (string) ($r['nihong'] ?? '');
    }

    /** 「ご利用日＊」（現行 chkAST_CheckedChanged：UPDATE f_mitumori Set rewymd, dayvis） */
    public function updateAst(string $mitubn, int $ast, int $ymd): int
    {
        return $this->execute('update', 'UPDATE f_mitumori SET rewymd = :ymd, dayvis = :ast WHERE mituno = CAST(:mitubn AS integer)',
            ['ymd' => $ymd, 'ast' => $ast, 'mitubn' => $mitubn]);
    }

    /** 備考①（現行 f_mitumorisyoDAO.UpdateMitu：f_mitumorisyo_Update.sql） */
    public function updateBiko1(int $mituno, int $recno, int $ymd, string $biko): int
    {
        return $this->execute('update', 'UPDATE f_mitumorisyo SET mituno = :mituno, recno = :recno, rewymd = :ymd, biko = :biko WHERE mituno = :mituno2 AND recno = :recno2',
            ['mituno' => $mituno, 'recno' => $recno, 'ymd' => $ymd, 'biko' => $biko, 'mituno2' => $mituno, 'recno2' => $recno]);
    }

    /** 備考②・メモ（現行 btnBikoTouroku_Click：UPDATE f_mitumori Set biko2, memo, rewymd, dayvis） */
    public function updateBiko2(string $mitubn, string $biko2, string $memo, int $ymd, int $ast): int
    {
        return $this->execute('update', 'UPDATE f_mitumori SET biko2 = :biko2, memo = :memo, rewymd = :ymd, dayvis = :ast WHERE mituno = CAST(:mitubn AS integer)',
            ['biko2' => $biko2, 'memo' => $memo, 'ymd' => $ymd, 'ast' => $ast, 'mitubn' => $mitubn]);
    }

    /**
     * @template T
     * @param callable(): T $fn
     * @return T
     */
    public function tx(callable $fn): mixed
    {
        return $this->transaction('update', $fn);
    }
}

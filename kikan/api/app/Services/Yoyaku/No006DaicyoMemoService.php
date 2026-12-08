<?php

declare(strict_types=1);

namespace App\Services\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Yoyaku\No006_007MemoRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use DateTimeImmutable;

/**
 * No.6 台帳メモ作成の書き込み（現行 FormYoyakuDaicyoMemo の btnUpdate_Click 以下を順に写したもの）
 *
 *   書く行を作る（連続処理・重複を除く）→ 読む → 書く値を作る → 状態（新規・更新・必要なし・削除・書き込み禁止）
 *   → 更新日時をそろえる → 書く（履歴・予約状況のメモ種別）→ 結果のメッセージ
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」
 */
class No006DaicyoMemoService
{
    public const ADDNEW = 1;
    public const UPDATE = 2;
    public const NOUPDATE = 3;
    public const DELETE = 4;
    public const NOWRITE = 9;

    public function __construct(private readonly No006_007MemoRepository $repo, private readonly YoyakuSyosaiKoshinRepository $koshin)
    {
    }

    /**
     * 現行 FuncWriteSHiseHeyaInfoCreate：連続処理の範囲（開始日はその時間帯から、終了日はその時間帯まで。
     * 開始日と終了日が同じ日は「開始日の処理」だけ＝終了の時間帯は見ない。開始が後なら日付だけ入れ替える）
     *
     * @param array{taiymd:int,tkbn:string,sisecd:string,heyacd:string} $info
     * @return list<array{taiymd:int,tkbn:string,sisecd:string,heyacd:string}>
     */
    public static function range(array $info, int $sd, string $cmbsd, int $ed, string $cmbed): array
    {
        if ($sd > $ed) {
            [$sd, $ed] = [$ed, $sd];
        }
        $out = [];
        $add = function (int $d, array $ks) use (&$out, $info) {
            foreach ($ks as $k) {
                $out[] = ['taiymd' => $d, 'tkbn' => $k, 'sisecd' => $info['sisecd'], 'heyacd' => $info['heyacd']];
            }
        };
        $d = DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $sd));
        $e = DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ed));
        while ($d <= $e) {
            $n = (int) $d->format('Ymd');
            if ($n === $sd) {
                $add($n, match ($cmbsd) { 'A' => ['A', 'P', 'N'], 'P' => ['P', 'N'], 'N' => ['N'], default => [] });
            } elseif ($n === $ed) {
                $add($n, match ($cmbed) { 'A' => ['A'], 'P' => ['A', 'P'], 'N' => ['A', 'P', 'N'], default => [] });
            } else {
                $add($n, ['A', 'P', 'N']);
            }
            $d = $d->modify('+1 day');
        }

        return $out;
    }

    /**
     * 書き込み（現行 btnUpdate_Click の FuncMemoUpdateCheck のあと）
     *
     * @param list<array{taiymd:int,tkbn:string,sisecd:string,heyacd:string}> $list 呼ぶ側から渡された施設・部屋
     * @param array{on:bool,ed:int,cmbed:string} $renzoku 連続処理
     * @param array{bulk:bool,updtim:int,updcd:string} $m 一括処理（No.7 で同じ更新日時・更新担当の行を選んで開いたとき）
     * @param array{chkT:bool,st:string,ed:string,A:bool,P:bool,N:bool,sisecd:string,heyacd:string} $cond No.7 の検索条件
     * @param list<array{inp:string,syu:string,tant:string,memo:string}> $slots メモ①〜③（登録者は画面の文字「cd:名前」）
     * @return array{ok:bool,message:string,icon:string,rows:list<array<string,mixed>>}
     */
    public function write(array $list, array $renzoku, array $m, array $cond, array $slots, string $inptimText, string $loginId, DateTimeImmutable $now): array
    {
        // 書く施設・部屋（現行：メモ①②③で 3 回同じものを作って重複を除く＝1 回分と同じ）
        if (count($list) === 1) {
            $work = $renzoku['on'] ? self::range($list[0], $list[0]['taiymd'], $list[0]['tkbn'], $renzoku['ed'], $renzoku['cmbed']) : [$list[0]];
        } else {
            $work = $list;
        }
        $data = [];
        $seen = [];
        foreach ($work as $b) {
            $k = $b['taiymd'] . "\t" . $b['tkbn'] . "\t" . $b['sisecd'] . "\t" . $b['heyacd'];
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $data[] = ['base' => $b, 'rd' => null, 'wd' => [], 'st' => 0, 'ok' => false];
        }

        // メモデータの読み込み
        foreach ($data as &$f) {
            $f['rd'] = $this->repo->read($f['base']['taiymd'], $f['base']['tkbn'], $f['base']['sisecd'], $f['base']['heyacd']);
        }
        unset($f);

        // 書き込みデータの作成（FuncWriteDataCreate）
        $updtim = (int) $now->format('YmdHis');
        $wd = ['updtim' => $updtim, 'updcd' => $loginId];
        foreach ([1, 2, 3] as $i) {
            $s = $slots[$i - 1];
            $inp = explode(':', $s['inp'])[0];
            $wd["inpcd$i"] = $inp === '' ? $loginId : $inp;
            $wd["memosyu$i"] = $s['syu'];
            $wd["tantcd$i"] = $s['tant'];
            $wd["memo$i"] = $s['memo'];
            if (trim($s['memo']) === '') {
                $wd["inpcd$i"] = '';
                $wd["memosyu$i"] = '';
                $wd["tantcd$i"] = '';
            }
        }
        $inptim = self::dbl($inptimText);
        foreach ($data as &$f) {
            $w = $wd + $f['base'];
            if ($f['rd'] !== null) {
                $w['inptim'] = (int) $f['rd']['inptim'];
                $w['inpcd'] = (string) $f['rd']['inpcd'];
                $w['cmflg'] = (int) $f['rd']['cmflg'];
            } else {
                $w['inptim'] = $inptim;
                $w['inpcd'] = $wd['updcd'];
                $w['cmflg'] = 0;
            }
            $f['wd'] = $w;
        }
        unset($f);

        // 書き込みステータスの作成（FuncWriteStatusCreate：先頭の行の更新日時・更新担当と同じ行だけ書ける）
        $s = fn ($v) => $v === null ? '' : (string) $v;
        $baseRd = $data[0]['rd'] ?? null;
        foreach ($data as &$f) {
            $rd = $f['rd'];
            $w = $f['wd'];
            if ($rd !== null) {
                if ((int) ($baseRd['updtim'] ?? 0) === (int) $rd['updtim'] && $s($baseRd['updcd'] ?? null) === $s($rd['updcd'])) {
                    $same = true;
                    foreach ([1, 2, 3] as $i) {
                        if ($s($rd["memosyu$i"]) !== $w["memosyu$i"] || $s($rd["tantcd$i"]) !== $w["tantcd$i"] || $s($rd["memo$i"]) !== $w["memo$i"]) {
                            $same = false;
                        }
                    }
                    if ($same) {
                        $f['st'] = self::NOUPDATE;
                    } else {
                        $del = true;
                        foreach ([1, 2, 3] as $i) {
                            if (! ($w["memosyu$i"] === '' && $w["tantcd$i"] === '' && trim($w["memo$i"]) === '')) {
                                $del = false;
                            }
                        }
                        $f['st'] = $del ? self::DELETE : self::UPDATE;
                    }
                } else {
                    $f['st'] = self::NOWRITE;
                }
            } else {
                $any = false;
                foreach ([1, 2, 3] as $i) {
                    if ($w["memosyu$i"] !== '' && $w["tantcd$i"] !== '') {
                        $any = true;
                    }
                }
                $f['st'] = $any ? self::ADDNEW : self::NOUPDATE;
            }
        }
        unset($f);

        // 書き込みデータに更新日時を設定（FuncWriteDataLastUpdateSet：更新必要なしでも更新日時が違えば更新にする）
        $max = -1;
        foreach ($data as $f) {
            if (($f['st'] === self::ADDNEW || $f['st'] === self::UPDATE) && $max < $f['wd']['updtim']) {
                $max = $f['wd']['updtim'];
            }
        }
        if ($max > 0) {
            foreach ($data as &$f) {
                if ($f['st'] === self::ADDNEW || $f['st'] === self::UPDATE) {
                    $f['wd']['updtim'] = $max;
                } elseif ($f['st'] === self::NOUPDATE && (int) ($f['rd']['updtim'] ?? 0) !== $max) {
                    $f['wd']['updtim'] = $max;
                    $f['st'] = self::UPDATE;
                }
            }
            unset($f);
        }

        // メモデータの書き込み（FuncMemoWrite）
        $chg = (int) $now->format('YmdHis');
        $today = (int) $now->format('Ymd');
        $result = false;
        foreach ($data as &$f) {
            switch ($f['st']) {
                case self::ADDNEW:
                    $f['ok'] = $this->one(function () use ($f, $today) {
                        $this->repo->insert($f['wd']);
                        $this->jyokyoMemo($f['wd'], $today);
                    });
                    $result = $result || $f['ok'];
                    break;
                case self::UPDATE:
                case self::DELETE:
                    if ($m['bulk']) {
                        // 一括：同じ更新日時・更新担当の行（No.7 の条件・連続の範囲）をまとめて直す。
                        // 2 件目以降はもう直してあって対象が無いので、成功のまま（現行 20231121 の直し）
                        $f['ok'] = true;
                        foreach ($this->repo->bulk($m['updtim'], $m['updcd'], $this->bulkWhere($cond, $renzoku, $list[0])) as $row) {
                            $key = ['taiymd' => (int) $row['taiymd'], 'tkbn' => (string) $row['tkbn'], 'sisecd' => (string) $row['sisecd'], 'heyacd' => (string) $row['heyacd']];
                            // 履歴は代表の行（読んだ行）の中身に、その行のキーを付けて書く（現行どおり）
                            $rireki = $key + (array) $f['rd'];
                            $ok = $this->one(function () use ($f, $key, $rireki, $chg, $today) {
                                $this->repo->rirekiInsert(self::rireki($rireki, $chg));
                                if ($f['st'] === self::UPDATE) {
                                    $memo = $key + $f['wd'];
                                    $this->repo->update($memo);
                                    $this->jyokyoMemo($memo, $today);
                                } else {
                                    $this->repo->delete($key['taiymd'], $key['tkbn'], $key['sisecd'], $key['heyacd']);
                                    $this->jyokyoMemo(['memosyu1' => '0', 'memosyu2' => '0', 'memosyu3' => '0'] + $key + $f['wd'], $today);
                                }
                            });
                            if (! $ok) {
                                $f['ok'] = false;
                                break;
                            }
                            $result = true;
                        }
                    } else {
                        $f['ok'] = $this->one(function () use ($f, $chg, $today) {
                            $this->repo->rirekiInsert(self::rireki((array) $f['rd'], $chg));
                            $w = $f['wd'];
                            if ($f['st'] === self::UPDATE) {
                                $this->repo->update($w);
                                $this->jyokyoMemo($w, $today);
                            } else {
                                $this->repo->delete($w['taiymd'], $w['tkbn'], $w['sisecd'], $w['heyacd']);
                                $this->jyokyoMemo(['memosyu1' => '0', 'memosyu2' => '0', 'memosyu3' => '0'] + $w, $today);
                            }
                        });
                        $result = $result || $f['ok'];
                    }
                    break;
                case self::NOUPDATE:
                    $f['ok'] = true;
                    break;
                default:
                    $f['ok'] = false;
            }
        }
        unset($f);

        // 書き込み結果の表示（FuncWriteResultDisp）
        $success = 0;
        $err = '';
        $n = count($data);
        foreach ($data as $i => $f) {
            if ($f['ok']) {
                if (in_array($f['st'], [self::ADDNEW, self::UPDATE, self::DELETE], true)) {
                    $success++;
                }
            } else {
                $h = $this->repo->header($f['wd']['sisecd'], $f['wd']['heyacd']);
                $b = $f['base'];
                $v = sprintf('%04d/%02d/%02d', intdiv($b['taiymd'], 10000), intdiv($b['taiymd'], 100) % 100, $b['taiymd'] % 100) . '    '
                    . $b['tkbn'] . '    ' . $h['sisenm'] . '    ' . $h['heyanm'];
                if ($i < $n - 1) {
                    $v .= "\r";
                }
                $err .= $v;
            }
        }
        if ($success > 0) {
            [$msg, $icon] = trim($err) === '' ? ['メモを正常に書き込みました。', 'info']
                : ["メモを一部正常に書き込みました。\r\r" . $err . "\r\rが書き込めませんでした。", 'warning'];
        } else {
            [$msg, $icon] = trim($err) === '' ? ['メモの更新を行う必要がありませんでした。', 'info']
                : ["メモが正常に書き込めませんでした。\r\r" . $err . "\r\rが書き込めませんでした。", 'error'];
        }

        // 現行：FuncMemoWrite は例外が無ければ True（書けなかった行があっても）。最新更新日時・最新更新者はこのとき変わる
        return ['ok' => true, 'result' => $result, 'message' => str_replace("\r", "\n", $msg), 'icon' => $icon,
            'rows' => array_map(fn ($f) => ['base' => $f['base'], 'status' => $f['st'], 'ok' => $f['ok']], $data)];
    }

    /** 1 件分を書く（失敗したら false：現行は書けなかった行として結果に出す） */
    private function one(callable $fn): bool
    {
        try {
            $this->repo->tx($fn);

            return true;
        } catch (DbException) {
            return false;
        }
    }

    /**
     * 予約状況のメモ種別（FuncYoyakuJyokyoMemoUpdate：無ければ空の予約状況を作ってから。メモ①〜③の種別を数字で入れる）
     *
     * @param array<string, mixed> $memo
     */
    private function jyokyoMemo(array $memo, int $today): void
    {
        $j = $this->koshin->jyokyoWithInsert((int) $memo['taiymd'], (string) $memo['sisecd'], (string) $memo['heyacd'], $today);
        foreach ([1, 2, 3] as $i) {
            $j["memo{$i}kbn"] = (int) self::val((string) ($memo["memosyu$i"] ?? ''));
        }
        $j['rewymd'] = $today;
        $this->koshin->jyokyoUpdate($j);
    }

    /**
     * 一括で直す行の条件（現行 FuncMemoWrite の WK_JYOKEN。値はバインド）
     *
     * @return list<array{0: string, 1: array<string, mixed>}>
     */
    private function bulkWhere(array $c, array $renzoku, array $info): array
    {
        $w = [];
        if (! (! $c['chkT'] && ! $c['A'] && ! $c['P'] && ! $c['N'] && $c['sisecd'] === '' && $c['heyacd'] === '')) {
            if ($c['chkT']) {
                $w[] = ['taiymd >= :b_st AND taiymd <= :b_ed', ['b_st' => (int) $c['st'], 'b_ed' => (int) $c['ed']]];
            }
            $ks = array_values(array_filter(['A', 'P', 'N'], fn ($k) => $c[$k]));
            if ($ks !== []) {
                $w[] = ['(' . implode(' OR ', array_map(fn ($k) => "tkbn = '$k'", $ks)) . ')', []];
            }
            if ($c['sisecd'] !== '') {
                $w[] = ['sisecd = :b_sisecd', ['b_sisecd' => $c['sisecd']]];
            }
            if ($c['heyacd'] !== '') {
                $w[] = ['heyacd = :b_heyacd', ['b_heyacd' => $c['heyacd']]];
            }
        }
        // 連続処理（現行：開始日の時間帯は見ない。終了日は終了の時間帯まで）
        if ($renzoku['on']) {
            $ks = match ($renzoku['cmbed']) { 'A' => ['A'], 'P' => ['A', 'P'], 'N' => ['A', 'P', 'N'], default => null };
            if ($ks !== null) {
                $w[] = ['((taiymd >= :r_sd AND taiymd < :r_ed) OR (taiymd = :r_ed2 AND (' . implode(' OR ', array_map(fn ($k) => "tkbn = '$k'", $ks)) . ')))',
                    ['r_sd' => $info['taiymd'], 'r_ed' => $renzoku['ed'], 'r_ed2' => $renzoku['ed']]];
            }
        }

        return $w;
    }

    /**
     * 履歴の 1 行（FuncMemoRirekiDataSet）
     *
     * @param array<string, mixed> $src
     * @return array<string, mixed>
     */
    private static function rireki(array $src, int $chg): array
    {
        $o = ['chgymdhms' => $chg];
        foreach (['taiymd', 'tkbn', 'sisecd', 'heyacd', 'inptim', 'inpcd', 'updtim', 'updcd', 'inpcd1', 'memosyu1', 'tantcd1', 'memo1',
            'inpcd2', 'memosyu2', 'tantcd2', 'memo2', 'inpcd3', 'memosyu3', 'tantcd3', 'memo3', 'cmflg'] as $k) {
            $o[$k] = $src[$k] ?? null;
        }
        foreach (['inpcd1', 'memosyu1', 'tantcd1', 'memo1', 'inpcd2', 'memosyu2', 'tantcd2', 'memo2', 'inpcd3', 'memosyu3', 'tantcd3', 'memo3', 'inpcd', 'updcd'] as $k) {
            $o[$k] = $o[$k] === null ? '' : (string) $o[$k];
        }

        return $o;
    }

    /** 現行 FuncStrDateToDbl（「yyyy/MM/dd HH:mm:ss」→ yyyyMMddHHmmss） */
    public static function dbl(string $v): int
    {
        $d = DateTimeImmutable::createFromFormat('!Y/m/d H:i:s', $v);

        return $d === false ? 0 : (int) $d->format('YmdHis');
    }

    /** VB の Val（先頭の数字だけ） */
    private static function val(string $v): float
    {
        return preg_match('/^\s*[+-]?\d+(\.\d+)?/', $v, $mm) === 1 ? (float) $mm[0] : 0.0;
    }
}

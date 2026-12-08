<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No008;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Yoyaku\No008ShisetuTourokuRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Ryokin\HanteiService;
use App\Services\Common\Ryokin\RyokinService;
use App\Services\Common\Ryokin\SiyouryoCalc;
use App\Services\Common\Ryokin\VbMath;
use App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService;

/**
 * No.8 施設予約の「採番」と「新規作成」（現行 FormShisetuYoyaku の btnSaiban_Click → YoyakuSaiban、btnNew_Click）
 *
 * 採番（YoyakuSaiban）：m_saibankanri の YOYANO を1つ進め、予約番号＝使用年の下2けた＋5けたの連番。番号はその場で確定する（使わなくても戻らない＝現行どおり）。
 *   現行は読んだあと別のトランザクションで「読んだ値＋1」を書いていた。Web版は FOR UPDATE で読んで同じトランザクションで書く（同時に押しても同じ番号にならない）。
 * 新規作成（btnNew_Click）：画面の施設・部屋・使用日・時間帯（午前・午後・夜間）の詳細を、作業用テーブル w_yoyakusyosai に足す。
 *   チェックの順・メッセージは現行のまま（予約番号 → 施設と部屋 → 時間帯 → 午前と夜間だけは不可 → 部屋 → 休日区分 → 画面の一覧に同じ時間帯 →
 *   この画面で足した詳細に同じ時間帯 → 予約状況に予約あり）。分割部屋は分割した部屋ごとに見る。
 *   使用料は現行と同じ組み立て（MAIN_SEC：段階 1、開始・終了は時間帯の時刻、ほかは 0）で計算して作業用テーブルに入れる。
 * 「画面の一覧」（現行 mdtSyosai）は、予約詳細（f_yoyakusyosai）とこの画面の作業用の詳細を合わせたもの。
 * 「この画面で足した詳細」（現行 mdtJyokyo）は、作業用の詳細の部屋（分割部屋は分割した部屋）。
 * 2026-12-03 古屋さん依頼「No.8 施設予約 区切り4（登録・新規作成）」
 *
 * No.16 見積のみ登録（現行 FormMitumoriSakusei の btnNew_Click）は $mitu = true。No.8 との違い（現行の写しのまま）：
 *   ・メッセージの見出しは「見積作成」（延長料の計算の失敗は「見積詳細」）
 *   ・予約状況（ほかの予約）とは比べない（見積なので予約状況を見ない・作らない）
 *   ・複合利用は、足す詳細が展示イベントホールでなくても、同じ日に大ホール・中ホール・コンベンションの全体の詳細があれば 1
 *   ・分割部屋は、時刻の時間区分を使用日で切り替えず部屋の時間区分（timkbn）のまま、休日区分の 2029/10/01 の切り替えも見ない
 *   ・作業用テーブルに休日区分を書かない（0。予約詳細に書くときに出し直す）
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class ShisetuShinkiService
{
    public const TITLE = '施設予約';

    /** 複合利用になる部屋（現行 VA_DAIH・VA_DAIH_MAIN／SUB、VA_CHUH・VA_CHUH_MAIN、VA_KONG・VA_KONG_ALL） */
    private const HUKUGO_HEYA = [['02', '0002'], ['02', '0004'], ['01', '0001'], ['03', '0003']];

    public function __construct(
        private readonly No008ShisetuTourokuRepository $repo,
        private readonly YoyakuSyosaiKoshinRepository $koshinRepo,
        private readonly RyokinMasterRepository $master,
    ) {
    }

    /** 予約番号の採番（現行 YoyakuSaiban） */
    public function saiban(int $today): string
    {
        return $this->repo->tx(function () use ($today) {
            $s = $this->repo->saibanLock();
            if ($s === null) {
                throw new KikanMessageException('採番エラー', '採番情報が見つかりません。', 422);
            }
            $new = $s['newno'] + 1;
            if ($s['maxno'] < $new) {
                throw new KikanMessageException('採番エラー', "採番が最大値を超えました。\n管理者へ連絡してください。", 422);
            }
            $this->repo->saibanUpdate($new, $today);

            return substr(sprintf('%04d', $s['siyouy']), 2, 2) . sprintf('%05d', $new);
        });
    }

    /**
     * 新規作成（現行 btnNew_Click）
     *
     * @param array{sisecd:string,heyacd:string,siyoub:int,am:bool,pm:bool,nt:bool,genmcd:string,genmri:int} $in
     * @return list<array{title:string,message:string}> 出して先へ進んだメッセージ
     */
    public function shinki(int $opecd, string $sdhms, string $yoyano, array $in, int $today, bool $mitu = false): array
    {
        $title = $mitu ? '見積作成' : self::TITLE;
        $stop = static fn (string $m) => throw new KikanMessageException($title, $m, 422);
        if (strlen($yoyano) <= 6) {
            $stop('予約番号の採番または予約の読み込みを行ってください。');
        }
        $sise = $in['sisecd'];
        $hey = $in['heyacd'];
        if ($sise === '' || $hey === '') {
            $stop('施設と部屋を指定してください。');
        }
        [$am, $pm, $nt] = [$in['am'], $in['pm'], $in['nt']];
        if (! $am && ! $pm && ! $nt) {
            $stop('時間帯を指定してください。');
        }
        if ($am && ! $pm && $nt) {
            $stop('不正な時間帯指定です。');
        }
        $yn = (int) substr($yoyano, 0, 2);
        $yr = (int) substr($yoyano, 2, 5);
        $ymd = $in['siyoub'];

        return $this->repo->tx(function () use ($opecd, $sdhms, $yn, $yr, $in, $today, $stop, $sise, $hey, $am, $pm, $nt, $ymd, $mitu, $title) {
            $heya = $this->koshinRepo->heya($sise, $hey);
            if ($heya === null) {
                $stop('部屋データの読み込みに失敗しました。');
            }
            $ixa = RyokinService::jikanKubun($heya, $ymd);
            // No.16：分割部屋は部屋の時間区分のまま（現行 datOldHeya.timkbn）
            if ($mitu && (int) ($heya['bunkbn'] ?? 0) !== 0) {
                $ixa = (int) ($heya['timkbn'] ?? 0);
            }
            $syu = HanteiService::syukubi($this->master->calendar($sise, intdiv($ymd, 100)), $sise, $ymd);
            if ($syu['RET'] === 9) {
                $stop('カレンダーマスタに登録されていない日付が指定されたため、休日区分の判定ができません。');
            } elseif ($syu['RET'] !== 0) {
                $stop('休日区分の判定に失敗しました。');
            }
            $kyukbn = (int) $syu['TEKIKBN'];
            $genmcd = $in['genmcd'] === '' ? 0 : (int) $in['genmcd'];
            $grid = $this->grid($yn, $yr, $sdhms, $opecd);
            $jyokyo = $this->workRooms($sdhms, $opecd);
            $bunkatu = (int) ($heya['bunkbn'] ?? 0) !== 0;
            $bun = null;

            // 画面の一覧に同じ施設・部屋・日の、同じ時間帯（終日を含む）があれば止める
            $hit = static function (array $r) use ($am, $pm, $nt): bool {
                $h = [trim((string) $r['siyouh1']), trim((string) $r['siyouh2'])];
                $z = in_array('Z', $h, true);

                return ($am && ($z || in_array('A', $h, true))) || ($pm && ($z || in_array('P', $h, true))) || ($nt && ($z || in_array('N', $h, true)));
            };
            foreach ($grid as $g) {
                if (trim((string) $g['sisecd']) === $sise && trim((string) $g['heyacd']) === $hey && (int) $g['siyoub'] === $ymd
                    && (int) $g['torflg'] !== 2 && $hit($g)) {
                    $stop('選択済みの施設・時間帯です。');
                }
            }
            if (! $bunkatu) {
                foreach ($jyokyo as $j) {
                    if ($j['sisecd'] === $sise && $j['heyacd'] === $hey && $j['siyoub'] === $ymd && $hit($j)) {
                        $stop('選択済みの施設・時間帯です。');
                    }
                }
                if (! $mitu && $this->repo->jyokyoYoyaku($ymd, $sise, $hey, $am, $pm, $nt) !== null) {
                    $stop('既に予約がされている時間帯です。');
                }
            } else {
                $bun = $this->koshinRepo->bunkatuheya($sise, $hey);
                if ($bun === null) {
                    $stop('部屋分割データの読み込みに失敗しました。');
                }
                for ($n = 1; $n <= 30; $n++) {
                    $b = YoyakuJyokyoSyosaiService::buncd($bun, $n);
                    if ($b === '') {
                        break;
                    }
                    foreach ($jyokyo as $j) {
                        if ($j['sisecd'] === $sise && $j['heyacd'] === $b && $j['siyoub'] === $ymd && $hit($j)) {
                            $stop('選択済みの施設・時間帯です。');
                        }
                    }
                }
                for ($n = 1; $n <= 30; $n++) {
                    $b = YoyakuJyokyoSyosaiService::buncd($bun, $n);
                    if ($b === '') {
                        break;
                    }
                    if ($this->koshinRepo->heya($sise, $b) === null) {
                        $stop('部屋データの読み込みに失敗しました。');
                    }
                    if (! $mitu && $this->repo->jyokyoYoyaku($ymd, $sise, $b, $am, $pm, $nt) !== null) {
                        $stop('既に予約がされている施設・時間帯があります。');
                    }
                }
            }

            // 時間帯と時刻（現行 GetTimeZone。部屋の時間区分は使用日で切り替える＝現行 20260128）
            [$h1, $h2, $r1, $r2] = match (true) {
                $am && $pm && $nt => ['Z', '', 'Z', ''],
                $am && $pm => ['A', 'P', 'A', 'P'],
                $pm && $nt => ['P', 'N', 'P', 'N'],
                $am => ['A', '', 'A', ''],
                $pm => ['P', '', 'P', ''],
                default => ['N', '', 'N', ''],
            };
            $unyo = $this->master->unyojyoken();
            if ($unyo === null) {
                $stop('時間帯区分の判定に失敗しました。');
            }
            [$sta, $end] = self::timeZone($unyo, $r1, $r2, $ixa);

            // 新しい枝番は一覧の件数＋1（現行 mdtSyosai.Rows.Count）
            $eda = count($grid) + 1;
            // 現行は大ホール・小ホールのリハ室のとき単独区分（CheckTandok）を読むが、計算には 0 を渡していて使っていない（読むのは省く）

            // 複合利用：展示イベントホールで、同じ日に（自分以外の・取消でない）大ホール・中ホール・コンベンションの全体の詳細があれば 1
            $hukkbn = 0;
            if ($sise === HanteiService::TENJ || $mitu) {
                foreach ($grid as $g) {
                    if ((int) $g['siyoub'] !== $ymd || (int) $g['torflg'] === 2) {
                        continue;
                    }
                    if (in_array([trim((string) $g['sisecd']), trim((string) $g['heyacd'])], self::HUKUGO_HEYA, true)) {
                        $hukkbn = 1;
                        break;
                    }
                }
            }
            // 休日区分（2029/10/01 より前は、一覧の展示イベントホールの詳細（取消でない）が別の日にあれば 0）
            if (($ymd < HanteiService::FUKUSUBI_KIRIKAE || ($mitu && $bunkatu)) && $kyukbn === 1) {
                $kyu = 0;
                foreach ($grid as $g) {
                    if (trim((string) $g['sisecd']) !== HanteiService::TENJ || (int) $g['torflg'] === 2 || (int) $g['yoyeda'] === $eda) {
                        continue;
                    }
                    if ($kyu === 0) {
                        $kyu = (int) $g['siyoub'];
                    }
                    if ((int) $g['siyoub'] !== $kyu) {
                        $kyukbn = 0;
                        break;
                    }
                }
                if ($kyu !== 0 && $ymd !== $kyu) {
                    $kyukbn = 0;
                }
            }

            // 使用料（現行 MAIN_SEC を 減免なし → 減免あり の順。延長があれば延長料だけ同じ順でもう一度）
            $hs = $this->master->heyashiyoryo($sise, $hey);
            $ast = str_starts_with((string) ($heya['heyanm'] ?? ''), '＊');
            $calc = new SiyouryoCalc();
            $inp = static fn (int $genmri): array => [
                'indankai' => '1', 'insisecd' => $sise, 'inheyacd' => $hey, 'insiyoymd' => $ymd, 'insyukbn' => 0,
                'injtai1' => $h1, 'injtai2' => $h2, 'instat' => $sta, 'inendt' => $end,
                'injstat' => 0, 'injendt' => 0, 'inrstat1' => 0, 'inrendt1' => 0, 'inrstat2' => 0, 'inrendt2' => 0,
                'inhstat1' => 0, 'inhendt1' => 0, 'inhstat2' => 0, 'inhendt2' => 0, 'intstat' => 0, 'intendt' => 0,
                'insstat' => 0, 'insendt' => 0, 'innyujou' => 0, 'ingenmri' => $genmri, 'ineiri' => 0,
                'inhukugo' => $hukkbn, 'insyukud' => $kyukbn, 'inkeitai' => $ixa, 'intandok' => 0,
            ];
            $d = array_fill_keys(['skijyr', 'schokr', 'kihonr', 'akihon', 'pkihon', 'nkihon', 'akijun', 'pkijun', 'nkijun', 'atanka', 'ptanka', 'ntanka',
                'enchoa', 'enchob', 'kyurit', 'gokeir'], 0) + array_fill_keys(['ryoh1', 'ryoh2', 'ryoh3', 'junbih', 'rihah1', 'rihah2', 'honh1', 'honh2', 'tekyoh', 'sueokih'], '');
            $warnings = [];
            $o = $calc->main($inp(0), $hs, $unyo, $ast);
            if ((int) $o['RET'] === 0) {
                $d['skijyr'] = VbMath::cint($o['OUTSKJRYO']);
                $d['schokr'] = VbMath::cint($o['OUTSCHORYO']);
            }
            $o = $calc->main($inp($in['genmri']), $hs, $unyo, $ast);
            $ret = (int) $o['RET'];
            if ($ret === 0) {
                foreach (['ryoh1' => 'OUTKJTAI1', 'ryoh2' => 'OUTKJTAI2', 'ryoh3' => 'OUTKJTAI3', 'enchob' => 'OUTENCHOB', 'enchoa' => 'OUTENCHOA',
                    'junbih' => 'OUTJJTAI', 'rihah1' => 'OUTRJTAI1', 'rihah2' => 'OUTRJTAI2', 'honh1' => 'OUTHJTAI1', 'honh2' => 'OUTHJTAI2',
                    'tekyoh' => 'OUTTJTAI', 'sueokih' => 'OUTSJTAI', 'kyurit' => 'OUTKRITU'] as $c => $k) {
                    $d[$c] = $o[$k];
                }
                foreach (['kihonr' => 'OUTSKHRYO', 'akihon' => 'OUTAKHRYO', 'pkihon' => 'OUTPKHRYO', 'nkihon' => 'OUTNKHRYO', 'skijyr' => 'OUTSKJRYO',
                    'akijun' => 'OUTAKJRYO', 'pkijun' => 'OUTPKJRYO', 'nkijun' => 'OUTNKJRYO', 'schokr' => 'OUTSCHORYO'] as $c => $k) {
                    $d[$c] = VbMath::cint($o[$k]);
                }
                if ($o['OUTKJTAI1'] === 'Z') {
                    $d['atanka'] = VbMath::cint($o['OUTZTANKA']);
                } else {
                    $d['atanka'] = VbMath::cint($o['OUTATANKA']);
                    $d['ptanka'] = VbMath::cint($o['OUTPTANKA']);
                    $d['ntanka'] = VbMath::cint($o['OUTNTANKA']);
                }
                // 合計（新しい詳細なので施設使用料＋延長料。ほかの料金は 0）
                $d['gokeir'] = (int) $d['skijyr'] + (int) $d['schokr'];
                if ((int) $d['enchob'] !== 0 || (int) $d['enchoa'] !== 0) {
                    $calc->main($inp(0), $hs, $unyo, $ast);
                    $o2 = $calc->main($inp($in['genmri']), $hs, $unyo, $ast);
                    if ((int) $o2['RET'] === 0) {
                        $d['schokr'] = VbMath::cint($o2['OUTSCHORYO']);
                        $d['gokeir'] = (int) $d['skijyr'] + (int) $d['schokr'];
                    } else {
                        $warnings[] = ['title' => $mitu ? '見積詳細' : '予約詳細', 'message' => (int) $o2['RET'] === 2 ? '使用時間が正しくありません。' : '使用料計算が失敗しました。'];
                    }
                }
            } else {
                $m = $ret === 2 ? '使用時間が正しくありません。' : '使用料計算が失敗しました。';
                if (! $bunkatu) {
                    // 現行：分割でない部屋は、ここで止めて作業用テーブルに書かない
                    $stop($m);
                }
                // 現行：分割部屋は、メッセージを出したあと（料金を入れないまま）作業用テーブルに書く
                $warnings[] = ['title' => $title, 'message' => $m];
            }

            $dt = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ymd));
            if ($dt === false) {
                $stop('使用日を正しく入力してください。');
            }
            $zei = $bunkatu ? 0 : self::zeiritu($unyo, $today);
            $this->repo->workInsert([
                'sdhms' => $sdhms, 'opeid' => $opecd, 'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => $eda, 'siyoub' => $ymd,
                'youbcd' => (int) $dt->format('w') + 1, 'siyouh1' => $h1, 'siyouh2' => $h2, 'statim' => $sta, 'endtim' => $end,
                'sisecd' => $sise, 'heyacd' => $hey, 'entymd' => $today, 'ryoh1' => $d['ryoh1'], 'ryoh2' => $d['ryoh2'], 'ryoh3' => $d['ryoh3'],
                'enchoa' => $d['enchoa'], 'enchob' => $d['enchob'], 'kihonr' => $d['kihonr'], 'akihon' => $d['akihon'], 'pkihon' => $d['pkihon'],
                'nkihon' => $d['nkihon'], 'skijyr' => $d['skijyr'], 'akijun' => $d['akijun'], 'pkijun' => $d['pkijun'], 'nkijun' => $d['nkijun'],
                'schokr' => $d['schokr'], 'atanka' => $d['atanka'], 'ptanka' => $d['ptanka'], 'ntanka' => $d['ntanka'], 'junbih' => $d['junbih'],
                'rihah1' => $d['rihah1'], 'rihah2' => $d['rihah2'], 'honh1' => $d['honh1'], 'honh2' => $d['honh2'], 'tekyoh' => $d['tekyoh'],
                'sueokih' => $d['sueokih'], 'kyukbn' => $mitu ? 0 : $kyukbn, 'kyurit' => $d['kyurit'], 'gokeir' => $d['gokeir'], 'genmcd' => $genmcd,
                'genmri' => $in['genmri'], 'zei1' => $zei, 'zei2' => $zei,
            ]);

            return $warnings;
        });
    }

    /**
     * 画面の一覧（現行 mdtSyosai）：予約詳細と作業用の詳細を合わせて枝番の順
     *
     * @return list<array<string, mixed>>
     */
    public function grid(int $yn, int $yr, string $sdhms, int $opecd): array
    {
        $rows = $this->koshinRepo->syosaiList($yn, $yr);
        $have = array_map(static fn ($r) => (int) $r['yoyeda'], $rows);
        foreach ($sdhms === '' ? [] : $this->repo->workList($sdhms, $opecd) as $w) {
            if ((int) $w['ynendo'] !== $yn || (int) $w['yrenbn'] !== $yr || in_array((int) $w['yoyeda'], $have, true)) {
                continue;
            }
            $w['work'] = true;
            $rows[] = $w;
        }
        usort($rows, static fn ($a, $b) => (int) $a['yoyeda'] <=> (int) $b['yoyeda']);

        return $rows;
    }

    /**
     * この画面で足した詳細の部屋（現行 mdtJyokyo：分割でない部屋はその部屋、分割部屋は分割した部屋ごと）
     *
     * @return list<array{sisecd:string,heyacd:string,siyoub:int,siyouh1:string,siyouh2:string}>
     */
    private function workRooms(string $sdhms, int $opecd): array
    {
        $r = [];
        foreach ($this->repo->workList($sdhms, $opecd) as $w) {
            $sise = trim((string) $w['sisecd']);
            $hey = trim((string) $w['heyacd']);
            $base = ['sisecd' => $sise, 'siyoub' => (int) $w['siyoub'], 'siyouh1' => trim((string) $w['siyouh1']), 'siyouh2' => trim((string) $w['siyouh2'])];
            $heya = $this->koshinRepo->heya($sise, $hey);
            if ($heya !== null && (int) ($heya['bunkbn'] ?? 0) !== 0) {
                $bun = $this->koshinRepo->bunkatuheya($sise, $hey);
                for ($n = 1; $n <= 30; $n++) {
                    $b = YoyakuJyokyoSyosaiService::buncd($bun, $n);
                    if ($b === '') {
                        break;
                    }
                    $r[] = $base + ['heyacd' => $b];
                }
            } else {
                $r[] = $base + ['heyacd' => $hey];
            }
        }

        return $r;
    }

    /**
     * 時間帯の開始・終了の時刻（現行 GetTimeZone：運用条件の時間区分 1～3 の時刻。2つ目の時間帯があれば終了はその時間帯の終了）
     *
     * @param array<string, mixed> $unyo
     * @return array{0:int,1:int}
     */
    public static function timeZone(array $unyo, string $r1, string $r2, int $kbn): array
    {
        $sta = 0;
        $end = 0;
        if ($kbn < 1 || $kbn > 3) {
            return [0, 0];
        }
        $u = static fn (string $c): int => (int) ($unyo[$c . $kbn] ?? 0);
        switch ($r1) {
            case 'A':
                [$sta, $end] = [$u('asta'), $u('aend')];
                break;
            case 'P':
                [$sta, $end] = [$u('psta'), $u('pend')];
                break;
            case 'N':
                [$sta, $end] = [$u('nsta'), $u('nend')];
                break;
            case 'Z':
                [$sta, $end] = [$u('asta'), $u('nend')];
                break;
        }
        $end = match ($r2) {
            'A' => $u('aend'),
            'P' => $u('pend'),
            'N' => $u('nend'),
            default => $end,
        };

        return [$sta, $end];
    }

    /** 税率（現行 GetZeiRitu：今日が適用日 2・3・4 のどこからかで zei1～zei4） @param array<string, mixed> $unyo */
    public static function zeiritu(array $unyo, int $today): int
    {
        $i = static fn (string $c): int => (int) ($unyo[$c] ?? 0);
        if ($i('tekib2') <= $today) {
            if ($i('tekib3') <= $today) {
                return $i('tekib4') <= $today ? $i('zei4') : $i('zei3');
            }

            return $i('zei2');
        }

        return $i('zei1');
    }
}

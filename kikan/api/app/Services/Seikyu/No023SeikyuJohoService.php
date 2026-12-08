<?php

declare(strict_types=1);

namespace App\Services\Seikyu;

use App\Services\Common\Ryokin\HanteiService;
use App\Services\Common\Seikyu\SeikyuSakusei;

/**
 * No.23 請求情報（料金情報）の、画面に出す形を作る処理と登録のチェック
 *
 * 2026-12-08 ソース整理：No023SeikyuJohoController にあったものを、中身はそのままここに移した（コントローラは受けとる値の確認と呼ぶだけにする）。
 * 現行の関数名はそれぞれのコメントのとおり。
 */
final class No023SeikyuJohoService
{
    public const NYUSYU = ['完納', '一部入金', '追加完納', '取消', '還付'];

    /** @var array<string, string>|null 請求種類（コード → 名称）。現行 _seisyuM（m_code SEISYU ＋ K・M・N・E） */
    private ?array $seisyuM = null;

    public function __construct(
        private readonly \App\Repositories\Seikyu\No023SeikyuJohoRepository $repo,
        private readonly \App\Repositories\Common\RyokinMasterRepository $master,
        private readonly \App\Repositories\Common\SeikyuMeisaiSourceRepository $src,
    ) {
    }

    /**
     * 計算に要るものを読んで SeikyuSakusei::calc を呼ぶ
     *
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: list<array<string, mixed>>}|null
     */
    public function calcFor(int $yoyano, string $seisyu, int $seikbn): ?array
    {
        $y = intdiv($yoyano, 100000);
        $r = $yoyano % 100000;
        $k = $this->repo->kyotu($y, $r);
        if ($k === null) {
            return null;
        }
        $syosai = $this->src->syosaiList($y, $r);
        $calc = (new SeikyuSakusei())->calc($seisyu, $seikbn, $k, $syosai, $this->repo->seikyuList($y, $r), $this->repo->sumSftn($y, $r),
            fn (string $sc, string $hc) => $this->master->heyashiyoryo($sc, $hc));

        return [$k, $calc, $syosai];
    }

    /**
     * 現行 TourokuErrorCheck（作成のとき）。文言・順番は現行どおり。止めるときは KikanMessageException
     *
     * @param array<string, mixed> $k
     * @param array<string, int>   $disp 画面の金額（calc の disp）
     */
    public function tourokuErrorCheck(array $k, string $seisyu, int $seikbn, array $disp, int $seikyb, int $nouki): void
    {
        $stop = static function (string $m): never {
            throw new \App\Exceptions\KikanMessageException('請求入力', $m, 422);
        };
        $sta = (int) $k['staymd'];
        if (! checkdate(intdiv($sta, 100) % 100, $sta % 100, intdiv($sta, 10000))) {
            $stop('使用開始日が日付に変換できません');
        }
        $konkas = $disp['konkas'];
        $konkak = $disp['konkak'];
        $azuzan = $disp['azuzan'];
        if ($nouki < $seikyb) {
            $stop('納期が請求日より前になっています');
        }
        foreach ([[$seikyb, '請求日に休館日が指定されています。'], [$nouki, '納期日に休館日が指定されています。']] as [$ymd, $m]) {
            $h = HanteiService::syukubi($this->repo->calendar('97', intdiv($ymd, 100)), '97', $ymd);
            if ($h['DAYKBN'] === 3) {
                $stop($m);
            }
        }
        if ($seikbn < 0) {
            $stop('請求区分が選択されていません');
        }
        if ($seisyu === '') {
            $stop('請求種類が選択されていません');
        }
        $saiji = (int) $k['saiji'];
        $seiinf = trim((string) $k['seiinf']);
        $tekiflg = (int) $k['tekiflg'];
        if ($saiji !== 1 && $saiji !== 2 && $seisyu === '3') {
            $stop('催事規模「1」「2」以外で３割請求が指定されています');
        }
        switch ($seisyu) {
            case '3':
                if ($seiinf !== '' && $seiinf !== '3') {
                    $stop('３割請求できない請求状態です');
                }
                if ($seiinf === '3' && $konkas === 0 && $konkak === 0) {
                    $stop('３割請求書は作成済で今回請求が「0円」です');
                }
                break;
            case '7':
                if ($seiinf !== '3' && $seiinf !== '7') {
                    $stop('７割請求できない請求状態です');
                }
                if ($seiinf === '7' && $konkas === 0 && $konkak === 0) {
                    $stop('７割請求書は作成済で今回請求が「0円」です');
                }
                break;
            case 'Z':
                if ($seiinf !== '' && $seiinf !== 'Z') {
                    $stop('全額請求できない請求状態です');
                }
                if ($seiinf === 'Z' && $konkas === 0 && $konkak === 0) {
                    $stop('全額請求書は作成済で今回請求が「0円」です');
                }
                break;
            case 'C':
                if ($seiinf === 'S') {
                    $stop('市負担請求できない請求状態です');
                }
                if ($tekiflg !== 1) {
                    $stop('市負担請求できない予約です');
                }
                if ($seiinf === 'C' && $konkas === 0 && $konkak === 0) {
                    $stop('市負担請求は作成済で今回請求は「0円」です');
                }
                break;
            case 'S':
                if ($seiinf === 'S') {
                    $dankai = trim((string) $k['dankai']);
                    if ($dankai !== '5' && $dankai !== '7' && (int) $k['gokeir'] === (int) $k['seisum']) {
                        $stop('精算請求できない請求状態です');
                    }
                    if ($konkas === 0 && $konkak === 0) {
                        $stop('精算請求書は作成済で今回請求が「0円」です');
                    }
                } else {
                    if ($tekiflg === 1 && ! ($seiinf === 'C' || $seiinf === 'Z')) {
                        $stop('精算請求できない請求状態です');
                    }
                    // 市負担額がすべて請求済でない（現行：予約使用料の市負担額と請求済市負担額の文字を比べる）
                    if ($tekiflg === 1 && (int) $k['sftng'] !== $disp['sftng']) {
                        $stop('精算請求できない請求状態です');
                    }
                }
                break;
        }
        // 還付額のチェック（現行：還付区分は請求区分と同じ）
        if ($seikbn === 0) {
            // 請求区分が通常なら還付区分は「非」なので、ここで止まることはない（現行どおり）
        } elseif ($konkak >= 0) {
            $stop('今回還付額が正しくありません');
        }
        if (in_array($seisyu, ['3', '7', 'Z'], true) && (int) $k['kounou'] === 1) {
            $stop('後納で市負担または精算請求以外が指定されています');
        }
        if ($tekiflg === 1 && $seiinf !== '' && $seiinf !== 'C' && $seisyu === 'S') {
            $stop('精算請求できない請求状態です');
        }
    }

    /**
     * 現行 FuncSeikyuBunkatuCheck：[分割あり, 削除できる]
     *
     * @param list<array<string, mixed>> $list 予約の請求（枝番の順）
     * @return array{0:bool,1:bool}
     */
    public static function bunkatuCheck(array $list, int $seieda): array
    {
        $pos = -1;
        foreach ($list as $i => $s) {
            if ((int) $s['seieda'] === $seieda) {
                $pos = $i;
                break;
            }
        }
        if ($pos < 0) {
            return [false, false];
        }
        $p = $list[$pos];
        if ((int) $p['bunkbn'] !== 0) {
            return [true, false]; // 分割の子
        }
        $bun = false;
        for ($i = $pos; $i < count($list); $i++) {
            if ((int) $list[$i]['bunkbn'] === 1 && trim((string) $list[$i]['seisyu']) === trim((string) $p['seisyu'])) {
                $bun = true;
            }
        }

        return [$bun, true];
    }

    /**
     * 現行 FuncBeforeSeisyuGet：その請求より前の、分割でない請求の種類（なければ空）
     *
     * @param list<array<string, mixed>> $list
     */
    public static function beforeSeisyu(array $list, int $seieda): string
    {
        if (count($list) <= 1) {
            return '';
        }
        $idx = -1;
        foreach ($list as $i => $s) {
            if ((int) $s['seieda'] === $seieda) {
                $idx = $i;
                break;
            }
        }
        for ($i = $idx - 1; $i >= 0; $i--) {
            if ((int) $list[$i]['bunkbn'] === 0) {
                return trim((string) $list[$i]['seisyu']);
            }
        }

        return '';
    }

    /** 料金情報検索結果の1行（現行 udtRyokinInfoSerchResultFields。入金は withNyukin で足す） */
    public function resultRow(array $s): array
    {
        return [
            'seisyu' => trim((string) $s['seisyu']),
            'seisyunm' => $this->seisyuName((string) $s['seisyu']),
            'seikbn' => (int) $s['seikbn'],
            'bunkbn' => (int) $s['bunkbn'],
            'seino' => self::seinoStr((int) $s['snendo'], (int) $s['srenbn'], (int) $s['seieda']),
            'seikj' => trim((string) $s['seikj']),
            'gokeis' => (int) $s['gokeis'],
            'seikyb' => (int) $s['seikyb'],
            'nouki' => (int) $s['nouki'],
            'gokein' => (int) $s['gokein'],
            'nyuymd' => 0,
            'nyuho' => 0,
            'nyusta' => (int) $s['nyusta'],
            'syorib' => 0,
        ];
    }

    /** 現行 FuncResultListNukinInfoAdd：最後の入金の入金日・方法・処理日 */
    public function withNyukin(array $rows): array
    {
        foreach ($rows as &$r) {
            [$seino, $seieda] = self::splitSeino($r['seino']);
            $list = $this->repo->nyukinList(intdiv($seino, 100000), $seino % 100000, $seieda);
            if ($list !== []) {
                $last = $list[count($list) - 1];
                $r['nyuymd'] = (int) $last['nyuymd'];
                $r['nyuho'] = (int) $last['nyuho'];
                $r['syorib'] = (int) $last['syorib'];
            }
        }

        return $rows;
    }

    /** 予約情報・予約使用料（現行 FuncYoyakuInfoDisp・FuncYoyakuSiyoryoUchiwakeDisp） */
    public function yoyakuInfo(array $k): array
    {
        $ynendo = (int) $k['ynendo'];
        $yrenbn = (int) $k['yrenbn'];
        $genm = $this->codeName2('GENMCD', sprintf('%02d', (int) $k['genmcd']));
        $list = $this->repo->seikyuList($ynendo, $yrenbn);
        $target = null;
        if ($list !== []) {
            // 分割でない最後の請求を次回請求種類に使う（2017.06.29）。1件ならそれ
            $n = 0;
            if (count($list) > 1) {
                for ($i = count($list) - 1; $i >= 0; $i--) {
                    if ((int) $list[$i]['bunkbn'] === 0) {
                        $n = $i;
                        break;
                    }
                }
            } else {
                $n = count($list) - 1;
            }
            $target = $list[$n];
        }
        $jikai = self::jikaiSeikyuSyurui($k, $target);
        $syosai = $this->repo->syosaiExists($ynendo, $yrenbn);

        return [
            'yoyano'   => sprintf('%02d%05d', $ynendo, $yrenbn),
            'kokcd'    => (string) $k['kokcd'],
            'kokkj'    => (string) $k['kokkj'],
            'moyonm'   => (string) $k['moyonm'],
            'kounou'   => (int) $k['kounou'] === 1 ? '後納' : '',
            'genm'     => $genm ?? '',
            'genmri'   => ($genm ?? '') !== '' ? (string) (int) round((float) $k['genmri']) : '',
            'tekiflg'  => (int) $k['tekiflg'],
            'saiji'    => (int) $k['saiji'],
            'dankainm' => $this->codeName2('DANKAI', trim((string) $k['dankai'])) ?? '',
            'staymd'   => $syosai ? (int) $k['staymd'] : 0,
            'endymd'   => $syosai ? (int) $k['endymd'] : 0,
            'jikai'    => $jikai,
            'jikainm'  => $jikai === '' ? 'エラー' : ($this->seisyuName($jikai) ?: ''),
            'seisaku'  => $jikai !== '' && $jikai !== 'M',
            'seikyubiko' => (string) ($k['seikyubiko'] ?? ''),
            'kakflg'   => (int) $k['kakflg'],
            'sftng'    => (int) $k['sftng'],
            // 予約使用料（右の枠）
            'uchi' => [
                'skijyr' => (int) $k['skijyr'],
                'schokr' => (int) $k['schokr'],
                'syosir' => (int) $k['syosir'],
                'syoencho' => (int) $k['syoencho'],
                'reir' => (int) $k['reir'] + (int) $k['reihosei'],
                'bihinr' => (int) $k['denkir'] + (int) $k['suidor'] + (int) $k['bihinr'],
                'cyusyar' => (int) $k['cyusyar'],
                'zatur' => (int) $k['telr'] + (int) $k['zatur'],
                'ssryo' => (int) $k['ssryo'],
                'warikin' => (int) $k['warikin'],
                'mchosgk' => (int) $k['mchosgk'],
                'kchosgk' => (int) $k['kchosgk'],
                'penar' => (int) $k['penar'],
                'gokeir' => (int) $k['gokeir'],
                'kftng' => (int) $k['kftng'] + (int) $k['ssryo'],
                'sftng' => (int) $k['sftng'],
            ],
        ];
    }

    /**
     * 次回請求種類（現行 FuncJikaiSeikyuSyuruiGet2）。決められなければ ''（画面は「エラー」）
     *
     * @param array<string, mixed>|null $s 分割でない最後の請求（なければ null）
     */
    private static function jikaiSeikyuSyurui(array $k, ?array $s): string
    {
        $seisyu = $s === null ? '' : trim((string) $s['seisyu']);
        $kounou = (int) $k['kounou'];
        $tekiflg = (int) $k['tekiflg'];
        // 予約段階は文字で比べる（現行 String の >= "4"）
        if (strcmp(trim((string) $k['dankai']), '4') < 0) {
            return 'M'; // 確認書未発行
        }
        if ($seisyu === 'S') {
            $value = (int) $s['gokeir'] - (int) $k['gokeir']; // 請求の合計使用料 − 予約共通の合計使用料
            return $value < 0 ? 'S' : ($value === 0 ? 'N' : 'K');
        }
        $saiji = (string) (int) $k['saiji'];
        if ($saiji === '1' || $saiji === '2') {
            if ($tekiflg === 0) {
                if ($kounou === 0) {
                    return match ($seisyu) { '3' => '7', '7' => 'S', 'Z' => 'S', default => '3' };
                }

                return 'S';
            }

            return match ($seisyu) { '3', '7' => 'C', 'C' => 'S', default => 'C' };
        }
        if (in_array($saiji, ['3', '4', '5'], true)) {
            if ($tekiflg === 0) {
                if ($kounou === 0) {
                    return $seisyu === 'Z' ? 'S' : 'Z';
                }

                return 'S';
            }
            if ($kounou === 0) {
                return match ($seisyu) { 'Z' => 'C', 'C' => 'S', default => 'C' };
            }

            // 現行は「3割の場合」と書いてあるが、結果はほかと同じ市負担
            return match ($seisyu) { '3' => 'C', 'C' => 'S', default => 'C' };
        }

        return '';
    }

    /** 請求情報・請求金額情報・請求内訳（現行 FuncSeikyuInfoDisp・FuncSeikyuKinInfoDisp・FuncSeikyuUchiwakeDisp） */
    public function seikyuInfo(array $s, ?array $kyotu): array
    {
        $gokeis = (int) $s['gokeis'];
        $gokein = (int) $s['gokein'];
        $seisyu = trim((string) $s['seisyu']);

        return [
            'seisyu' => $seisyu,
            'seisyunm' => $this->seisyuName($seisyu),
            'seikbn' => (int) $s['seikbn'],
            'bunkbn' => (int) $s['bunkbn'],
            'gokeis' => $gokeis,
            'gokein' => $gokein,
            'kanpu' => (int) $s['seikbn'] === 1 ? $gokein : 0,
            'seizan' => $gokeis - $gokein,
            'seikj' => (string) $s['seikj'], 'seikn' => (string) $s['seikn'], 'seitel' => (string) $s['seitel'],
            'seipst' => (string) $s['seipst'],
            'addr1' => (string) $s['addr1'], 'addr2' => (string) $s['addr2'], 'addr3' => (string) $s['addr3'], 'addr4' => (string) $s['addr4'],
            'hakosu' => (int) $s['hakosu'],
            // 請求金額情報
            'seino' => self::seinoStr((int) $s['snendo'], (int) $s['srenbn'], (int) $s['seieda']),
            'seikyb' => (int) $s['seikyb'],
            'nouki' => (int) $s['nouki'],
            'gokeir' => (int) $s['gokeir'],
            'seigaku' => (int) $s['seigaku'],
            'kabusk' => (int) $s['kabusk'],
            'kongos' => (int) $s['kongos'],
            'azuzan' => (int) $s['azuzan'],
            'sftngSei' => $seisyu === 'S' ? (int) ($kyotu['sftng'] ?? 0) : 0,
            'konkas' => $gokeis >= 0 ? $gokeis : 0,
            'konkak' => $gokeis >= 0 ? 0 : $gokeis,
            // 請求内訳
            'uchi' => [
                'kijuns' => $gokeis < 0 ? $gokeis : (int) $s['kijuns'],
                'chokas' => (int) $s['chokas'],
                'syosis' => (int) $s['syosis'],
                'syoencho' => (int) $s['syoencho'],
                'reis' => (int) $s['reis'],
                'bihins' => (int) $s['bihins'],
                'cyusyar' => (int) $s['cyusyar'],
                'zatusyu' => (int) $s['zatusyu'] + (int) $s['sonots'],
                // 還付の精算ではサポートサービス料を 0 と出す（2023-03-03）
                'ssryo' => ($seisyu === 'S' && $gokeis < 0 && (int) $s['ssryo'] > 0) ? 0 : (int) $s['ssryo'],
                'warikin' => (int) $s['warikin'],
                'mchosgk' => (int) $s['mchosgk'],
                'kchosgk' => (int) $s['kchosgk'],
                'penar' => (int) $s['penar'],
                'seigaku' => (int) $s['seigaku'],
                'bunsei' => (int) $s['bunsei'],
                'gokeis' => $gokeis,
                'kftng' => (int) $s['kftng'],
                'sftng' => (int) $s['sftng'],
            ],
        ];
    }

    /** 入金情報（現行 FuncNyukinInfoDisp）。最後の入金を出す */
    public function nyukinInfo(array $s): ?array
    {
        $list = $this->repo->nyukinList((int) $s['snendo'], (int) $s['srenbn'], (int) $s['seieda']);
        if ($list === []) {
            return null;
        }
        $last = $list[count($list) - 1];

        // 入金種別（現行 FuncNyusyuGet）
        if ((int) $s['seikbn'] === 0) {
            if ((int) $s['gokein'] > 0) {
                $nyusyu = (int) $last['gokkin'] === (int) $s['gokeis'] ? 1 : 2;
            } else {
                $nyusyu = 4;
            }
        } else {
            $nyusyu = 5;
        }

        return [
            'nos' => array_map(static fn ($n) => sprintf('%02d-%06d', $n['nnendo'], $n['nrenbn']), $list),
            'count' => count($list),
            'nyusyunm' => self::NYUSYU[$nyusyu - 1],
            'detail' => self::nyukinFields($last),
        ];
    }

    public static function nyukinFields(array $n): array
    {
        $jyoyano = (int) ($n['jyoyano'] ?? 0);

        return [
            'no' => sprintf('%02d-%06d', $n['nnendo'], $n['nrenbn']),
            'nyuymd' => (int) $n['nyuymd'],
            'gokkin' => (int) $n['gokkin'],
            'zandak' => (int) $n['zandak'],
            'nyuho' => (int) $n['nyuho'],
            'nyukoz' => (int) $n['nyukoz'],
            'biko' => (string) ($n['biko'] ?? ''),
            'ryoeda' => (int) $n['ryoeda'],
            'torkbn' => (int) ($n['torkbn'] ?? 0),
            'jyoyano' => $jyoyano !== 0 ? substr(str_pad((string) $jyoyano, 9, '0', STR_PAD_LEFT), -7) : '',
            'kakflg' => (int) $n['kakflg'],
            'kakymd' => (int) $n['kakymd'],
        ];
    }

    public function seisyuName(string $cd): string
    {
        if ($this->seisyuM === null) {
            $this->seisyuM = [];
            foreach ($this->repo->codeList('SEISYU') as $c) {
                $this->seisyuM[(string) $c['cd']] = (string) $c['nihong'];
            }
            // 現行 FuncSeisyuDataAdd：還付・確認書未発行・なし・エラーを足す
            $this->seisyuM += ['K' => '還付', 'M' => '確認書未発行', 'N' => 'なし', 'E' => 'エラー'];
        }

        return $this->seisyuM[trim($cd)] ?? '';
    }

    private function codeName2(string $cdsyu, string $cd): ?string
    {
        foreach ($this->repo->codeList($cdsyu) as $c) {
            if ((string) $c['cd'] === $cd) {
                return (string) $c['nihong'];
            }
        }

        return null;
    }

    /** 料金情報検索結果の合計（請求済額・納入済額・未入金） */
    public static function gokei(array $rows): array
    {
        $s = array_sum(array_column($rows, 'gokeis'));
        $n = array_sum(array_column($rows, 'gokein'));

        return ['seizai' => $s, 'nouzai' => $n, 'minyu' => $s - $n];
    }

    /** 未納の表示（現行 FuncMinoAlertDisp）：未納・一部で納期日が今日より前の行がある */
    public static function mino(array $rows): bool
    {
        $today = (int) now()->format('Ymd');
        foreach ($rows as $r) {
            if (in_array($r['nyusta'], [0, 1], true) && $r['nouki'] < $today) {
                return true;
            }
        }

        return false;
    }

    /** 現行 FuncRyokinResultDataSort：「請求番号-枝番(2桁)…」の文字列の降順 */
    public static function sortRows(array $rows): array
    {
        usort($rows, static function ($a, $b) {
            $ka = sprintf('%07d-%02d', ...self::splitSeino($a['seino']));
            $kb = sprintf('%07d-%02d', ...self::splitSeino($b['seino']));

            return strcmp($kb, $ka);
        });

        return $rows;
    }

    /** 請求番号の文字（現行：番号は7桁、枝番は 100 未満なら2桁） */
    private static function seinoStr(int $snendo, int $srenbn, int $seieda): string
    {
        return sprintf('%02d%05d', $snendo, $srenbn) . '-' . ($seieda < 100 ? sprintf('%02d', $seieda) : (string) $seieda);
    }

    /** @return array{0:int,1:int} */
    public static function splitSeino(string $v): array
    {
        $sp = explode('-', $v);

        return [self::valInt($sp[0]), self::valInt($sp[1] ?? '0')];
    }

    /** 現行 FuncObjToInt：CInt(Val(文字.Replace(",", "")))。先頭の数字だけ読む */
    public static function valInt(string $v): int
    {
        $v = str_replace(',', '', $v);
        if (! preg_match('/^\s*([+-]?\d+(?:\.\d+)?)/', $v, $m)) {
            return 0;
        }
        $f = (float) $m[1];

        return (int) round($f, 0, PHP_ROUND_HALF_EVEN);
    }
}

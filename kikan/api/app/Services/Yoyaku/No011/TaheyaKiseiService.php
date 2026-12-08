<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Repositories\Yoyaku\No011ShisetuYoyakuSyosaiRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Common\Yoyaku\YoyakuJyokyoSyosaiService;

/**
 * No.11 予約詳細の子画面「他部屋規制」（現行 FormTaheyaKisei）
 *
 * ・一覧（load）：この予約詳細が規制の元になっている予約状況（現行 f_yoyakujyokyo_ReadKiseiList）と、コンボの候補
 * ・登録（touroku）：現行 TourokuShori のとおり 2 段で書く
 *     1. 開いたときの一覧（before）の行ごとに、対象の部屋（分割部屋なら分けた部屋すべて）の予約状況を読み（無ければ追加）、
 *        その時間帯の規制の元がこの予約詳細なら、規制（c_）と音規制（o_）を消す
 *     2. いまの一覧（rows）の行ごとに、対象の部屋の予約状況の、空いている時間帯に規制を入れる
 *        （規制区分 2＝音規制は o_ の列、それ以外は c_ の列。入れた印 jkisei＝1）
 *        分割しない部屋で、規制（c_）がもう入っている時間帯は「…は既に規制されているので登録できませんでした。」を返す（書かずに続ける）
 * ・閉じたとき（close）：予約詳細の「他部屋規制」ボタンの色と押せるか、音注意を戻すか（現行 btnTKisei_Click の閉じたあと）
 *
 * 現行は予約状況を 1 行ずつ別のトランザクションで書いていた。Web版は登録全体で 1 つ（途中で失敗したら全部戻る）。
 * 現行は「開いたときの一覧」を登録のあとも持ち続ける（2 回目の登録でも開いたときの一覧で消す）。Web版も画面が開いたときの一覧を送る（同じ）。
 * 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）他部屋規制」
 */
class TaheyaKiseiService
{
    private const TITLE = '他部屋規制';

    /** 時間帯の番号と記号 */
    private const SLOTS = [1 => 'A', 2 => 'P', 3 => 'N'];

    private int $today;

    public function __construct(
        private readonly No011ShisetuYoyakuSyosaiRepository $repo11,
        private readonly YoyakuSyosaiKoshinRepository $repo,
    ) {
        $this->today = (int) date('Ymd');
    }

    /**
     * 一覧とコンボの候補
     *
     * torflg：予約詳細の取消フラグ（2 なら「追加」を押せない。現行 New）
     *
     * @return array{rows:list<array<string, mixed>>, heya:list<array{sisecd:string,heyacd:string,heyanm:string}>, kisei:list<array{cd:string,nm:string}>, shisetu:list<array{cd:string,nm:string}>, torflg:int}
     */
    public function load(int $yn, int $yr, int $yoyeda): array
    {
        $yoyano = (int) (sprintf('%02d', $yn) . sprintf('%05d', $yr));
        $S = $this->repo->syosai($yn, $yr, $yoyeda);
        $rows = [];
        foreach ($this->repo11->taheyaList($yoyano, $yoyeda) as $r) {
            $rows[] = [
                'ymd' => (int) $r['ymd'], 'h1' => (string) $r['h1'], 'h2' => (string) $r['h2'],
                'sisenm' => (string) ($r['sisenm'] ?? ''), 'heyanm' => (string) ($r['heyanm'] ?? ''),
                'kiseinm' => (string) ($r['kiseinm'] ?? ''), 'kisei' => (string) ($r['kisei'] ?? ''), 'biko' => (string) ($r['biko'] ?? ''),
                'sisecd' => (string) $r['sisecd'], 'heyacd' => (string) $r['heyacd'],
            ];
        }
        $heya = array_map(static fn (array $r): array => [
            'sisecd' => (string) $r['sisecd'], 'heyacd' => (string) $r['heyacd'], 'heyanm' => (string) ($r['heyanm'] ?? ''),
        ], $this->repo11->taheyaHeya());
        $kisei = array_map(static fn (array $r): array => ['cd' => (string) $r['cd'], 'nm' => (string) ($r['nihong'] ?? '')], $this->repo11->codes('KISEI'));
        $shisetu = array_map(static fn (array $r): array => ['cd' => (string) $r['sisecd'], 'nm' => (string) ($r['sisenm'] ?? '')], $this->repo11->shisetu());

        return ['rows' => $rows, 'heya' => $heya, 'kisei' => $kisei, 'shisetu' => $shisetu, 'torflg' => (int) ($S['torflg'] ?? 0)];
    }

    /**
     * 登録（現行 TourokuShori）
     *
     * @param list<array<string, mixed>> $before 開いたときの一覧
     * @param list<array<string, mixed>> $rows   いまの一覧
     * @return array{ok:true, message:string, warnings:list<array{title:string,message:string}>}
     */
    public function touroku(int $yoyano, int $yoyeda, array $before, array $rows): array
    {
        try {
            $warnings = $this->repo->tx(function () use ($yoyano, $yoyeda, $before, $rows): array {
                // 1. 開いたときの一覧の規制を消す
                foreach ($before as $r) {
                    foreach ($this->targets($r) as [$heyacd]) {
                        $J = $this->repo->jyokyoWithInsert((int) $r['ymd'], (string) $r['sisecd'], $heyacd, $this->today);
                        foreach (['', 'o_'] as $p) {
                            foreach (self::SLOTS as $n => $h) {
                                if (self::hit($r, $h) && (int) ($J["{$p}c_yoyano{$n}"] ?? 0) === $yoyano && (int) ($J["{$p}c_yoyeda{$n}"] ?? 0) === $yoyeda) {
                                    $J["{$p}c_yoyano{$n}"] = 0;
                                    $J["{$p}c_yoyeda{$n}"] = 0;
                                    $J["{$p}kisei{$n}"] = '';
                                    $J["{$p}kbiko{$n}"] = '';
                                    $J["{$p}jkisei{$n}"] = 0;
                                }
                            }
                        }
                        $this->repo->jyokyoUpdate($J);
                    }
                }

                // 2. いまの一覧の規制を入れる
                $warnings = [];
                foreach ($rows as $r) {
                    $oto = (int) $r['kisei'] === 2;
                    $p = $oto ? 'o_' : '';
                    foreach ($this->targets($r) as [$heyacd, $split]) {
                        $J = $this->repo->jyokyoWithInsert((int) $r['ymd'], (string) $r['sisecd'], $heyacd, $this->today);
                        foreach (self::SLOTS as $n => $h) {
                            if (! self::hit($r, $h)) {
                                continue;
                            }
                            if ((int) ($J["{$p}c_yoyano{$n}"] ?? 0) === 0 && (int) ($J["{$p}c_yoyeda{$n}"] ?? 0) === 0) {
                                $J["{$p}c_yoyano{$n}"] = $yoyano;
                                $J["{$p}c_yoyeda{$n}"] = $yoyeda;
                                $J["{$p}kisei{$n}"] = (string) $r['kisei'];
                                $J["{$p}kbiko{$n}"] = (string) $r['biko'];
                                $J["{$p}jkisei{$n}"] = 1;
                            } elseif (! $split && ! $oto) {
                                // 分割しない部屋の規制（c_）だけ、入っていたら知らせる（現行どおり）
                                $ymd = sprintf('%08d', (int) $r['ymd']);
                                $warnings[] = ['title' => self::TITLE, 'message' => substr($ymd, 0, 4) . '/' . substr($ymd, 4, 2) . '/' . substr($ymd, 6, 2)
                                    . "　{$h}　" . $r['sisenm'] . '　' . $r['heyanm'] . '　は既に規制されているので登録できませんでした。'];
                            }
                        }
                        $this->repo->jyokyoUpdate($J);
                    }
                }

                return $warnings;
            });
        } catch (DbException) {
            throw new KikanMessageException(self::TITLE, '登録できませんでした。');
        }

        return ['ok' => true, 'message' => '登録しました。', 'warnings' => $warnings];
    }

    /**
     * 閉じたとき（現行 btnTKisei_Click の ShowDialog のあと）
     *
     * ・取消した予約詳細（torflg = 2）なら、前の規制の元として残っているときだけ「他部屋規制」を押せる（jyokyo_chk）
     * ・ボタンの色：手動の規制あり → GradientInactiveCaption、隣接・音規制（マスタ自動）だけ → ControlLightLight、無し → ControlLight
     * ・規制が無いとき、または隣接などだけで音規制（自動でないもの）があるとき、音注意をはずして DB にも書く（現行 OTO_UPDATE）
     *
     * @return array{tkiseiBack:string, enabled:bool|null, otoOff:bool}
     */
    public function close(int $yn, int $yr, int $ye): array
    {
        $yoyano = (int) (sprintf('%02d', $yn) . sprintf('%05d', $yr));
        $S = $this->repo->syosai($yn, $yr, $ye);
        $enabled = null;
        if ($S !== null && (int) ($S['torflg'] ?? 0) === 2) {
            $enabled = $this->repo11->jyokyoChk($yoyano, $ye);
        }
        $kc = $this->repo11->kiseiCount($yoyano, $ye);
        $otoOff = false;
        if ($kc['n1'] > 0) {
            if ($kc['n2'] > 0) {
                $back = 'GradientInactiveCaption';
            } else {
                $back = 'ControlLightLight';
                $otoOff = $this->repo11->taheyaOtoCount($yoyano, $ye) > 0;
            }
        } else {
            $back = 'ControlLight';
            $otoOff = true;
        }
        if ($otoOff) {
            $this->repo11->otoOff($yn, $yr, $ye);
        }

        return ['tkiseiBack' => $back, 'enabled' => $enabled, 'otoOff' => $otoOff];
    }

    /**
     * 行の対象の部屋（分割部屋なら分けた部屋すべて。現行 ReadBunkatuheya・GetBuncd）
     *
     * @param array<string, mixed> $r
     * @return list<array{0:string, 1:bool}> 部屋コードと「分割部屋か」
     */
    private function targets(array $r): array
    {
        $bun = $this->repo->bunkatuheya((string) $r['sisecd'], (string) $r['heyacd']);
        if ($bun === null) {
            return [[(string) $r['heyacd'], false]];
        }
        $out = [];
        for ($x = 1; $x <= 30; $x++) {
            $cd = YoyakuJyokyoSyosaiService::buncd($bun, $x);
            if ($cd !== '') {
                $out[] = [$cd, true];
            }
        }

        return $out;
    }

    /** 行の時間帯に、その時間帯（A・P・N）が入るか（Z は全部） @param array<string, mixed> $r */
    private static function hit(array $r, string $h): bool
    {
        return in_array((string) $r['h1'], [$h, 'Z'], true) || in_array((string) $r['h2'], [$h, 'Z'], true);
    }
}

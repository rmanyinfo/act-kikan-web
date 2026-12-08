<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No005;

use App\Exceptions\KikanMessageException;
use App\Repositories\Yoyaku\No005YoyakuAddNewRepository;
use App\Repositories\Yoyaku\No008ShisetuTourokuRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Services\Yoyaku\No008\ShisetuShinkiService;
use Illuminate\Support\Facades\Log;
use Throwable;
use UnexpectedValueException;

/**
 * No.5 予約台帳の「新規予約」（現行 frmYoyakuAddNew：登録・結合/分割）
 *
 * 登録（btnRegist_Click）は現行の順のまま：
 *   1. 予約番号の採番（FuncNewYoyanoGet。No.8 の採番と同じ。ここで番号は確定し、あとが失敗しても戻らない＝現行どおり）
 *   2. 予約共通の追加（FuncYoyakuKyotuAddNew：顧客はダミー 999999・段階は予約 1／点検 9／弾込 H・担当者・予約日／登録日／更新日＝今日）と変更履歴
 *   3. 一覧の 1 行ずつ（FuncYoyakuAddNew → FuncYoyakuRegist）：1 行を 1 つのトランザクションで、
 *      予約状況を読む（無ければ作る。分割部屋は分割した部屋ごと）→ 空きの確認 → 予約詳細の追加 → 予約状況に予約番号を書く → 隣接規制を書く。
 *      できた行は OK（枝番を 1 進める）、できなかった行は NG。
 * 現行との違い（docs/画面/No005_予約台帳.md 2-2）：
 *   ・現行は予約状況の UPDATE だけ別の接続で（トランザクションの外で）書いていた。Web版は 1 行の処理をまとめて 1 つのトランザクションにする。
 *   ・予約状況の行が無いときは空の行を作る（No.8 と同じ。現行は前に読んだ行の値のまま作っていた）。
 *     分割部屋の隣接規制の「もう規制が入っているか」は、その部屋の行で見る（現行は最後に読んだ分割部屋の行で見ていた）。
 * 2026-12-04 古屋さん依頼「台帳も作って」（区切り3：新規予約）
 */
class YoyakuAddNewService
{
    public const TITLE = '新規予約';

    private const MIN_YOYANO = 100000;

    private const DUMMY_KOKCD = '999999';

    private const JYOKYO_FLAG = '*';

    /** 時間帯 → 予約状況の時間帯の番号（現行 FuncYoyakuRegist の Select Case。ここに無いもの（午前＋夜間）は登録できない） */
    private const SLOTS = ['A' => [1], 'P' => [2], 'N' => [3], 'AP' => [1, 2], 'PN' => [2, 3], 'Z' => [1, 2, 3]];

    /** コングレス隣接規制（現行 FuncYoyakuJyokoKiseiWrite）：予約の時間帯 → [文言の後ろ, 規制を入れる時間帯の番号] */
    private const CONGRESS = [
        'A' => ['（午前予約）', [2]],
        'P' => ['（午後予約）', [1, 3]],
        'N' => ['（夜間予約）', [2]],
        'AP' => ['（午前午後予約）', [3]],
        'PN' => ['（午後夜間予約）', [1]],
        'AN' => ['（午前夜間予約）', [2]],
    ];

    /** @var array<string, mixed>|null */
    private ?array $unyo = null;

    public function __construct(
        private readonly No005YoyakuAddNewRepository $repo,
        private readonly YoyakuSyosaiKoshinRepository $koshin,
        private readonly No008ShisetuTourokuRepository $no008,
        private readonly ShisetuShinkiService $shinki,
    ) {
    }

    /**
     * 登録（現行 btnRegist_Click）
     *
     * @param list<array{sisecd:string,heyacd:string,ymd:int,time1:string,time2:string}> $rows 一覧の行（画面の並び）
     * @return array{yoyano:string, results:list<string>, ok:int}
     */
    public function touroku(string $kind, array $rows, int $tancd, int $loginid, int $today): array
    {
        $this->unyo = $this->repo->unyo();
        if ($this->unyo === null) {
            throw new KikanMessageException(self::TITLE, '運用条件が読めません。');
        }
        // 1. 採番
        $yoyano = (int) $this->shinki->saiban($today);
        $yn = intdiv($yoyano, self::MIN_YOYANO);
        $yr = $yoyano % self::MIN_YOYANO;

        // 2. 予約共通（現行 FuncYoyakuKyotuAddNew。顧客名は現行どおりダミー顧客のカナを入れる：data.kokkj = .kokkj のあと data.kokkj = .kokkn）
        $this->koshin->tx(function () use ($kind, $tancd, $loginid, $today, $yn, $yr) {
            $k = $this->no008->blankKyotu();
            $d = $this->repo->kokyaku(self::DUMMY_KOKCD);
            $k['gyocd'] = $d === null ? 0 : (int) ($d['gyocd'] ?? 0);
            $k['kokcd'] = $d === null ? '' : (string) ($d['kokcd'] ?? '');
            $k['kokkj'] = $d === null ? '' : (string) ($d['kokkn'] ?? '');
            $k['kokpst'] = $d === null ? '' : (string) ($d['kokpst'] ?? '');
            for ($i = 1; $i <= 4; $i++) {
                $k["addr{$i}"] = $d === null ? '' : (string) ($d["addr{$i}"] ?? '');
            }
            $k['ynendo'] = $yn;
            $k['yrenbn'] = $yr;
            $k['dankai'] = $kind;
            $k['tantcd1'] = $tancd;
            $k['yoyakb'] = $today;
            $k['entymd'] = $today;
            $k['rewymd'] = $today;
            $this->no008->kyotuInsert($k);
            // 変更履歴（現行 InsertYoyakuKyotuTrn → InsertYoyakuHenkoRirekiKyotuTrn。予約番号を 0 にした写しと比べるので「予約番号」の 1 件）
            $this->koshin->henkoRirekiInsert([
                'ynendo' => $yn, 'yrenbn' => $yr, 'yoyeda' => 0, 'chgymd' => $today, 'chgcd' => $loginid, 'chgnm' => '予約番号',
                'chgkbn' => 'X', 'maesuj' => 0, 'maekbn' => '', 'atosuj' => 0, 'atokbn' => sprintf('%02d%05d', $yn, $yr),
                'wsid' => '', 'rewymd' => 0, 'entymd' => $today,
            ]);
        });

        // 3. 1 行ずつ（現行 FuncYoyakuAddNew）
        $results = [];
        $yoyeda = 1;
        $ok = 0;
        foreach ($rows as $row) {
            try {
                // 空いていないなどで登録しないときも、作った予約状況の行ごとロールバックする（現行 trn.Rollback）
                $this->koshin->tx(function () use ($yoyano, $yoyeda, $row, $tancd, $today) {
                    if (! $this->regist($yoyano, $yoyeda, $row, $tancd, $today)) {
                        throw new UnexpectedValueException('NG');
                    }
                });
                $done = true;
            } catch (UnexpectedValueException) {
                $done = false;
            } catch (Throwable $e) {
                // 現行は例外を出して NG にしていた
                Log::error('No.5 新規予約の登録に失敗: ' . $e->getMessage());
                $done = false;
            }
            if ($done) {
                $results[] = 'OK';
                $ok++;
                $yoyeda++;
            } else {
                $results[] = 'NG';
            }
        }

        return ['yoyano' => sprintf('%07d', $yoyano), 'results' => $results, 'ok' => $ok];
    }

    /**
     * 1 行の登録（現行 FuncYoyakuRegist）。false を返すとロールバックして NG
     *
     * @param array{sisecd:string,heyacd:string,ymd:int,time1:string,time2:string} $row
     */
    private function regist(int $yoyano, int $yoyeda, array $row, int $tancd, int $today): bool
    {
        $sise = $row['sisecd'];
        $heya = $row['heyacd'];
        $ymd = $row['ymd'];
        $t = trim($row['time1']) . trim($row['time2']);

        // 予約状況を読む（無ければ作る）。分割部屋は分割した部屋ごとに読み、どれかに予約があればその時間帯は空いていない
        $bun = $this->koshin->bunkatuheya($sise, $heya);
        $rooms = [];
        if ($bun === null) {
            $rooms[$heya] = $this->koshin->jyokyoWithInsert($ymd, $sise, $heya, $today);
            $chk = $rooms[$heya];
        } else {
            $chk = ['yoyano1' => 0, 'yoyano2' => 0, 'yoyano3' => 0];
            foreach (self::bunCodes($bun) as $cd) {
                $j = $this->koshin->jyokyoWithInsert($ymd, $sise, $cd, $today);
                $rooms[$cd] = $j;
                for ($n = 1; $n <= 3; $n++) {
                    if ((int) $j["yoyano{$n}"] !== 0) {
                        $chk["yoyano{$n}"] = (int) $j["yoyano{$n}"];
                    }
                }
            }
        }
        // 空きの確認（現行 FuncYoyakuJyokoSumiCheck。午前＋夜間などここに無い時間帯は登録できない）
        if (! isset(self::SLOTS[$t])) {
            return false;
        }
        foreach (self::SLOTS[$t] as $n) {
            if ((int) $chk["yoyano{$n}"] !== 0) {
                return false;
            }
        }

        // 予約詳細（現行 f_yoyakusyosai_Insert2。開始・終了は部屋の時間区分の運用条件の時刻）
        [$sta, $end] = $this->timeRange($sise, $heya, $t, $ymd);
        $this->repo->syosaiInsert([
            'ynendo' => intdiv($yoyano, self::MIN_YOYANO), 'yrenbn' => $yoyano % self::MIN_YOYANO, 'yoyeda' => $yoyeda,
            'siyoub' => $ymd, 'youbcd' => self::youbcd($ymd), 'siyouh1' => trim($row['time1']), 'siyouh2' => trim($row['time2']),
            'statim' => $sta, 'endtim' => $end, 'sisecd' => $sise, 'heyacd' => $heya, 'tantou1' => $tancd, 'rewymd' => $today, 'entymd' => $today,
        ]);

        // 予約状況に予約番号を書く（現行 @UPD1：予約を入れた時間帯だけ）と隣接規制（@UPD2）
        $set = [];
        foreach (self::SLOTS[$t] as $n) {
            $set["yoyflg{$n}"] = self::JYOKYO_FLAG;
            $set["yoyano{$n}"] = $yoyano;
            $set["yoyeda{$n}"] = $yoyeda;
        }
        $all = $bun === null; // 現行 ALL_flg（分割部屋でない）
        foreach ($rooms as $cd => $j) {
            $this->repo->jyokyoSet($ymd, $sise, (string) $cd, $set + $this->kisei($yoyano, $yoyeda, $sise, (string) $cd, $all, $row, $j, $ymd, $today));
        }

        return true;
    }

    /**
     * 隣接規制で予約状況に足す列（現行 FuncYoyakuJyokoKiseiWrite・FuncKiseiItemSet）
     *
     * @param array{sisecd:string,heyacd:string,ymd:int,time1:string,time2:string} $row
     * @param array<string, mixed> $j 書く部屋の予約状況（読んだときの値）
     * @return array<string, int|string>
     */
    private function kisei(int $yoyano, int $yoyeda, string $sise, string $heya, bool $all, array $row, array $j, int $ymd, int $today): array
    {
        $t = trim($row['time1']) . trim($row['time2']);
        $congress = match (true) {
            $sise === '03' => ! ($all && in_array($heya, ['3002', '4005', '5001'], true)),
            $sise === '01' => $heya === '0001',
            $sise === '02' => in_array($heya, ['0002', '0004'], true),
            $sise === '11' => in_array($heya, ['1002', '1003', '1004'], true),
            default => false,
        };
        if ($congress) {
            if (! isset(self::CONGRESS[$t])) {
                return [];
            }
            [$suffix, $slots] = self::CONGRESS[$t];
            $set = [];
            foreach ($slots as $n) {
                // まだ規制が入っていない時間帯だけ
                if ((int) $j["c_yoyano{$n}"] === 0) {
                    $set += self::kiseiCols($n, $yoyano, $yoyeda, 'コングレス隣接規制' . $suffix);
                }
            }

            return $set;
        }
        if ($sise === '21' && $heya === '2001') {
            // 研修交流センター隣接規制（音楽工房ホール予約）。現行は部屋 2003〜2007 の予約状況を読んで（無ければ作って）から、
            // 規制の列は音楽工房ホール（2001）自身の行に書いていた（作った UPDATE 文の WHERE が 2001 のまま）。
            // 午前を含むときは午前の列だけ、含まないときは午後・夜間の列が入る（現行の文字の置き換えの順のまま）。
            foreach (['2003', '2004', '2005', '2006', '2007'] as $cd) {
                $this->koshin->jyokyoWithInsert($ymd, $sise, $cd, $today);
            }
            $t1 = trim($row['time1']);
            $t2 = trim($row['time2']);
            $msg = '研修交流センター隣接規制（音楽工房ホール予約）';
            if ($t1 === 'Z' || $t1 === 'A' || $t2 === 'A') {
                return self::kiseiCols(1, $yoyano, $yoyeda, $msg);
            }
            $set = [];
            if ($t1 === 'P' || $t2 === 'P') {
                $set += self::kiseiCols(2, $yoyano, $yoyeda, $msg);
            }
            if ($t1 === 'N' || $t2 === 'N') {
                $set += self::kiseiCols(3, $yoyano, $yoyeda, $msg);
            }

            return $set;
        }

        return [];
    }

    /** @return array<string, int|string> 現行 FuncKiseiItemSet の 1 時間帯分 */
    private static function kiseiCols(int $n, int $yoyano, int $yoyeda, string $msg): array
    {
        return ["c_yoyano{$n}" => $yoyano, "c_yoyeda{$n}" => $yoyeda, "kbiko{$n}" => $msg, "kisei{$n}" => '1', "jkisei{$n}" => 1];
    }

    /**
     * 開始・終了の時刻（現行 FuncHeyaTimeRangeGet：部屋の時間区分（使用日で timkbn〜timkbn4 を切り替え）の運用条件の時刻。読めなければ 0）
     *
     * @return array{int, int}
     */
    private function timeRange(string $sise, string $heya, string $t, int $ymd): array
    {
        $h = $this->koshin->heya($sise, $heya);
        if ($h === null) {
            return [0, 0];
        }
        $kbn = (int) $h['timkbn'];
        if ($ymd >= (int) $h['btekib2']) {
            if ($ymd >= (int) $h['btekib3']) {
                $kbn = $ymd >= (int) $h['btekib4'] ? (int) $h['timkbn4'] : (int) $h['timkbn3'];
            } else {
                $kbn = (int) $h['timkbn2'];
            }
        }
        if ($kbn < 1 || $kbn > 3) {
            return [0, 0];
        }
        $u = $this->unyo ?? [];
        $v = static fn (string $c): int => (int) ($u[$c . $kbn] ?? 0);

        return match ($t) {
            'A' => [$v('asta'), $v('aend')],
            'P' => [$v('psta'), $v('pend')],
            'N' => [$v('nsta'), $v('nend')],
            'AP' => [$v('asta'), $v('pend')],
            'PN' => [$v('psta'), $v('nend')],
            'Z' => [$v('asta'), $v('nend')],
            default => [0, 0],
        };
    }

    /**
     * 分割（現行 YoyakuSplit の 1 時間帯の所：m_bunkatuheya_read を分割部屋 1〜30 で読む）
     *
     * @return list<array{heyacd:string, heyanm:string}>
     */
    public function bunkatu(string $sise, string $heya): array
    {
        $bun = $this->koshin->bunkatuheya($sise, $heya);
        if ($bun === null) {
            throw new KikanMessageException('予約台帳', '分割出来ません。');
        }
        $out = [];
        for ($x = 1; $x <= 30; $x++) {
            $cd = (string) ($bun[sprintf('buncd%02d', $x)] ?? '');
            // 現行：LEFT JOIN m_heya の部屋コードが空（分割部屋が空・部屋マスタに無い）ならそこで終わり
            $nm = $cd === '' ? null : $this->repo->heyaName($sise, $cd);
            if ($nm === null) {
                break;
            }
            $out[] = ['heyacd' => $cd, 'heyanm' => $nm];
        }

        return $out;
    }

    /**
     * 他部屋の結合（現行 YoyakuJoin の m_bunkatuheya_read2 の所）
     *
     * @param list<string> $heyacds
     * @return array{heyacd:string, heyanm:string}
     */
    public function ketugo(string $sise, array $heyacds): array
    {
        $r = $this->repo->ketugo($sise, $heyacds);
        if ($r === null) {
            throw new KikanMessageException('予約台帳', '結合できません。');
        }
        if ($r['ketuheyacd'] === '') {
            throw new KikanMessageException('予約台帳', '結合できる部屋がありません。');
        }

        return ['heyacd' => $r['ketuheyacd'], 'heyanm' => $r['ketuheyanm']];
    }

    /** @param array<string, mixed> $bun @return list<string> 分割部屋 1 から空の手前まで（現行 For x = 1 To 30 … = "" Then Exit For） */
    private static function bunCodes(array $bun): array
    {
        $out = [];
        for ($x = 1; $x <= 30; $x++) {
            $cd = (string) ($bun[sprintf('buncd%02d', $x)] ?? '');
            if ($cd === '') {
                break;
            }
            $out[] = $cd;
        }

        return $out;
    }

    /** 曜日コード（現行 DayOfWeek + 1：日曜 1〜土曜 7） */
    private static function youbcd(int $ymd): int
    {
        $d = \DateTimeImmutable::createFromFormat('!Ymd', sprintf('%08d', $ymd));

        return $d === false ? 0 : (int) $d->format('w') + 1;
    }
}

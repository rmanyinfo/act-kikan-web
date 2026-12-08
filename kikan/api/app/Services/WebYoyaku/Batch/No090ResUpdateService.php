<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Batch;

use App\Repositories\WebYoyaku\Batch\No090ResUpdateKikanRepository;
use App\Repositories\WebYoyaku\Batch\No090ResUpdateWebRepository;
use App\Services\WebYoyaku\Common\WebMailer;
use App\Services\Yoyaku\No008\ShisetuShinkiService;
use LogicException;
use Throwable;

/**
 * No.90 Web予約基幹登録（現行 Web管理バッチ他/Web予約基幹登録/ResUpdateProc の Form1.vb、ResUpdateProc_NEW）
 *
 * Web で受けた申込・キャンセルの指示（web_siji の未処理）を 1 件ずつ見て、基幹の予約に入れる。
 *   指示 0（申込）：1 区分でも空いていれば採番して予約共通を足し、空いている区分ごとに予約詳細・予約状況を書く。
 *                   空いていない区分は NG（ustatus = 9）にして「NG 発生警告」メール。
 *   指示 1／2（キャンセル／キャンセル取消）：その区分の予約詳細・予約状況をキャン中（1）／戻す（0）。
 *   直前割引（cflg = 1）・確定キャンセル済み（mflg = 1）は、申込の登録はしない（キャンセルだけ）。
 * 動きの詳しいことは docs/web予約/バッチ/No090_Web予約基幹登録.md。
 *
 * 現行と変えた所（2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」。README の「変える」1〜4）：
 *   ・指示 1 件ごとにトランザクション。Web予約 DB の中で基幹 DB のトランザクションを張り、基幹を確定 → Web予約を確定。
 *     基幹の確定のあと Web予約の確定に失敗したときは、ログとメールで知らせる。次の回は基幹の登録済みを見つけて二重に登録しない。
 *   ・採番は基幹 Web の新規予約と同じ部品（ShisetuShinkiService::saiban。FOR UPDATE で同時の採番を待たせる）。
 *   ・処理済みにするのは、処理した指示そのもの（現行は「何番目の申込か」の番号で選んでいた）。
 *   ・SQL はすべてバインド。エラーは何も言わずに終わらず、ログに残して止まる（後の申込が先に部屋を取らないよう、残りは次の回）。
 */
class No090ResUpdateService
{
    /** 予約番号＝年度の下 2 けた × 100000 ＋ 連番（現行 UpdateYoyakujyokyo の "00" & "00000"） */
    private const MIN_YOYANO = 100000;

    /** 時間帯 → 予約状況の列の番号（0＝1 午前、1＝2 午後、2＝3 夜） */
    private const SLOT = ['A' => 0, 'P' => 1, 'N' => 2];

    /** @var list<string> この指示で送るメールの本文（確定のあとで送る） */
    private array $mails = [];

    /** @var array<string, int> 件数 */
    private array $cnt = [];

    public function __construct(
        private readonly No090ResUpdateWebRepository $web,
        private readonly No090ResUpdateKikanRepository $kikan,
        private readonly ShisetuShinkiService $shinki,
        private readonly WebMailer $mailer,
    ) {
    }

    /** 1 回分の処理（現行 ResUpdateProc_NEW） */
    public function run(BatchLog $log, bool $dry, int $today): void
    {
        $this->cnt = ['siji' => 0, 'sumi' => 0, 'touroku' => 0, 'syosai' => 0, 'ng' => 0, 'cancel' => 0, 'skip' => 0];
        $list = $this->web->sijiMisyori();
        $log->info('未処理の指示：' . count($list) . ' 件');
        if ($dry && $list !== []) {
            $log->info('（dry-run は書き込まないので、同じ回の前の申込で埋まる区分も「空いている」と出ます）');
        }

        foreach ($list as $s) {
            $this->cnt['siji']++;
            $kokcd = str_pad(trim((string) $s['kokcd']), 6, '0', STR_PAD_LEFT);
            $webNo = No090ResUpdateMail::webNo((int) $s['wentymd'], (int) $s['wenthms']);
            $label = "Web申込番号 {$webNo} 顧客 {$kokcd} 指示 " . trim((string) $s['siji']) . ' wno ' . $s['wno'];
            $m = $this->web->mousikomiMatome((int) $s['wentymd'], (int) $s['wenthms'], $kokcd);
            if ($m === null) {
                // 現行も申込が無い指示は何もせず、処理済みにもしなかった（毎回残る）
                $log->warn("{$label}：申込が見つからないため処理しません（現行と同じく未処理のまま）");
                $this->cnt['skip']++;
                continue;
            }
            if (! $this->one($log, $dry, $today, $s, $m, $kokcd, $webNo, $label)) {
                break;
            }
        }

        $c = $this->cnt;
        $log->info(sprintf('件数：指示 %d（済み %d・申込なし %d）・予約共通 %d・予約詳細 %d・NG %d・キャンセル %d',
            $c['siji'], $c['sumi'], $c['skip'], $c['touroku'], $c['syosai'], $c['ng'], $c['cancel']));
    }

    /**
     * 指示 1 件（トランザクション 1 つ）。続けてよければ true、この回を打ち切るなら false
     *
     * @param array<string, mixed> $s 指示（web_siji の行）
     * @param array<string, mixed> $m 指示の申込をまとめた 1 件
     */
    private function one(BatchLog $log, bool $dry, int $today, array $s, array $m, string $kokcd, string $webNo, string $label): bool
    {
        $this->mails = [];
        $kikanDone = false;
        $work = function () use ($log, $dry, $today, $s, $m, $kokcd, $webNo) {
            $siji = trim((string) $s['siji']);
            $normal = trim((string) $m['cflg']) === '0' && trim((string) $m['mflg']) === '0';
            if ($siji === '0' && $normal) {
                $this->touroku($log, $dry, $today, $m, $kokcd, $webNo);
            } elseif ($siji === '1' || $siji === '2') {
                // 直前割引・確定キャンセル済みも、キャンセルの処理はする（現行 2023-09-19 の修正）
                $this->cancel($log, $dry, (int) $s['wentymd'], (int) $s['wenthms'], $kokcd, (int) $s['wno'], $siji === '1' ? 1 : 0, $webNo);
            }
            $this->write($log, $dry, '指示を処理済みにする', function () use ($log, $s) {
                if ($this->web->updateSumi($s) !== 1) {
                    $log->warn('処理済みにする指示が 1 行ではありませんでした（ほかで処理済みになった可能性）');
                }
            });
        };

        try {
            if ($dry) {
                $work();
            } else {
                // Web予約 DB のトランザクションの中で基幹 DB のトランザクションを張る：基幹を確定 → Web予約を確定
                $this->web->tx(function () use ($work, &$kikanDone) {
                    $this->kikan->tx($work);
                    $kikanDone = true;
                });
            }
        } catch (No090SaibanStopException $e) {
            // 現行：採番できなかったので、後の申込が先に部屋を押さえないよう、この回の残りを全部飛ばす
            $log->error("{$label}：採番に 2 回失敗したため、この回の処理を打ち切ります（{$e->getMessage()}）");
            $this->sendMail($log, $dry, $this->saibanMail($m, $webNo));

            return false;
        } catch (Throwable $e) {
            if ($kikanDone) {
                $log->error("{$label}：基幹への登録は確定しましたが、Web予約 DB の確定に失敗しました");
                $this->sendMail($log, $dry, No090ResUpdateMail::webKakuteiError($webNo, $kokcd));
            }
            throw $e;
        }

        $this->cnt['sumi']++;
        $log->info("{$label}：処理しました");
        foreach ($this->mails as $body) {
            $this->sendMail($log, $dry, $body);
        }

        return true;
    }

    /**
     * 指示 0（申込）：空いていれば採番して基幹に入れる（現行 ResUpdateProc_NEW の Case "0"・ChkAkiProc）
     *
     * @param array<string, mixed> $m 指示の申込をまとめた 1 件
     */
    private function touroku(BatchLog $log, bool $dry, int $today, array $m, string $kokcd, string $webNo): void
    {
        $wentymd = (int) $m['wentymd'];
        $wenthms = (int) $m['wenthms'];

        // Web版で足した：前の回で基幹の確定のあと Web予約の確定に失敗していたら、基幹には登録済み。二重に登録しない
        $done = $this->kikan->kyotuWeb($wentymd, $wenthms, $kokcd);
        if ($done !== null) {
            $log->warn("Web申込番号 {$webNo}：基幹に登録済み（予約番号 " . sprintf('%02d%05d', $done['ynendo'], $done['yrenbn'])
                . '）のため、基幹には書かず Web予約側だけ直します。予約の状態を確かめてください');
            $this->write($log, $dry, '申込に登録済みの予約番号を書く', fn () => $this->web->updateYoyano(
                $wentymd, $wenthms, $kokcd, 2000 + $done['ynendo'], $done['yrenbn']));

            return;
        }

        $rows = $this->web->mousikomiKubun($wentymd, $wenthms, $kokcd);
        $anyAki = false;
        foreach ($rows as $r) {
            $j = $this->kikan->jyokyoAki(trim((string) $r['sisecd']), trim((string) $r['heyacd']), (int) $r['staymd']);
            if ($j !== null && self::aki($j, trim((string) $r['siyouh1']), trim((string) $r['siyouh2']))) {
                $anyAki = true;
                break;
            }
        }

        $no = null;
        if ($anyAki) {
            $no = $this->saiban($log, $dry, $today);
            $this->write($log, $dry, "予約共通を足す（予約番号 {$no['label']}・区分 {$m['maxeda']}）", fn () => $this->kikan->insertKyotu([
                'ynendo' => $no['yy'], 'yrenbn' => $no['newno'], 'maxeda' => (int) $m['maxeda'],
                'staymd' => (int) $m['staymd'], 'endymd' => (int) $m['endymd'], 'kokcd' => $kokcd,
                'yoyakb' => $today, 'entymd' => $today, 'wentymd' => $wentymd, 'wenthms' => $wenthms,
            ]));
            $this->write($log, $dry, '申込に年度・予約番号を書く', fn () => $this->web->updateYoyano(
                $wentymd, $wenthms, $kokcd, $no['siyouy'], $no['newno']));
            $this->cnt['touroku']++;
        }

        $eda = $this->kubun($log, $dry, $today, $rows, $m, $kokcd, $webNo, $no);

        // 予約共通の最大枝番を、実際に入った区分の数にする（現行 UpdateEdaNoProc：1 つも入らなければ直さない）
        if ($no !== null && $eda > 1) {
            $this->write($log, $dry, '予約共通の最大枝番を ' . ($eda - 1) . ' にする',
                fn () => $this->kikan->updateMaxeda($no['yy'], $no['newno'], $eda - 1));
        }
    }

    /**
     * 申込の区分を 1 つずつ見て、空いていれば予約詳細・予約状況を書き、空いていなければ NG にする（現行の区分のループ）
     *
     * @param list<array<string, mixed>>                                       $rows
     * @param array<string, mixed>                                             $m
     * @param array{siyouy:int,yy:int,newno:int,yoyano:int,label:string}|null $no 採番した予約番号（1 区分も空いていなければ null）
     * @return int 次の枝番（入った区分の数 ＋ 1）
     */
    private function kubun(BatchLog $log, bool $dry, int $today, array $rows, array $m, string $kokcd, string $webNo, ?array $no): int
    {
        $eda = 1;
        foreach ($rows as $r) {
            $sise = trim((string) $r['sisecd']);
            $heya = trim((string) $r['heyacd']);
            $ymd = (int) $r['staymd'];
            $h1 = trim((string) $r['siyouh1']);
            $h2 = trim((string) $r['siyouh2']);
            // 同じ申込の前の区分で書いた予約状況も見えるよう、区分ごとに読み直す（現行のまま）
            $j = $this->kikan->jyokyoAki($sise, $heya, $ymd);
            if ($j === null) {
                // 予約状況の行が無い日・部屋は、何もしない（現行のまま。NG にもならない）
                $log->warn("Web申込番号 {$webNo} wno {$r['wno']}：予約状況に {$sise}-{$heya} {$ymd} の行が無いため何もしません");
                continue;
            }
            if (! self::aki($j, $h1, $h2)) {
                $this->write($log, $dry, "wno {$r['wno']} {$sise}-{$heya} {$ymd} {$h1}{$h2} は空いていないので NG にする",
                    fn () => $this->web->updateNg((int) $m['wentymd'], (int) $m['wenthms'], (int) $r['wno'], $kokcd));
                $this->mails[] = No090ResUpdateMail::ng($webNo, trim((string) $m['kokkj']), $kokcd);
                $this->cnt['ng']++;
                continue;
            }
            if ($no === null) {
                // 先に 1 区分でも空いていれば採番しているので、ここには来ない
                throw new LogicException('採番していないのに空いている区分があります');
            }
            [$sta, $end] = $this->jikan($sise, $heya, $h1, $h2);
            $this->write($log, $dry, "枝番 {$eda}：wno {$r['wno']} {$sise}-{$heya} {$ymd} {$h1}{$h2}（{$sta}〜{$end}）の予約詳細・予約状況を書く",
                function () use ($no, $eda, $ymd, $r, $h1, $h2, $sta, $end, $sise, $heya, $today) {
                    $this->kikan->insertSyosai([
                        'ynendo' => $no['yy'], 'yrenbn' => $no['newno'], 'yoyeda' => $eda, 'siyoub' => $ymd, 'youbcd' => (int) $r['youbcd'],
                        'siyouh1' => $h1, 'siyouh2' => $h2, 'statim' => $sta, 'endtim' => $end, 'sisecd' => $sise, 'heyacd' => $heya, 'entymd' => $today,
                    ]);
                    $this->kikan->updateJyokyoYoyaku($sise, $heya, $ymd, $no['yoyano'], $eda, self::slots($h1, $h2));
                });
            $this->cnt['syosai']++;
            $eda++;
        }

        return $eda;
    }

    /**
     * 指示 1／2：その区分の予約詳細・予約状況をキャン中にする／戻す（現行 SetCancel）
     *
     * @param int $kbn 1＝キャン中、0＝キャン中取消
     */
    private function cancel(BatchLog $log, bool $dry, int $wentymd, int $wenthms, string $kokcd, int $wno, int $kbn, string $webNo): void
    {
        foreach ($this->web->mousikomiCancel($wentymd, $wenthms, $kokcd, $wno) as $r) {
            $sise = trim((string) $r['sisecd']);
            $heya = trim((string) $r['heyacd']);
            $ymd = (int) $r['staymd'];
            $h1 = trim((string) $r['siyouh1']);
            $h2 = trim((string) $r['siyouh2']);
            $j = $this->kikan->jyokyoCancel($sise, $heya, $ymd);
            if ($j === null) {
                continue;   // 予約状況の行が無いときは何もしない（現行のまま）
            }
            // 予約番号・枝番は時間帯 1 の列から取る（全日は午前の列。現行のまま）
            $n = $h1 === 'Z' ? 1 : (self::SLOT[$h1] ?? -1) + 1;
            $yoyano = $n > 0 ? (int) $j["yoyano{$n}"] : 0;
            $eda = $n > 0 ? (int) $j["yoyeda{$n}"] : 0;
            if ($yoyano === 0) {
                // 先に基幹で処理されて予約状況に予約番号が無い（現行 2025-02-25 の「処理エラー発生警告」）
                $log->warn("Web申込番号 {$webNo} wno {$wno}：予約状況に予約番号が無いためキャンセルできません");
                $this->mails[] = No090ResUpdateMail::cancelError($webNo, $kokcd, $sise, $heya, $ymd, (string) $r['siyouh1'], (string) $r['siyouh2']);
                continue;
            }
            $t = self::slots($h1, $h2);
            $this->write($log, $dry, ($kbn === 1 ? 'キャン中にする' : 'キャン中を取り消す') . "：予約番号 {$yoyano}-{$eda} {$sise}-{$heya} {$ymd} {$h1}{$h2}",
                function () use ($yoyano, $eda, $kbn, $t, $sise, $heya, $ymd) {
                    // 現行は番号の文字の頭 2 けた・後ろ 5 けたで分けていた。Web版は割り算で分ける（年度が 1 けたの番号でも分けられる）
                    $this->kikan->updateSyosaiCancel(intdiv($yoyano, self::MIN_YOYANO), $yoyano % self::MIN_YOYANO, $eda, $kbn, $t);
                    $this->kikan->updateJyokyoCancel($sise, $heya, $ymd, $kbn, $t);
                });
            $this->cnt['cancel']++;
        }
    }

    /**
     * 予約番号の採番（基幹 Web の新規予約と同じ部品）。失敗したら 1 秒待ってもう 1 回（現行 SaibanSet の呼び方）
     *
     * @return array{siyouy:int,yy:int,newno:int,yoyano:int,label:string}
     */
    private function saiban(BatchLog $log, bool $dry, int $today): array
    {
        if ($dry) {
            $siyouy = $this->kikan->saibanSiyouy();

            return ['siyouy' => $siyouy, 'yy' => $siyouy % 100, 'newno' => 0, 'yoyano' => 0, 'label' => '（dry-run のため未採番）'];
        }
        try {
            $no = $this->shinki->saiban($today);
        } catch (Throwable $e) {
            $log->warn('採番に失敗したので 1 秒待ってもう 1 回します：' . $e->getMessage());
            sleep(1);
            try {
                $no = $this->shinki->saiban($today);
            } catch (Throwable $e2) {
                throw new No090SaibanStopException($e2->getMessage(), 0, $e2);
            }
        }
        $yy = (int) substr($no, 0, 2);
        $newno = (int) substr($no, 2);
        // 申込（web_mousikomi.ynendo）には使用年の 4 けたを書く（現行のまま。予約共通は下 2 けた）
        $siyouy = $this->kikan->saibanSiyouy();

        return ['siyouy' => $siyouy, 'yy' => $yy, 'newno' => $newno, 'yoyano' => $yy * self::MIN_YOYANO + $newno, 'label' => $no];
    }

    /**
     * 予約詳細の開始・終了の時刻（現行 AddYoyakusyosai）
     * 部屋の時間区分が 2 なら運用条件の 2 組目、それ以外は 1 組目。運用条件が無ければ 9:00〜12:00／13:00〜17:00／18:00〜22:00。
     *
     * @return array{0:int,1:int}
     */
    private function jikan(string $sise, string $heya, string $h1, string $h2): array
    {
        $k = $this->kikan->heyaTimkbn($sise, $heya) === 2 ? 2 : 1;
        $u = $this->kikan->unyoJikan();
        $t = [
            'A' => [(int) ($u["asta{$k}"] ?? 900), (int) ($u["aend{$k}"] ?? 1200)],
            'P' => [(int) ($u["psta{$k}"] ?? 1300), (int) ($u["pend{$k}"] ?? 1700)],
            'N' => [(int) ($u["nsta{$k}"] ?? 1800), (int) ($u["nend{$k}"] ?? 2200)],
        ];
        [$sta, $end] = match ($h1) {
            'Z' => [$t['A'][0], $t['N'][1]],
            'A', 'P', 'N' => $t[$h1],
            default => [900, 2200],
        };
        if (isset($t[$h2])) {
            $end = $t[$h2][1];
        }

        return [$sta, $end];
    }

    /**
     * 空いているか（現行 ChkAkiProc と区分のループの判定）
     * 全日（Z）は 3 つとも空き。ほかは時間帯 1 が空き、かつ時間帯 2 が無いか空き。
     *
     * @param array{0:int,1:int,2:int} $j 午前・午後・夜の予約番号
     */
    private static function aki(array $j, string $h1, string $h2): bool
    {
        if ($h1 === 'Z') {
            return $j[0] === 0 && $j[1] === 0 && $j[2] === 0;
        }
        if (! isset(self::SLOT[$h1]) || $j[self::SLOT[$h1]] !== 0) {
            return false;
        }

        return $h2 === '' || (isset(self::SLOT[$h2]) && $j[self::SLOT[$h2]] === 0);
    }

    /** @return array{0:bool,1:bool,2:bool} 書く時間帯（全日は 3 つとも。ほかは時間帯 1 と 2） */
    private static function slots(string $h1, string $h2): array
    {
        if ($h1 === 'Z') {
            return [true, true, true];
        }
        $t = [false, false, false];
        foreach ([$h1, $h2] as $h) {
            if (isset(self::SLOT[$h])) {
                $t[self::SLOT[$h]] = true;
            }
        }

        return $t;
    }

    /** @param array<string, mixed> $m */
    private function saibanMail(array $m, string $webNo): string
    {
        $sise = trim((string) $m['sisecd']);

        return No090ResUpdateMail::saibanError($webNo, (int) $m['staymd'], trim((string) $m['timekb']),
            $this->kikan->shisetuName($sise), $this->kikan->heyaName($sise, trim((string) $m['heyacd'])));
    }

    /** 書き込み 1 つ。dry-run なら書かずにログに出す */
    private function write(BatchLog $log, bool $dry, string $what, callable $fn): void
    {
        if ($dry) {
            $log->info('（dry-run）' . $what);

            return;
        }
        $fn();
    }

    /** メール 1 通（宛先は WEBYOYAKU_BATCH_MAIL_TO。送るかどうかは WebMailer が WEBYOYAKU_MAIL_SEND で決める） */
    private function sendMail(BatchLog $log, bool $dry, string $body): void
    {
        $title = trim(explode("\r\n", $body)[1] ?? '');   // 2 行目＝「NG 発生警告」など
        if ($dry) {
            $log->info("（dry-run）メール「{$title}」を送る");

            return;
        }
        $to = (string) config('webyoyaku.batch_mail_to');
        if ($to === '') {
            $log->warn("メール「{$title}」の宛先（WEBYOYAKU_BATCH_MAIL_TO）が無いため送りません");

            return;
        }
        $this->mailer->send($to, No090ResUpdateMail::SUBJECT, $body);
        $log->info("メール「{$title}」を出しました（送るかどうかは WEBYOYAKU_MAIL_SEND）");
    }
}

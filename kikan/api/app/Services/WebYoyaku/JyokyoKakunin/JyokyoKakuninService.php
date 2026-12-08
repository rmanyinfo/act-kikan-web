<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\JyokyoKakunin;

use App\Repositories\WebYoyaku\JyokyoKakuninRepository;
use App\Repositories\WebYoyaku\KokyakuRepository;
use App\Services\WebYoyaku\Common\PrintHtml;
use App\Services\WebYoyaku\Common\WebMailer;
use App\Services\WebYoyaku\Common\WebMailText;
use App\Services\WebYoyaku\Common\WebSettings as WS;
use Illuminate\Support\Carbon;

/**
 * 予約状況確認・キャンセル申込（ログインが要る）
 *   No.125 ST0001 一覧（キャンセル・停止を選ぶ）   現行 shared/modules/actions/ST0001/default.php・ST0001.tpl・status/js/status.js
 *   No.126 ST0002 申込内容の確認                     現行 ST0002/default.php・ST0002.tpl
 *   No.127 ST0003 受付（ステータスを変え、指示を足し、メール） 現行 ST0003/default.php・ST0003.tpl
 *
 * 申込（web_mousikomi）・指示（web_siji）は Web予約 DB。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
 */
class JyokyoKakuninService
{
    /**
     * $TBL_STATUS：画面のステータス（web_mousikomi.ustatus。e・c は画面だけの値）
     *   e：開催日が過ぎた受付手続中、c：基幹で予約になった（mflg=1）受付手続中
     */
    public const STATUS = [
        'e' => '終了', '0' => '受付手続中', 'c' => '予約確定', '1' => 'キャンセル済',
        '2' => 'キャンセル手続中', '3' => 'キャンセル停止中', '9' => 'NG',
    ];

    public function __construct(
        private readonly JyokyoKakuninRepository $repo,
        private readonly KokyakuRepository $kokyaku,
        private readonly WebMailer $mailer,
    ) {
    }

    private function now(): int
    {
        return Carbon::now()->getTimestamp();
    }

    /** 申込を区別するキー（現行の assign_cancel[wentymd][wenthms][wno]） */
    public static function key(array $row): string
    {
        return (int) $row['wentymd'] . '-' . (int) $row['wenthms'] . '-' . (int) $row['wno'];
    }

    /**
     * No.125 一覧（現行 ST0001：開催日の新しい順）
     *   btn：assign＝「キャンセル」を出す（受付手続中・予約確定で、開催日が 2 週間より先）、stop＝「停止」を出す（キャンセル手続中）
     *
     * @return list<array<string, mixed>>
     */
    public function list(string $kokcd): array
    {
        $now = $this->now();
        $twoWeeks = (int) date('Ymd', strtotime('+2 week', $now));
        $out = [];
        foreach ($this->rows($kokcd, $now) as $r) {
            $btn = '';
            if ($r['status'] === '0' || $r['status'] === 'c') {
                // 開催日が 2 週間後の日まで（その日を含む）はキャンセルを出さない
                $btn = (int) $r['staymd'] > $twoWeeks ? 'assign' : '';
            } elseif ($r['status'] === '2') {
                $btn = 'stop';
            }
            $out[] = $this->view($r) + ['btn' => $btn];
        }

        return $out;
    }

    /**
     * No.126 確認の画面に出す行（現行 ST0002：選んだもののうち、キャンセルは受付手続中・予約確定、停止はキャンセル手続中だけ）
     *
     * @param list<string> $assign キー（キャンセル）
     * @param list<string> $stop   キー（停止）
     * @return list<array<string, mixed>>
     */
    public function confirm(string $kokcd, array $assign, array $stop): array
    {
        $out = [];
        foreach ($this->rows($kokcd, $this->now()) as $r) {
            $k = self::key($r);
            if (in_array($k, $assign, true) && ($r['status'] === '0' || $r['status'] === 'c')) {
                $out[] = $this->view($r) + ['kind' => 'キャンセル'];
            }
            if (in_array($k, $stop, true) && $r['status'] === '2') {
                $out[] = $this->view($r) + ['kind' => '停止'];
            }
        }

        return $out;
    }

    /**
     * No.127 受付（現行 ST0003）
     *
     * @param list<string>          $assign
     * @param list<string>          $stop
     * @param array<string, mixed>  $ad ログイン中の利用者（現行 $_SESSION['AD']）
     * @return 'ok'|'lock'
     */
    public function regist(array $assign, array $stop, array $ad): string
    {
        if ($this->kokyaku->isLockLogin()) {
            return 'lock';
        }
        $now = $this->now();
        $ymd = (int) date('Ymd', $now);
        $hms = (int) date('His', $now);
        $clientcd = (string) ($ad['uid'] ?? '');
        $clientname = (string) ($ad['name'] ?? '');
        $toAddress = (string) ($ad['email'] ?? '');

        // 送られてきたキーのうち、この利用者の申込にあるものだけ（現行は送られてきたまま指示を足していた。ほかの人の番号で指示が残らないように絞る）
        $mine = [];
        foreach ($this->repo->list($clientcd) as $r) {
            $mine[self::key($r)] = ['wentymd' => (int) $r['wentymd'], 'wenthms' => (int) $r['wenthms'], 'wno' => (int) $r['wno']];
        }
        $pick = static fn (array $keys): array => array_values(array_intersect_key($mine, array_flip($keys)));
        $assignKeys = $pick($assign);
        $stopKeys = $pick($stop);

        $this->repo->cancel($clientcd, $ymd, $hms, $assignKeys, $stopKeys);

        // メールの明細（開催日・区分・施設・部屋の順）
        $texts = ['assign' => ['', ''], 'stop' => ['', '']]; // [お客様向け, 管理者向け]
        $aSet = array_flip(array_map(self::key(...), $assignKeys));
        $sSet = array_flip(array_map(self::key(...), $stopKeys));
        foreach ($this->repo->listForMail($clientcd) as $r) {
            $k = self::key($r);
            foreach (['assign' => $aSet, 'stop' => $sSet] as $kind => $set) {
                if (isset($set[$k])) {
                    $texts[$kind][0] .= $this->mailLine($r, false);
                    $texts[$kind][1] .= $this->mailLine($r, true);
                }
            }
        }

        // 現行：選んだものが 1 つでもあり、利用者のメールアドレスがあるときだけ送る
        $stamp = $ymd . '-' . $hms;
        if ($assignKeys !== [] && $toAddress !== '') {
            $this->sendMails($toAddress, WebMailText::ASSIGN_CANCEL_MAIL_SUB,
                sprintf(WebMailText::ASSIGN_CANCEL_MAIL_MSG, $clientname, $stamp, $clientname, $clientcd, $texts['assign'][0]),
                sprintf(WebMailText::ASSIGN_CANCEL_MAIL_MSG_ADMIN, $stamp, $clientname, $clientcd, $texts['assign'][1]));
        }
        if ($stopKeys !== [] && $toAddress !== '') {
            $this->sendMails($toAddress, WebMailText::STOP_CANCEL_MAIL_SUB,
                sprintf(WebMailText::STOP_CANCEL_MAIL_MSG, $clientname, $stamp, $clientname, $clientcd, $texts['stop'][0]),
                sprintf(WebMailText::STOP_CANCEL_MAIL_MSG_ADMIN, $stamp, $clientname, $clientcd, $texts['stop'][1]));
        }

        return 'ok';
    }

    /**
     * 利用者の申込を読み、画面のステータスを決める（現行 ST0001・ST0002 の同じ処理）
     *   開催日が過ぎた受付手続中 → e（終了）、基幹で予約になった（mflg=1）受付手続中 → c（予約確定）
     *
     * @return list<array<string, mixed>>
     */
    private function rows(string $kokcd, int $now): array
    {
        $today = (int) date('Ymd', $now);
        $out = [];
        foreach ($this->repo->list($kokcd) as $r) {
            // CHAR の列は後ろが空白で埋まっている
            foreach (['sisecd', 'heyacd', 'siyouh1', 'siyouh2', 'ustatus', 'mflg'] as $c) {
                $r[$c] = trim((string) ($r[$c] ?? ''));
            }
            $status = $r['ustatus'];
            if ($today > (int) $r['staymd'] && $status === '0') {
                $status = 'e';
            } elseif ($r['mflg'] === '1' && $status === '0') {
                $status = 'c';
            }
            $r['status'] = $status;
            $out[] = $r;
        }

        return $out;
    }

    /** 1 行の表示（現行 ST0001.tpl・ST0002.tpl の列） */
    private function view(array $r): array
    {
        $t = strtotime((string) $r['staymd']);
        $dispcd = $r['sisecd'] . '-' . $r['heyacd'];
        $isSeminar = $dispcd === '0-0';

        return [
            'key' => self::key($r),
            'status' => $r['status'],
            'statusName' => self::STATUS[$r['status']] ?? '',
            // 現行 date_format:'%Y/%m/%e'（日は 1 桁なら前が空白）
            'date' => date('Y/m/', $t) . sprintf('%2d', (int) date('j', $t)),
            'week' => WS::WEEK_JP[(int) date('w', $t)],
            'apn' => WS::APN_MANAGE[$r['siyouh1'] . $r['siyouh2']] ?? '',
            'part' => $isSeminar ? '研修交流センター' : (WS::INST_PART[$r['sisecd']] ?? ''),
            'room' => $isSeminar ? '3Fセミナー室' : (WS::INST[$dispcd] ?? ''),
        ];
    }

    /** メールの明細 1 件（現行 ST0003。管理者向けは WEB申込番号に wno を付ける） */
    private function mailLine(array $r, bool $admin): string
    {
        $sisecd = trim((string) $r['sisecd']);
        $dispcd = $sisecd . '-' . trim((string) $r['heyacd']);
        $siyouh = trim((string) $r['siyouh1']) . trim((string) $r['siyouh2']);
        $t = strtotime((string) $r['staymd']);
        $webCd = $r['wentymd'] . '-' . $r['wenthms'] . ($admin ? '-' . $r['wno'] : '');
        $bookNo = substr((string) $r['ynendo'], -2) . sprintf('%05d', (int) $r['yrenbn']);

        return "\nWEB申込番号：" . $webCd
            . "\nご予約番号:" . $bookNo
            . "\n" . date('Y年m月d日', $t) . '（' . WS::WEEK_JP[(int) date('w', $t)] . '）'
            . '　　' . (WS::APN_MANAGE[$siyouh] ?? '') . '　' . (WS::INST_PART[$sisecd] ?? '') . '　' . (WS::INST[$dispcd] ?? '');
    }

    /** お客様・管理者・管理者のプリンターへ（既定は送らずログだけ） */
    private function sendMails(string $toAddress, string $subject, string $clientMsg, string $adminMsg): void
    {
        $this->mailer->send($toAddress, $subject, $clientMsg);
        $admin = (string) config('webyoyaku.admin_email');
        if ($admin !== '') {
            $this->mailer->send($admin, $subject, $adminMsg);
        }
        $print = (string) config('webyoyaku.admin_print_email');
        if ($print !== '') {
            // 現行 ST0003 の印刷用は、予約番号・詳細の行が無い押印欄だけ
            $this->mailer->sendHtml($print, $subject, PrintHtml::withBox($adminMsg, false));
        }
    }
}

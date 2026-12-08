<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Waribiki;

use App\Repositories\WebYoyaku\KensakuRepository;
use App\Repositories\WebYoyaku\KikanKokyakuRepository;
use App\Repositories\WebYoyaku\KokyakuRepository;
use App\Repositories\WebYoyaku\WaribikiRepository;
use App\Services\WebYoyaku\Common\HolydayCalendar;
use App\Services\WebYoyaku\Common\PrintHtml;
use App\Services\WebYoyaku\Common\WebMailer;
use App\Services\WebYoyaku\Common\WebMailText;
use App\Services\WebYoyaku\Common\WebSettings as WS;
use App\Services\WebYoyaku\Moushikomi\MoushikomiSettings as MS;
use Illuminate\Support\Carbon;

/**
 * 直前割引予約（31〜35音楽セミナー室。部屋は選ばず、日・区分ごとの空き室数から申し込む。ログインが要る）
 *   No.103 DC0001        希望日・時間帯選択      現行 shared/modules/actions/DC0001/default.php・DC0001.tpl
 *   No.104 DC0001_detail ご利用内容詳細設定      現行 DC0001/detail.php・DC0001_detail.tpl
 *   No.105 DC0001_item   備品入力                現行 DC0001/item.php・DC0001_item.tpl（画面だけで持つ）
 *   No.107 DC0003        申請完了・No.108 DC0003_error  現行 DC0003/default.php・DC0003.tpl・DC0003_error.tpl
 *   （No.106 DC0002 申請確認は、今の画面の流れからは呼ばれないので作らない）
 *
 * 空き室数（web_akisuu）・申込（web_mousikomi）・指示（web_siji）は Web予約 DB。顧客（m_kokyaku）は基幹 DB を読むだけ。
 * 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
 */
class WaribikiService
{
    /** 区分 → 現行の表示 */
    private const APN_JP = ['A' => '午前', 'P' => '午後', 'N' => '夜間'];

    /** 区分 → web_akisuu の列 */
    private const CNT = ['A' => 'acnt', 'P' => 'pcnt', 'N' => 'ncnt'];

    /** $TBL_TARGET：入場対象 */
    public const TARGET = [0 => '', 1 => '一般公開', 2 => '関係者のみ'];

    /** $TBL_IS_THERE：あり・なし */
    public const IS_THERE = [0 => '', 1 => 'あり', 2 => 'なし'];

    /** $TBL_BAGGAGE：事前荷物 */
    public const BAGGAGE = ['0', '1', '2', '3'];

    public function __construct(
        private readonly KensakuRepository $web,
        private readonly HolydayCalendar $cal,
        private readonly KokyakuRepository $kokyaku,
        private readonly KikanKokyakuRepository $kikan,
        private readonly WaribikiRepository $repo,
        private readonly WebMailer $mailer,
    ) {
    }

    private function now(): int
    {
        return Carbon::now()->getTimestamp();
    }

    // ───────────────────────── No.103 DC0001 ─────────────────────────

    /**
     * 空き室数の表（現行 DC0001.tpl：web_akisuu の先頭 8 日）
     *   当日は全部 ×、翌日は 21 時を過ぎたら全部 ×、空き数 0 も ×（チェックを出さない）
     *
     * @return array{rows: list<array<string, mixed>>, now: array<string, mixed>}
     */
    public function dc0001(): array
    {
        $now = $this->now();
        $today = date('Ymd', $now);
        $tomorrow = date('Ymd', $now + 24 * 60 * 60);
        $late = (int) date('H', $now) >= 21;
        $holy = array_flip($this->cal->holydays());

        $rows = [];
        foreach ($this->web->akisuuList() as $i => $row) {
            if ($i >= 8) {
                break;
            }
            $ymd = (string) $row['taiymd'];
            $t = strtotime($ymd);
            $closed = $ymd === $today || ($ymd === $tomorrow && $late);
            $rows[] = [
                'taiymd' => $ymd,
                'm' => (int) date('n', $t), 'd' => (int) date('d', $t), 'w' => (int) date('w', $t),
                'holyday' => isset($holy[$ymd]),
                'closed' => $closed,
                // 区分ごとにチェックを出すか（空き数が 1 以上）
                'can' => ['A' => (int) ($row['acnt'] ?? 0) > 0, 'P' => (int) ($row['pcnt'] ?? 0) > 0, 'N' => (int) ($row['ncnt'] ?? 0) > 0],
            ];
        }

        return ['rows' => $rows, 'now' => $this->nowInfo($now)];
    }

    /** 画面の右上などの「今」（現行 $smarty.now） */
    private function nowInfo(int $t): array
    {
        return ['y' => (int) date('Y', $t), 'm' => (int) date('n', $t), 'd' => (int) date('j', $t),
            'h' => date('H', $t), 'i' => date('i', $t), 'w' => (int) date('w', $t)];
    }

    // ───────────────────────── No.104 DC0001_detail ─────────────────────────

    /**
     * 詳細設定の画面の材料（現行 DC0001/detail.php）
     *   日ごとに、選んだ区分の組み合わせで枠の種類を決める（研修交流センターと同じ組み合わせ：MS::kinds）
     *   ご利用目的は「音楽活動」「各種練習」だけ選べる（現行 DC0001_detail.tpl の disabled）
     *
     * @param list<string>                  $taiymds 画面に出ていた日（現行の hidden taiymd[]）
     * @param array<string, list<string>>   $sel     日 => 選んだ区分（A・P・N）
     * @return array{boxes: list<array<string, mixed>>, options: array, actions: list<array<string, mixed>>, msg: string}
     */
    public function dc0001Detail(array $taiymds, array $sel): array
    {
        $holy = array_flip($this->cal->holydays());
        $boxes = [];
        foreach ($taiymds as $ymd) {
            $apns = $sel[$ymd] ?? [];
            $kinds = MS::kinds(in_array('A', $apns, true), in_array('P', $apns, true), in_array('N', $apns, true));
            $t = strtotime($ymd);
            foreach ($kinds as $apn => [$kind, , $opt]) {
                $boxes[] = [
                    'taiymd' => $ymd, 'apn' => $apn, 'kind' => $kind, 'opt' => $opt,
                    'endDef' => MS::END_TIME[$apn],
                    'holyday' => isset($holy[$ymd]),
                    'y' => (int) date('Y', $t), 'm' => (int) date('m', $t), 'd' => (int) date('d', $t), 'w' => (int) date('w', $t),
                ];
            }
        }
        $actions = [];
        foreach (MS::ACTION_NAME as $key => $name) {
            $actions[] = ['key' => $key, 'name' => $name, 'enabled' => $key === 1 || $key === 2];
        }

        return [
            'boxes' => $boxes,
            'options' => MS::allOptions(),
            'actions' => $actions,
            // 現行：選んだ区分が 1 つも無ければ DC0001 に戻して出す文言
            'msg' => $boxes === [] ? '室数の予約はございません。' : '',
        ];
    }

    // ───────────────────────── No.107 DC0003 ─────────────────────────

    /**
     * 申請を受け付ける（現行 DC0003/default.php を上から順に写した）
     *
     * @param array<string, mixed> $val 現行の $p->val と同じ形（taiymd[]、acnt[日]、comming[日][区分]、reg_target[日][区分] …）
     * @param array<string, mixed> $ad  ログイン中の利用者（現行 $_SESSION['AD']）
     * @return array{result: 'ok'|'error'|'msg'|'lock', emsg?: list<string>, msg?: string}
     *   error：空きが無くなっていた（DC0003_error）、msg：区分が 1 つも無い（DC0003 に「申請が出来ませんでした」）、lock：受付休止
     */
    public function dc0003(array $val, array $ad): array
    {
        $now = $this->now();
        $clientcd = (string) ($ad['uid'] ?? '');

        // 管理者向けメールに使う住所・代表者名・担当者名（基幹 DB の m_kokyaku。現行 DC0003 は renkj_1 を使っていた）
        $result = $this->kikan->find($clientcd) ?? [];
        $address = ($result['kokpst'] ?? '') . ($result['addr1'] ?? '') . ($result['addr2'] ?? '') . ($result['addr3'] ?? '') . ($result['addr4'] ?? '');
        $represent = (string) ($result['daikj'] ?? '');
        $obligation = (string) ($result['renkj_1'] ?? '');
        $actionName = MS::ACTION_NAME[(int) ($val['action_name'] ?? 0)] ?? '';

        // ログインオンオフデータ
        if ($this->kokyaku->isLockLogin()) {
            return ['result' => 'lock'];
        }

        $taiymds = $this->taiymds($val);
        $on = fn (string $apn, string $ymd): bool => (bool) $this->v($val, self::CNT[$apn], $ymd);

        // 明細の文（メールの本文に入れる）と、web_mousikomi に入れる行
        $str = 'ご利用目的：' . ($actionName !== '' ? $actionName : '') . "\n\n";
        $insTable = [];
        foreach ($taiymds as $ymd) {
            foreach (['A', 'P', 'N'] as $apn) {
                if (! $on($apn, $ymd)) {
                    continue;
                }
                [$s, $row] = $this->detailOf($val, $ymd, $apn);
                $str .= $s;
                $insTable[$ymd][$apn] = $row;
            }
        }
        if ($insTable === []) {
            return ['result' => 'msg', 'msg' => '室数の予約はございません。'];
        }

        $clientname = (string) ($ad['name'] ?? '');
        $clientnamej = (string) ($ad['namej'] ?? '');
        $toAddress = (string) ($ad['email'] ?? '');
        $toAddress2 = is_scalar($val['email2'] ?? null) ? (string) $val['email2'] : '';
        $toTel = (string) ($ad['tel'] ?? '');
        $ymdNow = date('Ymd', $now);
        $hms = date('His', $now);
        $webcd = sprintf('%08d', $ymdNow) . '-' . sprintf('%06d', $hms);

        $rows = [];
        $wno = 0;
        foreach ($insTable as $date => $byApn) {
            foreach ($byApn as $apn => $v) {
                $wno++;
                $rows[] = $v + [
                    'wentymd' => (int) $ymdNow, 'wenthms' => (int) $hms, 'wno' => $wno, 'kokcd' => $clientcd,
                    'kokkj' => $clientnamej, 'kokkn' => $clientname, 'mail1' => $toAddress, 'mail2' => $toAddress2, 'daitel' => $toTel,
                    'staymd' => (int) $date, 'youbcd' => (int) date('w', strtotime((string) $date)), 'siyouh1' => $apn,
                ];
            }
        }
        // 空き室数を減らす日（選んだ区分の数だけ 1 ずつ）
        $decs = [];
        foreach ($taiymds as $ymd) {
            $d = ['taiymd' => (int) $ymd, 'a' => $on('A', $ymd) ? 1 : 0, 'p' => $on('P', $ymd) ? 1 : 0, 'n' => $on('N', $ymd) ? 1 : 0];
            if ($d['a'] + $d['p'] + $d['n'] > 0) {
                $decs[] = $d;
            }
        }

        // 表をロックしてから、空きがまだあるかを確かめて書く（現行 checkFormdata::DC0003_check）
        $emsg = $this->repo->regist(
            fn (array $akisuu): array => $this->check($taiymds, $on, $akisuu),
            ['entymd' => (int) $ymdNow, 'enthms' => (int) $hms, 'wentymd' => (int) $ymdNow, 'wenthms' => (int) $hms, 'kokcd' => $clientcd],
            $rows,
            $decs,
        );
        if ($emsg !== []) {
            return ['result' => 'error', 'emsg' => $emsg];
        }

        $this->sendMails($clientname, $clientcd, $clientnamej, $address, $represent, $obligation, $toAddress, $toAddress2, $toTel, $webcd, $str);

        return ['result' => 'ok'];
    }

    /** 送られてきた日の一覧（現行の hidden taiymd[]。8 桁の数字だけ） @return list<string> */
    private function taiymds(array $val): array
    {
        $out = [];
        foreach ((array) ($val['taiymd'] ?? []) as $d) {
            if (is_scalar($d) && preg_match('/^\d{8}$/', (string) $d) && ! in_array((string) $d, $out, true)) {
                $out[] = (string) $d;
            }
        }

        return $out;
    }

    /** $p->val[キー][日][区分]（区分の無いもの acnt などは [キー][日]） */
    private function v(array $val, string $key, string $ymd, ?string $apn = null): mixed
    {
        $x = $val[$key][$ymd] ?? null;
        if ($apn !== null) {
            $x = is_array($x) ? ($x[$apn] ?? null) : null;
        }

        return is_scalar($x) ? $x : null;
    }

    /**
     * 1 つの区分の明細の文と、web_mousikomi の列（現行 DC0003 の「午前」「午後」「夜間」の 3 つの同じ処理を 1 つにした）
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function detailOf(array $val, string $ymd, string $apn): array
    {
        $g = fn (string $key) => $this->v($val, $key, $ymd, $apn);
        $isEmpty = static fn (mixed $x): bool => $x === null || trim((string) $x) === '';
        $hm = static fn (mixed $x): string => number_format(((float) (is_numeric($x) ? $x : 0)) / 100, 2, ':', '');
        $num = static fn (mixed $x): int => (int) (is_numeric($x) ? $x : 0);

        $ins = [];
        $str = date('Y年m月d日', strtotime($ymd));
        $str .= '（' . WS::WEEK_JP[(int) date('w', strtotime($ymd))] . '）';
        $str .= '　　' . self::APN_JP[$apn] . "\n";
        $str .= '催事名称　';
        $ins['ename'] = (string) ($g('ename') ?? '');
        $ins['eflg'] = '0'; // 部屋看板提示の有無
        if ($isEmpty($g('ename'))) {
            $str .= "なし\n";
            $str .= "　催事名称掲示希望　なし\n";
        } else {
            $str .= $g('ename') . "\n";
            $str .= "　催事名称掲示希望　あり\n";
            if ((bool) $g('isenamedsp')) {
                $str .= "　部屋看板掲示希望　あり\n";
                $ins['eflg'] = '1';
            } else {
                $str .= "　部屋看板掲示希望　なし\n";
            }
        }
        $ins['nflg'] = '0'; // ご利用時間掲示希望
        if ((bool) $g('comming')) {
            $str .= 'ご来館時間　' . $hm($g('comming')) . '　';
            $str .= 'ご利用時間　' . $hm($g('start')) . '～' . $hm($g('end')) . '　';
            $str .= 'ご退館時間　' . $hm($g('leave')) . "　\n";
            if ((bool) $g('isdsp')) {
                $str .= "　ご利用時間掲示希望　あり\n";
                $ins['nflg'] = '1';
            } else {
                $str .= "　ご利用時間掲示希望　なし\n";
            }
        }

        $r = fn (string $k) => $g('reg_' . $k);
        $str .= '入場対象　' . (self::TARGET[$num($r('target'))] ?? '') . '　　';
        $str .= '利用人数　' . $r('attend') . '名　　';
        $str .= '入場料　' . $r('fee') . "円\n";
        $str .= 'レイアウト変更　' . (self::IS_THERE[$num($r('layout'))] ?? '') . '　　';
        $str .= '飲食　' . (self::IS_THERE[$num($r('food'))] ?? '') . '　　';
        $str .= '事前荷物　' . $r('baggage') . "個\n";
        // 数の列は integer。現行は値をそのまま SQL に書いていた（画面で数字か確かめている）
        $ins['target'] = $r('target');
        $ins['attend'] = $r('attend');
        $ins['fee'] = $r('fee');
        $ins['layout'] = $r('layout');
        $ins['food'] = $r('food');
        $ins['baggage'] = $r('baggage');
        $ins['atime'] = (bool) $g('comming') ? $g('comming') : 0;
        $ins['stime'] = (bool) $g('start') ? $g('start') : 0;
        $ins['etime'] = (bool) $g('end') ? $g('end') : 0;
        $ins['ltime'] = (bool) $g('leave') ? $g('leave') : 0;

        $ins['piano'] = '0';
        $str .= 'ピアノ使用　';
        if ((bool) $g('piano')) {
            $str .= 'あり';
            $ins['piano'] = '1';
        } else {
            $str .= 'なし';
        }
        $str .= "\n";
        $str .= 'その他備品';
        // 今の備品入力の画面にあるのは 譜面台・シンセサイザー・チェロいす・バスいす・その他ご要望。ほかは現行の処理に残っていたもの
        $ins['fcnt'] = '0';
        if ((bool) $r('isfcnt')) {
            $str .= '　譜面台' . $r('fcnt') . '台';
            $ins['fcnt'] = $r('fcnt');
        }
        $flag = function (string $key, string $label) use ($r, &$str, &$ins): void {
            $ins[$key] = '0';
            if ((bool) $r($key)) {
                $str .= $label;
                $ins[$key] = '1';
            }
        };
        $flag('syn', '　シンセサイザー');
        $ins['per'] = '0';
        $ins['pname'] = '';
        if ((bool) $r('per')) {
            $str .= '　各種打楽器（' . $r('pname') . '）';
            $ins['per'] = '1';
            $ins['pname'] = (string) $r('pname');
        }
        $flag('bamp', '　ベースアンプ');
        $flag('gamp', '　ギターアンプ');
        $flag('mamp', '　移動アンプ');
        $flag('mixer', '　ミキサー');
        $ins['mcnt'] = '0';
        if ((bool) $r('ismcnt')) {
            $str .= '　マイクロホン';
            $ins['mcnt'] = '1';
        }
        $flag('isetc', '　映像設備セットC（小型プロジェクター、移動スクリーン）');
        $flag('isetd', '　映像設備セットD（ビデオ・DVD映像再生装置、33インチモニターテレビ）');
        $ins['cellochaircnt'] = '0';
        if ((bool) $r('cellochair')) {
            $str .= '　チェロいす' . $r('cellochaircnt') . '脚';
            $ins['cellochaircnt'] = $r('cellochaircnt');
        }
        $ins['basschaircnt'] = '0';
        if ((bool) $r('basschair')) {
            $str .= '　バスいす' . $r('basschaircnt') . '脚';
            $ins['basschaircnt'] = $r('basschaircnt');
        }
        $str .= "\n";
        $str .= 'その他ご要望：';
        $ins['memo'] = '';
        if ((bool) $r('memo')) {
            $str .= $r('memo');
            $ins['memo'] = (string) $r('memo');
        }
        $str .= "\n\n";

        return [$str, $ins];
    }

    /**
     * 空きがまだあるか（現行 checkFormdata::DC0003_check。表をロックしたあとに読む）
     *
     * @param list<string>                     $taiymds
     * @param callable(string, string): bool   $on      区分・日 → 選んだか
     * @param list<array<string, mixed>>       $akisuu  web_akisuu の全行
     * @return list<string> 文言（1 つでもあれば受け付けない）
     */
    private function check(array $taiymds, callable $on, array $akisuu): array
    {
        $rows = [];
        foreach ($akisuu as $row) {
            $rows[(string) $row['taiymd']] = $row;
        }
        $msg = [];
        foreach ($taiymds as $ymd) {
            $disp = date('Y年m月d日', strtotime($ymd));
            if (! isset($rows[$ymd])) {
                $msg[] = $disp . 'はすでに予約できません。';
            }
            foreach (self::CNT as $apn => $col) {
                if ($on($apn, $ymd) && ! (int) ($rows[$ymd][$col] ?? 0)) {
                    $msg[] = $disp . 'の' . self::APN_JP[$apn] . 'はすでに予約できません。';
                }
            }
        }

        return $msg;
    }

    /** お客様・管理者・管理者のプリンターへ（現行 DC0003 の後半。既定は送らずログだけ） */
    private function sendMails(string $clientname, string $clientcd, string $clientnamej, string $address, string $represent,
        string $obligation, string $toAddress, string $toAddress2, string $toTel, string $webcd, string $str): void
    {
        $mailMsg = sprintf(WebMailText::REQUEST_MAIL_MSG, $clientname, $str);
        if ($toAddress !== '') {
            $this->mailer->send($toAddress, WebMailText::REQUEST_MAIL_SUB, $mailMsg);
        }
        if ($toAddress2 !== '') {
            $this->mailer->send($toAddress2, WebMailText::REQUEST_MAIL_SUB, $mailMsg);
        }
        $adminMsg = sprintf(WebMailText::RECIEVE_MAIL_MSG, $webcd, $clientcd, $clientnamej, $address, $represent, $obligation, $toAddress, $toAddress2, $toTel, $str);
        $admin = (string) config('webyoyaku.admin_email');
        if ($admin !== '') {
            $this->mailer->send($admin, WebMailText::RECIEVE_MAIL_SUB, $adminMsg);
        }
        $print = (string) config('webyoyaku.admin_print_email');
        if ($print !== '') {
            $this->mailer->sendHtml($print, WebMailText::RECIEVE_MAIL_SUB, PrintHtml::withBox($adminMsg, true));
        }
    }
}

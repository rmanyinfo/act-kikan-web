<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Kanri;

use App\Repositories\WebYoyaku\No133KanriRepository;
use App\Services\WebYoyaku\Common\WebMailer;
use App\Services\WebYoyaku\Common\WebSettings as WS;
use App\Services\WebYoyaku\Kanri\No133KanriSettings as KS;
use App\Services\WebYoyaku\Kanri\No136KanriMailText as MT;

/**
 * No.133〜137 Web管理（職員用。Web申込を見て、確定・キャンセルのメールを送り、ステータスを変える）
 *   No.133 MN0001        ログイン                 現行 manage/index.php → shared/modules/actions/MN0001/auth.php・checkFormdata::MN0001_auth
 *   No.134 MN0002        予約一覧・受付休止        現行 MN0002/default.php・MN0002.tpl
 *   No.135 MN0002_select 処理選択                  現行 MN0002/select.php・MN0002_select.tpl
 *   No.136 MN0003        確定配信・キャンセル配信  現行 MN0003/default.php・MN0003.tpl、キャン中停止 MN0003/stopcan.php
 *   No.137 MN0004        配信完了                  現行 MN0004/default.php・MN0004.tpl
 *
 * どれも Web予約 DB（tbl_manage・web_mousikomi・web_siji・web_kokyaku）。基幹 DB は使わない。
 * 現行の処理の順・文言・メールの文の組み立ては、そのまま写した（くせも残した。docs/web予約/画面/No133-137_Web管理.md）。
 * 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
 */
class No133KanriService
{
    public function __construct(
        private readonly No133KanriRepository $repo,
        private readonly WebMailer $mailer,
    ) {
    }

    /**
     * No.133 ログインの確かめ（現行 checkFormdata::MN0001_auth。返す値も現行と同じ）
     *   '3' よい、'2' ID・パスワードが無い・違う、'1' その ID のパスワードがまだ無い
     *   パスワードは暗号にしていない（現行のまま）。大文字・小文字は区別しない（現行は両方を小文字にして比べていた）
     *
     * @return array{0: string, 1: string} [結果, mid]
     */
    public function auth(string $uid, string $password): array
    {
        $uid = trim($uid);
        $password = trim(strtolower($password));
        $row = null;
        foreach ($this->repo->manageAll() as $r) {
            if ((string) $r['mid'] === $uid) {
                $row = $r;
            }
        }
        if ($row === null) {
            return ['2', ''];
        }
        if (trim((string) ($row['pass'] ?? '')) === '') {
            return ['1', ''];
        }
        if ($password !== trim(strtolower((string) $row['pass']))) {
            return ['2', ''];
        }

        return ['3', (string) $row['mid']];
    }

    /** No.134 受付休止（true）・受付休止解除（false）。案内の URL も一緒に書く（現行のまま） */
    public function lock(bool $lock, string $guidelink): void
    {
        $this->repo->updateLock($lock, $guidelink);
    }

    /**
     * No.134 予約一覧（検索）と、受付休止中か・休止時の案内の URL
     *
     * @param array<string, string> $val 現行の $p->val（wentfrom・wentto・ustatus・kokcd・staymdfrom・staymdto）
     * @return array{rows: list<array<string, mixed>>, islocklogin: bool, guidelink: string, statuses: list<array{value: string, label: string}>}
     */
    public function list(array $val, int $now): array
    {
        $rows = array_map(fn ($r) => $this->view($this->status($r, $now), true), $this->repo->search(self::listParams($val, $now)));
        $manage = $this->repo->manageAll();
        $lock = false;
        foreach ($manage as $m) {
            if ($m['islocklogin'] === true || $m['islocklogin'] === 't' || $m['islocklogin'] === 1) {
                $lock = true;
            }
        }
        $statuses = [];
        foreach (KS::STATUS_MANAGE_D as $k => $v) {
            $statuses[] = ['value' => (string) $k, 'label' => $v];
        }

        return [
            'rows' => $rows,
            'islocklogin' => $lock,
            // 現行：db_getRow で 1 行目の guidelink
            'guidelink' => (string) ($manage[0]['guidelink'] ?? ''),
            'statuses' => $statuses,
        ];
    }

    /**
     * 現行 MN0002/default.php の WHERE の組み立てを、SQL（web_mousikomi_ReadSearch.sql）に渡す値にしたもの
     *   申込番号：開始は後ろを 0 で埋めて 14 桁、終了は 8 桁なら 235959 を足し、それ以外は 0 で埋める
     *   開催日：「/」を消して後ろを 0 で埋め、先頭 8 桁（2026/1/5 → 20261500。現行のまま）
     *   ステータス：e 終了＝開催日が今日より前の受付手続中、a 受付手続中＝今日以降で mflg が 1 でない、c 予約確定＝今日以降で mflg が 1
     *
     * @param array<string, string> $val
     * @return array<string, int|string>
     */
    public static function listParams(array $val, int $now): array
    {
        $ymd = (int) date('Ymd', $now);
        $p = [
            'wf_on' => 0, 'wf_ymd' => 0, 'wf_hms' => 0, 'wf_ymd1' => 0,
            'wt_on' => 0, 'wt_ymd' => 0, 'wt_hms' => 0, 'wt_ymd1' => 0,
            'e_on' => 0, 'e_ymd' => $ymd, 'a_on' => 0, 'a_ymd' => $ymd, 'c_on' => 0, 'c_ymd' => $ymd,
            'us_on' => 0, 'us_val' => 0, 'kok_on' => 0, 'kok_like' => '',
            'sf_on' => 0, 'sf_ymd' => 0, 'st_on' => 0, 'st_ymd' => 0,
        ];
        $wentfrom = $val['wentfrom'] ?? '';
        if (trim($wentfrom) !== '') {
            $s = $wentfrom . '00000000000000';
            $p['wf_on'] = 1;
            $p['wf_ymd'] = self::intval(substr($s, 0, 8));
            $p['wf_hms'] = self::intval(substr($s, 8, 6));
            $p['wf_ymd1'] = $p['wf_ymd'] + 1;
        }
        $wentto = $val['wentto'] ?? '';
        if (trim($wentto) !== '') {
            $s = mb_strlen($wentto) === 8 ? $wentto . '235959' : $wentto . '00000000000000';
            $p['wt_on'] = 1;
            $p['wt_ymd'] = self::intval(substr($s, 0, 8));
            $p['wt_hms'] = self::intval(substr($s, 8, 6));
            $p['wt_ymd1'] = $p['wt_ymd'] - 1;
        }
        $ustatus = $val['ustatus'] ?? '';
        if (trim($ustatus) !== '' && $ustatus !== 'all') {
            $p['us_on'] = 1;
            if ($ustatus === 'e') {
                $p['e_on'] = 1;
            } elseif ($ustatus === 'a') {
                $p['a_on'] = 1;
            } elseif ($ustatus === 'c') {
                $p['c_on'] = 1;
            }
            $p['us_val'] = in_array($ustatus, ['e', 'a', 'c'], true) ? 0 : self::intval($ustatus);
        }
        $kokcd = $val['kokcd'] ?? '';
        if (trim($kokcd) !== '') {
            $p['kok_on'] = 1;
            $p['kok_like'] = $kokcd . '%';
        }
        foreach (['staymdfrom' => 'sf', 'staymdto' => 'st'] as $key => $pre) {
            $v = $val[$key] ?? '';
            if (trim($v) !== '') {
                $p[$pre . '_on'] = 1;
                $p[$pre . '_ymd'] = self::intval(substr(str_replace('/', '', $v) . '00000000', 0, 8));
            }
        }

        return $p;
    }

    /**
     * No.135 処理選択（申込 1 件）
     *
     * @return array{rows: list<array<string, mixed>>, kokkj: string, status: string}
     */
    public function select(int $wentymd, int $wenthms, int $wno, int $now): array
    {
        $rows = [];
        $last = null;
        foreach ($this->repo->readOne($wentymd, $wenthms, $wno) as $r) {
            $last = $this->status($r, $now);
            $rows[] = $this->view($last, false);
        }

        // 「キャン中停止」は、最後の行のステータスがキャン手続中（2）・キャン停止中（3）のときだけ押せる（無ければ押せない）
        return ['rows' => $rows, 'kokkj' => (string) ($last['kokkj'] ?? ''), 'status' => (string) ($last['status'] ?? '')];
    }

    /**
     * No.136 キャン中停止（現行 MN0003/stopcan.php）
     *   ステータスを受付手続中（0）に戻し、mail なら利用者（mail1_1）と管理者に「キャンセル停止完了」のメール
     *   メールのステータスは、戻したあとの表示（終了・予約確定・受付手続中）
     */
    public function stopCancel(int $wentymd, int $wenthms, int $wno, bool $mail, int $now): void
    {
        $siji = $this->repo->sijiStopCancel($wentymd, $wenthms, $wno);
        $val = $this->repo->readOne($wentymd, $wenthms, $wno)[0] ?? null;
        if ($val === null) {
            return;
        }
        $ymd = (int) date('Ymd', $now);
        $ustatus = 'a';
        if ((int) $val['staymd'] < $ymd) {
            $ustatus = 'e';
        } elseif ((string) $val['mflg'] === '1') {
            $ustatus = 'c';
        }

        $this->repo->stopCancel($wentymd, $wenthms, $wno);
        if (! $mail) {
            return;
        }

        $sijiCd = $siji ? $siji['entymd'] . '-' . $siji['enthms'] : '';
        $dispymd = date('Y年m月d日', strtotime((string) $val['staymd']));
        // 現行のまま：曜日は開催日ではなく申込日（wentymd）から出していた
        $dispymd .= '（' . WS::WEEK_JP[(int) date('w', strtotime((string) $wentymd))] . '）';
        $dispcd = $val['sisecd'] . '-' . $val['heyacd'];
        $siyouh = $val['siyouh1'] . $val['siyouh2'];
        $text = $dispymd . '　　' . (WS::APN_MANAGE[$siyouh] ?? '') . '　' . (WS::INST_PART[$val['sisecd']] ?? '') . '　' . (WS::INST[$dispcd] ?? '');
        if (self::truthy($val['detailtxt'] ?? null)) {
            $text = (string) $val['detailtxt'];
        }
        $msg = sprintf(MT::MNG_STOP_CANCEL_MAIL_MSG, $val['kokkj'] ?? '', $sijiCd, $val['kokcd'] ?? '',
            $wentymd . '-' . $wenthms, self::bookNo($val), $text, KS::STATUS_MANAGE_D[$ustatus]);

        $to = (string) ($val['mail1_1'] ?? '');
        if ($to !== '') {
            $this->mailer->send($to, MT::MNG_STOP_CANCEL_MAIL_SUB, $msg);
        }
        // 現行は管理者へは失敗したら 10 秒おきに 10 回まで送り直していた（送るのを有効にするときに合わせる）
        $admin = (string) config('webyoyaku.admin_email');
        if ($admin !== '') {
            $this->mailer->send($admin, MT::MNG_STOP_CANCEL_MAIL_SUB, $msg);
        }
    }

    /**
     * No.136 確定配信（regs）・キャンセル配信の画面の材料（現行 MN0003/default.php を上から順に写した）
     *   同じ申込番号の全部の連番を連番の大きい順に回し、メールの明細（$str）をつなげていく。画面に出すのは選んだ連番だけ
     *
     * @return array{rows: list<array<string, mixed>>, kokkj: string, email1: string, sub: string, mail: string,
     *               within2week_mail: string, within2mon_mail: string, outof2mon_mail: string}|null
     */
    public function haisinInit(int $wentymd, int $wenthms, int $wno, bool $regs, int $now): ?array
    {
        $results = $this->repo->readHaisin($wentymd, $wenthms);
        $siji = $this->repo->sijiHaisin($wentymd, $wenthms, $wno);
        $mousikomiNo = $siji ? $siji['entymd'] . '-' . $siji['enthms'] : '';

        $hit = null;
        $str = '';
        foreach ($results as $val) {
            $val = $this->status($val, $now);
            $went = sprintf('%08d', (int) $val['wentymd']) . '-' . sprintf('%06d', (int) $val['wenthms']);
            $bookNo = self::bookNo($val);
            $t = strtotime((string) $val['staymd']);
            $head = date('Y年m月j日', $t) . '（' . WS::WEEK_JP[(int) date('w', $t)] . '）'
                . '　　' . (WS::APN_MANAGE[$val['siyouh1']] ?? '') . '　' . (WS::APN_MANAGE[$val['siyouh2']] ?? '') . '　'
                . (WS::INST_PART[$val['sisecd']] ?? '') . '　';

            if ((string) $val['cflg'] === '1') {
                // 直前割引
                $str .= $head . "\n";
                if ($regs) {
                    $str .= self::waribikiDetail($val);
                }
            } elseif ($regs) {
                if ($wno === (int) $val['wno']) {
                    $str .= (string) ($val['detailtxt'] ?? '');
                }
            } else {
                // 現行のまま：連番 1 を選んだときは全部の連番の行をつなげ、それ以外はその行だけ
                if ($wno === 1) {
                    $str .= $head;
                } else {
                    $str = $head;
                }
                $str .= (WS::INST[$val['sisecd'] . '-' . $val['heyacd']] ?? '') . "　\n";
            }

            $kokkj = (string) ($val['kokkj'] ?? '');
            $kokcd = (string) ($val['kokcd'] ?? '');
            $mail = $regs
                ? sprintf(MT::REGIST_MAIL_MSG, $kokkj, $went, $kokkj, $kokcd, $bookNo, $str)
                : sprintf(MT::CANCEL_MAIL_MSG, $kokkj, $mousikomiNo, $kokkj, $kokcd, $went, $bookNo, $str);

            if ((int) $val['wno'] === $wno) {
                $hit = [
                    'rows' => [$this->view($val, false)],
                    'kokkj' => $kokkj,
                    'email1' => (string) ($val['mail1_1'] ?? ''),
                    'sub' => $regs ? MT::REGIST_MAIL_SUB : MT::CANCEL_MAIL_SUB,
                    'mail' => $mail,
                    'within2week_mail' => $regs ? sprintf(MT::WITHIN2WEEK_MAIL_MSG, $kokkj, $went, $kokkj, $kokcd, $bookNo, $str) : '',
                    'within2mon_mail' => $regs ? sprintf(MT::WITHIN2MON_MAIL_MSG, $kokkj, $went, $kokkj, $kokcd, $bookNo, $str) : '',
                    'outof2mon_mail' => $regs ? sprintf(MT::OUTOF2MON_MAIL_MSG, $kokkj, $went, $kokkj, $kokcd, $bookNo, $str) : '',
                ];
            }
        }

        return $hit;
    }

    /**
     * No.137 配信（現行 MN0004/default.php）
     *   画面で書いたメールを、チェックしたアドレス（1・2）と管理者へ送り、ステータスを変える
     *   btn が「キャンセル配信」なら CAN（ustatus 1）、それ以外は確定（ustatus 0）。どちらも mflg を 1 にする
     *
     * @param array{email1: string, email2: string, isemail: list<string>, title: string, message: string, btn: string} $in
     * @return array{rows: list<array<string, mixed>>, kokkj: string}
     */
    public function haisin(int $wentymd, int $wenthms, int $wno, bool $all, array $in, int $now): array
    {
        $cancel = $in['btn'] === 'キャンセル配信';
        $ymd = (int) date('Ymd', $now);

        // 現行は画面に出す行を読んでから書き換えていた（表示のステータスは、書き換えたあとのものを作って出す）
        $rows = [];
        $kokkj = '';
        foreach ($this->repo->readKanryo($wentymd, $wenthms, $wno, $all) as $val) {
            $kokkj = (string) ($val['kokkj'] ?? '');
            $val['status'] = $cancel ? '1' : ($ymd > (int) $val['staymd'] ? 'e' : 'c');
            $rows[] = $this->view($val, false);
        }

        // 現行はメールを送ってから DB を書き換えていた。Web版は先に書き換え、できたときだけ送る（書き換えに失敗してもメールが出ていた）
        $this->repo->haisin($wentymd, $wenthms, $wno, $all, $cancel ? 1 : 0);

        foreach (['1' => $in['email1'], '2' => $in['email2']] as $no => $to) {
            if ($to !== '' && in_array((string) $no, $in['isemail'], true)) {
                $this->mailer->send($to, $in['title'], $in['message']);
            }
        }
        // 2016-06-23 現行で追加：お客様に送ったものと同じ内容を管理者へも送る（お客様に送らないときも送る）
        $admin = (string) config('webyoyaku.admin_email');
        if ($admin !== '') {
            $this->mailer->send($admin, $in['title'], $in['message']);
        }

        return ['rows' => $rows, 'kokkj' => $kokkj];
    }

    /** 直前割引の確定配信の明細（現行 MN0003 の「登録配信の場合、詳細情報も続く」） */
    private static function waribikiDetail(array $val): string
    {
        $t = static fn (string $k) => self::truthy($val[$k] ?? null);
        $hm = static fn ($v) => number_format(((int) $v) / 100, 2, ':', '');
        $s = '催事名称　';
        if (trim((string) ($val['ename'] ?? '')) === '') {
            $s .= "なし\n";
            $s .= '　催事名称掲示希望　なし';
        } else {
            $s .= $val['ename'] . "\n";
            $s .= "　催事名称掲示希望　あり\n";
            $s .= $t('eflg') ? '　部屋看板掲示希望　あり' : '　部屋看板掲示希望　なし';
        }
        $s .= "\n";
        if ($t('atime')) {
            $s .= 'ご来館時間　' . $hm($val['atime']) . '　';
            $s .= 'ご利用時間　' . $hm($val['stime']) . '～' . $hm($val['etime']) . '　';
            $s .= 'ご退館時間　' . $hm($val['ltime']) . "　\n";
            $s .= $t('nflg') ? "　ご利用時間掲示希望　あり\n" : "　ご利用時間掲示希望　なし\n";
        }
        $s .= 'ピアノ使用　' . ($t('piano') ? 'あり' : 'なし') . "\n";
        $s .= 'その他備品';
        if ($t('fcnt')) {
            $s .= '　譜面台' . $val['fcnt'] . '台';
        }
        if ($t('syn')) {
            $s .= '　シンセサイザー';
        }
        if ($t('per')) {
            $s .= '　各種打楽器（' . ($val['pname'] ?? '') . '）';
        }
        if ($t('bamp')) {
            $s .= '　ベースアンプ';
        }
        if ($t('gamp')) {
            $s .= '　ギターアンプ';
        }
        if ($t('mamp')) {
            $s .= '　移動アンプ';
        }
        if ($t('mixer')) {
            $s .= '　ミキサー';
        }
        if ($t('mcnt')) {
            $s .= '　マイクロホン' . $val['mcnt'] . '本';
        }
        if ($t('isetc')) {
            $s .= '　映像設備セットC（小型プロジェクター、移動スクリーン）';
        }
        if ($t('isetd')) {
            $s .= '　映像設備セットD（ビデオ・DVD映像再生装置、33インチモニターテレビ）';
        }
        if ($t('cellochaircnt')) {
            $s .= '　チェロいす' . $val['cellochaircnt'] . '脚';
        }
        if ($t('basschaircnt')) {
            $s .= '　バスいす' . $val['basschaircnt'] . '脚';
        }
        $s .= "\n";
        $s .= 'その他ご要望：';
        if ($t('memo')) {
            $s .= $val['memo'];
        }

        return $s . "\n\n";
    }

    /** 画面のステータス（開催日が過ぎた受付手続中 → e 終了、mflg が 1 の受付手続中 → c 予約確定） */
    private function status(array $r, int $now): array
    {
        $status = (string) ($r['ustatus'] ?? '');
        if ((int) date('Ymd', $now) > (int) $r['staymd'] && $status === '0') {
            $status = 'e';
        } elseif ((string) ($r['mflg'] ?? '') === '1' && $status === '0') {
            $status = 'c';
        }
        $r['status'] = $status;

        return $r;
    }

    /**
     * 表の 1 行（現行の tpl の列）
     *   list＝予約一覧（MN0002）。施設・部屋が 0-0 のときは「研修」「3Fセミナー室」と書いていた（ほかの画面は表から引く）
     */
    private function view(array $r, bool $list): array
    {
        $t = strtotime((string) $r['staymd']);
        $dispcd = $r['sisecd'] . '-' . $r['heyacd'];
        $seminar = $list && $dispcd === '0-0';

        return [
            'wentymd' => (int) $r['wentymd'],
            'wenthms' => (int) $r['wenthms'],
            'wno' => (int) $r['wno'],
            'kokcd' => (string) ($r['kokcd'] ?? ''),
            'status' => (string) $r['status'],
            'statusName' => KS::STATUS_MANAGE[$r['status']] ?? '',
            // 直前割引（cflg）はステータスを青で出す（現行 {if $val.cflg}。'0' は出さない）
            'waribiki' => self::truthy($r['cflg'] ?? null),
            // 現行 date_format:'%Y/%m/%e'（日は 1 桁なら前が空白）
            'date' => $t ? date('Y/m/', $t) . sprintf('%2d', (int) date('j', $t)) : '',
            'week' => $t ? WS::WEEK_JP[(int) date('w', $t)] : '',
            'apn' => (WS::APN_MANAGE[$r['siyouh1']] ?? '') . '　' . (WS::APN_MANAGE[$r['siyouh2']] ?? ''),
            'part' => $seminar ? '研修' : (KS::INST_PART_MANAGE[$r['sisecd']] ?? ''),
            'room' => $seminar ? '3Fセミナー室' : (WS::INST[$dispcd] ?? ''),
        ];
    }

    /** 予約番号（年度の下 2 桁＋連番 5 桁。現行 substr($ynendo, -2) . sprintf('%05d', $yrenbn)） */
    private static function bookNo(array $val): string
    {
        return substr((string) ($val['ynendo'] ?? ''), -2) . sprintf('%05d', (int) ($val['yrenbn'] ?? 0));
    }

    /** PHP の if ($v) と同じ（null・''・'0'・0 は偽） */
    private static function truthy(mixed $v): bool
    {
        return ! ($v === null || $v === '' || $v === '0' || $v === 0 || $v === false || $v === 0.0);
    }

    /** PHP の intval（先頭の数字だけを読む。数字で始まらなければ 0） */
    private static function intval(string $s): int
    {
        return preg_match('/^\s*[+-]?\d+/', $s, $m) === 1 ? (int) $m[0] : 0;
    }
}

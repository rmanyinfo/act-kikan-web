<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Kanri;

use App\Exceptions\KikanMessageException;
use App\Repositories\WebYoyaku\No021ChokuzenRepository;
use App\Services\WebYoyaku\Batch\BatchLog;
use App\Services\WebYoyaku\Batch\BatchRunner;
use App\Services\WebYoyaku\Batch\No091_092AkisuuService;
use App\Services\WebYoyaku\Common\Rj256Crypt;
use Carbon\CarbonImmutable;

/**
 * No.21 直前割引予約管理（職員用）の処理
 *
 * 現行：act2026ソース/Web管理バッチ他/直前割引予約管理/actcity（VB.NET の Windows の画面。LoginForm・MainForm・Common）。
 * 動きの詳しいことは docs/web予約/画面/No021_直前割引予約管理.md。
 *   ・ログイン（tbl_manage）→ 空室タブ（web_akisuu の 8 日分を直す）・顧客タブ（web_kokyaku を探して直す）
 *   ・「現在数で更新」は No.91 空き状況更新（現行は ResInfCnvProc.exe を起動）。BatchRunner から呼ぶので、
 *     定時のバッチと同じロック（akisuu）・ログ（webyoyaku_batch-YYYYMMDD.log）・書き込みの許可に従う。
 * 2026-12-10 ふるやさん「そっちでできるものはやって」（No.21 を Web管理へ移す）
 */
class No021ChokuzenService
{
    /** 画面に出す日数（現行の画面は 8 行） */
    public const DAYS = 8;

    /** 入力の確かめの文言（現行 ClientDataGrid_CellValueChanged の ErrorText） */
    public const MSG_KANA = '顧客カナは全角カタカナで入力してください。';
    public const MSG_MAIL = 'メールアドレスを正確に入力してください。';
    public const MSG_PASS = 'パスワードは半角小文字英数混在で6～10文字か空白を入力してください。';

    /** 列の長さ（現行の MaxInputLength。DB の長さとも同じ。パスワードは確かめ（6〜10 文字）で見る） */
    public const MAXLEN = ['kokkj' => 60, 'kokkn' => 40, 'mail1_1' => 60, 'daitel' => 13];

    public function __construct(
        private readonly No021ChokuzenRepository $repo,
        private readonly Rj256Crypt $crypt,
        private readonly BatchRunner $runner,
        private readonly No091_092AkisuuService $akisuu,
    ) {
    }

    /** ログイン（現行 CheckLogin：入力のまま、大文字・小文字も区別して比べる） */
    public function login(string $mid, string $pass): bool
    {
        return $this->repo->loginOk($mid, $pass);
    }

    /** 空室タブ：先頭の 8 日分 @return list<array{taiymd:int, acnt:int, pcnt:int, ncnt:int}> */
    public function akisuu(): array
    {
        return array_slice($this->repo->akisuuAll(), 0, self::DAYS);
    }

    /**
     * 空室更新：全部消して、画面の日付の分を入れ直す（空欄は 0）
     *
     * @param list<array<string, mixed>> $rows 画面の行（taiymd と acnt・pcnt・ncnt の文字）
     * @return string|null 入力の間違い（現行の「…の時間帯の空数は数値で入力してください。」）。よければ null
     */
    public function akisuuUpdate(array $rows): ?string
    {
        $out = [];
        foreach (array_slice($rows, 0, self::DAYS) as $r) {
            $ymd = (int) ($r['taiymd'] ?? 0);
            $d = CarbonImmutable::createFromFormat('!Ymd', (string) $ymd);
            if ($d === false || $d->format('Ymd') !== (string) $ymd) {
                return '施設利用日が正しくありません。再読込してください。';
            }
            $label = $d->format('Y年n月j日');
            $row = ['taiymd' => $ymd];
            foreach (['acnt' => '午前9:00～12:30', 'pcnt' => '午後13:00～17:00', 'ncnt' => '午後18:00～22:00'] as $k => $jikan) {
                $v = trim((string) ($r[$k] ?? ''));
                if ($v === '') {
                    $v = '0';
                }
                if (! self::isCount($v)) {
                    return "{$label}の{$jikan}の時間帯の空数は数値で入力してください。";
                }
                $row[$k] = (int) $v;
            }
            $out[] = $row;
        }
        $this->repo->akisuuReplace($out);

        return null;
    }

    /**
     * 現在数で更新：No.91 空き状況更新を動かす（今日を基準に、明日から作り直す）
     *
     * @return array{status:'ok'|'locked'|'error', dry:bool}
     */
    public function genzai(): array
    {
        $today = CarbonImmutable::today();
        $r = $this->runner->run('No091', 'akisuu', 600, false,
            fn (BatchLog $log, bool $dry) => $this->akisuu->rebuild($log, $dry, $today));

        return ['status' => $r['status'], 'dry' => $r['dry']];
    }

    /**
     * 顧客の検索（パスワードは暗号を解いて出す：現行のまま）
     *
     * @return list<array{kokcd:string, kokkj:string, kokkn:string, mail1_1:string, daitel:string, pass:string}>
     */
    public function search(string $id, string $kana, string $mail): array
    {
        return array_map(fn (array $r) => [
            'kokcd'   => trim((string) $r['kokcd']),
            'kokkj'   => trim((string) ($r['kokkj'] ?? '')),
            'kokkn'   => trim((string) ($r['kokkn'] ?? '')),
            'mail1_1' => trim((string) ($r['mail1_1'] ?? '')),
            'daitel'  => trim((string) ($r['daitel'] ?? '')),
            'pass'    => $this->decrypt((string) ($r['pass'] ?? '')),
        ], $this->repo->kokyakuSearch($id, $kana, $mail));
    }

    /**
     * 顧客更新（直した行だけ）
     *   パスワードを変えていない行は、今の値（暗号）をそのまま書く（現行は解いた値を暗号にし直して書いていた）
     *
     * @param list<array<string, mixed>> $rows
     * @return string|null 入力の間違い（よければ null）
     */
    public function update(array $rows): ?string
    {
        $out = [];
        foreach ($rows as $r) {
            $v = [];
            foreach (['kokcd', 'kokkj', 'kokkn', 'mail1_1', 'daitel', 'pass'] as $k) {
                $v[$k] = is_scalar($r[$k] ?? null) ? (string) $r[$k] : '';
            }
            if ($v['kokcd'] === '') {
                return '顧客の ID がありません。検索し直してください。';
            }
            foreach (self::MAXLEN as $k => $len) {
                if (mb_strlen($v[$k]) > $len) {
                    return "{$v['kokcd']}：{$k} が長すぎます（{$len} 文字まで）。";
                }
            }
            // 変えた欄だけ確かめる（現行は直した欄で確かめていた。もとから形の合わない値が入っていても止めない）
            $now = $this->repo->kokyakuOne($v['kokcd']);
            $nowPass = $now === null ? null : (string) ($now['pass'] ?? '');
            $passSame = $nowPass !== null && $this->decrypt($nowPass) === $v['pass'];
            foreach (['kokkn', 'mail1_1', 'pass'] as $k) {
                $same = $k === 'pass' ? $passSame : ($now !== null && trim((string) ($now[$k] ?? '')) === $v[$k]);
                $err = $same ? null : self::check($k, $v[$k]);
                if ($err !== null) {
                    return "{$v['kokcd']}：{$err}";
                }
            }
            if ($passSame) {
                $v['pass'] = (string) $nowPass;
            } else {
                $v['pass'] = $v['pass'] === '' ? '' : $this->crypt->encrypt($v['pass']);
            }
            $out[] = $v;
        }
        if ($out !== []) {
            $this->repo->kokyakuUpdate($out);
        }

        return null;
    }

    /**
     * 1 つの欄の確かめ（現行 ClientDataGrid_CellValueChanged。空は確かめない）。画面（No021Chokuzen.tsx）と同じ規則
     */
    public static function check(string $col, string $val): ?string
    {
        if ($val === '') {
            return null;
        }
        switch ($col) {
            case 'kokkn':
                // 現行 "^[ァ-ー\s ]+$"（.NET の \s は全角の空白も含む）
                return preg_match('/^[ァ-ー\s\x{3000}]+$/u', $val) === 1 ? null : self::MSG_KANA;
            case 'mail1_1':
                return preg_match(self::MAIL_RE, $val) === 1 ? null : self::MSG_MAIL;
            case 'pass':
                // 現行 "^(?=[0-9]*[a-z]+)(?=[a-z]*[0-9]+)" と 6〜10 文字（後ろに大文字・記号があっても通る：現行のまま）
                if (preg_match('/^(?=[0-9]*[a-z]+)(?=[a-z]*[0-9]+)/', $val) !== 1) {
                    return self::MSG_PASS;
                }

                return mb_strlen($val) < 6 || mb_strlen($val) > 10 ? self::MSG_PASS : null;
        }

        return null;
    }

    /**
     * メールの形（現行の .NET の正規表現。(?(")…) の条件の書き方を、同じ意味の「または」に直した。\w は .NET と同じく日本語の文字も含む）
     */
    private const W = '\p{L}\p{Mn}\p{Nd}\p{Pc}';
    private const MAIL_RE = '/^(?:"[^"]+?"@|[0-9a-zA-Z](?:\.(?!\.)|[-!#$%&\'*+\/=?^`{}|~' . self::W . '])*(?<=[0-9a-zA-Z])@)'
        . '(?:\[(?:\d{1,3}\.){3}\d{1,3}\]|(?:[0-9a-zA-Z][-' . self::W . ']*[0-9a-zA-Z]*\.)+[A-Za-z0-9]{2,24})$/u';

    /** 空室の数（現行は IsNumeric で見ていた。DB は整数なので、整数だけにする） */
    private static function isCount(string $v): bool
    {
        return preg_match('/^[+-]?\d{1,9}$/', $v) === 1;
    }

    /** パスワードの暗号を解く（現行 DecryptRJ256：\0 を除いて前後の空白を取る） */
    private function decrypt(string $enc): string
    {
        if ($enc === '') {
            return '';
        }
        $s = trim(str_replace("\0", '', $this->crypt->decrypt($enc)));

        // 暗号でない値（架空データのダミーなど）を解くと文字にならないことがある。JSON にできるように置き換える
        return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'UTF-8');
    }
}

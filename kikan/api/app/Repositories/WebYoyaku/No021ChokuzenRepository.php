<?php

declare(strict_types=1);

namespace App\Repositories\WebYoyaku;

use App\Exceptions\DbException;

/**
 * No.21 直前割引予約管理（職員用）の DB の読み書き（Web予約 DB：tbl_manage・web_akisuu・web_kokyaku）
 *
 * 現行 actcity（Web管理バッチ他/直前割引予約管理）の MainForm.vb・LoginForm.vb の SQL を、バインドで渡す形にしたもの。
 * 読んだ行の文字列は後ろの空白を消して返す（現行は表示するときに Trim していた）。
 * 書き込みは WEBYOYAKU_ALLOW_WRITE=true のときだけ。SQL は resources/sql/WebYoyaku/Chokuzen/。
 * 2026-12-10 ふるやさん「そっちでできるものはやって」（No.21 を Web管理へ移す）
 */
class No021ChokuzenRepository extends WebBaseRepository
{
    private const D = 'WebYoyaku/Chokuzen/';

    /** ログイン：ID とパスワードが両方合う管理者がいるか */
    public function loginOk(string $mid, string $pass): bool
    {
        return $this->selectOne($this->sql(self::D . 'tbl_manage_ReadLogin'), ['mid' => $mid, 'pass' => $pass]) !== null;
    }

    /** 空室：web_akisuu の全部（日付順） @return list<array{taiymd:int, acnt:int, pcnt:int, ncnt:int}> */
    public function akisuuAll(): array
    {
        return array_map(static fn (array $r) => [
            'taiymd' => (int) $r['taiymd'], 'acnt' => (int) $r['acnt'], 'pcnt' => (int) $r['pcnt'], 'ncnt' => (int) $r['ncnt'],
        ], $this->select($this->sql(self::D . 'web_akisuu_ReadAll')));
    }

    /**
     * 空室更新：全部消してから入れ直す（1 つのトランザクション。現行も接続ごとに 1 つのトランザクションだった）
     *
     * @param list<array{taiymd:int, acnt:int, pcnt:int, ncnt:int}> $rows
     */
    public function akisuuReplace(array $rows): void
    {
        $this->transaction(DbException::UPDATE, function () use ($rows) {
            $this->execute(DbException::DELETE, $this->sql(self::D . 'web_akisuu_DeleteAll'));
            foreach ($rows as $r) {
                $this->execute(DbException::INSERT, $this->sql(self::D . 'web_akisuu_Insert'), $r);
            }
        });
    }

    /** 顧客の検索（ID・カナ・メールの部分一致。空は条件にしない） @return list<array<string, mixed>> */
    public function kokyakuSearch(string $id, string $kana, string $mail): array
    {
        return $this->trimRows($this->select($this->sql(self::D . 'web_kokyaku_ReadSearch'), ['id' => $id, 'kana' => $kana, 'mail' => $mail]));
    }

    /** 顧客の今の値（後ろの空白を消す。pass は暗号のまま。無ければ null） @return array<string, mixed>|null */
    public function kokyakuOne(string $kokcd): ?array
    {
        $r = $this->selectOne($this->sql(self::D . 'web_kokyaku_ReadOne'), ['kokcd' => $kokcd]);

        return $r === null ? null : $this->trimRows([$r])[0];
    }

    /**
     * 顧客更新（直した行だけ。1 つのトランザクション）
     *
     * @param list<array{kokcd:string, kokkj:string, kokkn:string, mail1_1:string, daitel:string, pass:string}> $rows pass は暗号にした値
     */
    public function kokyakuUpdate(array $rows): void
    {
        $this->transaction(DbException::UPDATE, function () use ($rows) {
            foreach ($rows as $r) {
                $this->execute(DbException::UPDATE, $this->sql(self::D . 'web_kokyaku_Update'), $r);
            }
        });
    }

    /** @param list<array<string, mixed>> $rows @return list<array<string, mixed>> */
    private function trimRows(array $rows): array
    {
        return array_map(static fn (array $r) => array_map(static fn ($v) => is_string($v) ? rtrim($v) : $v, $r), $rows);
    }
}

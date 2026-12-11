<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\WriteDisabledException;
use App\Repositories\WebYoyaku\WebBaseRepository;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * No.14 顧客登録の WEB申込パスワード（Web予約の会員 web_kokyaku）
 *
 * 現行（FormKokyakuTouroku）は、読込で web_kokyaku.pass を読んで復号し、連絡者の画面にそのまま出していた。
 * 登録/更新では、どの顧客でも web_kokyaku に顧客名・カナ・連絡者No.1 のメール1・代表者TEL・パスワード（暗号）を書いていた。
 *
 * Web版（2026-12-11 太田さん回答 確認事項 No.19 の B）：
 *   ・パスワードは読まない（有るか無いかだけ見る）。画面にも出さない
 *   ・連絡者No.1 の画面で新しく入力したときだけ、暗号にして web_kokyaku に書く（会員があれば書き直し、なければ足す）
 *   ・入力しないときは web_kokyaku に何も書かない（確認事項 No.4：Web版の顧客登録は Web予約の会員情報に書かない、のまま）
 * 書き込みは .env の WEBYOYAKU_ALLOW_WRITE=true のときだけ（WebBaseRepository）。
 * 失敗したときのログには SQL の値を出さない（暗号にしたパスワードが入るため）。
 */
class No014WebKokyakuRepository extends WebBaseRepository
{
    /** パスワードが入っているか（会員がいない・空なら false） */
    public function hasPass(string $kokcd): bool
    {
        $row = $this->selectOne($this->sql('Yoyaku/No014/web_kokyaku_HasPass'), ['kokcd' => $kokcd]);

        return $row !== null && (bool) $row['has_pass'];
    }

    public function canWrite(): bool
    {
        return $this->allowWrite();
    }

    /**
     * パスワードを書く（現行 btnComplete_Click の web_kokyaku の UPDATE／INSERT）
     *
     * @param array{kokcd: string, kokkj: string, kokkn: string, mail1_1: string, daitel: string} $k
     */
    public function savePass(array $k, string $encrypted): void
    {
        if (! $this->allowWrite()) {
            throw new WriteDisabledException();
        }
        $p = [
            'kokcd' => $k['kokcd'], 'kokkj' => $k['kokkj'], 'kokkn' => $k['kokkn'],
            'mail1_1' => $k['mail1_1'], 'daitel' => $k['daitel'], 'pass' => $encrypted,
        ];
        try {
            $this->db()->transaction(function () use ($p) {
                $n = $this->db()->affectingStatement($this->sql('Yoyaku/No014/web_kokyaku_Update'), $p);
                if ($n === 0) {
                    $this->db()->affectingStatement($this->sql('Yoyaku/No014/web_kokyaku_Insert'), $p);
                }
            });
        } catch (Throwable $e) {
            // 値（暗号にしたパスワード）が入る getMessage() は出さず、SQLSTATE だけ残す
            $state = $e instanceof \PDOException || $e instanceof \Illuminate\Database\QueryException ? (string) $e->getCode() : get_class($e);
            Log::error('DBエラー: No.14 WEB申込パスワードの書き込み（web_kokyaku）に失敗 SQLSTATE ' . $state);
            throw new DbException(DbException::UPDATE);
        }
    }
}

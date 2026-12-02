<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Exceptions\KikanMessageException;
use App\Repositories\Common\BaseRepository;

/**
 * No.14 顧客登録（現行 Act.Yoyaku.KokyakuTouroku）の DB 読込（読むだけ。登録・更新はまだ作らない）
 * 2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」
 */
class No014KokyakuTourokuRepository extends BaseRepository
{
    /** @return list<array<string, mixed>> */
    public function codeList(string $cdsyu): array
    {
        return $this->select($this->sql('Yoyaku/No014/code_List'), ['cdsyu' => $cdsyu]);
    }

    /** @return array<string, mixed>|null */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql('Yoyaku/No014/kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> */
    public function tanto(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/tanto_List'), ['kokcd' => $kokcd]);
    }

    // ── 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」：現行 ReadShori2・chkAzuzan・SetIhanData の読込

    /** @return list<array<string, mixed>> 予約履歴（予約番号の大きい順） */
    public function yoyakuRireki(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/yoyaku_Rireki'), ['kokcd' => $kokcd]);
    }

    /** @return list<array<string, mixed>> 料金履歴（請求番号の大きい順） */
    public function seikyuRireki(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/seikyu_Rireki'), ['kokcd' => $kokcd]);
    }

    /**
     * アラート（現行 lblAlert）：未納・一部・過納の請求があれば、その文言を「、」でつなぐ
     */
    public function alert(string $kokcd): string
    {
        $parts = [];
        foreach ([0 => '未納', 1 => '一部', 2 => '過納'] as $nyusta => $label) {
            if ($this->select($this->sql('Yoyaku/No014/seikyu_Check'), ['kokcd' => $kokcd, 'nyusta' => $nyusta]) !== []) {
                $parts[] = $label;
            }
        }

        return implode('、', $parts);
    }

    /** 預り金（現行 lblAzkin）：残りがあれば「返金予定」、なければ「なし」 */
    public function azukin(string $kokcd): string
    {
        return $this->select($this->sql('Yoyaku/No014/azukin_Check'), ['kokcd' => $kokcd]) !== [] ? '返金予定' : 'なし';
    }

    /** @return list<array<string, mixed>> 違反の一覧 */
    public function ihan(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/ihan_List'), ['kokcd' => $kokcd]);
    }

    // ── 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」：採番・郵便番号検索・登録/更新

    /** @return array<string, mixed>|null 採番管理（saisyu = 'KOCD' + 業種） */
    public function saiban(string $saisyu): ?array
    {
        return $this->selectOne($this->sql('Yoyaku/No014/saiban_Read'), ['saisyu' => $saisyu]);
    }

    /** @return array<string, mixed>|null 郵便番号（ハイフンなし） */
    public function post(string $newpst): ?array
    {
        return $this->selectOne($this->sql('Yoyaku/No014/post_Read'), ['newpst' => $newpst]);
    }

    /** @return list<array<string, mixed>> 請求先住所の一覧 */
    public function seikyujList(string $kokcd): array
    {
        return $this->select($this->sql('Yoyaku/No014/seikyuj_List'), ['kokcd' => $kokcd]);
    }

    /**
     * 請求先住所の追加・更新（現行 FormSeikyuJyusyoTourokuSub.btnUpd_Click。トランザクションなしの1本）
     *
     * @param array<string, mixed> $v kokcd, seikyujno, kokpst, addr1〜4, seikj, seikn, seitel, rewymd, entymd, delflg
     */
    public function saveSeikyuj(bool $isNew, array $v): int
    {
        return $isNew
            ? $this->execute(DbException::INSERT, $this->sql('Yoyaku/No014/seikyuj_Insert'), $v)
            : $this->execute(DbException::UPDATE, $this->sql('Yoyaku/No014/seikyuj_Update'), $v);
    }

    /** 顧客備考の今の値（顧客がなければ null） */
    public function biko(string $kokcd): ?string
    {
        $r = $this->selectOne($this->sql('Yoyaku/No014/biko_Read'), ['kokcd' => $kokcd]);

        return $r === null ? null : (string) ($r['biko'] ?? '');
    }

    /**
     * 登録/更新（現行 m_kokyakuDAO.InsertKokyakuWithSaiban2・UpdateKokyaku2 ＋ 請求先住所 No.1）
     *
     * 現行は顧客・連絡者・違反を1つのトランザクションで書き、請求先住所 No.1 はそのあと別に書いていた
     * （顧客の追加に失敗しても請求先住所だけ追加されることがあった）。Web版は全部を1つのトランザクションにする。
     *
     * @param array<string, mixed>       $k      顧客（m_kokyaku の列名）
     * @param list<array<string, mixed>> $tanto  連絡者（f_tanto の列名）
     * @param list<array<string, mixed>> $ihan   違反（f_ihan の列名、renban は並び順）
     * @param bool                       $syncJ1 更新のとき、請求先住所 No.1 を顧客の住所に合わせるか
     */
    public function save(bool $isAdd, array $k, array $tanto, array $ihan, bool $syncJ1, int $today): void
    {
        $kind = $isAdd ? DbException::INSERT : DbException::UPDATE;
        $this->transaction($kind, function () use ($isAdd, $kind, $k, $tanto, $ihan, $syncJ1, $today) {
            $kokcd = (string) $k['kokcd'];

            if ($isAdd) {
                // 現行 m_saibankanriDAO.UpdateSaibankanri：最終値より大きい番号でなければ重複
                $saisyu = 'KOCD' . str_pad((string) $k['gyocd'], 2, '0', STR_PAD_LEFT);
                $row = $this->selectOne($this->sql('Yoyaku/No014/saiban_Lock'), ['saisyu' => $saisyu]);
                if ($row === null) {
                    throw new KikanMessageException('採番エラー', '採番情報が見つかりません。', 409);
                }
                if ((int) $kokcd <= (int) $row['newno']) {
                    throw new KikanMessageException('重複エラー', '採番で重複が発生しました。', 409);
                }
                $this->execute(DbException::UPDATE, $this->sql('Yoyaku/No014/saiban_Update'), [
                    'saisyu' => $saisyu, 'newno' => (int) $kokcd, 'rewymd' => $today,
                ]);
                $this->execute($kind, $this->sql('Yoyaku/No014/kokyaku_Insert'), $k);
            } else {
                $u = $k;
                unset($u['entymd'], $u['endymd'], $u['nexymd'], $u['sftnflg']); // 更新では書かない列
                $this->execute($kind, $this->sql('Yoyaku/No014/kokyaku_Update'), $u);
            }

            // 連絡者・違反は全部消して、画面の一覧を入れ直す（現行 CreateKokyakutan・CreateIhan）
            $this->execute($kind, $this->sql('Yoyaku/No014/tanto_Delete'), ['kokcd' => $kokcd]);
            foreach ($tanto as $t) {
                $this->execute($kind, $this->sql('Yoyaku/No014/tanto_Insert'), $t + ['kokcd' => $kokcd]);
            }
            $this->execute($kind, $this->sql('Yoyaku/No014/ihan_Delete'), ['kokcd' => $kokcd]);
            foreach ($ihan as $i) {
                $this->execute($kind, $this->sql('Yoyaku/No014/ihan_Insert'), $i + ['kokcd' => $kokcd]);
            }

            $j = [
                'kokcd' => $kokcd, 'kokpst' => $k['kokpst'], 'addr1' => $k['addr1'], 'addr2' => $k['addr2'],
                'addr3' => $k['addr3'], 'addr4' => $k['addr4'], 'seikj' => $k['kokkj'], 'seikn' => $k['kokkn'], 'rewymd' => $today,
            ];
            if ($isAdd) {
                $this->execute(DbException::INSERT, $this->sql('Yoyaku/No014/seikyuj_Insert1'), $j + ['entymd' => $today]);
            } elseif ($syncJ1) {
                $this->execute(DbException::UPDATE, $this->sql('Yoyaku/No014/seikyuj_Update1'), $j);
            }
        });
    }
}

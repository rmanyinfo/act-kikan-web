<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.9 サポートサービス入力（現行 Act.SS.Input の FormSSInput）の DB 読み書き
 *
 * 現行は値を文字でつないだ SQL（更新は 1 行ずつ）だったが、Web版はすべてバインドで渡し、登録は 1 つのトランザクションにする。
 * 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
 */
class No009SSInputRepository extends BaseRepository
{
    private const D = 'Yoyaku/No009/';

    /** @return array<string, mixed>|null */
    public function yoyaku(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'yoyaku_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function supports(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'supports_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function shisetuCombo(): array
    {
        return $this->select($this->sql(self::D . 'shisetu_Combo'));
    }

    /** @return list<array<string, mixed>> */
    public function heyaCombo(string $sisecd): array
    {
        return $this->select($this->sql(self::D . 'heya_Combo'), ['sisecd' => $sisecd]);
    }

    /** @return list<array<string, mixed>> */
    public function menuCombo(): array
    {
        return $this->select($this->sql(self::D . 'menu_Combo'));
    }

    /** @return list<array<string, mixed>> */
    public function syubetuCombo(string $dai): array
    {
        return $this->select($this->sql(self::D . 'syubetu_Combo'), ['lo' => $dai . '01', 'hi' => $dai . '99']);
    }

    /** @return list<array<string, mixed>> */
    public function serviceCombo(string $dai, string $chu): array
    {
        return $this->select($this->sql(self::D . 'service_Combo'), ['lo' => $dai . $chu . '01', 'hi' => $dai . $chu . '99', 'dai' => $dai, 'chu' => $chu]);
    }

    /** @return array<string, mixed>|null */
    public function bihin(string $cd): ?array
    {
        if (strlen($cd) < 6) {
            return null;
        }

        return $this->selectOne($this->sql(self::D . 'bihin_Read'), ['dai' => substr($cd, 0, 2), 'chu' => substr($cd, 2, 2), 'syo' => substr($cd, 4, 2)]);
    }

    /** @return list<string> */
    public function kaskbn(): array
    {
        return array_map(fn ($r) => (string) $r['cd'], $this->select($this->sql(self::D . 'bihin_Kaskbn')));
    }

    /** @return list<array<string, mixed>> */
    public function codes(string $cdsyu): array
    {
        return $this->select($this->sql(self::D . 'code_List'), ['cdsyu' => $cdsyu]);
    }

    public function codeName(string $cd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'code_Name'), ['cd' => $cd])['nihong'] ?? '');
    }

    public function shisetuName(string $sisecd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'shisetu_Name'), ['sisecd' => $sisecd])['sisenm'] ?? '');
    }

    public function heyaName(string $sisecd, string $heyacd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'heya_Name'), ['sisecd' => $sisecd, 'heyacd' => $heyacd])['heyanm'] ?? '');
    }

    /** @return array<string, mixed>|null */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    /** @return array<string, mixed>|null */
    public function post(string $newpst): ?array
    {
        return $this->selectOne($this->sql(self::D . 'post_Read'), ['newpst' => $newpst]);
    }

    /**
     * 登録（現行 btnToroku_Click：f_supprots_Koushin → yoyakuUpdate）を 1 つのトランザクションで
     *
     * @param list<array<string, mixed>> $rows 追加（flag 2）・直した／取り消した（flag 1）行。列は f_supports の名前
     * @return array{ssryo: int, sgokeir: int, stesryo: int}
     */
    public function touroku(int $ynendo, int $yrenbn, array $rows, int $mituflg, bool $zaidan, int $rewymd): array
    {
        return $this->transaction(DbException::UPDATE, function () use ($ynendo, $yrenbn, $rows, $mituflg, $zaidan, $rewymd) {
            $key = ['ynendo' => $ynendo, 'yrenbn' => $yrenbn];
            // 追加する行の通番：いまの最大の次から（現行は開いたときの最大の次から）
            $next = (int) ($this->selectOne($this->sql(self::D . 'supports_MaxNo'), $key)['n'] ?? 0);
            foreach ($rows as $r) {
                $p = $key + [
                    'kokcd' => $r['kokcd'], 'kokkj' => $r['kokkj'], 'kokkn' => $r['kokkn'], 'kokpst' => $r['kokpst'],
                    'addr1' => $r['addr1'], 'addr2' => $r['addr2'], 'addr3' => $r['addr3'], 'addr4' => $r['addr4'],
                    'renkj' => $r['renkj'], 'renkn' => $r['renkn'], 'rentel' => $r['rentel'], 'renfax' => $r['renfax'], 'renkei' => $r['renkei'],
                    'mail1' => $r['mail1'], 'rhsiscd' => $r['rhsiscd'], 'tsymd' => $r['tsymd'], 'tstime' => $r['tstime'],
                    'kstime' => $r['kstime'], 'ketime' => $r['ketime'], 'moymd' => $r['moymd'], 'heymd' => $r['heymd'],
                    'cdmen' => substr((string) $r['cdsvn'], 0, 2), 'cdsbt' => substr((string) $r['cdsvn'], 0, 4), 'cdsvn' => $r['cdsvn'],
                    'tanka' => $r['tanka'], 'suryo' => $r['suryo'], 'servgk' => $r['servgk'], 'tesugk' => $r['tesugk'], 'tkigyo' => $r['tkigyo'],
                    'hsiscd' => $r['hsiscd'], 'hheycd' => $r['hheycd'], 'biko' => $r['biko'], 'torflg' => $r['torflg'],
                    'rewymd' => $rewymd, 'mituflg' => $mituflg, 'kakbiko' => $r['kakbiko'],
                ];
                if ((int) $r['flag'] === 2) {
                    $p['suppno'] = ++$next;
                    $this->execute(DbException::INSERT, $this->sql(self::D . 'supports_Insert'), $p);
                } else {
                    $p['suppno'] = (int) $r['suppno'];
                    $this->execute(DbException::UPDATE, $this->sql(self::D . 'supports_Update'), $p);
                }
            }
            // 現行 yoyakuUpdate：業種 12（財団）はサポート料を 0 で登録する（2017-07-20）
            $s = $this->selectOne($this->sql(self::D . 'supports_Sum'), $key) ?? ['servgk' => 0, 'tesugk' => 0];
            $sgokeir = $zaidan ? 0 : (int) $s['servgk'];
            $stesryo = $zaidan ? 0 : (int) $s['tesugk'];
            $ssryo = $sgokeir + $stesryo;
            $this->execute(DbException::UPDATE, $this->sql(self::D . 'kyotu_SSUpdate'), $key + ['ssryo' => $ssryo, 'ssryo2' => $ssryo, 'sgokeir' => $sgokeir, 'stesryo' => $stesryo]);

            return ['ssryo' => $ssryo, 'sgokeir' => $sgokeir, 'stesryo' => $stesryo];
        });
    }
}

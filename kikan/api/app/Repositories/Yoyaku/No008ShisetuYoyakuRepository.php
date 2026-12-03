<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.8 施設予約（現行 Act.Yoyaku.ShisetuYoyaku の FormShisetuYoyaku）の DB 読込
 *
 * 区切り1（表示）は読むだけ（「編集中」の印は No.23 と同じ f_dispchk を使う）。
 * 現行は予約番号を文字でつないで WHERE に埋め込んでいたが、Web版はすべてバインドで渡す。
 * 2026-12-03 古屋さん依頼「施設予約（No.8）区切り1（表示）」
 */
class No008ShisetuYoyakuRepository extends BaseRepository
{
    private const D = 'Yoyaku/No008/';

    /** @return list<array<string, mixed>> */
    public function codes(string $cdsyu, bool $noStar): array
    {
        return $this->select($this->sql(self::D . ($noStar ? 'combo_CodeNoStar' : 'combo_Code')), ['cdsyu' => $cdsyu]);
    }

    /** @return list<array<string, mixed>> */
    public function shisetu(): array
    {
        return $this->select($this->sql(self::D . 'combo_Shisetu'));
    }

    /** @return array<string, mixed>|null */
    public function kyotu(int $ynendo, int $yrenbn): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kyotu_Read'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return array{0:int,1:int} 取消を除く予約詳細の使用日の最小・最大 */
    public function staEnd(int $ynendo, int $yrenbn): array
    {
        $r = $this->selectOne($this->sql(self::D . 'kyotu_StaEnd'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);

        return [(int) ($r['sta'] ?? 0), (int) ($r['ende'] ?? 0)];
    }

    public function henkoHTMout(int $ynendo, int $yrenbn): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'henko_HTMout'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn])['henkobi'] ?? '0');
    }

    public function seikyuSum(int $snendo, int $srenbn): int
    {
        return (int) ($this->selectOne($this->sql(self::D . 'seikyu_Sum'), ['snendo' => $snendo, 'srenbn' => $srenbn])['seikyuzg'] ?? 0);
    }

    public function tokkiName(string $cd): ?string
    {
        $r = $this->selectOne($this->sql(self::D . 'tokki_Name'), ['cd' => $cd]);

        return $r === null ? null : (string) $r['nihong'];
    }

    public function codeName(string $cdsyu, string $cd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'code_Name'), ['cdsyu' => $cdsyu, 'cd' => $cd])['nihong'] ?? '');
    }

    public function ihanLatest(string $kokcd): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'ihan_Latest'), ['kokcd' => $kokcd])['biko'] ?? '');
    }

    /** @return list<array<string, mixed>> */
    public function mitumori(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'mitumori_Latest'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function syosaiList(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'syosai_List'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return array{a:int,p:int,n:int} */
    public function memoCount(string $sisecd, string $heyacd, int $taiymd): array
    {
        $r = $this->selectOne($this->sql(self::D . 'memo_Count'), ['sisecd' => $sisecd, 'heyacd' => $heyacd, 'taiymd' => $taiymd]);

        return ['a' => (int) ($r['a'] ?? 0), 'p' => (int) ($r['p'] ?? 0), 'n' => (int) ($r['n'] ?? 0)];
    }

    /** @return list<array<string, mixed>> */
    public function seikyuList(int $snendo, int $srenbn): array
    {
        return $this->select($this->sql(self::D . 'seikyu_List'), ['snendo' => $snendo, 'srenbn' => $srenbn]);
    }

    /** @return array{mino:int,ichibu:int,kano:int} */
    public function seikyuNyusta(int $snendo, int $srenbn): array
    {
        $r = $this->selectOne($this->sql(self::D . 'seikyu_Nyusta'), ['snendo' => $snendo, 'srenbn' => $srenbn]);

        return ['mino' => (int) ($r['mino'] ?? 0), 'ichibu' => (int) ($r['ichibu'] ?? 0), 'kano' => (int) ($r['kano'] ?? 0)];
    }

    public function seikyuChk(int $snendo, int $srenbn): string
    {
        return (string) ($this->selectOne($this->sql(self::D . 'seikyu_Chk'), ['snendo' => $snendo, 'srenbn' => $srenbn])['jotai'] ?? '');
    }

    /** @return list<array<string, mixed>> */
    public function syosaiNet(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'syosai_Net'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return list<array<string, mixed>> */
    public function syosaiCan(int $ynendo, int $yrenbn): array
    {
        return $this->select($this->sql(self::D . 'syosai_Can'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);
    }

    /** @return array{n:int,mihac:int} */
    public function supports(int $ynendo, int $yrenbn): array
    {
        $r = $this->selectOne($this->sql(self::D . 'supports_Count'), ['ynendo' => $ynendo, 'yrenbn' => $yrenbn]);

        return ['n' => (int) ($r['n'] ?? 0), 'mihac' => (int) ($r['mihac'] ?? 0)];
    }

    /** @return list<array<string, mixed>> */
    public function tantoList(string $kokcd): array
    {
        return $this->select($this->sql(self::D . 'tanto_List'), ['kokcd' => $kokcd]);
    }

    /** 応対備考の一覧（現行 FormBikoOT_UPD の bikoSet）2026-12-03 区切り5 */
    public function outaiList(int $yoyano, int $bikokb, bool $desc): array
    {
        $d = $desc ? 1 : 0;

        return $this->select($this->sql(self::D . 'outai_List'), [
            'yoyano' => $yoyano, 'bikokb' => $bikokb, 'bikokb2' => $bikokb, 'desc' => $d, 'desc2' => $d, 'desc3' => $d, 'desc4' => $d,
        ]);
    }

    /** 特記事項の候補（現行 TokkiSelect）2026-12-03 区切り5 */
    public function tokkiList(): array
    {
        return $this->select($this->sql(self::D . 'tokki_List'));
    }

    /** 預り金情報（現行 FormAzukin）2026-12-03 区切り5 */
    public function azukinList(string $kokcd): array
    {
        return $this->select($this->sql(self::D . 'nyukin_AzukinList'), ['kokcd' => $kokcd, 'kokcd2' => $kokcd]);
    }

    /** @return array<string, mixed>|null */
    public function kokyaku(string $kokcd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'kokyaku_Read'), ['kokcd' => $kokcd]);
    }

    public function azukinAri(string $kokcd): bool
    {
        return $this->selectOne($this->sql(self::D . 'nyukin_AzukinAri'), ['kokcd' => $kokcd]) !== null;
    }

    /** @return list<string> 応対履歴の備考（区分 0 は全部） */
    public function biko(string $yoyano, int $bikokb, bool $desc): array
    {
        $d = $desc ? 1 : 0;

        return array_map(fn ($r) => (string) ($r['biko'] ?? ''), $this->select($this->sql(self::D . 'biko_Read'), [
            'yoyano' => $yoyano, 'bikokb' => $bikokb, 'bikokb2' => $bikokb, 'desc' => $d, 'desc2' => $d, 'desc3' => $d, 'desc4' => $d,
        ]));
    }

    /** @return array<string, mixed>|null */
    public function bunkatu(string $sisecd, string $heyacd): ?array
    {
        return $this->selectOne($this->sql(self::D . 'bunkatu_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @return list<array<string, mixed>> */
    public function bunkatuList(string $sisecd): array
    {
        return $this->select($this->sql(self::D . 'bunkatu_List'), ['sisecd' => $sisecd]);
    }

    /**
     * 予約詳細の1行の「日・時間帯・施設・部屋（分割した部屋・その部屋を含む部屋も）」にキャンセル待ちがあるか
     * （現行 No.8・No.11 の CheckCancelMati。2026-12-03 No.11 でも使うため、コントローラから移した）
     */
    public function hasCancelmati(int $siyoub, string $sisecd, string $heyacd, string $h1, string $h2): bool
    {
        $heyas = [$heyacd];
        // キャンセル待ちが分割した部屋で、予約がもとの部屋
        $b = $this->bunkatu($sisecd, $heyacd);
        if ($b !== null) {
            for ($j = 1; $j <= 30; $j++) {
                $cd = trim((string) ($b[sprintf('buncd%02d', $j)] ?? ''));
                if ($cd !== '') {
                    $heyas[] = $cd;
                }
            }
        }
        // キャンセル待ちがもとの部屋で、予約が分割した部屋
        foreach ($this->bunkatuList($sisecd) as $row) {
            for ($j = 1; $j <= 30; $j++) {
                if (trim((string) ($row[sprintf('buncd%02d', $j)] ?? '')) === $heyacd) {
                    $heyas[] = trim((string) $row['heyacd']);
                }
            }
        }

        return $this->cancelmatiExists($siyoub, $sisecd, $heyas, $h1, $h2);
    }

    /**
     * キャンセル待ちがあるか（現行 CheckCancelMati の1行分）
     *
     * @param  list<string>  $heyas  部屋コード（その部屋・分割した部屋・その部屋を含む部屋）
     */
    public function cancelmatiExists(int $siyoub, string $sisecd, array $heyas, string $h1, string $h2): bool
    {
        $in = [];
        $p = ['siyoub' => $siyoub, 'sisecd' => $sisecd];
        foreach (array_values(array_unique($heyas)) as $i => $h) {
            $in[] = ":heya{$i}";
            $p["heya{$i}"] = $h;
        }
        $sql = str_replace('{HEYA}', 'f_cancelmati.heyacd IN (' . implode(',', $in) . ')', $this->sql(self::D . 'cancelmati_Exists'));
        $z = $h1 === 'Z' ? 1 : 0;
        $s1 = $h1 === '' ? '-' : $h1;
        $s2 = $h2 === '' ? '-' : $h2;

        return $this->selectOne($sql, $p + ['z' => $z, 'z2' => $z, 'h1' => $s1, 'h2' => $s2, 'h1b' => $s1, 'h2b' => $s2]) !== null;
    }
}

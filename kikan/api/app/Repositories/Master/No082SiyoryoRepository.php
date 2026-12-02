<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.82 使用料金マスタ メンテナンス（現行 マスターメンテナンス/syRknMs）の DB 読み書き
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No082SiyoryoRepository extends BaseRepository
{
    /**
     * 書く列（施設・部屋以外の全部。料金表1〜4 × 入場料の段1〜5 × 入場料開始/終了・午前/午後/夜間/全日・延長、
     * 直前割引額 午前/午後/夜間/全日、率9つと適用開始日、登録年月日・最終更新日）
     *
     * @return list<string>
     */
    public static function columns(): array
    {
        $c = [];
        for ($t = 1; $t <= 4; $t++) {
            for ($b = 1; $b <= 5; $b++) {
                foreach (['nyus', 'nyue', 'aryo', 'pryo', 'nryo', 'zryo', 'enryo'] as $f) {
                    $c[] = "{$f}{$t}{$b}";
                }
            }
            foreach (['a', 'p', 'n', 'z'] as $x) {
                $c[] = "wkingk{$t}{$x}";
            }
            foreach (['junbi', 'riha', 'tekyo', 'sueo', 'kritu', 'eritu', 'rihat', 'hkrit', 'dkrit', 'tekib'] as $f) {
                $c[] = "{$f}{$t}";
            }
        }
        $c[] = 'entymd';
        $c[] = 'rewymd';

        return $c;
    }

    /** @return array<string, mixed>|null */
    public function read(string $sisecd, string $heyacd): ?array
    {
        return $this->selectOne($this->sql('Master/No082/siyoryo_Read'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }

    /** @return list<array<string, mixed>> */
    public function listFor(?string $sisecd): array
    {
        return $sisecd === null
            ? $this->select($this->sql('Master/No082/siyoryo_All'))
            : $this->select($this->sql('Master/No082/siyoryo_BySise'), ['sisecd' => $sisecd]);
    }

    /** @param array<string, int|string> $v */
    public function insert(array $v): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No082/siyoryo_Insert'), $v);
    }

    /** @param array<string, int|string> $v */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No082/siyoryo_Update'), $v);
    }

    public function delete(string $sisecd, string $heyacd): int
    {
        return $this->execute(DbException::DELETE, $this->sql('Master/No082/siyoryo_Delete'), ['sisecd' => $sisecd, 'heyacd' => $heyacd]);
    }
}
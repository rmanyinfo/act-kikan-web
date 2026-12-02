<?php

declare(strict_types=1);

namespace App\Repositories\Master;

use App\Exceptions\DbException;
use App\Repositories\Common\BaseRepository;

/**
 * No.84 サポートサービス・雑収入 メンテナンス（現行 マスターメンテナンス/ZaSS の frmZaSS・frmZaSSAdd）
 *
 * 表：m_bihinkyotu（大分類 88＝雑収入、89・90＝サポートサービス）、m_code（DAIBUN・DAICHU・BIHSYB・TANI・TKIGYO）
 * 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
 */
class No084ZaSSRepository extends BaseRepository
{
    /** 書く列（大・中・小分類と、新規登録だけで書く列は別） */
    public const COLUMNS = [
        'tanicd', 'siyou1', 'tekib1', 'tsiyou1', 'ttekib1', 'siyou2', 'tekib2', 'tsiyou2', 'ttekib2',
        'siyou3', 'tekib3', 'tsiyou3', 'ttekib3', 'siyou4', 'tekib4', 'tsiyou4', 'ttekib4',
        'bihkbn', 'bihfki', 'kaskbn', 'huzoku', 'tkigyo', 'tkifax', 'mousim', 'mousimo', 'oline', 'hensim', 'hensimo', 'entymd', 'rewymd',
    ];

    /** @return list<array<string, mixed>> */
    public function codes(string $cdsyu, string $from, string $to): array
    {
        return $this->select($this->sql('Master/No084/code_Range'), ['cdsyu' => $cdsyu, 'cdfrom' => $from, 'cdto' => $to]);
    }

    /** @return list<array<string, mixed>> */
    public function tani(): array
    {
        return $this->select($this->sql('Master/No084/tani_List'));
    }

    /** @return list<array<string, mixed>> */
    public function tkigyo(): array
    {
        return $this->select($this->sql('Master/No084/tkigyo_List'));
    }

    /**
     * 一覧（名称 BIHSYB）
     *
     * @param int|null $kaskbn null＝全部、0＝提供可、1＝提供不可
     * @return list<array<string, mixed>>
     */
    public function list(string $daichu, ?int $kaskbn): array
    {
        $p = ['cdfrom' => $daichu . '00', 'cdto' => $daichu . '99'];

        return $kaskbn === null
            ? $this->select($this->sql('Master/No084/bihsyb_ListAll'), $p)
            : $this->select($this->sql('Master/No084/bihsyb_ListKaskbn'), $p + ['kaskbn' => $kaskbn]);
    }

    /** 現行 frmZaSSAdd.read_Syobun：その中分類の名称コードの最大（なければ null） */
    public function maxBihsyb(string $daichu): ?string
    {
        $r = $this->selectOne($this->sql('Master/No084/bihsyb_Max'), ['cdfrom' => $daichu . '01', 'cdto' => $daichu . '99']);

        return isset($r['cd']) ? (string) $r['cd'] : null;
    }

    /** @return array<string, mixed>|null */
    public function read(string $daibun, string $chubun, string $syobun): ?array
    {
        return $this->selectOne($this->sql('Master/No084/bihin_Read'), ['daibun' => $daibun, 'chubun' => $chubun, 'syobun' => $syobun]);
    }

    /** 現行 syobn_Maximum：MAX(syobun)＋1 を2桁で（読めなければ空） */
    public function nextSyobun(string $daibun, string $chubun): string
    {
        $r = $this->selectOne($this->sql('Master/No084/bihin_MaxSyobun'), ['daibun' => $daibun, 'chubun' => $chubun]);
        $max = preg_match('/^\s*\d+/', (string) ($r['max'] ?? ''), $m) === 1 ? (int) $m[0] : 0;

        return sprintf('%02d', $max + 1);
    }

    /** @param array<string, int|string> $v COLUMNS と daibun・chubun・syobun・syosyb */
    public function insert(array $v): int
    {
        return $this->execute(DbException::INSERT, $this->sql('Master/No084/bihin_Insert'), $v);
    }

    /** @param array<string, int|string> $v COLUMNS と daibun・chubun・syobun */
    public function update(array $v): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No084/bihin_Update'), $v);
    }

    public function delete(string $daibun, string $chubun, string $syobun): int
    {
        return $this->execute(DbException::DELETE, $this->sql('Master/No084/bihin_Delete'), ['daibun' => $daibun, 'chubun' => $chubun, 'syobun' => $syobun]);
    }

    public function updateName(string $cd, string $nihong, string $eisukn): int
    {
        return $this->execute(DbException::UPDATE, $this->sql('Master/No084/code_UpdateName'), ['cd' => $cd, 'nihong' => $nihong, 'eisukn' => $eisukn]);
    }

    /**
     * 分類/名称新規登録（現行 frmZaSSAdd.addData）
     *
     * 中分類が新しいときは DAICHU も追加する。現行は DAICHU の追加で列の指定を間違えていて、続く BIHSYB の追加が必ず失敗していた。
     * Web版は2つを1つのトランザクションで追加する（確認事項 10。種別名は今の DAICHU と同じ「備品種別（大中分類）」）。
     *
     * @param array{cdsyu: string, cd: string, cdsynm: string, nihong: string, eisukn: string}|null $daichu
     * @param array{cdsyu: string, cd: string, cdsynm: string, nihong: string, eisukn: string}       $bihsyb
     */
    public function addCodes(?array $daichu, array $bihsyb, int $ymd): void
    {
        $this->transaction(DbException::INSERT, function () use ($daichu, $bihsyb, $ymd) {
            foreach (array_filter([$daichu, $bihsyb]) as $row) {
                $this->execute(DbException::INSERT, $this->sql('Master/No084/code_Insert'), $row + ['rewymd' => $ymd, 'entymd' => $ymd]);
            }
        });
    }

    /**
     * 一覧表Excel（現行 bihinKyotuMstRead2）
     *
     * @return list<array<string, mixed>>
     */
    public function excel(bool $ss, string $dfrom, string $dto, string $chubun): array
    {
        return $this->select($this->sql($ss ? 'Master/No084/excel_SS' : 'Master/No084/excel_Za'),
            ['dfrom' => $dfrom, 'dto' => $dto, 'chubun' => $chubun === '' ? '%' : $chubun]);
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories\Yoyaku;

use App\Repositories\Common\BaseRepository;

/**
 * No.12 予約照会（現行 Act.Yoyaku.YoyakuSyokai の FormYoyakuSyokai）の DB 読込（読むだけ）
 *
 * SQL は現行の Resources をそのままコピー（resources/sql/Yoyaku/No012）。
 * 現行 SetShori は「@KOKCD」などを文字列で置き換えて値を埋めていたが、Web版は同じ形の条件を作り、値はすべてバインドで渡す。
 * 「予約番号単位」の SQL（ReadYDN・CountYDN）は同じ「@名前」が 3 回出てくるので、出てくるたびに別の名前でバインドする。
 *
 * 2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」
 */
class No012YoyakuSyokaiRepository extends BaseRepository
{
    /** 予約段階のチェック（現行 chkHikiai〜chkHiki） */
    public const CHKS = ['hikiai', 'kaknin1', 'kaknin2', 'jigyo1', 'jigyo2', 'jigyo3', 'shinsei1', 'shinsei2', 'yoyaku', 'event', 'mitu', 'torikeshi', 'tenken', 'hiki'];

    /**
     * コンボの候補（現行 InitComboBox。並びは LoadDataTable の sort と同じ）
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function combos(): array
    {
        $q = fn (string $f, string $sort) => $this->select($this->sql('Yoyaku/No012/' . $f) . ' ORDER BY ' . $sort);

        return [
            'tanto'    => $q('m_code_TantoComboInit', '担当者コード'),
            'tantoA'   => $q('m_code_TantoCombo_A_Init', '担当者コード'),
            'shisetu'  => $q('m_code_ShisetuComboInit', '施設コード'),
            'mokuteki' => $q('m_code_MokutekiComboInit', '目的コード'),
            'naiyo'    => $q('m_code_NaiyoComboInit', '内容コード'),
            'usen'     => $q('m_code_UsenComboInit', '優先コード'),
            'gen'      => $q('m_code_GenComboInit', '減免コード'),
            'tokki'    => $q('m_code_TokkiComboInit', '特記事項CD'),
        ];
    }

    /**
     * 部屋のコンボ（現行 SetShisetu：使用日の名前で出す。使用日は呼ぶ側で決める）
     *
     * @return list<array<string, mixed>>
     */
    public function heya(string $sisecd, int $siyoubi): array
    {
        $sql = str_replace(['@SIYOUBI', '@SHISETU'], [':siyoubi1', ':sisecd'], $this->sql('Yoyaku/No012/m_code_HeyaCombo'));
        $sql = $this->numbered($sql, ':siyoubi1', 'siyoubi', $p);
        $p['sisecd'] = $sisecd;
        foreach (array_keys($p) as $k) {
            if (str_starts_with($k, 'siyoubi')) {
                $p[$k] = $siyoubi;
            }
        }

        return $this->select($sql . ' ORDER BY 部屋コード', $p);
    }

    /**
     * 予約番号の数（現行 CountShori）
     *
     * @param array<string, mixed> $c 条件（No012YoyakuSyokaiController::cond）
     */
    public function count(array $c, int $triflg): int
    {
        $file = $this->anyChk($c) ? 'f_yoyaku_Count' : 'f_yoyaku_CountYDN';
        [$sql, $p] = $this->build($file, $c, $triflg);

        return (int) ($this->selectOne('SELECT count(*) AS n FROM (' . $sql . ') AS q', $p)['n'] ?? 0);
    }

    /**
     * 一覧（現行 ReadShori）
     *
     * triflg 0：検索開始、1：取消枝番除く、2：予約番号単位（段階のチェックがあれば ReadY、なければ ReadYDN）
     * 並びは現行どおり予約番号。現行は同じ予約番号の中の並びを決めていなかったので、Web版は枝番の順にする。
     *
     * @param array<string, mixed> $c
     * @return list<array<string, mixed>>
     */
    public function read(array $c, int $triflg): array
    {
        $file = 'f_yoyaku_Read';
        if ($triflg === 2) {
            [$file, $triflg] = $this->anyChk($c) ? ['f_yoyaku_ReadY', 1] : ['f_yoyaku_ReadYDN', 0];
        }
        [$sql, $p] = $this->build($file, $c, $triflg);

        return $this->select($sql . ' ORDER BY 予約番号, 枝番', $p);
    }

    /** 段階のチェックがひとつでもあるか */
    public function anyChk(array $c): bool
    {
        foreach (self::CHKS as $k) {
            if (! empty($c['chk'][$k])) {
                return true;
            }
        }

        return false;
    }

    /**
     * SQL の「@名前」を条件に置き換える（現行 SetShori と ReadShori の @TELNUM）
     *
     * @param array<string, mixed> $c
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function build(string $file, array $c, int $triflg): array
    {
        $p = [];
        $n = 0;
        $sql = preg_replace_callback('/@([A-Z]+)/', function (array $m) use ($c, $triflg, &$p, &$n) {
            $n++;
            [$frag, $vals] = $this->frag($m[1], $c, $triflg, "_{$n}");
            $p += $vals;

            return $frag;
        }, $this->sql('Yoyaku/No012/' . $file));

        return [(string) $sql, $p];
    }

    /**
     * ひとつの「@名前」の条件（現行 SetShori と同じ形。値はバインド）
     *
     * @param array<string, mixed> $c
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function frag(string $name, array $c, int $triflg, string $s): array
    {
        $like = fn (string $v) => '%' . $v . '%';
        $s2 = fn (string $k) => $k . $s;
        switch ($name) {
            case 'TELNUM':
                // 現行 ReadShori：Replace("@TELNUM", "'" & txtTelNum.Text & "'")（一覧の「電話番号」を選ぶ CASE）
                return [':' . $s2('telnum'), [$s2('telnum') => (string) $c['tel']]];
            case 'KOKCD':
                return $c['kokcd'] === '' ? ['', []] : ['AND  f_yoyakukyotu.kokcd = :' . $s2('kokcd') . ' ', [$s2('kokcd') => $c['kokcd']]];
            case 'KOKNM':
                return $c['koknm'] === '' ? ['', []] : [
                    'AND (f_yoyakukyotu.kokkj LIKE :' . $s2('koknm1') . ' OR f_yoyakukyotu.kokkn LIKE :' . $s2('koknm2') . ') ',
                    [$s2('koknm1') => $like($c['koknm']), $s2('koknm2') => $like($c['koknm'])],
                ];
            case 'TELNM':
                if ($c['tel'] === '') {
                    return ['', []];
                }
                $cols = ['daitel', 'daifax', 'rentel', 'renfax', 'renkei'];
                $p = [];
                foreach ($cols as $i => $col) {
                    $p[$s2('tel' . $i)] = $like($c['tel']);
                }

                return ['AND (' . implode(' OR ', array_map(fn ($col, $i) => "f_yoyakukyotu.{$col} LIKE :" . $s2('tel' . $i), $cols, array_keys($cols))) . ') ', $p];
            case 'SAIJI':
                return $c['saiji'] === '' ? ['', []] : ['AND f_yoyakukyotu.moyonm LIKE :' . $s2('saiji') . ' ', [$s2('saiji') => $like($c['saiji'])]];
            case 'RENNM':
                return $c['rennm'] === '' ? ['', []] : [
                    'AND (f_yoyakukyotu.renkj LIKE :' . $s2('rennm1') . ' OR f_yoyakukyotu.renkn LIKE :' . $s2('rennm2') . ') ',
                    [$s2('rennm1') => $like($c['rennm']), $s2('rennm2') => $like($c['rennm'])],
                ];
            case 'CHKS':
                return $this->chks($c, $s);
            case 'USEDAY':
                return $this->range($c['useday'], 'f_yoyakusyosai.siyoub', $s2('useday'));
            case 'ENDDAY':
                return $this->range($c['endday'], 'f_yoyakukyotu.endymd', $s2('endday'));
            case 'KYSYMD':
                return $this->range($c['kysymd'], 'f_yoyakukyotu.kysymd', $s2('kysymd'));
            case 'TORI':
                return [$triflg === 1 ? 'AND f_yoyakusyosai.torflg = 0 ' : '', []];
            case 'WARIFLG':
                return [$c['wari'] ? 'AND f_yoyakukyotu.wariflg = 1 ' : '', []];
            case 'WEBFLG':
                return [$c['web'] ? 'AND (f_yoyakukyotu.wentymd <> 0 or f_yoyakukyotu.wenthms <> 0 ) ' : '', []];
            case 'TEKIFLG':
                return [$c['sftn'] ? 'AND f_yoyakusyosai.tekiflg = 1 ' : '', []];
            case 'USENFLG':
                return [$c['usen'] ? 'AND f_yoyakukyotu.usenflg = 1 ' : '', []];
            case 'USEN':
                // 優先にチェックがあって理由を選んだときだけ
                return $c['usen'] && $c['usenCd'] !== '' ? ['AND f_yoyakukyotu.usenkbn = :' . $s2('usen') . ' ', [$s2('usen') => $c['usenCd']]] : ['', []];
            case 'GENMEN':
                if (! $c['gen']) {
                    return ['', []];
                }

                return $c['genCd'] !== '' ? ['AND f_yoyakukyotu.genmcd = :' . $s2('gen') . ' ', [$s2('gen') => $c['genCd']]] : ['AND f_yoyakukyotu.genmcd <> 0 ', []];
            case 'CAN':
                return [$c['can'] ? 'AND ( f_yoyakusyosai.canflg1 = 1 OR f_yoyakusyosai.canflg2 = 1 OR f_yoyakusyosai.canflg3 = 1 ) ' : '', []];
            case 'NET':
                return [$c['net'] ? 'AND f_yoyakusyosai.net = 1 ' : '', []];
            case 'KKG':
                return [$c['kkg'] === 'ari' ? 'AND f_yoyakusyosai.kkg = 1 ' : ($c['kkg'] === 'nasi' ? 'AND f_yoyakusyosai.kkg = 0 ' : ''), []];
            case 'TOKKIJK':
                // 現行：特記事項 1〜3 のうち、最後に選ばれているものだけで探す（「OR 」で上書きしているため。確認事項 49）
                $t = '';
                foreach ($c['tokki'] as $v) {
                    if ($v !== '') {
                        $t = $v;
                    }
                }

                return $t === '' ? ['', []] : ['And ((f_yoyakukyotu.tokkijk Like :' . $s2('tokki') . ' ))', [$s2('tokki') => $like($t)]];
            case 'TANTO':
                return $c['tanto'] === '' ? ['', []] : [
                    'AND (f_yoyakukyotu.tantcd1 = :' . $s2('tanto1') . ' OR f_yoyakukyotu.tantcd2 = :' . $s2('tanto2') . ') ',
                    [$s2('tanto1') => $c['tanto'], $s2('tanto2') => $c['tanto']],
                ];
            case 'SHISETU':
                return $c['shisetu'] === '' ? ['', []] : ['AND f_yoyakusyosai.sisecd = :' . $s2('sise') . ' ', [$s2('sise') => $c['shisetu']]];
            case 'HEYA':
                return $c['heya'] === '' ? ['', []] : ['AND f_yoyakusyosai.heyacd = :' . $s2('heya') . ' ', [$s2('heya') => $c['heya']]];
            case 'MOKUTEKI':
                return $c['mokuteki'] === '' ? ['', []] : ['AND f_yoyakukyotu.mokucd = :' . $s2('moku') . ' ', [$s2('moku') => $c['mokuteki']]];
            case 'NAIYO':
                return $c['naiyo'] === '' ? ['', []] : ['AND f_yoyakukyotu.jankbn = :' . $s2('naiyo') . ' ', [$s2('naiyo') => $c['naiyo']]];
        }

        // SQL にあるのに条件が無い名前（無いはず）：現行と同じく何も入れない
        return ['', []];
    }

    /**
     * 期間（「指定する」に印があるときだけ。値は yyyyMMdd）
     *
     * @param array{0: string, 1: string}|null $r
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function range(?array $r, string $col, string $k): array
    {
        if ($r === null) {
            return ['', []];
        }

        return ["AND {$col} >= :{$k}a AND {$col} <= :{$k}b ", ["{$k}a" => $r[0], "{$k}b" => $r[1]]];
    }

    /**
     * 予約段階（現行 SetShori の @CHKS。事業計画書・予約申込書は印の組み合わせで条件が変わる）
     *
     * @param array<string, mixed> $c
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function chks(array $c, string $s): array
    {
        if (! $this->anyChk($c)) {
            return ['', []];
        }
        $k = $c['chk'];
        $p = [];
        $q = 'AND ( 0 = 1 ';
        if (! empty($k['hikiai'])) {
            $q .= " OR ( f_yoyakukyotu.dankai = '1' And f_yoyakukyotu.kypymd = 0 ) ";
        }
        // 仮予約確認書：締日が今日より前か（現行 Now.ToString("yyyyMMdd")）
        if (! empty($k['kaknin1'])) {
            $q .= " OR ( f_yoyakukyotu.dankai = '1' And f_yoyakukyotu.kypymd <> 0 And  f_yoyakukyotu.kysymd < :today1{$s} ) ";
            $p["today1{$s}"] = $c['today'];
        }
        if (! empty($k['kaknin2'])) {
            $q .= " OR ( f_yoyakukyotu.dankai = '1' And f_yoyakukyotu.kypymd <> 0 And  f_yoyakukyotu.kysymd >= :today2{$s} ) ";
            $p["today2{$s}"] = $c['today'];
        }
        $j1 = ! empty($k['jigyo1']);
        $j2 = ! empty($k['jigyo2']);
        $j3 = ! empty($k['jigyo3']);
        if ($j1) {
            if ($j2) {
                $q .= $j3 ? " OR f_yoyakukyotu.dankai = '2' " : " OR ( f_yoyakukyotu.dankai = '2' And f_yoyakukyotu.jksflg = 0 ) ";
            } else {
                $q .= $j3
                    ? " OR ( f_yoyakukyotu.dankai = '2' And f_yoyakukyotu.jkcflg = 0 And f_yoyakukyotu.jksflg = 0 ) OR ( f_yoyakukyotu.dankai = '2' And f_yoyakukyotu.jksflg = 1 ) "
                    : " OR ( f_yoyakukyotu.dankai = '2' And f_yoyakukyotu.jkcflg = 0 And f_yoyakukyotu.jksflg = 0 ) ";
            }
        } elseif ($j2) {
            $q .= $j3 ? " OR ( f_yoyakukyotu.dankai = '2' And f_yoyakukyotu.jkcflg = 1 ) " : " OR ( f_yoyakukyotu.dankai = '2' And f_yoyakukyotu.jkcflg = 1 And f_yoyakukyotu.jksflg = 0 ) ";
        } elseif ($j3) {
            $q .= " OR ( f_yoyakukyotu.dankai = '2' And f_yoyakukyotu.jkcflg = 1 And f_yoyakukyotu.jksflg = 1 ) ";
        }
        $s1 = ! empty($k['shinsei1']);
        $s2 = ! empty($k['shinsei2']);
        if ($s1) {
            $q .= $s2 ? " OR f_yoyakukyotu.dankai = '3' " : " OR ( f_yoyakukyotu.dankai = '3' And f_yoyakukyotu.ymcflg = 0 ) ";
        } elseif ($s2) {
            $q .= " OR ( f_yoyakukyotu.dankai = '3' And f_yoyakukyotu.ymcflg = 1 ) ";
        }
        foreach (['yoyaku' => '4', 'event' => '5', 'mitu' => 'M', 'torikeshi' => '7', 'tenken' => '9', 'hiki' => 'H'] as $key => $d) {
            if (! empty($k[$key])) {
                $q .= " OR f_yoyakukyotu.dankai = '{$d}' ";
            }
        }

        return [$q . ') ', $p];
    }

    /**
     * 同じ名前のバインドが何回も出てくるとき、2 回目からは別の名前にする（PDO は同じ名前を 2 回使えない）
     *
     * @param array<string, mixed>|null $p
     */
    private function numbered(string $sql, string $ph, string $base, ?array &$p): string
    {
        $p = [];
        $i = 0;

        return (string) preg_replace_callback('/' . preg_quote($ph, '/') . '\b/', function () use (&$i, &$p, $base) {
            $i++;
            $p[$base . $i] = null;

            return ':' . $base . $i;
        }, $sql);
    }
}

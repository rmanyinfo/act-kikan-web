<?php

declare(strict_types=1);

namespace App\Services\Yoyaku\No011;

use App\Exceptions\KikanMessageException;
use App\Repositories\Common\MasterRepository;
use App\Repositories\Common\RyokinMasterRepository;
use App\Repositories\Common\Yoyaku\YoyakuSyosaiKoshinRepository;
use App\Repositories\Yoyaku\No008ShisetuYoyakuRepository;
use App\Repositories\Yoyaku\No011ShisetuYoyakuSyosaiRepository;
use App\Services\Common\Ryokin\HanteiService;

/**
 * No.11 予約詳細・No.17 見積詳細の表示（GET syosai）で、画面に入れる値・押せる部品・一覧を組み立てる。
 * 現行 Load → ReadShoriMain → SetDispData → EditOn/EditOff → SetHeyaName → SetMemoBTN の結果。
 * 2026-12-09 ソース整理：No011ShisetuYoyakuSyosaiController の syosai の本体・keigenRitu・押せなくする部品の一覧を、中身はそのまま移した。
 * コントローラの $this->mitu・$this->title は引数 $mitu・$title で受け取る。
 */
final class SyosaiHyojiService
{
    /** No.17 の EditOff で押せなくする部品（収入確定後も入場者数を変えられるようにした現行 No.11 の作りの残り。打合せ情報（grp5）も） */
    private const EDIT_OFF_MITU = ['pnlSub1', 'grp1', 'cmbMokucd1', 'cmbMokucd2', 'txtSubnm1', 'txtSubnm2', 'cmbReisyb1', 'cmbReisyb2', 'txtBiko',
        'txtNinzu1', 'txtNinzu2', 'txtNinzu3', 'grp3', 'grp4', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit', 'btnTorikesi', 'btnTouroku', 'GroupBox1'];

    /** 収入確定後もペナルティなどを変えられるようにした部品（現行 EditOff で押せなくするもの） */
    private const EDIT_OFF = ['numGenmri', 'cmbGenmcd', 'chkTeki', 'chkEiri', 'chkRihaT', 'chkPena', 'txtPenar', 'chkWariflg', 'txtWarikin',
        'dtpSiyoub', 'cmbSisecd', 'cmbHeyacd', 'cmbSiyouh1', 'cmbSiyouh2', 'txtStatim', 'txtEndtim', 'txtINtime', 'txtJsta', 'txtJend',
        'txtRsta1', 'txtRend1', 'txtKaijou1', 'txtHsta1', 'txtHend1', 'txtNyujou1', 'txtReista1', 'txtReiend1', 'txtNinzu1',
        'txtRsta2', 'txtRend2', 'txtKaijou2', 'txtHsta2', 'txtHend2', 'txtNyujou2', 'txtReista2', 'txtReiend2', 'txtNinzu2',
        'txtRsta3', 'txtRend3', 'txtKaijou3', 'txtHsta3', 'txtHend3', 'txtNyujou3', 'txtReista3', 'txtReiend3', 'txtNinzu3',
        'chkReikbn', 'txtTsta', 'txtTend', 'txtSsta', 'txtSend', 'txtOUTtime', 'chkOto', 'chkNet', 'chkKkg', 'grp3', 'grp4', 'GroupBox1',
        'chkCho1', 'grpCho1', 'chkCho2', 'grpCho2', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit', 'btnTorikesi', 'btnTouroku', 'btnCMSyokai'];

    public function __construct(
        private readonly No011ShisetuYoyakuSyosaiRepository $repo,
        private readonly No008ShisetuYoyakuRepository $yoyaku,
        private readonly MasterRepository $master,
        private readonly RyokinMasterRepository $ryokin,
        private readonly YoyakuSyosaiKoshinRepository $koshinRepo,
    ) {
    }

    /**
     * 表示の値（コントローラがそのまま JSON にして返す）。
     * $no は予約番号 7 桁、$yn・$yr はその年・連番、$kakutei・$disp は収入確定済・ほかの人が編集中（No.17 は false）
     */
    public function hyoji(string $no, int $yn, int $yr, int $eda, bool $kakutei, bool $disp, bool $mitu, string $title): array
    {
        // ReadYoyakuKyotu・ReadYoyakuSyosai（無ければ現行と同じメッセージ）
        $k = $this->yoyaku->kyotu($yn, $yr);
        $s = $k === null ? null : $this->repo->syosai($yn, $yr, $eda);
        if ($k === null || $s === null) {
            throw new KikanMessageException($title, '該当の予約番号は未登録です。', 404);
        }
        $ki = fn (string $c) => (int) ($k[$c] ?? 0);
        $i = fn (string $c) => (int) ($s[$c] ?? 0);
        $t = fn (string $c) => trim((string) ($s[$c] ?? ''));
        $h = fn (int $n) => $n === 0 ? '' : (string) $n;              // 現行 ToString("#")
        $n0 = fn (int $n) => number_format($n);                      // 現行 ToString("#,##0")
        $messages = [];
        $msg = function (string $m) use (&$messages, $title) {
            $messages[] = ['title' => $title, 'message' => $m];
        };

        // ── SetDispData
        $dankai = trim((string) $k['dankai']);
        $label = $this->yoyaku->codeName('DANKAI', $dankai);
        if ($dankai === '1' && $ki('kypymd') !== 0) {
            $label = '仮予約';
        }
        if ($dankai === '2' && $ki('jigyob') !== 0 && $ki('jkcflg') === 1 && $ki('jksflg') !== 1) {
            $label = '計画書決裁中';
        }
        if ($dankai === '2' && $ki('jigyob') !== 0 && $ki('jkcflg') === 1 && $ki('jksflg') === 1) {
            $label = '計画書決裁済';
        }
        if ($dankai === '3' && $ki('sinseb') !== 0 && $ki('ymcflg') === 1 && $ki('ymsflg') !== 1) {
            $label = '申込書決裁中';
        }

        // 使用日（日付にならなければ今日。現行どおり）
        $siyoub = $i('siyoub');
        $ymdOk = checkdate(intdiv($siyoub, 100) % 100, $siyoub % 100, intdiv($siyoub, 10000));
        $ymd = $ymdOk ? $siyoub : (int) date('Ymd');
        $date = sprintf('%04d-%02d-%02d', intdiv($ymd, 10000), intdiv($ymd, 100) % 100, $ymd % 100);
        $youbi = ['日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日'][(int) date('w', (int) strtotime($date))];

        // 部屋のコンボ（SetSisetuName：貸出しする部屋で、主室か、諸室のうち表示区分 2 のもの。名前は使用日に合わせる）
        $sisecd = $t('sisecd');
        $heyacd = $t('heyacd');
        [$heyaItems, $heyaSel] = $this->heyaCombo($sisecd, $ymd, $heyacd);

        // 料金の欄
        $siyouh1 = $t('siyouh1');
        $siyouh2 = $t('siyouh2');
        $ryoh = implode(' ', array_filter([$t('ryoh1'), $t('ryoh2'), $t('ryoh3')], fn ($x) => $x !== ''));
        $pk = $this->repo->cyusyaKen($yn, $yr, $eda);

        // 軽減率（keigen_Check：部屋別使用料の率を使用日で選び、休日区分で平日・休日の率を使う）
        $kgr = $this->keigenRitu($sisecd, $heyaSel, $ymd, $msg) ?? $i('kgritu');

        // 部屋の情報（SetHeyaName のうち値。時間帯区分は使用日で選ぶ）
        $heya = $heyaSel === '' ? null : $this->ryokin->heya($sisecd, $heyaSel);
        $timkbn = '';
        if ($heya !== null) {
            $hy = fn (string $c) => (int) ($heya[$c] ?? 0);
            $timkbn = (string) ($ymd >= $hy('btekib2')
                ? ($ymd >= $hy('btekib3') ? ($ymd >= $hy('btekib4') ? $hy('timkbn4') : $hy('timkbn3')) : $hy('timkbn2'))
                : $hy('timkbn'));
        }

        // キャン中（A・P・N）：時間帯で押せるものが決まり、押せるときだけ印を付ける
        $canEn = match ($siyouh1 . $siyouh2) {
            'A' => [true, false, false], 'P' => [false, true, false], 'N' => [false, false, true],
            'AP' => [true, true, false], 'PN' => [false, true, true], 'AN' => [true, false, true], 'Z' => [true, true, true],
            default => [false, false, false],
        };
        $canChk = [$i('canflg1') === 1 && $canEn[0], $i('canflg2') === 1 && $canEn[1], $i('canflg3') === 1 && $canEn[2]];
        if ($mitu) {
            // No.17 にはキャン中が無い（時間帯・部屋はいつも選べる）
            $canEn = [false, false, false];
            $canChk = [false, false, false];
        }

        // 減免の印
        $genmri = $i('genmri');
        $genTeki = '';
        if ($genmri === 0) {
            $genTeki = $i('genmcd') === 0 ? '' : '減免非適用';
        } else {
            $genTeki = $genmri === $i('tgenmri') ? '減免適用中' : ($i('tgenmri') === 0 ? '減免非適用' : '減免変更要');
        }

        // ── 押せる・押せない（現行の順のとおり。書いていない部品は押せる）
        $en = ['chkKkg' => false, 'btnCMSyokai' => false, 'chkCanA' => false, 'chkCanP' => false, 'chkCanN' => false];
        // 2026-12-04：SetDispData で印を付けたときのイベント（現行 chkNet_CheckedChanged：ネット利用に印 → 回線工事が押せる（Designer では押せない）。
        // chkTeki_CheckedChanged：市負担適用に印 → 営利目的は押せない）
        $en['chkKkg'] = $i('net') !== 0;
        if ($i('tekiflg') !== 0) {
            $en['chkEiri'] = false;
        }
        // 市負担適用（SetDispData：顧客が市負担の対象で公益のときだけ決める。営利の印があれば押せない。2026-12-03 区切り3）
        if ($ki('sftnflg') === 1 && $ki('rieflg') === 0) {
            $en['chkTeki'] = $kgr !== 0 && $ymd >= 20150401 && $ymd < 20990331 && $i('nyujou1') <= 1000 && $i('nyujou2') <= 1000;
        }
        if ($i('eiri') !== 0 && $i('tekiflg') === 0) {
            $en['chkTeki'] = false;
        }
        // 時間帯を入れたとき（SetSiyou2）
        if ($siyouh1 === 'Z') {
            $en['cmbSiyouh2'] = false;
        } elseif (! $kakutei) {
            $en['cmbSiyouh2'] = true;
        }
        $en['grpCho1'] = $i('cyoflg1') !== 0;
        $en['grpCho2'] = $i('cyoflg2') !== 0;
        [$en['chkCanA'], $en['chkCanP'], $en['chkCanN']] = $canEn;
        // Can_chk
        $all = 0;
        foreach ([$siyouh1, $siyouh2] as $x) {
            $all += in_array($x, ['A', 'P', 'N'], true) ? 1 : ($x === 'Z' ? 3 : 0);
        }
        $cnt = count(array_filter($canChk));
        $canC = 'なし';   // 画面の初めの値（収入確定済でキャン中が無いときはこのまま）
        if ($cnt === 0) {
            if (! $kakutei) {
                $canC = 'なし';
                $en['cmbHeyacd'] = $en['cmbSiyouh1'] = $en['cmbSiyouh2'] = true;
            }
        } elseif ($all === $cnt) {
            $canC = '全部';
            $en['cmbHeyacd'] = $en['cmbSiyouh1'] = $en['cmbSiyouh2'] = false;
        } else {
            $canC = '一部';
            $en['cmbHeyacd'] = false;
            $en['cmbSiyouh1'] = $en['cmbSiyouh2'] = true;
        }

        // ReadShoriMain の残り（取消済・収入確定済・編集中なら編集させない）
        $torflg = $i('torflg');
        $cancelled = $torflg !== 0 || $dankai === '7';
        if ($cancelled) {
            $msg('当予約は、既に取り消されています');
        }
        $editable = ! $cancelled && ! $kakutei && ! $disp;
        $updateChk = $editable;
        $cancelmati = false;
        if ($mitu) {
            if ($editable) {
                // No.17 EditOn（見積のみ作成は打合せ情報を入力させない。キャンセル待ちのボタンは無い）
                foreach (['pnlSub1', 'grp1', 'grp3', 'grp4', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit'] as $c) {
                    $en[$c] = true;
                }
                $en['GroupBox1'] = false;
            } else {
                // No.17 EditOff（取消済のメッセージだけ。収入確定済・確認書の日付は見ない）
                foreach (self::EDIT_OFF_MITU as $c) {
                    $en[$c] = false;
                }
            }
        } elseif ($editable) {
            // EditOn
            foreach (['pnlSub1', 'grp1', 'grp3', 'grp4', 'GroupBox1', 'GroupBox2', 'btnBihinMeisai', 'btnSyosituEdit', 'btnBihinEdit', 'btnZatuEdit', 'pnlAction'] as $c) {
                $en[$c] = true;
            }
            $cancelmati = $sisecd !== '' && $heyaSel !== '' && $this->yoyaku->hasCancelmati($siyoub, $sisecd, $heyaSel, $siyouh1, $siyouh2);
            $en['btnCMSyokai'] = $cancelmati;
        } else {
            // EditOff
            foreach (self::EDIT_OFF as $c) {
                $en[$c] = false;
            }
            if ($torflg === 2) {
                // 取消した詳細：前の規制の元として残っていれば「他部屋規制」を押せる
                $en['btnTKisei'] = $this->repo->jyokyoChk((int) $no, $eda);
            }
            $en['btnBihinMeisai'] = true;
            $en['btnCancelmati'] = true;
            if ($disp) {
                $msg('編集中のため閲覧のみ可能です');
            } elseif ($ki('kyokab') !== 0 && $ki('kyokab') <= 20190930) {
                $msg('予約確認書発行日が2019/09/30以前の場合は、データの変更はできません');
                $en['btnTouroku'] = false;
            } elseif ($kakutei) {
                $msg('収入確定済みのため使用人数の登録のみ可能です');
                $en['txtNinzu1'] = $en['txtNinzu2'] = $en['txtNinzu3'] = true;
                $en['btnTouroku'] = true;
            } else {
                // 取消済でも、ペナルティ・調整額は変えられる
                $updateChk = true;
                $en['chkPena'] = true;
                $en['txtPenar'] = $i('penkbn') !== 0;
                $en['chkCho1'] = true;
                $en['grpCho1'] = $i('cyoflg1') !== 0;
                $en['chkCho2'] = true;
                $en['grpCho2'] = $i('cyoflg2') !== 0;
                $en['btnTouroku'] = true;
            }
        }

        // SetHeyaName（外線・諸室入力・リハーサル室単独利用）
        // （部屋が選べていなければ、現行は何もしないで抜ける）
        if ($heyaSel !== '') {
            $en['cmbGaisen'] = $heya !== null && (int) $heya['gaikbn'] !== 0;
        }
        $rihaT = $i('rihatan') !== 0;
        $touColor = false;
        if (! $disp && $heyaSel !== '') {
            $en['btnSyosituEdit'] = $this->repo->syoshituUmu($sisecd, $heyaSel === '0004' ? '0002' : $heyaSel);
            $riha = ($sisecd === '01' && in_array($heyaSel, ['1001', '1002'], true)) || ($sisecd === '02' && $heyaSel === '1001');
            $en['chkRihaT'] = $riha;
            if (! $riha && $rihaT) {
                // 現行：印を外したイベントで、編集できるときは「登録」がピンクになる
                $rihaT = false;
                if ($updateChk) {
                    $touColor = true;
                    $en['btnTouroku'] = true;
                }
            }
        }

        // SetMemoBTN（その日・部屋・時間帯の台帳メモ）
        [$memoColor, $memoD] = $this->memoBtn($i, $sisecd, $heyaSel, $ymd, $siyouh1, $siyouh2);

        // 他部屋規制のボタンの色（Load。No.17 には無い）
        $kc = $mitu ? ['n1' => 0, 'n2' => 0] : $this->repo->kiseiCount((int) $no, $eda);
        $tkiseiBack = $kc['n1'] > 0 ? ($kc['n2'] > 0 ? 'GradientInactiveCaption' : 'ControlLightLight') : 'ControlLight';

        $sumSonota = $i('denkir') + $i('suidor') + $i('cyusyar') + $i('zatur') + $i('telr');
        $tx = [
            'txtYoyakuNo' => $no, 'txtYoyakuNoEda' => (string) $eda, 'txtMaxEda' => (string) $ki('maxeda'), 'txtDankai' => $dankai,
            'txtYoyakuDankai' => $label, 'txtMoyonm' => (string) ($k['moyonm'] ?? ''), 'txtKokkj' => (string) ($k['kokkj'] ?? ''),
            'txtYoubi' => $youbi,
            'txtStatim' => $h($i('statim')), 'txtINtime' => $h($i('nyukan') !== 0 ? $i('nyukan') : $i('statim')),
            'txtEndtim' => $h($i('endtim')), 'txtOUTtime' => $h($i('taikan') !== 0 ? $i('taikan') : $i('endtim')),
            'txtEnchob' => (string) $i('enchob'), 'txtEnchoa' => (string) $i('enchoa'),
            'txtJunbih' => $t('junbih'), 'txtJsta' => $h($i('j_sta')), 'txtJend' => $h($i('j_end')),
            'txtTekyoh' => $t('tekyoh'), 'txtTsta' => $h($i('t_sta')), 'txtTend' => $h($i('t_end')),
            'txtSueokih' => $t('sueokih'), 'txtSsta' => $h($i('s_sta')), 'txtSend' => $h($i('s_end')),
            'txtSubnm1' => $t('subnm1'), 'txtSubnm2' => $t('subnm2'),
            'txtPenar' => $n0($i('penar')), 'txtWarikin' => $n0($i('warikin')),
            'txtDenkis' => $n0($i('denkis')), 'txtDenkir' => $n0($i('denkir')), 'txtSuidos' => $n0($i('suidos')), 'txtSuidor' => $n0($i('suidor')),
            'txtTelr' => $n0($i('telr')), 'txtReihosei' => $n0($i('reihosei')), 'txtCyusyar' => $n0($i('cyusyar')), 'txtZatur' => $n0($i('zatur')),
            'txtSiser' => $n0($i('skijyr') + $i('schokr')), 'txtSyosir' => $n0($i('syosir')), 'txtReir' => $n0($i('reir') + $i('reihosei')),
            'txtBihinr' => $n0($i('bihinr')), 'txtSonotr' => $n0($sumSonota), 'txtGokeir' => $n0($i('gokeir')),
            'txtSiserKi' => $n0($i('skijyr')), 'txtSiserEn' => $n0($i('schokr')), 'txtSyosirKi' => $n0($i('sskijyg')), 'txtSyosirEn' => $n0($i('sschokg')),
            'txtCyusyarD' => $n0($i('cyusyar')), 'txtWarikinD' => $n0($i('warikin')), 'txtPenarD' => $n0($i('penar')), 'txtPenaltyR' => '',
            'txtKGR' => $n0($kgr), 'txtKoFTG' => $n0($i('kftng')), 'txtShFTG' => $n0($i('sftng')),
            'txtBihinG' => $n0($i('bihinr') + $i('denkir') + $i('suidor')), 'txtpkG' => $n0($pk), 'txtdsG' => $n0($i('denkir') + $i('suidor')),
            'txtZatuG' => $n0($i('zatur') + $i('telr')), 'txttelG' => $n0($i('telr')),
            'txtTimkbn' => $timkbn, 'txtKyukbn' => (string) $i('kyukbn'), 'txtHukkbn' => (string) $i('hukkbn'),
            'txtUchibiko' => (string) ($s['biko'] ?? ''), 'txtzei1' => (string) ($s['zei1'] ?? ''), 'txtzei2' => (string) ($s['zei2'] ?? ''),
            'txtSyukbn' => $heya === null ? '' : (string) (int) $heya['syukbn'],
            'txtSyukbnnm' => $heya === null ? '' : ((int) $heya['syukbn'] === 0 ? '主室' : '諸室'),
            'txtUchi1' => $i('cyoflg1') === 0 ? '' : $t('uchinm1'), 'txtChogk1' => $i('cyoflg1') === 0 ? '' : $n0($i('cyosgk1')),
            'txtTok1' => $i('cyoflg1') === 0 ? '' : $t('uchinm1'), 'txtTokgk1' => $i('cyoflg1') === 0 ? '' : $n0($i('cyosgk1')),
            'txtTokF1' => $i('cyoflg1') !== 0 && $i('kgflg1') !== 0 ? '▲' : '',
            'txtUchi2' => $i('cyoflg2') === 0 ? '' : $t('uchinm2'), 'txtChogk2' => $i('cyoflg2') === 0 ? '' : $n0($i('cyosgk2')),
            'txtTok2' => $i('cyoflg2') === 0 ? '' : $t('uchinm2'), 'txtTokgk2' => $i('cyoflg2') === 0 ? '' : $n0($i('cyosgk2')),
            'txtTokF2' => $i('cyoflg2') !== 0 && $i('kgflg2') !== 0 ? '▲' : '',
            'txtSaihsk' => $t('saihsk'), 'txtTimehsk' => $t('timehsk'),
            'txtYotenin1' => $n0($i('yotenin1')), 'txtYotenin2' => $n0($i('yotenin2')),
            'txtEizohsk' => $t('eizohsk'), 'txtCablehsk' => $t('cablehsk'), 'txtMochihsk' => $t('mochihsk'),
            'txtEathsk' => $t('eathsk'), 'txtGyonm' => $t('gyonm'), 'txtBupphsk' => $t('bupphsk'), 'txtNimohsk' => $t('nimohsk'),
            'txtCanC' => $canC, 'txtMemoD' => $memoD,
        ];
        foreach ([1, 2, 3] as $j) {
            $tx += [
                "txtRihah{$j}" => $t("rihah{$j}"), "txtRsta{$j}" => $h($i("r_sta{$j}")), "txtRend{$j}" => $h($i("r_end{$j}")),
                "txtKaijou{$j}" => $h($i("kaijou{$j}")),
                "txtHonh{$j}" => $t("honh{$j}"), "txtHsta{$j}" => $h($i("h_sta{$j}")), "txtHend{$j}" => $h($i("h_end{$j}")),
                "txtNyujou{$j}" => $n0($i("nyujou{$j}")), "txtReista{$j}" => $h($i("reista{$j}")), "txtReiend{$j}" => $h($i("reiend{$j}")),
                "txtNinzu{$j}" => $n0($i("ninzu{$j}")),
            ];
        }
        $code2 = fn (int $n) => $n === 0 ? '' : sprintf('%02d', $n);

        return [
            'yoyano' => $no,
            'eda' => $eda,
            // 表示したときの印（登録のとき、ほかの人が変えていないかを見る。現行 UpdateMaeCheck）
            'token' => SyosaiTourokuService::token($this->koshinRepo->syosai($yn, $yr, $eda) ?? []),
            'kokcd' => (string) ($k['kokcd'] ?? ''),
            'tx' => $tx,
            // コンボの値（現行 SelectedValue に入れた値。候補に無ければ空になる）
            'sel' => [
                'cmbTanto1' => $i('tantou1') === 0 ? '' : sprintf('%05d', $i('tantou1')),
                'cmbTanto2' => $i('tantou2') === 0 ? '' : sprintf('%05d', $i('tantou2')),
                'cmbGenmcd' => $code2($i('genmcd')), 'cmbSisecd' => $sisecd, 'cmbHeyacd' => $heyaSel,
                'cmbGaisen' => $heya === null ? '' : (string) (int) $heya['gaikbn'],
                'cmbSiyouh1' => $siyouh1, 'cmbSiyouh2' => $siyouh2,
                'cmbMokucd1' => $code2($i('mokucd1')), 'cmbMokucd2' => $code2($i('mokucd2')),
                'cmbReisyb1' => $code2($i('reisyb1')), 'cmbReisyb2' => $code2($i('reisyb2')),
                'cmbHsyu1' => $i('cyoflg1') === 0 ? '0' : (string) $i('hiyosyu1'), 'cmbHsyu2' => $i('cyoflg2') === 0 ? '0' : (string) $i('hiyosyu2'),
                'cmbSaidisp' => (string) $i('saidisp'), 'cmbTimedisp' => (string) $i('timedisp'), 'cmbRayout' => (string) $i('rayout'),
                'cmbBihinsiyo' => (string) $i('bihinsiyo'), 'cmbEizosiji' => (string) $i('eizosiji'), 'cmbCablesiji' => (string) $i('cablesiji'),
                'cmbMochisiji' => (string) $i('mochisiji'), 'cmbEatsiji' => (string) $i('eatsiji'), 'cmbBuppsiji' => (string) $i('buppsiji'),
                'cmbNimosiji' => (string) $i('nimosiji'),
                'numGenmri' => (string) max(0, min(100, $genmri)),
                'dtpSiyoub' => $date,
            ],
            // チェックの印
            'chk' => [
                'chkReikbn' => $i('reikbn') !== 0, 'chkCancel' => $i('kyaflg') !== 0, 'chkEiri' => $i('eiri') !== 0 && $i('tekiflg') === 0,
                'chkPena' => $i('penkbn') !== 0, 'chkWariflg' => $i('wariflg') !== 0, 'chkTeki' => $i('tekiflg') !== 0,
                'chkOto' => $i('otoflg') !== 0, 'chkNet' => $i('net') !== 0, 'chkKkg' => $i('kkg') !== 0, 'chkRihaT' => $rihaT,
                'chkCho1' => $i('cyoflg1') !== 0, 'radAdd1' => $i('cyoflg1') === 0 || $i('kgflg1') === 0, 'radDec1' => $i('cyoflg1') !== 0 && $i('kgflg1') !== 0,
                'chkCho2' => $i('cyoflg2') !== 0, 'radAdd2' => $i('cyoflg2') === 0 || $i('kgflg2') === 0, 'radDec2' => $i('cyoflg2') !== 0 && $i('kgflg2') !== 0,
                'chkPC' => $i('pcflg') !== 0, 'chkPJ' => $i('pjflg') !== 0,
                'chkCanA' => $canChk[0], 'chkCanP' => $canChk[1], 'chkCanN' => $canChk[2], 'chkCAN' => false,
            ],
            'en' => $en,
            // 見た目
            'ryoh' => $ryoh,
            'genTeki' => $genTeki,
            'kgrShow' => $i('tekiflg') !== 0,
            'memo' => $memoColor,
            'tkiseiBack' => $tkiseiBack,
            'touColor' => $touColor,
            'cancelmati' => $cancelmati,
            'editable' => $editable,
            // 一覧
            ...$this->ichiran($yn, $yr, $eda),
            // 部屋のコンボ（使用日に合わせた名前）
            'heya' => $heyaItems,
            'messages' => $messages,
        ];
    }

    /**
     * 部屋のコンボ（SetSisetuName）と、選ぶ部屋コード（2026-12-09 ソース整理：hyoji から分けた）
     *
     * @return array{0: list<array{cd: string, nm: string}>, 1: string}
     */
    private function heyaCombo(string $sisecd, int $ymd, string $heyacd): array
    {
        $heyaItems = [];
        foreach ($this->master->heya($sisecd, $ymd) as $r) {
            $syukbn = (int) $r['syukbn'];
            if ((int) $r['kaskbn'] === 0 && ($syukbn === 0 || ($syukbn === 1 && (int) $r['heyakbn'] === 2))) {
                $heyaItems[] = ['cd' => trim((string) $r['heyacd']), 'nm' => (string) $r['heyanm_siyoub']];
            }
        }
        // 予約の部屋がコンボに無ければ、その部屋を足す（現行 m_code_HeyaComboChk。貸出ししない部屋なら空）
        $heyaSel = '';
        if (ctype_digit($heyacd)) {
            $code4 = sprintf('%04d', (int) $heyacd);
            foreach ($heyaItems as $it) {
                if ($it['cd'] !== '' && str_starts_with($code4, $it['cd'])) {
                    $heyaSel = $it['cd'];
                    break;
                }
            }
            if ($heyaSel === '') {
                $add = $this->repo->heyaComboChk($sisecd, $code4, $ymd);
                if ($add !== null) {
                    $heyaItems[] = ['cd' => trim((string) $add['heyacd']), 'nm' => (string) $add['heyanm']];
                }
            }
        }
        // 最後に予約の部屋コードを選ぶ（コンボに無ければ空のまま）
        $heyaSel = in_array($heyacd, array_column($heyaItems, 'cd'), true) ? $heyacd : '';

        return [$heyaItems, $heyaSel];
    }

    /**
     * SetMemoBTN：メモの 3 つのボタンの色と、メモ欄の文字（2026-12-09 ソース整理：hyoji から分けた）
     *
     * @param  callable(string): int  $i  詳細の列を数で読む
     * @return array{0: list<bool>, 1: string}
     */
    private function memoBtn(callable $i, string $sisecd, string $heyaSel, int $ymd, string $siyouh1, string $siyouh2): array
    {
        $memoColor = [$i('memoflg1') === 1, $i('memoflg2') === 1, $i('memoflg3') === 1];
        $memoD = 'メモ';
        if ($sisecd !== '' && $heyaSel !== '' && ctype_digit($sisecd) && ctype_digit($heyaSel)) {
            $m = $this->yoyaku->memoCount(sprintf('%02d', (int) $sisecd), sprintf('%04d', (int) $heyaSel), $ymd);
            foreach ([[0, 'a', ['A', 'Z'], []], [1, 'p', ['P', 'Z'], ['P']], [2, 'n', ['N', 'Z'], ['N']]] as [$ix, $key, $on1, $on2]) {
                if (in_array($siyouh1, $on1, true) || in_array($siyouh2, $on2, true)) {
                    $memoColor[$ix] = $m[$key] > 0;
                    if ($m[$key] > 0) {
                        $memoD = 'メモあり';
                    }
                }
            }
        }

        return [$memoColor, $memoD];
    }

    /**
     * 下の一覧（諸室・設備備品・雑収入）（2026-12-09 ソース整理：hyoji から分けた）
     *
     * @return array{syositu: list<array<string, mixed>>, bihin: list<array<string, mixed>>, zatu: list<array<string, mixed>>}
     */
    private function ichiran(int $yn, int $yr, int $eda): array
    {
        $n0 = fn (int $n) => number_format($n);                      // 現行 ToString("#,##0")

        return [
        'syositu' => array_map(fn ($r) => [
            'heyanm' => (string) ($r['heyanm'] ?? ''), 'sta' => (string) (int) $r['statim'], 'end' => (string) (int) $r['endtim'], 'ryo' => $n0((int) $r['siyour']),
        ], $this->repo->syosituList($yn, $yr, $eda)),
        'bihin' => array_map(fn ($r) => [
            'basyo' => (string) ($r['basyo'] ?? ''), 'kbn' => (string) ($r['bihkbnnm'] ?? ''), 'nm' => (string) ($r['bihinm'] ?? ''),
            'tanka' => $n0((int) $r['tanka']), 'q' => [(int) $r['chozen'], (int) $r['gozen'], (int) $r['gogo'], (int) $r['yakan'], (int) $r['chogo']],
            'ryo' => $n0((int) $r['bihryo']),
        ], $this->repo->bihinList($yn, $yr, $eda)),
        'zatu' => array_map(fn ($r) => [
            'nm' => (string) ($r['zatunm'] ?? ''), 'tanka' => $n0((int) $r['tanka']),
            'q' => [(int) $r['chozen'], (int) $r['gozen'], (int) $r['gogo'], (int) $r['yakan'], (int) $r['chogo']], 'ryo' => $n0((int) $r['bihryo']),
        ], $this->repo->zatuList($yn, $yr, $eda)),
        ];
    }

    /**
     * 軽減率（現行 keigen_Check）：部屋別使用料の率を使用日で選び、休日区分で平日・休日の率を使う。
     * 部屋使用料が読めなければ率は 0 でメッセージ。カレンダーに使用日が無ければメッセージを出して率は変えない（null）
     */
    public function keigenRitu(string $sisecd, string $heyacd, int $ymd, callable $msg): ?int
    {
        $hs = $heyacd === '' ? null : $this->ryokin->heyashiyoryo($sisecd, $heyacd);
        if ($hs === null) {
            $msg('部屋使用料の読込に失敗しました');
            $hs = [];
        }
        $hv = fn (string $c) => (int) ($hs[$c] ?? 0);
        if ($ymd >= $hv('tekib2')) {
            [$kr, $dkr] = $ymd >= $hv('tekib3')
                ? ($ymd >= $hv('tekib4') ? [$hv('hkrit4'), $hv('dkrit4')] : [$hv('hkrit3'), $hv('dkrit3')])
                : [$hv('hkrit2'), $hv('dkrit2')];
        } else {
            [$kr, $dkr] = [$hv('hkrit1'), $hv('dkrit1')];
        }
        $syu = HanteiService::syukubi($this->ryokin->calendar($sisecd, intdiv($ymd, 100)), $sisecd, $ymd);
        if ($syu['RET'] === 9) {
            $msg('カレンダーマスターに使用日が存在しません。');

            return null;
        }

        return ($syu['RET'] === 0 && $syu['DAYKBN'] === 1) ? $kr : $dkr;
    }
}

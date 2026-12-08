<?php

declare(strict_types=1);

namespace App\Services\Ichiran;

/**
 * No.62 データ抽出（CSV出力）（現行 Act.CsvData の ActCsvData）の CSV の作り方
 *
 * 現行の ○○CSV_OutPut（SQL を組み立てて読む）・Create○○Csv（CSV の中身）・YoyakuKyotu など（選んだ項目の列）を、
 * tools/vb2php/no062_vb2php.php で行ごとにそのまま写したもの。手で直さず、写しなおすときはまとめて作りなおす。
 * 画面の値（チェック・コンボ・日付）・SQL を読むところ・ファイルに書くところ・メッセージは No062CsvDataBase。
 * 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
 */
final class No062CsvData extends No062CsvDataBase
{
    /**
     * 現行 EndCSV_K_OutPut：「利用終了日」で、予約共通＋顧客の列を出す（…利用終了日顧客データ出力.csv）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function EndCSV_K_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->dv('dtpKikansiteiStrt') . '_' . $this->dv('dtpKikansiteiEnd') . '利用終了日顧客データ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strCommandText = $this->res('endymd_K_READ');
        $SqlText = '';
        $this->YoyakuKyotu($SqlText);
        $this->KokyakuJoho($SqlText);
        $strCommandText = str_replace('@item', $SqlText, $strCommandText);
        $strWhere = ' 終了日 >= ' . $this->dp('dtpKikansiteiStrt');
        $strWhere = $strWhere . ' AND 終了日 <= ' . $this->dp('dtpKikansiteiEnd');
        $sc0 = $this->t('cmbGyosyu');
        if ($sc0 === '一般') {
            $strWhere = $strWhere . 'AND 業種 != \'アクト財団\' ';
        } elseif ($sc0 === '財団のみ') {
            $strWhere = $strWhere . 'AND 業種 = \'アクト財団\' ';
        } else {
        }
        $sc0 = $this->t('cmbDankai');
        if ($sc0 === '引合い') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\') ';
        } elseif ($sc0 === '計画書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\')';
        } elseif ($sc0 === '申込書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\') ';
        } elseif ($sc0 === '本予約') {
            $strWhere = $strWhere . 'AND 予約段階 = \'本予約\' ';
        } elseif ($sc0 === 'イベント済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'イベ済\' ';
        } elseif ($sc0 === '取消済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'取消\' ';
        } elseif ($sc0 === 'キャンセル待ち') {
            $strWhere = $strWhere . 'AND 予約段階 = \'キャ待\' ';
        } elseif ($sc0 === '点検') {
            $strWhere = $strWhere . 'AND 予約段階 = \'点検\' ';
        } elseif ($sc0 === 'その他') {
            $strWhere = $strWhere . 'AND 予約段階 = \'その他\' ';
        } elseif ($sc0 === '弾込') {
            $strWhere = $strWhere . 'AND 予約段階 = \'弾込\' ';
        } elseif ($sc0 === '見積のみ') {
            $strWhere = $strWhere . 'AND 予約段階 = \'見積\' ';
        } elseif ($sc0 === '本予約/イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } elseif ($sc0 === '引合～イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\' OR 予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\' OR 予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\' OR 予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } else {
        }
        if ($this->c('chkCyu取消除く')) {
            $strWhere = $strWhere . 'AND 予約段階 <> \'取消\' ';
        }
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, '');
        if (0 === $retval) {
            if (true === $this->CreateEndCsv_K($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 EndCSV_SK_OutPut：「利用終了日」で、予約共通＋予約詳細＋顧客の列を出す（…利用終了日詳細顧客データ出力.csv）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function EndCSV_SK_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->dv('dtpKikansiteiStrt') . '_' . $this->dv('dtpKikansiteiEnd') . '利用終了日詳細顧客データ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strOrder = '';
        $strCommandText = $this->res('endymd_SK_READ');
        $SqlText = '';
        $this->YoyakuKyotu($SqlText);
        $this->YoyakuSyosai($SqlText);
        $this->KokyakuJoho($SqlText);
        $strCommandText = str_replace('@item', $SqlText, $strCommandText);
        if ($this->c('chkSyoBihin')) {
            if ($this->c('radSyoBihin1')) {
                $strCommandText = str_replace('@BIHIN', 'AND 備品.daibun != \'88\' ', $strCommandText);
            }
            if ($this->c('radSyoBihin2')) {
                $strCommandText = str_replace('@BIHIN', 'AND 備品.daibun = \'88\' ', $strCommandText);
            }
            if ($this->c('radSyoBihin3')) {
                $strCommandText = str_replace('@BIHIN', '', $strCommandText);
            }
        } else {
            $strCommandText = str_replace('@BIHIN', '', $strCommandText);
        }
        if ($this->c('chkCyu取消除く')) {
            $strCommandText = str_replace('@TORI', 'AND f_yoyakusyosai.torflg = 0 ', $strCommandText);
        } else {
            $strCommandText = str_replace('@TORI', '', $strCommandText);
        }
        $strWhere = ' 終了日 >= ' . $this->dp('dtpKikansiteiStrt');
        $strWhere = $strWhere . ' AND 終了日 <= ' . $this->dp('dtpKikansiteiEnd');
        $sc0 = $this->t('cmbGyosyu');
        if ($sc0 === '一般') {
            $strWhere = $strWhere . 'AND 業種 != \'アクト財団\' ';
        } elseif ($sc0 === '財団のみ') {
            $strWhere = $strWhere . 'AND 業種 = \'アクト財団\' ';
        } else {
        }
        $sc0 = $this->t('cmbShisetu');
        if ($sc0 === '大ホール') {
            $strWhere = $strWhere . 'AND 施設名 = \'大ホール\' ';
        } elseif ($sc0 === '中ホール') {
            $strWhere = $strWhere . 'AND 施設名 = \'中ホール\' ';
        } elseif ($sc0 === '音楽工房ホール') {
            $strWhere = $strWhere . 'AND (部屋名 = \'研修交流センター全館\' OR 部屋名 = \'研修交流２－３階\' OR 部屋名 = \'研修交流２階\' OR 部屋名 = \'音楽工房ホール\')';
        } elseif ($sc0 === 'コングレスセンター') {
            $strWhere = $strWhere . 'AND 施設名 = \'コングレスセンター\' ';
        } elseif ($sc0 === '展示イベントホール') {
            $strWhere = $strWhere . 'AND 施設名 = \'展示イベントホール\' ';
        } elseif ($sc0 === '研修交流センター') {
            $strWhere = $strWhere . 'AND 施設名 = \'研修交流センター\' ';
        } elseif ($sc0 === '大中ホール') {
            $strWhere = $strWhere . 'AND (施設名 = \'大ホール\' OR 施設名 = \'中ホール\') ';
        } elseif ($sc0 === 'ホール系') {
            $strWhere = $strWhere . 'AND (施設名 = \'大ホール\' OR 施設名 = \'中ホール\' OR 部屋名 = \'研修交流センター全館\' OR 部屋名 = \'研修交流２－３階\' OR 部屋名 = \'研修交流２階\' OR 部屋名 = \'音楽工房ホール\') ';
        } elseif ($sc0 === '会議室（コン研）') {
            $strWhere = $strWhere . 'AND (施設名 = \'コングレスセンター\' OR 部屋名 = \'研修交流４－６階\' OR 部屋名 = \'４０１会議室\' OR 部屋名 = \'４０２会議室\' OR 部屋名 = \'４０３会議室\' OR 部屋名 = \'４０４会議室\' OR 部屋名 = \'４０５会議室\' OR 部屋名 = \'５０１会議室\' OR 部屋名 = \'５１研修交流室\' OR 部屋名 = \'５２研修交流室\' OR 部屋名 = \'６１研修交流室\' OR 部屋名 = \'６２研修交流室\') ';
        } elseif ($sc0 === '会議室（研修のみ）') {
            $strWhere = $strWhere . 'AND (部屋名 = \'研修交流４－６階\' OR 部屋名 = \'４０１会議室\' OR 部屋名 = \'４０２会議室\' OR 部屋名 = \'４０３会議室\' OR 部屋名 = \'４０４会議室\' OR 部屋名 = \'４０５会議室\' OR 部屋名 = \'５０１会議室\' OR 部屋名 = \'５１研修交流室\' OR 部屋名 = \'５２研修交流室\' OR 部屋名 = \'６１研修交流室\' OR 部屋名 = \'６２研修交流室\') ';
        } elseif ($sc0 === '音楽セミナー室') {
            $strWhere = $strWhere . 'AND (部屋名 = \'研修交流センター全館\' OR 部屋名 = \'研修交流２－３階\' OR 部屋名 = \'研修交流２階\' OR 部屋名 = \'研修交流３階\' OR 部屋名 = \'２２音楽セミナー室\' OR 部屋名 = \'２３音楽セミナー室\' OR 部屋名 = \'２４音楽セミナー室\' OR 部屋名 = \'２５音楽セミナー室\' OR 部屋名 = \'２６音楽セミナー室\' OR 部屋名 = \'２７音楽セミナー室\' OR 部屋名 = \'３１音楽セミナー室\' OR 部屋名 = \'３２音楽セミナー室\' OR 部屋名 = \'３３音楽セミナー室\' OR 部屋名 = \'３４音楽セミナー室\' OR 部屋名 = \'３５音楽セミナー室\' OR 部屋名 = \'３６音楽セミナー室\' OR 部屋名 = \'３７音楽セミナー室\' OR 部屋名 = \'３８音楽セミナー室\') ';
        } elseif ($sc0 === '大中コン展研') {
            $strWhere = $strWhere . 'AND (施設名 = \'中ホール\' OR 施設名 = \'大ホール\' OR 施設名 = \'コングレスセンター\' OR 施設名 = \'展示イベントホール\' OR 施設名 = \'研修交流センター\') ';
        } elseif ($sc0 === '屋外施設') {
            $strWhere = $strWhere . 'AND (施設名 = \'屋上公園\' OR 施設名 = \'屋上公園\') ';
        } elseif ($sc0 === '市民ロビー') {
            $strWhere = $strWhere . 'AND 施設名 = \'市民ロビー\' ';
        } else {
        }
        $sc0 = $this->t('cmbDankai');
        if ($sc0 === '引合い') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\') ';
        } elseif ($sc0 === '計画書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\')';
        } elseif ($sc0 === '申込書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\') ';
        } elseif ($sc0 === '本予約') {
            $strWhere = $strWhere . 'AND 予約段階 = \'本予約\' ';
        } elseif ($sc0 === 'イベント済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'イベ済\' ';
        } elseif ($sc0 === '取消済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'取消\' ';
        } elseif ($sc0 === 'キャンセル待ち') {
            $strWhere = $strWhere . 'AND 予約段階 = \'キャ待\' ';
        } elseif ($sc0 === '点検') {
            $strWhere = $strWhere . 'AND 予約段階 = \'点検\' ';
        } elseif ($sc0 === 'その他') {
            $strWhere = $strWhere . 'AND 予約段階 = \'その他\' ';
        } elseif ($sc0 === '弾込') {
            $strWhere = $strWhere . 'AND 予約段階 = \'弾込\' ';
        } elseif ($sc0 === '見積のみ') {
            $strWhere = $strWhere . 'AND 予約段階 = \'見積\' ';
        } elseif ($sc0 === '本予約/イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } elseif ($sc0 === '引合～イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\' OR 予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\' OR 予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\' OR 予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } else {
        }
        if ($this->c('chkCyu取消除く')) {
            $strWhere = $strWhere . 'AND 予約段階 <> \'取消\' ';
        }
        if ($this->c('chkSyoKihon01')) {
            $strOrder = '予約番号枝番 ASC';
        }
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, $strOrder);
        if (0 === $retval) {
            if (true === $this->CreateCsv_SK($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 EndCSV_SMK_OutPut：「利用終了日」で、予約共通＋サポートサービス＋見積＋顧客の列を出す（…利用終了日サポ見積データ出力.csv）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function EndCSV_SMK_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->dv('dtpKikansiteiStrt') . '_' . $this->dv('dtpKikansiteiEnd') . '利用終了日サポ見積データ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strOrder = '';
        $strCommandText = $this->res('endymd_SMK_READ');
        $SqlText = '';
        $this->YoyakuKyotu($SqlText);
        $this->SupportService($SqlText);
        $this->Mitumori($SqlText);
        $this->KokyakuJoho($SqlText);
        $strCommandText = str_replace('@item', $SqlText, $strCommandText);
        $strWhere = ' 終了日 >= ' . $this->dp('dtpKikansiteiStrt');
        $strWhere = $strWhere . ' AND 終了日 <= ' . $this->dp('dtpKikansiteiEnd');
        $sc0 = $this->t('cmbGyosyu');
        if ($sc0 === '一般') {
            $strWhere = $strWhere . 'AND 業種 != \'アクト財団\' ';
        } elseif ($sc0 === '財団のみ') {
            $strWhere = $strWhere . 'AND 業種 = \'アクト財団\' ';
        } else {
        }
        $sc0 = $this->t('cmbDankai');
        if ($sc0 === '引合い') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\') ';
        } elseif ($sc0 === '計画書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\')';
        } elseif ($sc0 === '申込書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\') ';
        } elseif ($sc0 === '本予約') {
            $strWhere = $strWhere . 'AND 予約段階 = \'本予約\' ';
        } elseif ($sc0 === 'イベント済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'イベ済\' ';
        } elseif ($sc0 === '取消済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'取消\' ';
        } elseif ($sc0 === 'キャンセル待ち') {
            $strWhere = $strWhere . 'AND 予約段階 = \'キャ待\' ';
        } elseif ($sc0 === '点検') {
            $strWhere = $strWhere . 'AND 予約段階 = \'点検\' ';
        } elseif ($sc0 === 'その他') {
            $strWhere = $strWhere . 'AND 予約段階 = \'その他\' ';
        } elseif ($sc0 === '弾込') {
            $strWhere = $strWhere . 'AND 予約段階 = \'弾込\' ';
        } elseif ($sc0 === '見積のみ') {
            $strWhere = $strWhere . 'AND 予約段階 = \'見積\' ';
        } elseif ($sc0 === '本予約/イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } elseif ($sc0 === '引合～イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\' OR 予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\' OR 予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\' OR 予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } else {
        }
        if ($this->c('chkCyu取消除く')) {
            $strWhere = $strWhere . 'AND 予約段階 <> \'取消\' ';
        }
        if ($this->c('chkSup01')) {
            $strWhere = $strWhere . 'AND サポート顧客コード <> \'\' ';
        }
        if ($this->c('chkYKyo04')) {
            $strOrder = '予約番号 ASC';
        }
        if ($this->c('chkMitu01')) {
            if ($strOrder === '') {
                $strOrder = '見積番号 ASC';
            } else {
                $strOrder = $strOrder . ',見積番号 ASC';
            }
        }
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, $strOrder);
        if (0 === $retval) {
            if (true === $this->CreateEndCsv_SMK($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 EndCSV_SNK_OutPut：「利用終了日」で、予約共通＋請求＋入金＋顧客の列を出す（…利用終了日請求入金データ出力.csv）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function EndCSV_SNK_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->dv('dtpKikansiteiStrt') . '_' . $this->dv('dtpKikansiteiEnd') . '利用終了日請求入金データ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strCommandText = '';
        if ($this->c('radSei1')) {
            $strCommandText = $this->res('endymd_SNK_SEIKYU_READ');
        } elseif ($this->c('radSei2')) {
            $strCommandText = $this->res('endymd_SNK_SEIKYU_RIREKI_READ');
        } elseif ($this->c('radSei3')) {
            $strCommandText = $this->res('endymd_SNK_READ');
        }
        $SqlText = '';
        $this->YoyakuKyotu($SqlText);
        $this->SekyuJoho($SqlText);
        $this->NyukinJoho($SqlText);
        $this->KokyakuJoho($SqlText);
        $strCommandText = str_replace('@item', $SqlText, $strCommandText);
        $strWhere = ' 終了日 >= ' . $this->dp('dtpKikansiteiStrt');
        $strWhere = $strWhere . ' AND 終了日 <= ' . $this->dp('dtpKikansiteiEnd');
        $sc0 = $this->t('cmbGyosyu');
        if ($sc0 === '一般') {
            $strWhere = $strWhere . 'AND 業種 != \'アクト財団\' ';
        } elseif ($sc0 === '財団のみ') {
            $strWhere = $strWhere . 'AND 業種 = \'アクト財団\' ';
        } else {
        }
        $sc0 = $this->t('cmbDankai');
        if ($sc0 === '引合い') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\') ';
        } elseif ($sc0 === '計画書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\')';
        } elseif ($sc0 === '申込書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\') ';
        } elseif ($sc0 === '本予約') {
            $strWhere = $strWhere . 'AND 予約段階 = \'本予約\' ';
        } elseif ($sc0 === 'イベント済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'イベ済\' ';
        } elseif ($sc0 === '取消済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'取消\' ';
        } elseif ($sc0 === 'キャンセル待ち') {
            $strWhere = $strWhere . 'AND 予約段階 = \'キャ待\' ';
        } elseif ($sc0 === '点検') {
            $strWhere = $strWhere . 'AND 予約段階 = \'点検\' ';
        } elseif ($sc0 === 'その他') {
            $strWhere = $strWhere . 'AND 予約段階 = \'その他\' ';
        } elseif ($sc0 === '弾込') {
            $strWhere = $strWhere . 'AND 予約段階 = \'弾込\' ';
        } elseif ($sc0 === '見積のみ') {
            $strWhere = $strWhere . 'AND 予約段階 = \'見積\' ';
        } elseif ($sc0 === '本予約/イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } elseif ($sc0 === '引合～イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\' OR 予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\' OR 予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\' OR 予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } else {
        }
        if ($this->c('chkCyu取消除く')) {
            $strWhere = $strWhere . 'AND 予約段階 <> \'取消\' ';
        }
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, '');
        if (0 === $retval) {
            if (true === $this->CreateEndCsv_SNK($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 SiyoCSV_OutPut：「使用日」で、予約共通＋予約詳細＋顧客の列を出す（…使用日データ出力.csv。中身は CreateCsv_SK と同じ作り方）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function SiyoCSV_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->dv('dtpKikansiteiStrt') . '_' . $this->dv('dtpKikansiteiEnd') . '使用日データ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strOrder = '';
        $strCommandText = $this->res('siyoub_READ');
        $SqlText = '';
        $this->YoyakuKyotu($SqlText);
        $this->YoyakuSyosai($SqlText);
        $this->KokyakuJoho($SqlText);
        $strCommandText = str_replace('@item', $SqlText, $strCommandText);
        if ($this->c('chkSyoBihin')) {
            if ($this->c('radSyoBihin1')) {
                $strCommandText = str_replace('@BIHIN', 'AND 備品.daibun != \'88\' ', $strCommandText);
            }
            if ($this->c('radSyoBihin2')) {
                $strCommandText = str_replace('@BIHIN', 'AND 備品.daibun = \'88\' ', $strCommandText);
            }
            if ($this->c('radSyoBihin3')) {
                $strCommandText = str_replace('@BIHIN', '', $strCommandText);
            }
        } else {
            $strCommandText = str_replace('@BIHIN', '', $strCommandText);
        }
        $strWhere = ' 使用日 >= ' . $this->dp('dtpKikansiteiStrt');
        $strWhere = $strWhere . ' AND 使用日 <= ' . $this->dp('dtpKikansiteiEnd');
        if ($this->c('chkCyu取消除く')) {
            $strWhere = $strWhere . ' AND 詳細取消 = 0 ';
        }
        $sc0 = $this->t('cmbGyosyu');
        if ($sc0 === '一般') {
            $strWhere = $strWhere . 'AND 業種 != \'アクト財団\' ';
        } elseif ($sc0 === '財団のみ') {
            $strWhere = $strWhere . 'AND 業種 = \'アクト財団\' ';
        } else {
        }
        $sc0 = $this->t('cmbShisetu');
        if ($sc0 === '大ホール') {
            $strWhere = $strWhere . 'AND 施設名 = \'大ホール\' ';
        } elseif ($sc0 === '中ホール') {
            $strWhere = $strWhere . 'AND 施設名 = \'中ホール\' ';
        } elseif ($sc0 === '音楽工房ホール') {
            $strWhere = $strWhere . 'AND (部屋名 = \'研修交流センター全館\' OR 部屋名 = \'研修交流２－３階\' OR 部屋名 = \'研修交流２階\' OR 部屋名 = \'音楽工房ホール\')';
        } elseif ($sc0 === 'コングレスセンター') {
            $strWhere = $strWhere . 'AND 施設名 = \'コングレスセンター\' ';
        } elseif ($sc0 === '展示イベントホール') {
            $strWhere = $strWhere . 'AND 施設名 = \'展示イベントホール\' ';
        } elseif ($sc0 === '研修交流センター') {
            $strWhere = $strWhere . 'AND 施設名 = \'研修交流センター\' ';
        } elseif ($sc0 === '大中ホール') {
            $strWhere = $strWhere . 'AND (施設名 = \'大ホール\' OR 施設名 = \'中ホール\') ';
        } elseif ($sc0 === 'ホール系') {
            $strWhere = $strWhere . 'AND (施設名 = \'大ホール\' OR 施設名 = \'中ホール\' OR 部屋名 = \'研修交流センター全館\' OR 部屋名 = \'研修交流２－３階\' OR 部屋名 = \'研修交流２階\' OR 部屋名 = \'音楽工房ホール\') ';
        } elseif ($sc0 === '会議室（コン研）') {
            $strWhere = $strWhere . 'AND (施設名 = \'コングレスセンター\' OR 部屋名 = \'研修交流４－６階\' OR 部屋名 = \'４０１会議室\' OR 部屋名 = \'４０２会議室\' OR 部屋名 = \'４０３会議室\' OR 部屋名 = \'４０４会議室\' OR 部屋名 = \'４０５会議室\' OR 部屋名 = \'５０１会議室\' OR 部屋名 = \'５１研修交流室\' OR 部屋名 = \'５２研修交流室\' OR 部屋名 = \'６１研修交流室\' OR 部屋名 = \'６２研修交流室\') ';
        } elseif ($sc0 === '会議室（研修のみ）') {
            $strWhere = $strWhere . 'AND (部屋名 = \'研修交流４－６階\' OR 部屋名 = \'４０１会議室\' OR 部屋名 = \'４０２会議室\' OR 部屋名 = \'４０３会議室\' OR 部屋名 = \'４０４会議室\' OR 部屋名 = \'４０５会議室\' OR 部屋名 = \'５０１会議室\' OR 部屋名 = \'５１研修交流室\' OR 部屋名 = \'５２研修交流室\' OR 部屋名 = \'６１研修交流室\' OR 部屋名 = \'６２研修交流室\') ';
        } elseif ($sc0 === '音楽セミナー室') {
            $strWhere = $strWhere . 'AND (部屋名 = \'研修交流センター全館\' OR 部屋名 = \'研修交流２－３階\' OR 部屋名 = \'研修交流２階\' OR 部屋名 = \'研修交流３階\' OR 部屋名 = \'２２音楽セミナー室\' OR 部屋名 = \'２３音楽セミナー室\' OR 部屋名 = \'２４音楽セミナー室\' OR 部屋名 = \'２５音楽セミナー室\' OR 部屋名 = \'２６音楽セミナー室\' OR 部屋名 = \'２７音楽セミナー室\' OR 部屋名 = \'３１音楽セミナー室\' OR 部屋名 = \'３２音楽セミナー室\' OR 部屋名 = \'３３音楽セミナー室\' OR 部屋名 = \'３４音楽セミナー室\' OR 部屋名 = \'３５音楽セミナー室\' OR 部屋名 = \'３６音楽セミナー室\' OR 部屋名 = \'３７音楽セミナー室\' OR 部屋名 = \'３８音楽セミナー室\') ';
        } elseif ($sc0 === '大中コン展研') {
            $strWhere = $strWhere . 'AND (施設名 = \'中ホール\' OR 施設名 = \'大ホール\' OR 施設名 = \'コングレスセンター\' OR 施設名 = \'展示イベントホール\' OR 施設名 = \'研修交流センター\') ';
        } elseif ($sc0 === '屋外施設') {
            $strWhere = $strWhere . 'AND (施設名 = \'屋上公園\' OR 施設名 = \'屋上公園\') ';
        } elseif ($sc0 === '市民ロビー') {
            $strWhere = $strWhere . 'AND 施設名 = \'市民ロビー\' ';
        } else {
        }
        $sc0 = $this->t('cmbDankai');
        if ($sc0 === '引合い') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\') ';
        } elseif ($sc0 === '計画書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\')';
        } elseif ($sc0 === '申込書到着待') {
            $strWhere = $strWhere . 'AND (予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\') ';
        } elseif ($sc0 === '本予約') {
            $strWhere = $strWhere . 'AND 予約段階 = \'本予約\' ';
        } elseif ($sc0 === 'イベント済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'イベ済\' ';
        } elseif ($sc0 === '取消済') {
            $strWhere = $strWhere . 'AND 予約段階 = \'取消\' ';
        } elseif ($sc0 === 'キャンセル待ち') {
            $strWhere = $strWhere . 'AND 予約段階 = \'キャ待\' ';
        } elseif ($sc0 === '点検') {
            $strWhere = $strWhere . 'AND 予約段階 = \'点検\' ';
        } elseif ($sc0 === 'その他') {
            $strWhere = $strWhere . 'AND 予約段階 = \'その他\' ';
        } elseif ($sc0 === '弾込') {
            $strWhere = $strWhere . 'AND 予約段階 = \'弾込\' ';
        } elseif ($sc0 === '見積のみ') {
            $strWhere = $strWhere . 'AND 予約段階 = \'見積\' ';
        } elseif ($sc0 === '本予約/イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } elseif ($sc0 === '引合～イベ済') {
            $strWhere = $strWhere . 'AND (予約段階 = \'引合い\' OR 予約段階 = \'仮予約\' OR 予約段階 = \'事業計\' OR 予約段階 = \'計到待\' OR 予約段階 = \'計決中\' OR 予約段階 = \'計決済\' OR 予約段階 = \'申請書\' OR 予約段階 = \'申到待\' OR 予約段階 = \'申決中\' OR 予約段階 = \'申決済\' OR 予約段階 = \'本予約\' OR 予約段階 = \'イベ済\') ';
        } else {
        }
        if ($this->c('chkCyu取消除く')) {
            $strWhere = $strWhere . 'AND 予約段階 <> \'取消\' ';
        }
        if ($this->c('chkSyoSiyoR02')) {
            $strWhere = $strWhere . 'AND 詳細諸室使用料 <> 0 ';
        }
        if ($this->c('chkSyoKihon01')) {
            $strOrder = '予約番号枝番 ASC';
        }
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, $strOrder);
        if (0 === $retval) {
            if (true === $this->CreateCsv_SK($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 SonoCSV_OutPut：その他使用料を「使用日」で出す（…その他データ出力.csv）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function SonoCSV_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->dv('dtpSiyoubStart') . '_' . $this->dv('dtpSiyoubEnd') . 'その他データ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strCommandText = $this->res('f_sonohoka');
        $strWhere = ' 使用日 >= ' . $this->dp('dtpSiyoubStart');
        $strWhere = $strWhere . ' AND 使用日 <= ' . $this->dp('dtpSiyoubEnd');
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, '');
        if (0 === $retval) {
            if (true === $this->CreateSonoCsv($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 MemoCSV_OutPut：メモを「対象日」で出す（…メモデータ出力.csv）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function MemoCSV_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->dv('dtpTaisyobiStart') . '_' . $this->dv('dtpTaisyobiEnd') . 'メモデータ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strCommandText = $this->res('f_memo');
        $strWhere = ' 対象日付 >= ' . $this->dp('dtpTaisyobiStart');
        $strWhere = $strWhere . ' AND 対象日付 <= ' . $this->dp('dtpTaisyobiEnd');
        if ($this->c('radMemo1') === true) {
            $strWhere = $strWhere . ' AND キャンセル待ちフラグ = ' . '0';
        } elseif ($this->c('radMemo2') === true) {
            $strWhere = $strWhere . ' AND キャンセル待ちフラグ = ' . '1';
        }
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, '');
        if (0 === $retval) {
            if (true === $this->CreateMemoCsv($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 KokCSV_OutPut：顧客だけを出す（yyyyMMdd顧客のみデータ出力.csv）
     * SQL のひな形（resources/sql）に選んだ列を入れ、画面の条件で WHERE を作って読み、Create○○ で CSV にする
     */
    public function KokCSV_OutPut(): void
    {
        $sfdFileName = '';
        $strOutPath = '';
        $sfdFileName = $this->now('yyyyMMdd') . '顧客のみデータ出力.csv';
        $strOutPath = $sfdFileName;
        $workTable = null;
        $strWhere = '';
        $strCommandText = $this->res('m_kokyaku');
        $strWhere = '';
        $sc0 = $this->t('cmbGyosyu');
        if ($sc0 === 'すべて') {
            $strWhere = '';
        } elseif ($sc0 === '一般') {
            $strWhere = '業種 != \'アクト財団\' ';
        } elseif ($sc0 === '財団のみ') {
            $strWhere = '業種 = \'アクト財団\' ';
        }
        [$retval, $workTable] = $this->load($strCommandText, $strWhere, '');
        if (0 === $retval) {
            if (true === $this->CreateKokCsv($strOutPath, $workTable)) {
                $this->msg('CSVファイルを出力しました' . "\r\n" . 'ファイルパス:' . $strOutPath, '項目指定データ抽出', 'None');
            }
        } elseif (1 === $retval) {
            $this->msg('出力できるデータが0件です。', '項目指定データ抽出', 'Exclamation');
        }
        if (0 !== $retval) {
            $this->msg('ファイル出力できませんでした', '項目指定データ抽出', 'Exclamation');
        }
    }

    /**
     * 現行 CreateEndCsv_K：CSV の中身を作って書く
     * 前半で見出し行（選んだ列の名前）、後半で読んだ行ごとのデータ行を作る。列の順は画面の枠の順（区切りのコメント）
     */
    private function CreateEndCsv_K(string $fileName, No062Table $workTable): bool
    {
        $strWhere = '';
        $strCsv = '';
        $strCsv = '';
        $strCsv .= '" "';
        // 施設予約＞予約共通（chkYKyo○○）の列
        if ($this->c('chkYKyo01') === true) {
            $strCsv .= ',"' . '開始日' . '"';
        }
        if ($this->c('chkYKyo02終了日') === true) {
            $strCsv .= ',"' . '終了日' . '"';
        }
        if ($this->c('chkYKyo03') === true) {
            $strCsv .= ',"' . '使用人数' . '"';
        }
        if ($this->c('chkYKyo04') === true) {
            $strCsv .= ',"' . '予約番号' . '"';
        }
        if ($this->c('chkYKyo05') === true) {
            $strCsv .= ',"' . '予約段階' . '"';
        }
        if ($this->c('chkYKyo06') === true) {
            $strCsv .= ',"' . '優先フラグ' . '"';
        }
        if ($this->c('chkYKyo07') === true) {
            $strCsv .= ',"' . '優先理由' . '"';
        }
        if ($this->c('chkYKyo08') === true) {
            $strCsv .= ',"' . '催事規模' . '"';
        }
        if ($this->c('chkYKyo09') === true) {
            $strCsv .= ',"' . '使用目的' . '"';
        }
        if ($this->c('chkYKyo10') === true) {
            $strCsv .= ',"' . '内容' . '"';
        }
        if ($this->c('chkYKyo11') === true) {
            $strCsv .= ',"' . '催物名' . '"';
        }
        if ($this->c('chkYKyo12') === true) {
            $strCsv .= ',"' . '催物略称' . '"';
        }
        if ($this->c('chkYKyo13') === true) {
            $strCsv .= ',"' . '担当者1' . '"';
        }
        if ($this->c('chkYKyo14') === true) {
            $strCsv .= ',"' . '担当者2' . '"';
        }
        if ($this->c('chkYKyo15') === true) {
            $strCsv .= ',"' . 'WEB申込番号' . '"';
        }
        // 施設予約＞予約顧客情報（chkYKok○○）の列
        if ($this->c('chkYKok01') === true) {
            $strCsv .= ',"' . '業種' . '"';
        }
        if ($this->c('chkYKok02') === true) {
            $strCsv .= ',"' . '顧客コード' . '"';
        }
        if ($this->c('chkYKok03') === true) {
            $strCsv .= ',"' . '顧客名' . '"';
        }
        if ($this->c('chkYKok04') === true) {
            $strCsv .= ',"' . '顧客略称' . '"';
        }
        if ($this->c('chkYKok05') === true) {
            $strCsv .= ',"' . '収益フラグ' . '"';
        }
        if ($this->c('chkYKok06') === true) {
            $strCsv .= ',"' . '音注意フラグ' . '"';
        }
        if ($this->c('chkYKok07') === true) {
            $strCsv .= ',"' . '留意区分' . '"';
        }
        if ($this->c('chkYKok08') === true) {
            $strCsv .= ',"' . '郵便番号' . '"';
        }
        if ($this->c('chkYKok09') === true) {
            $strCsv .= ',"' . '県' . '"';
        }
        if ($this->c('chkYKok10') === true) {
            $strCsv .= ',"' . '市区' . '"';
        }
        if ($this->c('chkYKok11') === true) {
            $strCsv .= ',"' . '町村番地' . '"';
        }
        if ($this->c('chkYKok12') === true) {
            $strCsv .= ',"' . '方書' . '"';
        }
        if ($this->c('chkYKok13') === true) {
            $strCsv .= ',"' . '代表者名' . '"';
        }
        if ($this->c('chkYKok14') === true) {
            $strCsv .= ',"' . '役職' . '"';
        }
        if ($this->c('chkYKok15') === true) {
            $strCsv .= ',"' . '連絡者名' . '"';
        }
        if ($this->c('chkYKok16') === true) {
            $strCsv .= ',"' . '連絡者所属' . '"';
        }
        if ($this->c('chkYKok17') === true) {
            $strCsv .= ',"' . '連絡者電話番号' . '"';
        }
        if ($this->c('chkYKok18') === true) {
            $strCsv .= ',"' . '連絡者FAX番号' . '"';
        }
        if ($this->c('chkYKok19') === true) {
            $strCsv .= ',"' . '連絡者携帯番号' . '"';
        }
        if ($this->c('chkYKok20') === true) {
            $strCsv .= ',"' . '連絡者メールアドレス' . '"';
        }
        if ($this->c('chkYKok21') === true) {
            $strCsv .= ',"' . '市負担可否' . '"';
        }
        // 施設予約＞処理状況（chkYSyo○○）の列
        if ($this->c('chkYSyo01') === true) {
            $strCsv .= ',"' . '登録日' . '"';
        }
        if ($this->c('chkYSyo02') === true) {
            $strCsv .= ',"' . '仮予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo03') === true) {
            $strCsv .= ',"' . '仮予約締日' . '"';
        }
        if ($this->c('chkYSyo04') === true) {
            $strCsv .= ',"' . '事業計画書発行日' . '"';
        }
        if ($this->c('chkYSyo05') === true) {
            $strCsv .= ',"' . '事業計画決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo06') === true) {
            $strCsv .= ',"' . '事業計画決裁済フラグ' . '"';
        }
        if ($this->c('chkYSyo07') === true) {
            $strCsv .= ',"' . '予約申込書発行日' . '"';
        }
        if ($this->c('chkYSyo08') === true) {
            $strCsv .= ',"' . '予約申込書決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo09') === true) {
            $strCsv .= ',"' . '予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo10') === true) {
            $strCsv .= ',"' . '変更確認書発行日' . '"';
        }
        if ($this->c('chkYSyo11') === true) {
            $strCsv .= ',"' . '打合不要登録日' . '"';
        }
        if ($this->c('chkYSyo12') === true) {
            $strCsv .= ',"' . '打合済み登録日' . '"';
        }
        if ($this->c('chkYSyo13') === true) {
            $strCsv .= ',"' . '予約取消日' . '"';
        }
        if ($this->c('chkYSyo14') === true) {
            $strCsv .= ',"' . 'イベ済日' . '"';
        }
        if ($this->c('chkYSyo15') === true) {
            $strCsv .= ',"' . 'キャン中' . '"';
        }
        // 施設予約＞料金情報（chkYRyo○○）の列
        if ($this->c('chkYRyo01') === true) {
            $strCsv .= ',"' . '市負担適用' . '"';
        }
        if ($this->c('chkYRyo02') === true) {
            $strCsv .= ',"' . '減免率' . '"';
        }
        if ($this->c('chkYRyo03') === true) {
            $strCsv .= ',"' . '減免理由' . '"';
        }
        if ($this->c('chkYRyo04') === true) {
            $strCsv .= ',"' . '後納' . '"';
        }
        if ($this->c('chkYRyo05') === true) {
            $strCsv .= ',"' . '収入確定状態' . '"';
        }
        if ($this->c('chkYRyo06') === true) {
            $strCsv .= ',"' . '請求済額' . '"';
        }
        if ($this->c('chkYRyo07') === true) {
            $strCsv .= ',"' . '入金済額' . '"';
        }
        // 施設予約＞使用料情報（chkYSiyo○○）の列
        if ($this->c('chkYSiyo01') === true) {
            $strCsv .= ',"' . '施設基準使用料' . '"';
        }
        if ($this->c('chkYSiyo02') === true) {
            $strCsv .= ',"' . '施設延長使用料' . '"';
        }
        if ($this->c('chkYSiyo03') === true) {
            $strCsv .= ',"' . '諸室基準使用料' . '"';
        }
        if ($this->c('chkYSiyo04') === true) {
            $strCsv .= ',"' . '諸室延長使用料' . '"';
        }
        if ($this->c('chkYSiyo05') === true) {
            $strCsv .= ',"' . '冷暖房使用料' . '"';
        }
        if ($this->c('chkYSiyo06') === true) {
            $strCsv .= ',"' . '備品使用料' . '"';
        }
        if ($this->c('chkYSiyo07') === true) {
            $strCsv .= ',"' . '駐車場使用料' . '"';
        }
        if ($this->c('chkYSiyo08') === true) {
            $strCsv .= ',"' . '雑収入' . '"';
        }
        if ($this->c('chkYSiyo09') === true) {
            $strCsv .= ',"' . 'サポートサービス料' . '"';
        }
        if ($this->c('chkYSiyo10') === true) {
            $strCsv .= ',"' . '直前割引額' . '"';
        }
        if ($this->c('chkYSiyo11') === true) {
            $strCsv .= ',"' . '特別割引額' . '"';
        }
        if ($this->c('chkYSiyo12') === true) {
            $strCsv .= ',"' . '特別加算額' . '"';
        }
        if ($this->c('chkYSiyo13') === true) {
            $strCsv .= ',"' . 'ペナルティ額' . '"';
        }
        if ($this->c('chkYSiyo14') === true) {
            $strCsv .= ',"' . '預り金' . '"';
        }
        if ($this->c('chkYSiyo15') === true) {
            $strCsv .= ',"' . '合計使用料' . '"';
        }
        if ($this->c('chkYSiyo16') === true) {
            $strCsv .= ',"' . '顧客負担額' . '"';
        }
        if ($this->c('chkYSiyo17') === true) {
            $strCsv .= ',"' . '市負担額' . '"';
        }
        // 施設予約＞その他（chkYSono○○）の列
        if ($this->c('chkYSono01') === true) {
            $strCsv .= ',"' . '予約備考' . '"';
        }
        if ($this->c('chkYSono02') === true) {
            $strCsv .= ',"' . '顧客備考' . '"';
        }
        if ($this->c('chkYSono03') === true) {
            $strCsv .= ',"' . '請求備考' . '"';
        }
        // 顧客情報（chkKok○○）の列
        if ($this->c('chkKok01') === true) {
            $strCsv .= ',"' . '顧客業種' . '"';
        }
        if ($this->c('chkKok02') === true) {
            $strCsv .= ',"' . '顧客顧客コード' . '"';
        }
        if ($this->c('chkKok03') === true) {
            $strCsv .= ',"' . '顧客顧客名漢字' . '"';
        }
        if ($this->c('chkKok04') === true) {
            $strCsv .= ',"' . '顧客顧客名カナ' . '"';
        }
        if ($this->c('chkKok05') === true) {
            $strCsv .= ',"' . '顧客〒' . '"';
        }
        if ($this->c('chkKok06') === true) {
            $strCsv .= ',"' . '顧客県' . '"';
        }
        if ($this->c('chkKok07') === true) {
            $strCsv .= ',"' . '顧客市区' . '"';
        }
        if ($this->c('chkKok08') === true) {
            $strCsv .= ',"' . '顧客町村番地' . '"';
        }
        if ($this->c('chkKok09') === true) {
            $strCsv .= ',"' . '顧客方書' . '"';
        }
        if ($this->c('chkKok10') === true) {
            $strCsv .= ',"' . '顧客代表者漢字' . '"';
        }
        if ($this->c('chkKok11') === true) {
            $strCsv .= ',"' . '顧客代表者カナ' . '"';
        }
        if ($this->c('chkKok12') === true) {
            $strCsv .= ',"' . '顧客役職' . '"';
        }
        if ($this->c('chkKok13') === true) {
            $strCsv .= ',"' . '顧客勤務先' . '"';
        }
        if ($this->c('chkKok14') === true) {
            $strCsv .= ',"' . '顧客電話番号' . '"';
        }
        if ($this->c('chkKok15') === true) {
            $strCsv .= ',"' . '顧客FAX' . '"';
        }
        if ($this->c('chkKok16') === true) {
            $strCsv .= ',"' . '顧客留意区分' . '"';
        }
        if ($this->c('chkKok17') === true) {
            $strCsv .= ',"' . '顧客担当者名' . '"';
        }
        if ($this->c('chkKok18') === true) {
            $strCsv .= ',"' . '顧客音注意' . '"';
        }
        if ($this->c('chkKok19') === true) {
            $strCsv .= ',"' . '顧客市負担可' . '"';
        }
        if ($this->c('chkKok20') === true) {
            $strCsv .= ',"' . '顧客収益団体' . '"';
        }
        if ($this->c('chkKok21') === true) {
            $strCsv .= ',"' . '顧客減免率' . '"';
        }
        if ($this->c('chkKok22') === true) {
            $strCsv .= ',"' . '顧客減免理由' . '"';
        }
        if ($this->c('chkKok23') === true) {
            $strCsv .= ',"' . '顧客顧客備考' . '"';
        }
        if ($this->c('chkKok24') === true) {
            $strCsv .= ',"' . '顧客照会対象外' . '"';
        }
        if ($this->c('chkKok25') === true) {
            $strCsv .= ',"' . '顧客事故コード' . '"';
        }
        if ($this->c('chkKok26') === true) {
            $strCsv .= ',"' . '顧客違反内容' . '"';
        }
        // 顧客情報＞担当者情報（chkKokTan○○）の列
        if ($this->c('chkKokTan01') === true) {
            $strCsv .= ',"' . '顧客No' . '"';
        }
        if ($this->c('chkKokTan02') === true) {
            $strCsv .= ',"' . '顧客連絡者名漢字' . '"';
        }
        if ($this->c('chkKokTan03') === true) {
            $strCsv .= ',"' . '顧客連絡者名カナ' . '"';
        }
        if ($this->c('chkKokTan04') === true) {
            $strCsv .= ',"' . '顧客所属' . '"';
        }
        if ($this->c('chkKokTan05') === true) {
            $strCsv .= ',"' . '顧客担当者電話番号' . '"';
        }
        if ($this->c('chkKokTan06') === true) {
            $strCsv .= ',"' . '顧客担当者FAX' . '"';
        }
        if ($this->c('chkKokTan07') === true) {
            $strCsv .= ',"' . '顧客携帯' . '"';
        }
        if ($this->c('chkKokTan08') === true) {
            $strCsv .= ',"' . '顧客メールアドレス１' . '"';
        }
        if ($this->c('chkKokTan09') === true) {
            $strCsv .= ',"' . '顧客メールアドレス２' . '"';
        }
        $strCsv = $this->remove($strCsv, 4) . "\r\n";
        $strCsvBW = '';
        // ここからデータ行：読んだ行ごとに、見出しと同じ順で選んだ列の値を並べる
        for ($rowCnt = 0; $rowCnt <= $workTable->count() - 1; $rowCnt++) {
            $strCsvW = '';
            $strCsvW .= '"' . $workTable->item($rowCnt, 'DMY') . '"';
            // 施設予約＞予約共通（chkYKyo○○）の列
            if ($this->c('chkYKyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '開始日') . '"';
            }
            if ($this->c('chkYKyo02終了日') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '終了日') . '"';
            }
            if ($this->c('chkYKyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用人数') . '"';
            }
            if ($this->c('chkYKyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約番号') . '"';
            }
            if ($this->c('chkYKyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約段階') . '"';
            }
            if ($this->c('chkYKyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先フラグ') . '"';
            }
            if ($this->c('chkYKyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先理由') . '"';
            }
            if ($this->c('chkYKyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催事規模') . '"';
            }
            if ($this->c('chkYKyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用目的') . '"';
            }
            if ($this->c('chkYKyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '内容') . '"';
            }
            if ($this->c('chkYKyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物名') . '"';
            }
            if ($this->c('chkYKyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物略称') . '"';
            }
            if ($this->c('chkYKyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者1') . '"';
            }
            if ($this->c('chkYKyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者2') . '"';
            }
            if ($this->c('chkYKyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'WEB申込番号') . '"';
            }
            // 施設予約＞予約顧客情報（chkYKok○○）の列
            if ($this->c('chkYKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '業種') . '"';
            }
            if ($this->c('chkYKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客コード') . '"';
            }
            if ($this->c('chkYKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客名') . '"';
            }
            if ($this->c('chkYKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客略称') . '"';
            }
            if ($this->c('chkYKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収益フラグ') . '"';
            }
            if ($this->c('chkYKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '音注意フラグ') . '"';
            }
            if ($this->c('chkYKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '留意区分') . '"';
            }
            if ($this->c('chkYKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '郵便番号') . '"';
            }
            if ($this->c('chkYKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '県') . '"';
            }
            if ($this->c('chkYKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市区') . '"';
            }
            if ($this->c('chkYKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '町村番地') . '"';
            }
            if ($this->c('chkYKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '方書') . '"';
            }
            if ($this->c('chkYKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '代表者名') . '"';
            }
            if ($this->c('chkYKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '役職') . '"';
            }
            if ($this->c('chkYKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者名') . '"';
            }
            if ($this->c('chkYKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者所属') . '"';
            }
            if ($this->c('chkYKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者電話番号') . '"';
            }
            if ($this->c('chkYKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者FAX番号') . '"';
            }
            if ($this->c('chkYKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者携帯番号') . '"';
            }
            if ($this->c('chkYKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者メールアドレス') . '"';
            }
            if ($this->c('chkYKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担可否') . '"';
            }
            // 施設予約＞処理状況（chkYSyo○○）の列
            if ($this->c('chkYSyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '登録日') . '"';
            }
            if ($this->c('chkYSyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約締日') . '"';
            }
            if ($this->c('chkYSyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画書発行日') . '"';
            }
            if ($this->c('chkYSyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁済フラグ') . '"';
            }
            if ($this->c('chkYSyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書発行日') . '"';
            }
            if ($this->c('chkYSyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '変更確認書発行日') . '"';
            }
            if ($this->c('chkYSyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合不要登録日') . '"';
            }
            if ($this->c('chkYSyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合済み登録日') . '"';
            }
            if ($this->c('chkYSyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約取消日') . '"';
            }
            if ($this->c('chkYSyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'イベ済日') . '"';
            }
            if ($this->c('chkYSyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'キャン中') . '"';
            }
            // 施設予約＞料金情報（chkYRyo○○）の列
            if ($this->c('chkYRyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担適用') . '"';
            }
            if ($this->c('chkYRyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免率') . '"';
            }
            if ($this->c('chkYRyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免理由') . '"';
            }
            if ($this->c('chkYRyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '後納') . '"';
            }
            if ($this->c('chkYRyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収入確定状態') . '"';
            }
            if ($this->c('chkYRyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求済額') . '"';
            }
            if ($this->c('chkYRyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金済額') . '"';
            }
            // 施設予約＞使用料情報（chkYSiyo○○）の列
            if ($this->c('chkYSiyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設基準使用料') . '"';
            }
            if ($this->c('chkYSiyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設延長使用料') . '"';
            }
            if ($this->c('chkYSiyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室基準使用料') . '"';
            }
            if ($this->c('chkYSiyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室延長使用料') . '"';
            }
            if ($this->c('chkYSiyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '冷暖房使用料') . '"';
            }
            if ($this->c('chkYSiyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品使用料') . '"';
            }
            if ($this->c('chkYSiyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '駐車場使用料') . '"';
            }
            if ($this->c('chkYSiyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '雑収入') . '"';
            }
            if ($this->c('chkYSiyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートサービス料') . '"';
            }
            if ($this->c('chkYSiyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '直前割引額') . '"';
            }
            if ($this->c('chkYSiyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別割引額') . '"';
            }
            if ($this->c('chkYSiyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別加算額') . '"';
            }
            if ($this->c('chkYSiyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ペナルティ額') . '"';
            }
            if ($this->c('chkYSiyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '預り金') . '"';
            }
            if ($this->c('chkYSiyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '合計使用料') . '"';
            }
            if ($this->c('chkYSiyo16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客負担額') . '"';
            }
            if ($this->c('chkYSiyo17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担額') . '"';
            }
            // 施設予約＞その他（chkYSono○○）の列
            if ($this->c('chkYSono01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約備考') . '"';
            }
            if ($this->c('chkYSono02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客備考') . '"';
            }
            if ($this->c('chkYSono03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求備考') . '"';
            }
            // 顧客情報（chkKok○○）の列
            if ($this->c('chkKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客業種') . '"';
            }
            if ($this->c('chkKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客コード') . '"';
            }
            if ($this->c('chkKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名漢字') . '"';
            }
            if ($this->c('chkKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名カナ') . '"';
            }
            if ($this->c('chkKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客〒') . '"';
            }
            if ($this->c('chkKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客県') . '"';
            }
            if ($this->c('chkKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市区') . '"';
            }
            if ($this->c('chkKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客町村番地') . '"';
            }
            if ($this->c('chkKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客方書') . '"';
            }
            if ($this->c('chkKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者漢字') . '"';
            }
            if ($this->c('chkKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者カナ') . '"';
            }
            if ($this->c('chkKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客役職') . '"';
            }
            if ($this->c('chkKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客勤務先') . '"';
            }
            if ($this->c('chkKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客電話番号') . '"';
            }
            if ($this->c('chkKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客FAX') . '"';
            }
            if ($this->c('chkKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客留意区分') . '"';
            }
            if ($this->c('chkKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者名') . '"';
            }
            if ($this->c('chkKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客音注意') . '"';
            }
            if ($this->c('chkKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市負担可') . '"';
            }
            if ($this->c('chkKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客収益団体') . '"';
            }
            if ($this->c('chkKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免率') . '"';
            }
            if ($this->c('chkKok22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免理由') . '"';
            }
            if ($this->c('chkKok23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客備考') . '"';
            }
            if ($this->c('chkKok24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客照会対象外') . '"';
            }
            if ($this->c('chkKok25') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客事故コード') . '"';
            }
            if ($this->c('chkKok26') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客違反内容') . '"';
            }
            // 顧客情報＞担当者情報（chkKokTan○○）の列
            if ($this->c('chkKokTan01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客No') . '"';
            }
            if ($this->c('chkKokTan02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名漢字') . '"';
            }
            if ($this->c('chkKokTan03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名カナ') . '"';
            }
            if ($this->c('chkKokTan04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客所属') . '"';
            }
            if ($this->c('chkKokTan05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者電話番号') . '"';
            }
            if ($this->c('chkKokTan06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者FAX') . '"';
            }
            if ($this->c('chkKokTan07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客携帯') . '"';
            }
            if ($this->c('chkKokTan08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス１') . '"';
            }
            if ($this->c('chkKokTan09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス２') . '"';
            }
            if ($strCsvBW !== $strCsvW) {
                $strCsv .= $this->remove($strCsvW, 3) . "\r\n";
                $strCsvBW = $strCsvW;
            }
        }
        $this->write($fileName, $strCsv);
        return true;
    }

    /**
     * 現行 CreateEndCsv_SMK：CSV の中身を作って書く
     * 前半で見出し行（選んだ列の名前）、後半で読んだ行ごとのデータ行を作る。列の順は画面の枠の順（区切りのコメント）
     */
    private function CreateEndCsv_SMK(string $fileName, No062Table $workTable): bool
    {
        $strWhere = '';
        $strCsv = '';
        $strCsv = '';
        $strCsv .= '" "';
        // 施設予約＞予約共通（chkYKyo○○）の列
        if ($this->c('chkYKyo01') === true) {
            $strCsv .= ',"' . '開始日' . '"';
        }
        if ($this->c('chkYKyo02終了日') === true) {
            $strCsv .= ',"' . '終了日' . '"';
        }
        if ($this->c('chkYKyo03') === true) {
            $strCsv .= ',"' . '使用人数' . '"';
        }
        if ($this->c('chkYKyo04') === true) {
            $strCsv .= ',"' . '予約番号' . '"';
        }
        if ($this->c('chkYKyo05') === true) {
            $strCsv .= ',"' . '予約段階' . '"';
        }
        if ($this->c('chkYKyo06') === true) {
            $strCsv .= ',"' . '優先フラグ' . '"';
        }
        if ($this->c('chkYKyo07') === true) {
            $strCsv .= ',"' . '優先理由' . '"';
        }
        if ($this->c('chkYKyo08') === true) {
            $strCsv .= ',"' . '催事規模' . '"';
        }
        if ($this->c('chkYKyo09') === true) {
            $strCsv .= ',"' . '使用目的' . '"';
        }
        if ($this->c('chkYKyo10') === true) {
            $strCsv .= ',"' . '内容' . '"';
        }
        if ($this->c('chkYKyo11') === true) {
            $strCsv .= ',"' . '催物名' . '"';
        }
        if ($this->c('chkYKyo12') === true) {
            $strCsv .= ',"' . '催物略称' . '"';
        }
        if ($this->c('chkYKyo13') === true) {
            $strCsv .= ',"' . '担当者1' . '"';
        }
        if ($this->c('chkYKyo14') === true) {
            $strCsv .= ',"' . '担当者2' . '"';
        }
        if ($this->c('chkYKyo15') === true) {
            $strCsv .= ',"' . 'WEB申込番号' . '"';
        }
        // 施設予約＞予約顧客情報（chkYKok○○）の列
        if ($this->c('chkYKok01') === true) {
            $strCsv .= ',"' . '業種' . '"';
        }
        if ($this->c('chkYKok02') === true) {
            $strCsv .= ',"' . '顧客コード' . '"';
        }
        if ($this->c('chkYKok03') === true) {
            $strCsv .= ',"' . '顧客名' . '"';
        }
        if ($this->c('chkYKok04') === true) {
            $strCsv .= ',"' . '顧客略称' . '"';
        }
        if ($this->c('chkYKok05') === true) {
            $strCsv .= ',"' . '収益フラグ' . '"';
        }
        if ($this->c('chkYKok06') === true) {
            $strCsv .= ',"' . '音注意フラグ' . '"';
        }
        if ($this->c('chkYKok07') === true) {
            $strCsv .= ',"' . '留意区分' . '"';
        }
        if ($this->c('chkYKok08') === true) {
            $strCsv .= ',"' . '郵便番号' . '"';
        }
        if ($this->c('chkYKok09') === true) {
            $strCsv .= ',"' . '県' . '"';
        }
        if ($this->c('chkYKok10') === true) {
            $strCsv .= ',"' . '市区' . '"';
        }
        if ($this->c('chkYKok11') === true) {
            $strCsv .= ',"' . '町村番地' . '"';
        }
        if ($this->c('chkYKok12') === true) {
            $strCsv .= ',"' . '方書' . '"';
        }
        if ($this->c('chkYKok13') === true) {
            $strCsv .= ',"' . '代表者名' . '"';
        }
        if ($this->c('chkYKok14') === true) {
            $strCsv .= ',"' . '役職' . '"';
        }
        if ($this->c('chkYKok15') === true) {
            $strCsv .= ',"' . '連絡者名' . '"';
        }
        if ($this->c('chkYKok16') === true) {
            $strCsv .= ',"' . '連絡者所属' . '"';
        }
        if ($this->c('chkYKok17') === true) {
            $strCsv .= ',"' . '連絡者電話番号' . '"';
        }
        if ($this->c('chkYKok18') === true) {
            $strCsv .= ',"' . '連絡者FAX番号' . '"';
        }
        if ($this->c('chkYKok19') === true) {
            $strCsv .= ',"' . '連絡者携帯番号' . '"';
        }
        if ($this->c('chkYKok20') === true) {
            $strCsv .= ',"' . '連絡者メールアドレス' . '"';
        }
        if ($this->c('chkYKok21') === true) {
            $strCsv .= ',"' . '市負担可否' . '"';
        }
        // 施設予約＞処理状況（chkYSyo○○）の列
        if ($this->c('chkYSyo01') === true) {
            $strCsv .= ',"' . '登録日' . '"';
        }
        if ($this->c('chkYSyo02') === true) {
            $strCsv .= ',"' . '仮予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo03') === true) {
            $strCsv .= ',"' . '仮予約締日' . '"';
        }
        if ($this->c('chkYSyo04') === true) {
            $strCsv .= ',"' . '事業計画書発行日' . '"';
        }
        if ($this->c('chkYSyo05') === true) {
            $strCsv .= ',"' . '事業計画決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo06') === true) {
            $strCsv .= ',"' . '事業計画決裁済フラグ' . '"';
        }
        if ($this->c('chkYSyo07') === true) {
            $strCsv .= ',"' . '予約申込書発行日' . '"';
        }
        if ($this->c('chkYSyo08') === true) {
            $strCsv .= ',"' . '予約申込書決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo09') === true) {
            $strCsv .= ',"' . '予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo10') === true) {
            $strCsv .= ',"' . '変更確認書発行日' . '"';
        }
        if ($this->c('chkYSyo11') === true) {
            $strCsv .= ',"' . '打合不要登録日' . '"';
        }
        if ($this->c('chkYSyo12') === true) {
            $strCsv .= ',"' . '打合済み登録日' . '"';
        }
        if ($this->c('chkYSyo13') === true) {
            $strCsv .= ',"' . '予約取消日' . '"';
        }
        if ($this->c('chkYSyo14') === true) {
            $strCsv .= ',"' . 'イベ済日' . '"';
        }
        if ($this->c('chkYSyo15') === true) {
            $strCsv .= ',"' . 'キャン中' . '"';
        }
        // 施設予約＞料金情報（chkYRyo○○）の列
        if ($this->c('chkYRyo01') === true) {
            $strCsv .= ',"' . '市負担適用' . '"';
        }
        if ($this->c('chkYRyo02') === true) {
            $strCsv .= ',"' . '減免率' . '"';
        }
        if ($this->c('chkYRyo03') === true) {
            $strCsv .= ',"' . '減免理由' . '"';
        }
        if ($this->c('chkYRyo04') === true) {
            $strCsv .= ',"' . '後納' . '"';
        }
        if ($this->c('chkYRyo05') === true) {
            $strCsv .= ',"' . '収入確定状態' . '"';
        }
        if ($this->c('chkYRyo06') === true) {
            $strCsv .= ',"' . '請求済額' . '"';
        }
        if ($this->c('chkYRyo07') === true) {
            $strCsv .= ',"' . '入金済額' . '"';
        }
        // 施設予約＞使用料情報（chkYSiyo○○）の列
        if ($this->c('chkYSiyo01') === true) {
            $strCsv .= ',"' . '施設基準使用料' . '"';
        }
        if ($this->c('chkYSiyo02') === true) {
            $strCsv .= ',"' . '施設延長使用料' . '"';
        }
        if ($this->c('chkYSiyo03') === true) {
            $strCsv .= ',"' . '諸室基準使用料' . '"';
        }
        if ($this->c('chkYSiyo04') === true) {
            $strCsv .= ',"' . '諸室延長使用料' . '"';
        }
        if ($this->c('chkYSiyo05') === true) {
            $strCsv .= ',"' . '冷暖房使用料' . '"';
        }
        if ($this->c('chkYSiyo06') === true) {
            $strCsv .= ',"' . '備品使用料' . '"';
        }
        if ($this->c('chkYSiyo07') === true) {
            $strCsv .= ',"' . '駐車場使用料' . '"';
        }
        if ($this->c('chkYSiyo08') === true) {
            $strCsv .= ',"' . '雑収入' . '"';
        }
        if ($this->c('chkYSiyo09') === true) {
            $strCsv .= ',"' . 'サポートサービス料' . '"';
        }
        if ($this->c('chkYSiyo10') === true) {
            $strCsv .= ',"' . '直前割引額' . '"';
        }
        if ($this->c('chkYSiyo11') === true) {
            $strCsv .= ',"' . '特別割引額' . '"';
        }
        if ($this->c('chkYSiyo12') === true) {
            $strCsv .= ',"' . '特別加算額' . '"';
        }
        if ($this->c('chkYSiyo13') === true) {
            $strCsv .= ',"' . 'ペナルティ額' . '"';
        }
        if ($this->c('chkYSiyo14') === true) {
            $strCsv .= ',"' . '預り金' . '"';
        }
        if ($this->c('chkYSiyo15') === true) {
            $strCsv .= ',"' . '合計使用料' . '"';
        }
        if ($this->c('chkYSiyo16') === true) {
            $strCsv .= ',"' . '顧客負担額' . '"';
        }
        if ($this->c('chkYSiyo17') === true) {
            $strCsv .= ',"' . '市負担額' . '"';
        }
        // 施設予約＞その他（chkYSono○○）の列
        if ($this->c('chkYSono01') === true) {
            $strCsv .= ',"' . '予約備考' . '"';
        }
        if ($this->c('chkYSono02') === true) {
            $strCsv .= ',"' . '顧客備考' . '"';
        }
        if ($this->c('chkYSono03') === true) {
            $strCsv .= ',"' . '請求備考' . '"';
        }
        // サポートサービス情報（chkSup○○）の列
        if ($this->c('chkSup01') === true) {
            $strCsv .= ',"' . 'サポート顧客コード' . '"';
        }
        if ($this->c('chkSup02') === true) {
            $strCsv .= ',"' . 'サポート団体名' . '"';
        }
        if ($this->c('chkSup03') === true) {
            $strCsv .= ',"' . 'サポート〒' . '"';
        }
        if ($this->c('chkSup04') === true) {
            $strCsv .= ',"' . 'サポート県' . '"';
        }
        if ($this->c('chkSup05') === true) {
            $strCsv .= ',"' . 'サポート市区' . '"';
        }
        if ($this->c('chkSup06') === true) {
            $strCsv .= ',"' . 'サポート町村番地' . '"';
        }
        if ($this->c('chkSup07') === true) {
            $strCsv .= ',"' . 'サポート方書' . '"';
        }
        if ($this->c('chkSup08') === true) {
            $strCsv .= ',"' . 'サポート担当者名' . '"';
        }
        if ($this->c('chkSup09') === true) {
            $strCsv .= ',"' . 'サポート電話番号' . '"';
        }
        if ($this->c('chkSup10') === true) {
            $strCsv .= ',"' . 'サポートFAX' . '"';
        }
        if ($this->c('chkSup11') === true) {
            $strCsv .= ',"' . 'サポート携帯' . '"';
        }
        if ($this->c('chkSup12') === true) {
            $strCsv .= ',"' . 'サポートメールアドレス' . '"';
        }
        if ($this->c('chkSup13') === true) {
            $strCsv .= ',"' . 'サポート利用エリア' . '"';
        }
        if ($this->c('chkSup14') === true) {
            $strCsv .= ',"' . 'サポート提供日' . '"';
        }
        if ($this->c('chkSup15') === true) {
            $strCsv .= ',"' . 'サポート提供時間' . '"';
        }
        if ($this->c('chkSup16') === true) {
            $strCsv .= ',"' . 'サポート回収不要' . '"';
        }
        if ($this->c('chkSup17') === true) {
            $strCsv .= ',"' . 'サポート回収区分' . '"';
        }
        if ($this->c('chkSup18') === true) {
            $strCsv .= ',"' . 'サポート日時指定' . '"';
        }
        if ($this->c('chkSup19') === true) {
            $strCsv .= ',"' . 'サポート申込期限' . '"';
        }
        if ($this->c('chkSup20') === true) {
            $strCsv .= ',"' . 'サポート変更期限' . '"';
        }
        if ($this->c('chkSup21') === true) {
            $strCsv .= ',"' . 'サポートメニュー' . '"';
        }
        if ($this->c('chkSup22') === true) {
            $strCsv .= ',"' . 'サポート種別' . '"';
        }
        if ($this->c('chkSup23') === true) {
            $strCsv .= ',"' . 'サポートサービス名' . '"';
        }
        if ($this->c('chkSup24') === true) {
            $strCsv .= ',"' . 'サポート単価' . '"';
        }
        if ($this->c('chkSup25') === true) {
            $strCsv .= ',"' . 'サポート数量' . '"';
        }
        if ($this->c('chkSup26') === true) {
            $strCsv .= ',"' . 'サポートサービス料' . '"';
        }
        if ($this->c('chkSup27') === true) {
            $strCsv .= ',"' . 'サポート手数料' . '"';
        }
        if ($this->c('chkSup28') === true) {
            $strCsv .= ',"' . 'サポート提携企業名' . '"';
        }
        if ($this->c('chkSup29') === true) {
            $strCsv .= ',"' . 'サポート提供施設' . '"';
        }
        if ($this->c('chkSup30') === true) {
            $strCsv .= ',"' . 'サポート提供部屋' . '"';
        }
        if ($this->c('chkSup31') === true) {
            $strCsv .= ',"' . 'サポート備考' . '"';
        }
        if ($this->c('chkSup32') === true) {
            $strCsv .= ',"' . 'サポート発注書No' . '"';
        }
        if ($this->c('chkSup33') === true) {
            $strCsv .= ',"' . 'サポート発注日' . '"';
        }
        if ($this->c('chkSup34') === true) {
            $strCsv .= ',"' . 'サポート確認日' . '"';
        }
        if ($this->c('chkSup35') === true) {
            $strCsv .= ',"' . 'サポート変更日' . '"';
        }
        if ($this->c('chkSup36') === true) {
            $strCsv .= ',"' . 'サポート取消' . '"';
        }
        if ($this->c('chkSup37') === true) {
            $strCsv .= ',"' . 'サポート更新日' . '"';
        }
        if ($this->c('chkSup38') === true) {
            $strCsv .= ',"' . 'サポート確定日' . '"';
        }
        if ($this->c('chkSup39') === true) {
            $strCsv .= ',"' . 'サポート支払日' . '"';
        }
        // 見積情報（chkMitu○○）の列
        if ($this->c('chkMitu01') === true) {
            $strCsv .= ',"' . '見積番号' . '"';
        }
        if ($this->c('chkMitu02') === true) {
            $strCsv .= ',"' . '施設見積額' . '"';
        }
        if ($this->c('chkMitu03') === true) {
            $strCsv .= ',"' . '諸室見積額' . '"';
        }
        if ($this->c('chkMitu04') === true) {
            $strCsv .= ',"' . '備品見積額' . '"';
        }
        if ($this->c('chkMitu05') === true) {
            $strCsv .= ',"' . '冷暖房見積額' . '"';
        }
        if ($this->c('chkMitu06') === true) {
            $strCsv .= ',"' . '雑費見積額' . '"';
        }
        if ($this->c('chkMitu07') === true) {
            $strCsv .= ',"' . '駐車料見積額' . '"';
        }
        if ($this->c('chkMitu08') === true) {
            $strCsv .= ',"' . 'その他見積額' . '"';
        }
        if ($this->c('chkMitu09') === true) {
            $strCsv .= ',"' . '合計見積額' . '"';
        }
        if ($this->c('chkMitu10') === true) {
            $strCsv .= ',"' . '見積備考' . '"';
        }
        if ($this->c('chkMitu11') === true) {
            $strCsv .= ',"' . '見積メモ' . '"';
        }
        if ($this->c('chkMitu12') === true) {
            $strCsv .= ',"' . '見積種類' . '"';
        }
        // 見積情報＞見積明細情報（chkMituMei○○）の列
        if ($this->c('chkMituMei01') === true) {
            $strCsv .= ',"' . '見積使用日' . '"';
        }
        if ($this->c('chkMituMei02') === true) {
            $strCsv .= ',"' . '見積明細名' . '"';
        }
        if ($this->c('chkMituMei03') === true) {
            $strCsv .= ',"' . '見積数量' . '"';
        }
        if ($this->c('chkMituMei04') === true) {
            $strCsv .= ',"' . '見積単位' . '"';
        }
        if ($this->c('chkMituMei05') === true) {
            $strCsv .= ',"' . '見積単価' . '"';
        }
        if ($this->c('chkMituMei06') === true) {
            $strCsv .= ',"' . '見積見積額' . '"';
        }
        if ($this->c('chkMituMei07') === true) {
            $strCsv .= ',"' . '見積明細備考' . '"';
        }
        if ($this->c('chkMituMei08') === true) {
            $strCsv .= ',"' . '見積午前数' . '"';
        }
        if ($this->c('chkMituMei09') === true) {
            $strCsv .= ',"' . '見積午後数' . '"';
        }
        if ($this->c('chkMituMei10') === true) {
            $strCsv .= ',"' . '見積夜間数' . '"';
        }
        if ($this->c('chkMituMei11') === true) {
            $strCsv .= ',"' . '見積延長数' . '"';
        }
        if ($this->c('chkMituMei12') === true) {
            $strCsv .= ',"' . '見積サポート手数料' . '"';
        }
        // 顧客情報（chkKok○○）の列
        if ($this->c('chkKok01') === true) {
            $strCsv .= ',"' . '顧客業種' . '"';
        }
        if ($this->c('chkKok02') === true) {
            $strCsv .= ',"' . '顧客顧客コード' . '"';
        }
        if ($this->c('chkKok03') === true) {
            $strCsv .= ',"' . '顧客顧客名漢字' . '"';
        }
        if ($this->c('chkKok04') === true) {
            $strCsv .= ',"' . '顧客顧客名カナ' . '"';
        }
        if ($this->c('chkKok05') === true) {
            $strCsv .= ',"' . '顧客〒' . '"';
        }
        if ($this->c('chkKok06') === true) {
            $strCsv .= ',"' . '顧客県' . '"';
        }
        if ($this->c('chkKok07') === true) {
            $strCsv .= ',"' . '顧客市区' . '"';
        }
        if ($this->c('chkKok08') === true) {
            $strCsv .= ',"' . '顧客町村番地' . '"';
        }
        if ($this->c('chkKok09') === true) {
            $strCsv .= ',"' . '顧客方書' . '"';
        }
        if ($this->c('chkKok10') === true) {
            $strCsv .= ',"' . '顧客代表者漢字' . '"';
        }
        if ($this->c('chkKok11') === true) {
            $strCsv .= ',"' . '顧客代表者カナ' . '"';
        }
        if ($this->c('chkKok12') === true) {
            $strCsv .= ',"' . '顧客役職' . '"';
        }
        if ($this->c('chkKok13') === true) {
            $strCsv .= ',"' . '顧客勤務先' . '"';
        }
        if ($this->c('chkKok14') === true) {
            $strCsv .= ',"' . '顧客電話番号' . '"';
        }
        if ($this->c('chkKok15') === true) {
            $strCsv .= ',"' . '顧客FAX' . '"';
        }
        if ($this->c('chkKok16') === true) {
            $strCsv .= ',"' . '顧客留意区分' . '"';
        }
        if ($this->c('chkKok17') === true) {
            $strCsv .= ',"' . '顧客担当者名' . '"';
        }
        if ($this->c('chkKok18') === true) {
            $strCsv .= ',"' . '顧客音注意' . '"';
        }
        if ($this->c('chkKok19') === true) {
            $strCsv .= ',"' . '顧客市負担可' . '"';
        }
        if ($this->c('chkKok20') === true) {
            $strCsv .= ',"' . '顧客収益団体' . '"';
        }
        if ($this->c('chkKok21') === true) {
            $strCsv .= ',"' . '顧客減免率' . '"';
        }
        if ($this->c('chkKok22') === true) {
            $strCsv .= ',"' . '顧客減免理由' . '"';
        }
        if ($this->c('chkKok23') === true) {
            $strCsv .= ',"' . '顧客顧客備考' . '"';
        }
        if ($this->c('chkKok24') === true) {
            $strCsv .= ',"' . '顧客照会対象外' . '"';
        }
        if ($this->c('chkKok25') === true) {
            $strCsv .= ',"' . '顧客事故コード' . '"';
        }
        if ($this->c('chkKok26') === true) {
            $strCsv .= ',"' . '顧客違反内容' . '"';
        }
        // 顧客情報＞担当者情報（chkKokTan○○）の列
        if ($this->c('chkKokTan01') === true) {
            $strCsv .= ',"' . '顧客No' . '"';
        }
        if ($this->c('chkKokTan02') === true) {
            $strCsv .= ',"' . '顧客連絡者名漢字' . '"';
        }
        if ($this->c('chkKokTan03') === true) {
            $strCsv .= ',"' . '顧客連絡者名カナ' . '"';
        }
        if ($this->c('chkKokTan04') === true) {
            $strCsv .= ',"' . '顧客所属' . '"';
        }
        if ($this->c('chkKokTan05') === true) {
            $strCsv .= ',"' . '顧客担当者電話番号' . '"';
        }
        if ($this->c('chkKokTan06') === true) {
            $strCsv .= ',"' . '顧客担当者FAX' . '"';
        }
        if ($this->c('chkKokTan07') === true) {
            $strCsv .= ',"' . '顧客携帯' . '"';
        }
        if ($this->c('chkKokTan08') === true) {
            $strCsv .= ',"' . '顧客メールアドレス１' . '"';
        }
        if ($this->c('chkKokTan09') === true) {
            $strCsv .= ',"' . '顧客メールアドレス２' . '"';
        }
        $strCsv = $this->remove($strCsv, 4) . "\r\n";
        $strCsvBW = '';
        // ここからデータ行：読んだ行ごとに、見出しと同じ順で選んだ列の値を並べる
        for ($rowCnt = 0; $rowCnt <= $workTable->count() - 1; $rowCnt++) {
            $strCsvW = '';
            $strCsvW .= '"' . $workTable->item($rowCnt, 'DMY') . '"';
            // 施設予約＞予約共通（chkYKyo○○）の列
            if ($this->c('chkYKyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '開始日') . '"';
            }
            if ($this->c('chkYKyo02終了日') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '終了日') . '"';
            }
            if ($this->c('chkYKyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用人数') . '"';
            }
            if ($this->c('chkYKyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約番号') . '"';
            }
            if ($this->c('chkYKyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約段階') . '"';
            }
            if ($this->c('chkYKyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先フラグ') . '"';
            }
            if ($this->c('chkYKyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先理由') . '"';
            }
            if ($this->c('chkYKyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催事規模') . '"';
            }
            if ($this->c('chkYKyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用目的') . '"';
            }
            if ($this->c('chkYKyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '内容') . '"';
            }
            if ($this->c('chkYKyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物名') . '"';
            }
            if ($this->c('chkYKyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物略称') . '"';
            }
            if ($this->c('chkYKyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者1') . '"';
            }
            if ($this->c('chkYKyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者2') . '"';
            }
            if ($this->c('chkYKyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'WEB申込番号') . '"';
            }
            // 施設予約＞予約顧客情報（chkYKok○○）の列
            if ($this->c('chkYKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '業種') . '"';
            }
            if ($this->c('chkYKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客コード') . '"';
            }
            if ($this->c('chkYKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客名') . '"';
            }
            if ($this->c('chkYKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客略称') . '"';
            }
            if ($this->c('chkYKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収益フラグ') . '"';
            }
            if ($this->c('chkYKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '音注意フラグ') . '"';
            }
            if ($this->c('chkYKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '留意区分') . '"';
            }
            if ($this->c('chkYKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '郵便番号') . '"';
            }
            if ($this->c('chkYKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '県') . '"';
            }
            if ($this->c('chkYKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市区') . '"';
            }
            if ($this->c('chkYKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '町村番地') . '"';
            }
            if ($this->c('chkYKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '方書') . '"';
            }
            if ($this->c('chkYKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '代表者名') . '"';
            }
            if ($this->c('chkYKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '役職') . '"';
            }
            if ($this->c('chkYKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者名') . '"';
            }
            if ($this->c('chkYKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者所属') . '"';
            }
            if ($this->c('chkYKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者電話番号') . '"';
            }
            if ($this->c('chkYKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者FAX番号') . '"';
            }
            if ($this->c('chkYKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者携帯番号') . '"';
            }
            if ($this->c('chkYKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者メールアドレス') . '"';
            }
            if ($this->c('chkYKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担可否') . '"';
            }
            // 施設予約＞処理状況（chkYSyo○○）の列
            if ($this->c('chkYSyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '登録日') . '"';
            }
            if ($this->c('chkYSyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約締日') . '"';
            }
            if ($this->c('chkYSyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画書発行日') . '"';
            }
            if ($this->c('chkYSyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁済フラグ') . '"';
            }
            if ($this->c('chkYSyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書発行日') . '"';
            }
            if ($this->c('chkYSyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '変更確認書発行日') . '"';
            }
            if ($this->c('chkYSyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合不要登録日') . '"';
            }
            if ($this->c('chkYSyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合済み登録日') . '"';
            }
            if ($this->c('chkYSyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約取消日') . '"';
            }
            if ($this->c('chkYSyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'イベ済日') . '"';
            }
            if ($this->c('chkYSyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'キャン中') . '"';
            }
            // 施設予約＞料金情報（chkYRyo○○）の列
            if ($this->c('chkYRyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担適用') . '"';
            }
            if ($this->c('chkYRyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免率') . '"';
            }
            if ($this->c('chkYRyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免理由') . '"';
            }
            if ($this->c('chkYRyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '後納') . '"';
            }
            if ($this->c('chkYRyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収入確定状態') . '"';
            }
            if ($this->c('chkYRyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求済額') . '"';
            }
            if ($this->c('chkYRyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金済額') . '"';
            }
            // 施設予約＞使用料情報（chkYSiyo○○）の列
            if ($this->c('chkYSiyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設基準使用料') . '"';
            }
            if ($this->c('chkYSiyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設延長使用料') . '"';
            }
            if ($this->c('chkYSiyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室基準使用料') . '"';
            }
            if ($this->c('chkYSiyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室延長使用料') . '"';
            }
            if ($this->c('chkYSiyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '冷暖房使用料') . '"';
            }
            if ($this->c('chkYSiyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品使用料') . '"';
            }
            if ($this->c('chkYSiyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '駐車場使用料') . '"';
            }
            if ($this->c('chkYSiyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '雑収入') . '"';
            }
            if ($this->c('chkYSiyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートサービス料') . '"';
            }
            if ($this->c('chkYSiyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '直前割引額') . '"';
            }
            if ($this->c('chkYSiyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別割引額') . '"';
            }
            if ($this->c('chkYSiyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別加算額') . '"';
            }
            if ($this->c('chkYSiyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ペナルティ額') . '"';
            }
            if ($this->c('chkYSiyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '預り金') . '"';
            }
            if ($this->c('chkYSiyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '合計使用料') . '"';
            }
            if ($this->c('chkYSiyo16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客負担額') . '"';
            }
            if ($this->c('chkYSiyo17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担額') . '"';
            }
            // 施設予約＞その他（chkYSono○○）の列
            if ($this->c('chkYSono01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約備考') . '"';
            }
            if ($this->c('chkYSono02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客備考') . '"';
            }
            if ($this->c('chkYSono03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求備考') . '"';
            }
            // サポートサービス情報（chkSup○○）の列
            if ($this->c('chkSup01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート顧客コード') . '"';
            }
            if ($this->c('chkSup02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート団体名') . '"';
            }
            if ($this->c('chkSup03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート〒') . '"';
            }
            if ($this->c('chkSup04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート県') . '"';
            }
            if ($this->c('chkSup05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート市区') . '"';
            }
            if ($this->c('chkSup06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート町村番地') . '"';
            }
            if ($this->c('chkSup07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート方書') . '"';
            }
            if ($this->c('chkSup08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート担当者名') . '"';
            }
            if ($this->c('chkSup09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート電話番号') . '"';
            }
            if ($this->c('chkSup10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートFAX') . '"';
            }
            if ($this->c('chkSup11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート携帯') . '"';
            }
            if ($this->c('chkSup12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートメールアドレス') . '"';
            }
            if ($this->c('chkSup13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート利用エリア') . '"';
            }
            if ($this->c('chkSup14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート提供日') . '"';
            }
            if ($this->c('chkSup15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート提供時間') . '"';
            }
            if ($this->c('chkSup16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート回収不要') . '"';
            }
            if ($this->c('chkSup17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート回収区分') . '"';
            }
            if ($this->c('chkSup18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート日時指定') . '"';
            }
            if ($this->c('chkSup19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート申込期限') . '"';
            }
            if ($this->c('chkSup20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート変更期限') . '"';
            }
            if ($this->c('chkSup21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートメニュー') . '"';
            }
            if ($this->c('chkSup22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート種別') . '"';
            }
            if ($this->c('chkSup23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートサービス名') . '"';
            }
            if ($this->c('chkSup24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート単価') . '"';
            }
            if ($this->c('chkSup25') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート数量') . '"';
            }
            if ($this->c('chkSup26') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートサービス料') . '"';
            }
            if ($this->c('chkSup27') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート手数料') . '"';
            }
            if ($this->c('chkSup28') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート提携企業名') . '"';
            }
            if ($this->c('chkSup29') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート提供施設') . '"';
            }
            if ($this->c('chkSup30') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート提供部屋') . '"';
            }
            if ($this->c('chkSup31') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート備考') . '"';
            }
            if ($this->c('chkSup32') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート発注書No') . '"';
            }
            if ($this->c('chkSup33') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート発注日') . '"';
            }
            if ($this->c('chkSup34') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート確認日') . '"';
            }
            if ($this->c('chkSup35') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート変更日') . '"';
            }
            if ($this->c('chkSup36') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート取消') . '"';
            }
            if ($this->c('chkSup37') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート更新日') . '"';
            }
            if ($this->c('chkSup38') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート確定日') . '"';
            }
            if ($this->c('chkSup39') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート支払日') . '"';
            }
            // 見積情報（chkMitu○○）の列
            if ($this->c('chkMitu01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積番号') . '"';
            }
            if ($this->c('chkMitu02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設見積額') . '"';
            }
            if ($this->c('chkMitu03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室見積額') . '"';
            }
            if ($this->c('chkMitu04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品見積額') . '"';
            }
            if ($this->c('chkMitu05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '冷暖房見積額') . '"';
            }
            if ($this->c('chkMitu06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '雑費見積額') . '"';
            }
            if ($this->c('chkMitu07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '駐車料見積額') . '"';
            }
            if ($this->c('chkMitu08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'その他見積額') . '"';
            }
            if ($this->c('chkMitu09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '合計見積額') . '"';
            }
            if ($this->c('chkMitu10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積備考') . '"';
            }
            if ($this->c('chkMitu11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積メモ') . '"';
            }
            if ($this->c('chkMitu12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積種類') . '"';
            }
            // 見積情報＞見積明細情報（chkMituMei○○）の列
            if ($this->c('chkMituMei01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積使用日') . '"';
            }
            if ($this->c('chkMituMei02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積明細名') . '"';
            }
            if ($this->c('chkMituMei03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積数量') . '"';
            }
            if ($this->c('chkMituMei04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積単位') . '"';
            }
            if ($this->c('chkMituMei05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積単価') . '"';
            }
            if ($this->c('chkMituMei06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積見積額') . '"';
            }
            if ($this->c('chkMituMei07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積明細備考') . '"';
            }
            if ($this->c('chkMituMei08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積午前数') . '"';
            }
            if ($this->c('chkMituMei09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積午後数') . '"';
            }
            if ($this->c('chkMituMei10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積夜間数') . '"';
            }
            if ($this->c('chkMituMei11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積延長数') . '"';
            }
            if ($this->c('chkMituMei12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '見積サポート手数料') . '"';
            }
            // 顧客情報（chkKok○○）の列
            if ($this->c('chkKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客業種') . '"';
            }
            if ($this->c('chkKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客コード') . '"';
            }
            if ($this->c('chkKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名漢字') . '"';
            }
            if ($this->c('chkKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名カナ') . '"';
            }
            if ($this->c('chkKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客〒') . '"';
            }
            if ($this->c('chkKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客県') . '"';
            }
            if ($this->c('chkKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市区') . '"';
            }
            if ($this->c('chkKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客町村番地') . '"';
            }
            if ($this->c('chkKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客方書') . '"';
            }
            if ($this->c('chkKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者漢字') . '"';
            }
            if ($this->c('chkKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者カナ') . '"';
            }
            if ($this->c('chkKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客役職') . '"';
            }
            if ($this->c('chkKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客勤務先') . '"';
            }
            if ($this->c('chkKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客電話番号') . '"';
            }
            if ($this->c('chkKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客FAX') . '"';
            }
            if ($this->c('chkKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客留意区分') . '"';
            }
            if ($this->c('chkKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者名') . '"';
            }
            if ($this->c('chkKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客音注意') . '"';
            }
            if ($this->c('chkKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市負担可') . '"';
            }
            if ($this->c('chkKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客収益団体') . '"';
            }
            if ($this->c('chkKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免率') . '"';
            }
            if ($this->c('chkKok22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免理由') . '"';
            }
            if ($this->c('chkKok23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客備考') . '"';
            }
            if ($this->c('chkKok24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客照会対象外') . '"';
            }
            if ($this->c('chkKok25') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客事故コード') . '"';
            }
            if ($this->c('chkKok26') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客違反内容') . '"';
            }
            // 顧客情報＞担当者情報（chkKokTan○○）の列
            if ($this->c('chkKokTan01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客No') . '"';
            }
            if ($this->c('chkKokTan02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名漢字') . '"';
            }
            if ($this->c('chkKokTan03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名カナ') . '"';
            }
            if ($this->c('chkKokTan04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客所属') . '"';
            }
            if ($this->c('chkKokTan05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者電話番号') . '"';
            }
            if ($this->c('chkKokTan06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者FAX') . '"';
            }
            if ($this->c('chkKokTan07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客携帯') . '"';
            }
            if ($this->c('chkKokTan08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス１') . '"';
            }
            if ($this->c('chkKokTan09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス２') . '"';
            }
            if ($strCsvBW !== $strCsvW) {
                $strCsv .= $this->remove($strCsvW, 3) . "\r\n";
                $strCsvBW = $strCsvW;
            }
        }
        $this->write($fileName, $strCsv);
        return true;
    }

    /**
     * 現行 CreateEndCsv_SNK：CSV の中身を作って書く
     * 前半で見出し行（選んだ列の名前）、後半で読んだ行ごとのデータ行を作る。列の順は画面の枠の順（区切りのコメント）
     */
    private function CreateEndCsv_SNK(string $fileName, No062Table $workTable): bool
    {
        $strWhere = '';
        $strCsv = '';
        $strCsv = '';
        $strCsv .= '" "';
        // 施設予約＞予約共通（chkYKyo○○）の列
        if ($this->c('chkYKyo01') === true) {
            $strCsv .= ',"' . '開始日' . '"';
        }
        if ($this->c('chkYKyo02終了日') === true) {
            $strCsv .= ',"' . '終了日' . '"';
        }
        if ($this->c('chkYKyo03') === true) {
            $strCsv .= ',"' . '使用人数' . '"';
        }
        if ($this->c('chkYKyo04') === true) {
            $strCsv .= ',"' . '予約番号' . '"';
        }
        if ($this->c('chkYKyo05') === true) {
            $strCsv .= ',"' . '予約段階' . '"';
        }
        if ($this->c('chkYKyo06') === true) {
            $strCsv .= ',"' . '優先フラグ' . '"';
        }
        if ($this->c('chkYKyo07') === true) {
            $strCsv .= ',"' . '優先理由' . '"';
        }
        if ($this->c('chkYKyo08') === true) {
            $strCsv .= ',"' . '催事規模' . '"';
        }
        if ($this->c('chkYKyo09') === true) {
            $strCsv .= ',"' . '使用目的' . '"';
        }
        if ($this->c('chkYKyo10') === true) {
            $strCsv .= ',"' . '内容' . '"';
        }
        if ($this->c('chkYKyo11') === true) {
            $strCsv .= ',"' . '催物名' . '"';
        }
        if ($this->c('chkYKyo12') === true) {
            $strCsv .= ',"' . '催物略称' . '"';
        }
        if ($this->c('chkYKyo13') === true) {
            $strCsv .= ',"' . '担当者1' . '"';
        }
        if ($this->c('chkYKyo14') === true) {
            $strCsv .= ',"' . '担当者2' . '"';
        }
        if ($this->c('chkYKyo15') === true) {
            $strCsv .= ',"' . 'WEB申込番号' . '"';
        }
        // 施設予約＞予約顧客情報（chkYKok○○）の列
        if ($this->c('chkYKok01') === true) {
            $strCsv .= ',"' . '業種' . '"';
        }
        if ($this->c('chkYKok02') === true) {
            $strCsv .= ',"' . '顧客コード' . '"';
        }
        if ($this->c('chkYKok03') === true) {
            $strCsv .= ',"' . '顧客名' . '"';
        }
        if ($this->c('chkYKok04') === true) {
            $strCsv .= ',"' . '顧客略称' . '"';
        }
        if ($this->c('chkYKok05') === true) {
            $strCsv .= ',"' . '収益フラグ' . '"';
        }
        if ($this->c('chkYKok06') === true) {
            $strCsv .= ',"' . '音注意フラグ' . '"';
        }
        if ($this->c('chkYKok07') === true) {
            $strCsv .= ',"' . '留意区分' . '"';
        }
        if ($this->c('chkYKok08') === true) {
            $strCsv .= ',"' . '郵便番号' . '"';
        }
        if ($this->c('chkYKok09') === true) {
            $strCsv .= ',"' . '県' . '"';
        }
        if ($this->c('chkYKok10') === true) {
            $strCsv .= ',"' . '市区' . '"';
        }
        if ($this->c('chkYKok11') === true) {
            $strCsv .= ',"' . '町村番地' . '"';
        }
        if ($this->c('chkYKok12') === true) {
            $strCsv .= ',"' . '方書' . '"';
        }
        if ($this->c('chkYKok13') === true) {
            $strCsv .= ',"' . '代表者名' . '"';
        }
        if ($this->c('chkYKok14') === true) {
            $strCsv .= ',"' . '役職' . '"';
        }
        if ($this->c('chkYKok15') === true) {
            $strCsv .= ',"' . '連絡者名' . '"';
        }
        if ($this->c('chkYKok16') === true) {
            $strCsv .= ',"' . '連絡者所属' . '"';
        }
        if ($this->c('chkYKok17') === true) {
            $strCsv .= ',"' . '連絡者電話番号' . '"';
        }
        if ($this->c('chkYKok18') === true) {
            $strCsv .= ',"' . '連絡者FAX番号' . '"';
        }
        if ($this->c('chkYKok19') === true) {
            $strCsv .= ',"' . '連絡者携帯番号' . '"';
        }
        if ($this->c('chkYKok20') === true) {
            $strCsv .= ',"' . '連絡者メールアドレス' . '"';
        }
        if ($this->c('chkYKok21') === true) {
            $strCsv .= ',"' . '市負担可否' . '"';
        }
        // 施設予約＞処理状況（chkYSyo○○）の列
        if ($this->c('chkYSyo01') === true) {
            $strCsv .= ',"' . '登録日' . '"';
        }
        if ($this->c('chkYSyo02') === true) {
            $strCsv .= ',"' . '仮予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo03') === true) {
            $strCsv .= ',"' . '仮予約締日' . '"';
        }
        if ($this->c('chkYSyo04') === true) {
            $strCsv .= ',"' . '事業計画書発行日' . '"';
        }
        if ($this->c('chkYSyo05') === true) {
            $strCsv .= ',"' . '事業計画決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo06') === true) {
            $strCsv .= ',"' . '事業計画決裁済フラグ' . '"';
        }
        if ($this->c('chkYSyo07') === true) {
            $strCsv .= ',"' . '予約申込書発行日' . '"';
        }
        if ($this->c('chkYSyo08') === true) {
            $strCsv .= ',"' . '予約申込書決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo09') === true) {
            $strCsv .= ',"' . '予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo10') === true) {
            $strCsv .= ',"' . '変更確認書発行日' . '"';
        }
        if ($this->c('chkYSyo11') === true) {
            $strCsv .= ',"' . '打合不要登録日' . '"';
        }
        if ($this->c('chkYSyo12') === true) {
            $strCsv .= ',"' . '打合済み登録日' . '"';
        }
        if ($this->c('chkYSyo13') === true) {
            $strCsv .= ',"' . '予約取消日' . '"';
        }
        if ($this->c('chkYSyo14') === true) {
            $strCsv .= ',"' . 'イベ済日' . '"';
        }
        if ($this->c('chkYSyo15') === true) {
            $strCsv .= ',"' . 'キャン中' . '"';
        }
        // 施設予約＞料金情報（chkYRyo○○）の列
        if ($this->c('chkYRyo01') === true) {
            $strCsv .= ',"' . '市負担適用' . '"';
        }
        if ($this->c('chkYRyo02') === true) {
            $strCsv .= ',"' . '減免率' . '"';
        }
        if ($this->c('chkYRyo03') === true) {
            $strCsv .= ',"' . '減免理由' . '"';
        }
        if ($this->c('chkYRyo04') === true) {
            $strCsv .= ',"' . '後納' . '"';
        }
        if ($this->c('chkYRyo05') === true) {
            $strCsv .= ',"' . '収入確定状態' . '"';
        }
        if ($this->c('chkYRyo06') === true) {
            $strCsv .= ',"' . '請求済額' . '"';
        }
        if ($this->c('chkYRyo07') === true) {
            $strCsv .= ',"' . '入金済額' . '"';
        }
        // 施設予約＞使用料情報（chkYSiyo○○）の列
        if ($this->c('chkYSiyo01') === true) {
            $strCsv .= ',"' . '施設基準使用料' . '"';
        }
        if ($this->c('chkYSiyo02') === true) {
            $strCsv .= ',"' . '施設延長使用料' . '"';
        }
        if ($this->c('chkYSiyo03') === true) {
            $strCsv .= ',"' . '諸室基準使用料' . '"';
        }
        if ($this->c('chkYSiyo04') === true) {
            $strCsv .= ',"' . '諸室延長使用料' . '"';
        }
        if ($this->c('chkYSiyo05') === true) {
            $strCsv .= ',"' . '冷暖房使用料' . '"';
        }
        if ($this->c('chkYSiyo06') === true) {
            $strCsv .= ',"' . '備品使用料' . '"';
        }
        if ($this->c('chkYSiyo07') === true) {
            $strCsv .= ',"' . '駐車場使用料' . '"';
        }
        if ($this->c('chkYSiyo08') === true) {
            $strCsv .= ',"' . '雑収入' . '"';
        }
        if ($this->c('chkYSiyo09') === true) {
            $strCsv .= ',"' . 'サポートサービス料' . '"';
        }
        if ($this->c('chkYSiyo10') === true) {
            $strCsv .= ',"' . '直前割引額' . '"';
        }
        if ($this->c('chkYSiyo11') === true) {
            $strCsv .= ',"' . '特別割引額' . '"';
        }
        if ($this->c('chkYSiyo12') === true) {
            $strCsv .= ',"' . '特別加算額' . '"';
        }
        if ($this->c('chkYSiyo13') === true) {
            $strCsv .= ',"' . 'ペナルティ額' . '"';
        }
        if ($this->c('chkYSiyo14') === true) {
            $strCsv .= ',"' . '預り金' . '"';
        }
        if ($this->c('chkYSiyo15') === true) {
            $strCsv .= ',"' . '合計使用料' . '"';
        }
        if ($this->c('chkYSiyo16') === true) {
            $strCsv .= ',"' . '顧客負担額' . '"';
        }
        if ($this->c('chkYSiyo17') === true) {
            $strCsv .= ',"' . '市負担額' . '"';
        }
        // 施設予約＞その他（chkYSono○○）の列
        if ($this->c('chkYSono01') === true) {
            $strCsv .= ',"' . '予約備考' . '"';
        }
        if ($this->c('chkYSono02') === true) {
            $strCsv .= ',"' . '顧客備考' . '"';
        }
        if ($this->c('chkYSono03') === true) {
            $strCsv .= ',"' . '請求備考' . '"';
        }
        // 請求情報（chkSei○○）の列
        if ($this->c('chkSei01') === true) {
            $strCsv .= ',"' . '請求番号枝番' . '"';
        }
        if ($this->c('chkSei02') === true) {
            $strCsv .= ',"' . '請求種類' . '"';
        }
        if ($this->c('chkSei03') === true) {
            $strCsv .= ',"' . '請求区分' . '"';
        }
        if ($this->c('chkSei04') === true) {
            $strCsv .= ',"' . '請求分割区分' . '"';
        }
        if ($this->c('chkSei05') === true) {
            $strCsv .= ',"' . '請求分割先顧客コード' . '"';
        }
        if ($this->c('chkSei06') === true) {
            $strCsv .= ',"' . '請求〒' . '"';
        }
        if ($this->c('chkSei07') === true) {
            $strCsv .= ',"' . '請求県' . '"';
        }
        if ($this->c('chkSei08') === true) {
            $strCsv .= ',"' . '請求市区' . '"';
        }
        if ($this->c('chkSei09') === true) {
            $strCsv .= ',"' . '請求町村番地' . '"';
        }
        if ($this->c('chkSei10') === true) {
            $strCsv .= ',"' . '請求方書' . '"';
        }
        if ($this->c('chkSei11') === true) {
            $strCsv .= ',"' . '請求者名' . '"';
        }
        if ($this->c('chkSei12') === true) {
            $strCsv .= ',"' . '請求電話番号' . '"';
        }
        if ($this->c('chkSei13') === true) {
            $strCsv .= ',"' . '請求請求日' . '"';
        }
        if ($this->c('chkSei14') === true) {
            $strCsv .= ',"' . '請求納期日' . '"';
        }
        if ($this->c('chkSei15') === true) {
            $strCsv .= ',"' . '請求入金状態' . '"';
        }
        if ($this->c('chkSei16') === true) {
            $strCsv .= ',"' . '請求納入済額' . '"';
        }
        if ($this->c('chkSei17') === true) {
            $strCsv .= ',"' . '請求最終更新日' . '"';
        }
        if ($this->c('chkSei18') === true) {
            $strCsv .= ',"' . '削除担当' . '"';
        }
        if ($this->c('chkSei19') === true) {
            $strCsv .= ',"' . '施設請求額' . '"';
        }
        if ($this->c('chkSei20') === true) {
            $strCsv .= ',"' . '諸室請求額' . '"';
        }
        if ($this->c('chkSei21') === true) {
            $strCsv .= ',"' . '備品請求額' . '"';
        }
        if ($this->c('chkSei22') === true) {
            $strCsv .= ',"' . '冷暖房請求額' . '"';
        }
        if ($this->c('chkSei23') === true) {
            $strCsv .= ',"' . '電気水道請求額' . '"';
        }
        if ($this->c('chkSei24') === true) {
            $strCsv .= ',"' . 'その他請求額' . '"';
        }
        if ($this->c('chkSei25') === true) {
            $strCsv .= ',"' . 'サポート請求額' . '"';
        }
        if ($this->c('chkSei26') === true) {
            $strCsv .= ',"' . '請求額合計' . '"';
        }
        if ($this->c('chkSei27') === true) {
            $strCsv .= ',"' . 'うち消費税額' . '"';
        }
        // 請求情報＞請求明細情報（chkSeiMei○○）の列
        if ($this->c('chkSeiMei01') === true) {
            $strCsv .= ',"' . '請求明細使用日' . '"';
        }
        if ($this->c('chkSeiMei02') === true) {
            $strCsv .= ',"' . '請求明細名称1' . '"';
        }
        if ($this->c('chkSeiMei03') === true) {
            $strCsv .= ',"' . '請求明細名称2' . '"';
        }
        if ($this->c('chkSeiMei04') === true) {
            $strCsv .= ',"' . '請求明細数量' . '"';
        }
        if ($this->c('chkSeiMei05') === true) {
            $strCsv .= ',"' . '請求明細単位' . '"';
        }
        if ($this->c('chkSeiMei06') === true) {
            $strCsv .= ',"' . '請求明細単価' . '"';
        }
        if ($this->c('chkSeiMei07') === true) {
            $strCsv .= ',"' . '請求明細使用料' . '"';
        }
        if ($this->c('chkSeiMei08') === true) {
            $strCsv .= ',"' . '請求明細備考' . '"';
        }
        if ($this->c('chkSeiMei09') === true) {
            $strCsv .= ',"' . '請求明細午前数' . '"';
        }
        if ($this->c('chkSeiMei10') === true) {
            $strCsv .= ',"' . '請求明細午後数' . '"';
        }
        if ($this->c('chkSeiMei11') === true) {
            $strCsv .= ',"' . '請求明細夜間数' . '"';
        }
        if ($this->c('chkSeiMei12') === true) {
            $strCsv .= ',"' . '請求明細延長数' . '"';
        }
        if ($this->c('chkSeiMei13') === true) {
            $strCsv .= ',"' . '請求明細備品諸室区分' . '"';
        }
        if ($this->c('chkSeiMei14') === true) {
            $strCsv .= ',"' . '請求明細保管施設' . '"';
        }
        if ($this->c('chkSeiMei15') === true) {
            $strCsv .= ',"' . '請求明細保管部屋' . '"';
        }
        if ($this->c('chkSeiMei16') === true) {
            $strCsv .= ',"' . '請求明細ペナルティ区分' . '"';
        }
        // 入金情報（chkNyu○○）の列
        if ($this->c('chkNyu01') === true) {
            $strCsv .= ',"' . '入金番号' . '"';
        }
        if ($this->c('chkNyu02') === true) {
            $strCsv .= ',"' . '入金請求番号枝番' . '"';
        }
        if ($this->c('chkNyu03') === true) {
            $strCsv .= ',"' . '入金区分' . '"';
        }
        if ($this->c('chkNyu04') === true) {
            $strCsv .= ',"' . '入金方法' . '"';
        }
        if ($this->c('chkNyu05') === true) {
            $strCsv .= ',"' . '入金口座' . '"';
        }
        if ($this->c('chkNyu06') === true) {
            $strCsv .= ',"' . '入金入金日' . '"';
        }
        if ($this->c('chkNyu07') === true) {
            $strCsv .= ',"' . '入金請求済残高' . '"';
        }
        if ($this->c('chkNyu08') === true) {
            $strCsv .= ',"' . '領収書番号枝番' . '"';
        }
        if ($this->c('chkNyu09') === true) {
            $strCsv .= ',"' . '入金処理日' . '"';
        }
        if ($this->c('chkNyu10') === true) {
            $strCsv .= ',"' . '入金確定状態' . '"';
        }
        if ($this->c('chkNyu11') === true) {
            $strCsv .= ',"' . '入金確定日' . '"';
        }
        if ($this->c('chkNyu12') === true) {
            $strCsv .= ',"' . '入金備考' . '"';
        }
        if ($this->c('chkNyu13') === true) {
            $strCsv .= ',"' . '入金請求区分' . '"';
        }
        if ($this->c('chkNyu14') === true) {
            $strCsv .= ',"' . '入金預り金区分' . '"';
        }
        if ($this->c('chkNyu15') === true) {
            $strCsv .= ',"' . '入金サポート預り金' . '"';
        }
        if ($this->c('chkNyu16') === true) {
            $strCsv .= ',"' . '入金うち消費税額' . '"';
        }
        // 顧客情報（chkKok○○）の列
        if ($this->c('chkKok01') === true) {
            $strCsv .= ',"' . '顧客業種' . '"';
        }
        if ($this->c('chkKok02') === true) {
            $strCsv .= ',"' . '顧客顧客コード' . '"';
        }
        if ($this->c('chkKok03') === true) {
            $strCsv .= ',"' . '顧客顧客名漢字' . '"';
        }
        if ($this->c('chkKok04') === true) {
            $strCsv .= ',"' . '顧客顧客名カナ' . '"';
        }
        if ($this->c('chkKok05') === true) {
            $strCsv .= ',"' . '顧客〒' . '"';
        }
        if ($this->c('chkKok06') === true) {
            $strCsv .= ',"' . '顧客県' . '"';
        }
        if ($this->c('chkKok07') === true) {
            $strCsv .= ',"' . '顧客市区' . '"';
        }
        if ($this->c('chkKok08') === true) {
            $strCsv .= ',"' . '顧客町村番地' . '"';
        }
        if ($this->c('chkKok09') === true) {
            $strCsv .= ',"' . '顧客方書' . '"';
        }
        if ($this->c('chkKok10') === true) {
            $strCsv .= ',"' . '顧客代表者漢字' . '"';
        }
        if ($this->c('chkKok11') === true) {
            $strCsv .= ',"' . '顧客代表者カナ' . '"';
        }
        if ($this->c('chkKok12') === true) {
            $strCsv .= ',"' . '顧客役職' . '"';
        }
        if ($this->c('chkKok13') === true) {
            $strCsv .= ',"' . '顧客勤務先' . '"';
        }
        if ($this->c('chkKok14') === true) {
            $strCsv .= ',"' . '顧客電話番号' . '"';
        }
        if ($this->c('chkKok15') === true) {
            $strCsv .= ',"' . '顧客FAX' . '"';
        }
        if ($this->c('chkKok16') === true) {
            $strCsv .= ',"' . '顧客留意区分' . '"';
        }
        if ($this->c('chkKok17') === true) {
            $strCsv .= ',"' . '顧客担当者名' . '"';
        }
        if ($this->c('chkKok18') === true) {
            $strCsv .= ',"' . '顧客音注意' . '"';
        }
        if ($this->c('chkKok19') === true) {
            $strCsv .= ',"' . '顧客市負担可' . '"';
        }
        if ($this->c('chkKok20') === true) {
            $strCsv .= ',"' . '顧客収益団体' . '"';
        }
        if ($this->c('chkKok21') === true) {
            $strCsv .= ',"' . '顧客減免率' . '"';
        }
        if ($this->c('chkKok22') === true) {
            $strCsv .= ',"' . '顧客減免理由' . '"';
        }
        if ($this->c('chkKok23') === true) {
            $strCsv .= ',"' . '顧客顧客備考' . '"';
        }
        if ($this->c('chkKok24') === true) {
            $strCsv .= ',"' . '顧客照会対象外' . '"';
        }
        if ($this->c('chkKok25') === true) {
            $strCsv .= ',"' . '顧客事故コード' . '"';
        }
        if ($this->c('chkKok26') === true) {
            $strCsv .= ',"' . '顧客違反内容' . '"';
        }
        // 顧客情報＞担当者情報（chkKokTan○○）の列
        if ($this->c('chkKokTan01') === true) {
            $strCsv .= ',"' . '顧客No' . '"';
        }
        if ($this->c('chkKokTan02') === true) {
            $strCsv .= ',"' . '顧客連絡者名漢字' . '"';
        }
        if ($this->c('chkKokTan03') === true) {
            $strCsv .= ',"' . '顧客連絡者名カナ' . '"';
        }
        if ($this->c('chkKokTan04') === true) {
            $strCsv .= ',"' . '顧客所属' . '"';
        }
        if ($this->c('chkKokTan05') === true) {
            $strCsv .= ',"' . '顧客担当者電話番号' . '"';
        }
        if ($this->c('chkKokTan06') === true) {
            $strCsv .= ',"' . '顧客担当者FAX' . '"';
        }
        if ($this->c('chkKokTan07') === true) {
            $strCsv .= ',"' . '顧客携帯' . '"';
        }
        if ($this->c('chkKokTan08') === true) {
            $strCsv .= ',"' . '顧客メールアドレス１' . '"';
        }
        if ($this->c('chkKokTan09') === true) {
            $strCsv .= ',"' . '顧客メールアドレス２' . '"';
        }
        $strCsv = $this->remove($strCsv, 4) . "\r\n";
        $strCsvBW = '';
        // ここからデータ行：読んだ行ごとに、見出しと同じ順で選んだ列の値を並べる
        for ($rowCnt = 0; $rowCnt <= $workTable->count() - 1; $rowCnt++) {
            $strCsvW = '';
            $strCsvW .= '"' . $workTable->item($rowCnt, 'DMY') . '"';
            // 施設予約＞予約共通（chkYKyo○○）の列
            if ($this->c('chkYKyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '開始日') . '"';
            }
            if ($this->c('chkYKyo02終了日') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '終了日') . '"';
            }
            if ($this->c('chkYKyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用人数') . '"';
            }
            if ($this->c('chkYKyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約番号') . '"';
            }
            if ($this->c('chkYKyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約段階') . '"';
            }
            if ($this->c('chkYKyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先フラグ') . '"';
            }
            if ($this->c('chkYKyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先理由') . '"';
            }
            if ($this->c('chkYKyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催事規模') . '"';
            }
            if ($this->c('chkYKyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用目的') . '"';
            }
            if ($this->c('chkYKyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '内容') . '"';
            }
            if ($this->c('chkYKyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物名') . '"';
            }
            if ($this->c('chkYKyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物略称') . '"';
            }
            if ($this->c('chkYKyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者1') . '"';
            }
            if ($this->c('chkYKyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者2') . '"';
            }
            if ($this->c('chkYKyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'WEB申込番号') . '"';
            }
            // 施設予約＞予約顧客情報（chkYKok○○）の列
            if ($this->c('chkYKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '業種') . '"';
            }
            if ($this->c('chkYKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客コード') . '"';
            }
            if ($this->c('chkYKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客名') . '"';
            }
            if ($this->c('chkYKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客略称') . '"';
            }
            if ($this->c('chkYKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収益フラグ') . '"';
            }
            if ($this->c('chkYKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '音注意フラグ') . '"';
            }
            if ($this->c('chkYKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '留意区分') . '"';
            }
            if ($this->c('chkYKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '郵便番号') . '"';
            }
            if ($this->c('chkYKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '県') . '"';
            }
            if ($this->c('chkYKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市区') . '"';
            }
            if ($this->c('chkYKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '町村番地') . '"';
            }
            if ($this->c('chkYKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '方書') . '"';
            }
            if ($this->c('chkYKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '代表者名') . '"';
            }
            if ($this->c('chkYKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '役職') . '"';
            }
            if ($this->c('chkYKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者名') . '"';
            }
            if ($this->c('chkYKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者所属') . '"';
            }
            if ($this->c('chkYKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者電話番号') . '"';
            }
            if ($this->c('chkYKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者FAX番号') . '"';
            }
            if ($this->c('chkYKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者携帯番号') . '"';
            }
            if ($this->c('chkYKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者メールアドレス') . '"';
            }
            if ($this->c('chkYKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担可否') . '"';
            }
            // 施設予約＞処理状況（chkYSyo○○）の列
            if ($this->c('chkYSyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '登録日') . '"';
            }
            if ($this->c('chkYSyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約締日') . '"';
            }
            if ($this->c('chkYSyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画書発行日') . '"';
            }
            if ($this->c('chkYSyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁済フラグ') . '"';
            }
            if ($this->c('chkYSyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書発行日') . '"';
            }
            if ($this->c('chkYSyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '変更確認書発行日') . '"';
            }
            if ($this->c('chkYSyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合不要登録日') . '"';
            }
            if ($this->c('chkYSyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合済み登録日') . '"';
            }
            if ($this->c('chkYSyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約取消日') . '"';
            }
            if ($this->c('chkYSyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'イベ済日') . '"';
            }
            if ($this->c('chkYSyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'キャン中') . '"';
            }
            // 施設予約＞料金情報（chkYRyo○○）の列
            if ($this->c('chkYRyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担適用') . '"';
            }
            if ($this->c('chkYRyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免率') . '"';
            }
            if ($this->c('chkYRyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免理由') . '"';
            }
            if ($this->c('chkYRyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '後納') . '"';
            }
            if ($this->c('chkYRyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収入確定状態') . '"';
            }
            if ($this->c('chkYRyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求済額') . '"';
            }
            if ($this->c('chkYRyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金済額') . '"';
            }
            // 施設予約＞使用料情報（chkYSiyo○○）の列
            if ($this->c('chkYSiyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設基準使用料') . '"';
            }
            if ($this->c('chkYSiyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設延長使用料') . '"';
            }
            if ($this->c('chkYSiyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室基準使用料') . '"';
            }
            if ($this->c('chkYSiyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室延長使用料') . '"';
            }
            if ($this->c('chkYSiyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '冷暖房使用料') . '"';
            }
            if ($this->c('chkYSiyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品使用料') . '"';
            }
            if ($this->c('chkYSiyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '駐車場使用料') . '"';
            }
            if ($this->c('chkYSiyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '雑収入') . '"';
            }
            if ($this->c('chkYSiyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートサービス料') . '"';
            }
            if ($this->c('chkYSiyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '直前割引額') . '"';
            }
            if ($this->c('chkYSiyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別割引額') . '"';
            }
            if ($this->c('chkYSiyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別加算額') . '"';
            }
            if ($this->c('chkYSiyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ペナルティ額') . '"';
            }
            if ($this->c('chkYSiyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '預り金') . '"';
            }
            if ($this->c('chkYSiyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '合計使用料') . '"';
            }
            if ($this->c('chkYSiyo16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客負担額') . '"';
            }
            if ($this->c('chkYSiyo17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担額') . '"';
            }
            // 施設予約＞その他（chkYSono○○）の列
            if ($this->c('chkYSono01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約備考') . '"';
            }
            if ($this->c('chkYSono02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客備考') . '"';
            }
            if ($this->c('chkYSono03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求備考') . '"';
            }
            // 請求情報（chkSei○○）の列
            if ($this->c('chkSei01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求番号枝番') . '"';
            }
            if ($this->c('chkSei02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求種類') . '"';
            }
            if ($this->c('chkSei03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求区分') . '"';
            }
            if ($this->c('chkSei04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求分割区分') . '"';
            }
            if ($this->c('chkSei05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求分割先顧客コード') . '"';
            }
            if ($this->c('chkSei06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求〒') . '"';
            }
            if ($this->c('chkSei07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求県') . '"';
            }
            if ($this->c('chkSei08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求市区') . '"';
            }
            if ($this->c('chkSei09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求町村番地') . '"';
            }
            if ($this->c('chkSei10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求方書') . '"';
            }
            if ($this->c('chkSei11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求者名') . '"';
            }
            if ($this->c('chkSei12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求電話番号') . '"';
            }
            if ($this->c('chkSei13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求請求日') . '"';
            }
            if ($this->c('chkSei14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求納期日') . '"';
            }
            if ($this->c('chkSei15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求入金状態') . '"';
            }
            if ($this->c('chkSei16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求納入済額') . '"';
            }
            if ($this->c('chkSei17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求最終更新日') . '"';
            }
            if ($this->c('chkSei18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '削除担当') . '"';
            }
            if ($this->c('chkSei19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設請求額') . '"';
            }
            if ($this->c('chkSei20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室請求額') . '"';
            }
            if ($this->c('chkSei21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品請求額') . '"';
            }
            if ($this->c('chkSei22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '冷暖房請求額') . '"';
            }
            if ($this->c('chkSei23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '電気水道請求額') . '"';
            }
            if ($this->c('chkSei24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'その他請求額') . '"';
            }
            if ($this->c('chkSei25') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポート請求額') . '"';
            }
            if ($this->c('chkSei26') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求額合計') . '"';
            }
            if ($this->c('chkSei27') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'うち消費税額') . '"';
            }
            // 請求情報＞請求明細情報（chkSeiMei○○）の列
            if ($this->c('chkSeiMei01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細使用日') . '"';
            }
            if ($this->c('chkSeiMei02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細名称1') . '"';
            }
            if ($this->c('chkSeiMei03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細名称2') . '"';
            }
            if ($this->c('chkSeiMei04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細数量') . '"';
            }
            if ($this->c('chkSeiMei05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細単位') . '"';
            }
            if ($this->c('chkSeiMei06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細単価') . '"';
            }
            if ($this->c('chkSeiMei07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細使用料') . '"';
            }
            if ($this->c('chkSeiMei08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細備考') . '"';
            }
            if ($this->c('chkSeiMei09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細午前数') . '"';
            }
            if ($this->c('chkSeiMei10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細午後数') . '"';
            }
            if ($this->c('chkSeiMei11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細夜間数') . '"';
            }
            if ($this->c('chkSeiMei12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細延長数') . '"';
            }
            if ($this->c('chkSeiMei13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細備品諸室区分') . '"';
            }
            if ($this->c('chkSeiMei14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細保管施設') . '"';
            }
            if ($this->c('chkSeiMei15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細保管部屋') . '"';
            }
            if ($this->c('chkSeiMei16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求明細ペナルティ区分') . '"';
            }
            // 入金情報（chkNyu○○）の列
            if ($this->c('chkNyu01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金番号') . '"';
            }
            if ($this->c('chkNyu02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金請求番号枝番') . '"';
            }
            if ($this->c('chkNyu03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金区分') . '"';
            }
            if ($this->c('chkNyu04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金方法') . '"';
            }
            if ($this->c('chkNyu05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金口座') . '"';
            }
            if ($this->c('chkNyu06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金入金日') . '"';
            }
            if ($this->c('chkNyu07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金請求済残高') . '"';
            }
            if ($this->c('chkNyu08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '領収書番号枝番') . '"';
            }
            if ($this->c('chkNyu09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金処理日') . '"';
            }
            if ($this->c('chkNyu10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金確定状態') . '"';
            }
            if ($this->c('chkNyu11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金確定日') . '"';
            }
            if ($this->c('chkNyu12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金備考') . '"';
            }
            if ($this->c('chkNyu13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金請求区分') . '"';
            }
            if ($this->c('chkNyu14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金預り金区分') . '"';
            }
            if ($this->c('chkNyu15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金サポート預り金') . '"';
            }
            if ($this->c('chkNyu16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金うち消費税額') . '"';
            }
            // 顧客情報（chkKok○○）の列
            if ($this->c('chkKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客業種') . '"';
            }
            if ($this->c('chkKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客コード') . '"';
            }
            if ($this->c('chkKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名漢字') . '"';
            }
            if ($this->c('chkKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名カナ') . '"';
            }
            if ($this->c('chkKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客〒') . '"';
            }
            if ($this->c('chkKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客県') . '"';
            }
            if ($this->c('chkKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市区') . '"';
            }
            if ($this->c('chkKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客町村番地') . '"';
            }
            if ($this->c('chkKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客方書') . '"';
            }
            if ($this->c('chkKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者漢字') . '"';
            }
            if ($this->c('chkKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者カナ') . '"';
            }
            if ($this->c('chkKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客役職') . '"';
            }
            if ($this->c('chkKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客勤務先') . '"';
            }
            if ($this->c('chkKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客電話番号') . '"';
            }
            if ($this->c('chkKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客FAX') . '"';
            }
            if ($this->c('chkKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客留意区分') . '"';
            }
            if ($this->c('chkKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者名') . '"';
            }
            if ($this->c('chkKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客音注意') . '"';
            }
            if ($this->c('chkKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市負担可') . '"';
            }
            if ($this->c('chkKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客収益団体') . '"';
            }
            if ($this->c('chkKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免率') . '"';
            }
            if ($this->c('chkKok22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免理由') . '"';
            }
            if ($this->c('chkKok23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客備考') . '"';
            }
            if ($this->c('chkKok24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客照会対象外') . '"';
            }
            if ($this->c('chkKok25') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客事故コード') . '"';
            }
            if ($this->c('chkKok26') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客違反内容') . '"';
            }
            // 顧客情報＞担当者情報（chkKokTan○○）の列
            if ($this->c('chkKokTan01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客No') . '"';
            }
            if ($this->c('chkKokTan02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名漢字') . '"';
            }
            if ($this->c('chkKokTan03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名カナ') . '"';
            }
            if ($this->c('chkKokTan04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客所属') . '"';
            }
            if ($this->c('chkKokTan05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者電話番号') . '"';
            }
            if ($this->c('chkKokTan06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者FAX') . '"';
            }
            if ($this->c('chkKokTan07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客携帯') . '"';
            }
            if ($this->c('chkKokTan08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス１') . '"';
            }
            if ($this->c('chkKokTan09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス２') . '"';
            }
            if ($strCsvBW !== $strCsvW) {
                $strCsv .= $this->remove($strCsvW, 3) . "\r\n";
                $strCsvBW = $strCsvW;
            }
        }
        $this->write($fileName, $strCsv);
        return true;
    }

    /**
     * 現行 CreateCsv_SK：CSV の中身を作って書く
     * 前半で見出し行（選んだ列の名前）、後半で読んだ行ごとのデータ行を作る。列の順は画面の枠の順（区切りのコメント）
     */
    private function CreateCsv_SK(string $fileName, No062Table $workTable): bool
    {
        $strWhere = '';
        $strCsv = '';
        $strCsv = '';
        $strCsv .= '" "';
        // 施設予約＞予約共通（chkYKyo○○）の列
        if ($this->c('chkYKyo01') === true) {
            $strCsv .= ',"' . '開始日' . '"';
        }
        if ($this->c('chkYKyo02終了日') === true) {
            $strCsv .= ',"' . '終了日' . '"';
        }
        if ($this->c('chkYKyo03') === true) {
            $strCsv .= ',"' . '使用人数' . '"';
        }
        if ($this->c('chkYKyo04') === true) {
            $strCsv .= ',"' . '予約番号' . '"';
        }
        if ($this->c('chkYKyo05') === true) {
            $strCsv .= ',"' . '予約段階' . '"';
        }
        if ($this->c('chkYKyo06') === true) {
            $strCsv .= ',"' . '優先フラグ' . '"';
        }
        if ($this->c('chkYKyo07') === true) {
            $strCsv .= ',"' . '優先理由' . '"';
        }
        if ($this->c('chkYKyo08') === true) {
            $strCsv .= ',"' . '催事規模' . '"';
        }
        if ($this->c('chkYKyo09') === true) {
            $strCsv .= ',"' . '使用目的' . '"';
        }
        if ($this->c('chkYKyo10') === true) {
            $strCsv .= ',"' . '内容' . '"';
        }
        if ($this->c('chkYKyo11') === true) {
            $strCsv .= ',"' . '催物名' . '"';
        }
        if ($this->c('chkYKyo12') === true) {
            $strCsv .= ',"' . '催物略称' . '"';
        }
        if ($this->c('chkYKyo13') === true) {
            $strCsv .= ',"' . '担当者1' . '"';
        }
        if ($this->c('chkYKyo14') === true) {
            $strCsv .= ',"' . '担当者2' . '"';
        }
        if ($this->c('chkYKyo15') === true) {
            $strCsv .= ',"' . 'WEB申込番号' . '"';
        }
        // 施設予約＞予約顧客情報（chkYKok○○）の列
        if ($this->c('chkYKok01') === true) {
            $strCsv .= ',"' . '業種' . '"';
        }
        if ($this->c('chkYKok02') === true) {
            $strCsv .= ',"' . '顧客コード' . '"';
        }
        if ($this->c('chkYKok03') === true) {
            $strCsv .= ',"' . '顧客名' . '"';
        }
        if ($this->c('chkYKok04') === true) {
            $strCsv .= ',"' . '顧客略称' . '"';
        }
        if ($this->c('chkYKok05') === true) {
            $strCsv .= ',"' . '収益フラグ' . '"';
        }
        if ($this->c('chkYKok06') === true) {
            $strCsv .= ',"' . '音注意フラグ' . '"';
        }
        if ($this->c('chkYKok07') === true) {
            $strCsv .= ',"' . '留意区分' . '"';
        }
        if ($this->c('chkYKok08') === true) {
            $strCsv .= ',"' . '郵便番号' . '"';
        }
        if ($this->c('chkYKok09') === true) {
            $strCsv .= ',"' . '県' . '"';
        }
        if ($this->c('chkYKok10') === true) {
            $strCsv .= ',"' . '市区' . '"';
        }
        if ($this->c('chkYKok11') === true) {
            $strCsv .= ',"' . '町村番地' . '"';
        }
        if ($this->c('chkYKok12') === true) {
            $strCsv .= ',"' . '方書' . '"';
        }
        if ($this->c('chkYKok13') === true) {
            $strCsv .= ',"' . '代表者名' . '"';
        }
        if ($this->c('chkYKok14') === true) {
            $strCsv .= ',"' . '役職' . '"';
        }
        if ($this->c('chkYKok15') === true) {
            $strCsv .= ',"' . '連絡者名' . '"';
        }
        if ($this->c('chkYKok16') === true) {
            $strCsv .= ',"' . '連絡者所属' . '"';
        }
        if ($this->c('chkYKok17') === true) {
            $strCsv .= ',"' . '連絡者電話番号' . '"';
        }
        if ($this->c('chkYKok18') === true) {
            $strCsv .= ',"' . '連絡者FAX番号' . '"';
        }
        if ($this->c('chkYKok19') === true) {
            $strCsv .= ',"' . '連絡者携帯番号' . '"';
        }
        if ($this->c('chkYKok20') === true) {
            $strCsv .= ',"' . '連絡者メールアドレス' . '"';
        }
        if ($this->c('chkYKok21') === true) {
            $strCsv .= ',"' . '市負担可否' . '"';
        }
        // 施設予約＞処理状況（chkYSyo○○）の列
        if ($this->c('chkYSyo01') === true) {
            $strCsv .= ',"' . '登録日' . '"';
        }
        if ($this->c('chkYSyo02') === true) {
            $strCsv .= ',"' . '仮予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo03') === true) {
            $strCsv .= ',"' . '仮予約締日' . '"';
        }
        if ($this->c('chkYSyo04') === true) {
            $strCsv .= ',"' . '事業計画書発行日' . '"';
        }
        if ($this->c('chkYSyo05') === true) {
            $strCsv .= ',"' . '事業計画決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo06') === true) {
            $strCsv .= ',"' . '事業計画決裁済フラグ' . '"';
        }
        if ($this->c('chkYSyo07') === true) {
            $strCsv .= ',"' . '予約申込書発行日' . '"';
        }
        if ($this->c('chkYSyo08') === true) {
            $strCsv .= ',"' . '予約申込書決裁中フラグ' . '"';
        }
        if ($this->c('chkYSyo09') === true) {
            $strCsv .= ',"' . '予約確認書発行日' . '"';
        }
        if ($this->c('chkYSyo10') === true) {
            $strCsv .= ',"' . '変更確認書発行日' . '"';
        }
        if ($this->c('chkYSyo11') === true) {
            $strCsv .= ',"' . '打合不要登録日' . '"';
        }
        if ($this->c('chkYSyo12') === true) {
            $strCsv .= ',"' . '打合済み登録日' . '"';
        }
        if ($this->c('chkYSyo13') === true) {
            $strCsv .= ',"' . '予約取消日' . '"';
        }
        if ($this->c('chkYSyo14') === true) {
            $strCsv .= ',"' . 'イベ済日' . '"';
        }
        if ($this->c('chkYSyo15') === true) {
            $strCsv .= ',"' . 'キャン中' . '"';
        }
        // 施設予約＞料金情報（chkYRyo○○）の列
        if ($this->c('chkYRyo01') === true) {
            $strCsv .= ',"' . '市負担適用' . '"';
        }
        if ($this->c('chkYRyo02') === true) {
            $strCsv .= ',"' . '減免率' . '"';
        }
        if ($this->c('chkYRyo03') === true) {
            $strCsv .= ',"' . '減免理由' . '"';
        }
        if ($this->c('chkYRyo04') === true) {
            $strCsv .= ',"' . '後納' . '"';
        }
        if ($this->c('chkYRyo05') === true) {
            $strCsv .= ',"' . '収入確定状態' . '"';
        }
        if ($this->c('chkYRyo06') === true) {
            $strCsv .= ',"' . '請求済額' . '"';
        }
        if ($this->c('chkYRyo07') === true) {
            $strCsv .= ',"' . '入金済額' . '"';
        }
        // 施設予約＞使用料情報（chkYSiyo○○）の列
        if ($this->c('chkYSiyo01') === true) {
            $strCsv .= ',"' . '施設基準使用料' . '"';
        }
        if ($this->c('chkYSiyo02') === true) {
            $strCsv .= ',"' . '施設延長使用料' . '"';
        }
        if ($this->c('chkYSiyo03') === true) {
            $strCsv .= ',"' . '諸室基準使用料' . '"';
        }
        if ($this->c('chkYSiyo04') === true) {
            $strCsv .= ',"' . '諸室延長使用料' . '"';
        }
        if ($this->c('chkYSiyo05') === true) {
            $strCsv .= ',"' . '冷暖房使用料' . '"';
        }
        if ($this->c('chkYSiyo06') === true) {
            $strCsv .= ',"' . '備品使用料' . '"';
        }
        if ($this->c('chkYSiyo07') === true) {
            $strCsv .= ',"' . '駐車場使用料' . '"';
        }
        if ($this->c('chkYSiyo08') === true) {
            $strCsv .= ',"' . '雑収入' . '"';
        }
        if ($this->c('chkYSiyo09') === true) {
            $strCsv .= ',"' . 'サポートサービス料' . '"';
        }
        if ($this->c('chkYSiyo10') === true) {
            $strCsv .= ',"' . '直前割引額' . '"';
        }
        if ($this->c('chkYSiyo11') === true) {
            $strCsv .= ',"' . '特別割引額' . '"';
        }
        if ($this->c('chkYSiyo12') === true) {
            $strCsv .= ',"' . '特別加算額' . '"';
        }
        if ($this->c('chkYSiyo13') === true) {
            $strCsv .= ',"' . 'ペナルティ額' . '"';
        }
        if ($this->c('chkYSiyo14') === true) {
            $strCsv .= ',"' . '預り金' . '"';
        }
        if ($this->c('chkYSiyo15') === true) {
            $strCsv .= ',"' . '合計使用料' . '"';
        }
        if ($this->c('chkYSiyo16') === true) {
            $strCsv .= ',"' . '顧客負担額' . '"';
        }
        if ($this->c('chkYSiyo17') === true) {
            $strCsv .= ',"' . '市負担額' . '"';
        }
        // 施設予約＞その他（chkYSono○○）の列
        if ($this->c('chkYSono01') === true) {
            $strCsv .= ',"' . '予約備考' . '"';
        }
        if ($this->c('chkYSono02') === true) {
            $strCsv .= ',"' . '顧客備考' . '"';
        }
        if ($this->c('chkYSono03') === true) {
            $strCsv .= ',"' . '請求備考' . '"';
        }
        // 予約詳細＞詳細基本情報（chkSyoKihon○○）の列
        if ($this->c('chkSyoKihon01') === true) {
            $strCsv .= ',"' . '予約番号枝番' . '"';
        }
        if ($this->c('chkSyoKihon02') === true) {
            $strCsv .= ',"' . '枝番のみ' . '"';
        }
        if ($this->c('chkSyoKihon03') === true) {
            $strCsv .= ',"' . '使用日' . '"';
        }
        if ($this->c('chkSyoKihon04') === true) {
            $strCsv .= ',"' . '曜日' . '"';
        }
        if ($this->c('chkSyoKihon05') === true) {
            $strCsv .= ',"' . '施設名' . '"';
        }
        if ($this->c('chkSyoKihon06') === true) {
            $strCsv .= ',"' . '部屋名' . '"';
        }
        if ($this->c('chkSyoKihon07') === true) {
            $strCsv .= ',"' . '音注意' . '"';
        }
        if ($this->c('chkSyoKihon08') === true) {
            $strCsv .= ',"' . '詳細キャン中' . '"';
        }
        if ($this->c('chkSyoKihon09') === true) {
            $strCsv .= ',"' . 'ネット利用' . '"';
        }
        if ($this->c('chkSyoKihon10') === true) {
            $strCsv .= ',"' . '回線工事' . '"';
        }
        // 予約詳細＞時間情報（chkSyoTime○○）の列
        if ($this->c('chkSyoTime01') === true) {
            $strCsv .= ',"' . '時間帯1' . '"';
        }
        if ($this->c('chkSyoTime02') === true) {
            $strCsv .= ',"' . '時間帯2' . '"';
        }
        if ($this->c('chkSyoTime03') === true) {
            $strCsv .= ',"' . '開始' . '"';
        }
        if ($this->c('chkSyoTime04') === true) {
            $strCsv .= ',"' . '終了' . '"';
        }
        if ($this->c('chkSyoTime05') === true) {
            $strCsv .= ',"' . '前延長' . '"';
        }
        if ($this->c('chkSyoTime06') === true) {
            $strCsv .= ',"' . '後延長' . '"';
        }
        if ($this->c('chkSyoTime07') === true) {
            $strCsv .= ',"' . '入館' . '"';
        }
        if ($this->c('chkSyoTime08') === true) {
            $strCsv .= ',"' . '準備時間帯' . '"';
        }
        if ($this->c('chkSyoTime09') === true) {
            $strCsv .= ',"' . '準備開始' . '"';
        }
        if ($this->c('chkSyoTime10') === true) {
            $strCsv .= ',"' . '準備終了' . '"';
        }
        if ($this->c('chkSyoTime11') === true) {
            $strCsv .= ',"' . '冷暖房有無' . '"';
        }
        if ($this->c('chkSyoTime12') === true) {
            $strCsv .= ',"' . '撤去時間帯' . '"';
        }
        if ($this->c('chkSyoTime13') === true) {
            $strCsv .= ',"' . '撤去開始' . '"';
        }
        if ($this->c('chkSyoTime14') === true) {
            $strCsv .= ',"' . '撤去終了' . '"';
        }
        if ($this->c('chkSyoTime15') === true) {
            $strCsv .= ',"' . '据置時間帯' . '"';
        }
        if ($this->c('chkSyoTime16') === true) {
            $strCsv .= ',"' . '据置開始' . '"';
        }
        if ($this->c('chkSyoTime17') === true) {
            $strCsv .= ',"' . '据置終了' . '"';
        }
        if ($this->c('chkSyoTime18') === true) {
            $strCsv .= ',"' . '退館' . '"';
        }
        // 予約詳細＞時間情報（本番）（chkSyoTimeH○○）の列
        if ($this->c('chkSyoTimeH101') === true) {
            $strCsv .= ',"' . '本番1リハ時間帯' . '"';
        }
        if ($this->c('chkSyoTimeH102') === true) {
            $strCsv .= ',"' . '本番1リハ開始' . '"';
        }
        if ($this->c('chkSyoTimeH103') === true) {
            $strCsv .= ',"' . '本番1リハ終了' . '"';
        }
        if ($this->c('chkSyoTimeH104') === true) {
            $strCsv .= ',"' . '本番1開場' . '"';
        }
        if ($this->c('chkSyoTimeH105') === true) {
            $strCsv .= ',"' . '本番1本番時間帯' . '"';
        }
        if ($this->c('chkSyoTimeH106') === true) {
            $strCsv .= ',"' . '本番1本番開始' . '"';
        }
        if ($this->c('chkSyoTimeH107') === true) {
            $strCsv .= ',"' . '本番1本番終了' . '"';
        }
        if ($this->c('chkSyoTimeH108') === true) {
            $strCsv .= ',"' . '本番1入場料' . '"';
        }
        if ($this->c('chkSyoTimeH109') === true) {
            $strCsv .= ',"' . '本番1冷暖房開始' . '"';
        }
        if ($this->c('chkSyoTimeH110') === true) {
            $strCsv .= ',"' . '本番1冷暖房終了' . '"';
        }
        if ($this->c('chkSyoTimeH111') === true) {
            $strCsv .= ',"' . '本番1使用人数' . '"';
        }
        if ($this->c('chkSyoTimeH201') === true) {
            $strCsv .= ',"' . '本番2リハ時間帯' . '"';
        }
        if ($this->c('chkSyoTimeH202') === true) {
            $strCsv .= ',"' . '本番2リハ開始' . '"';
        }
        if ($this->c('chkSyoTimeH203') === true) {
            $strCsv .= ',"' . '本番2リハ終了' . '"';
        }
        if ($this->c('chkSyoTimeH204') === true) {
            $strCsv .= ',"' . '本番2開場' . '"';
        }
        if ($this->c('chkSyoTimeH205') === true) {
            $strCsv .= ',"' . '本番2本番時間帯' . '"';
        }
        if ($this->c('chkSyoTimeH206') === true) {
            $strCsv .= ',"' . '本番2本番開始' . '"';
        }
        if ($this->c('chkSyoTimeH207') === true) {
            $strCsv .= ',"' . '本番2本番終了' . '"';
        }
        if ($this->c('chkSyoTimeH208') === true) {
            $strCsv .= ',"' . '本番2入場料' . '"';
        }
        if ($this->c('chkSyoTimeH209') === true) {
            $strCsv .= ',"' . '本番2冷暖房開始' . '"';
        }
        if ($this->c('chkSyoTimeH210') === true) {
            $strCsv .= ',"' . '本番2冷暖房終了' . '"';
        }
        if ($this->c('chkSyoTimeH211') === true) {
            $strCsv .= ',"' . '本番2使用人数' . '"';
        }
        if ($this->c('chkSyoTimeH301') === true) {
            $strCsv .= ',"' . '本番3リハ時間帯' . '"';
        }
        if ($this->c('chkSyoTimeH302') === true) {
            $strCsv .= ',"' . '本番3リハ開始' . '"';
        }
        if ($this->c('chkSyoTimeH303') === true) {
            $strCsv .= ',"' . '本番3リハ終了' . '"';
        }
        if ($this->c('chkSyoTimeH304') === true) {
            $strCsv .= ',"' . '本番3開場' . '"';
        }
        if ($this->c('chkSyoTimeH305') === true) {
            $strCsv .= ',"' . '本番3本番時間帯' . '"';
        }
        if ($this->c('chkSyoTimeH306') === true) {
            $strCsv .= ',"' . '本番3本番開始' . '"';
        }
        if ($this->c('chkSyoTimeH307') === true) {
            $strCsv .= ',"' . '本番3本番終了' . '"';
        }
        if ($this->c('chkSyoTimeH308') === true) {
            $strCsv .= ',"' . '本番3入場料' . '"';
        }
        if ($this->c('chkSyoTimeH309') === true) {
            $strCsv .= ',"' . '本番3冷暖房開始' . '"';
        }
        if ($this->c('chkSyoTimeH310') === true) {
            $strCsv .= ',"' . '本番3冷暖房終了' . '"';
        }
        if ($this->c('chkSyoTimeH311') === true) {
            $strCsv .= ',"' . '本番3使用人数' . '"';
        }
        // 予約詳細＞料金情報（chkSyoRyo○○）の列
        if ($this->c('chkSyoRyo01') === true) {
            $strCsv .= ',"' . '詳細減免率' . '"';
        }
        if ($this->c('chkSyoRyo02') === true) {
            $strCsv .= ',"' . '詳細減免理由' . '"';
        }
        if ($this->c('chkSyoRyo03') === true) {
            $strCsv .= ',"' . '詳細市負担適用' . '"';
        }
        if ($this->c('chkSyoRyo04') === true) {
            $strCsv .= ',"' . '営利目的' . '"';
        }
        if ($this->c('chkSyoRyo05') === true) {
            $strCsv .= ',"' . 'リハ単' . '"';
        }
        if ($this->c('chkSyoRyo06') === true) {
            $strCsv .= ',"' . 'ペナ有無' . '"';
        }
        if ($this->c('chkSyoRyo07') === true) {
            $strCsv .= ',"' . '直前割引有無' . '"';
        }
        if ($this->c('chkSyoRyo08') === true) {
            $strCsv .= ',"' . '調整有1' . '"';
        }
        if ($this->c('chkSyoRyo09') === true) {
            $strCsv .= ',"' . '調整有2' . '"';
        }
        // 予約詳細＞予約使用料情報（chkSyoSiyoR○○）の列
        if ($this->c('chkSyoSiyoR01') === true) {
            $strCsv .= ',"' . '施設使用料' . '"';
        }
        if ($this->c('chkSyoSiyoR02') === true) {
            $strCsv .= ',"' . '詳細諸室使用料' . '"';
        }
        if ($this->c('chkSyoSiyoR03') === true) {
            $strCsv .= ',"' . '詳細冷暖房使用料' . '"';
        }
        if ($this->c('chkSyoSiyoR04') === true) {
            $strCsv .= ',"' . '詳細備品使用料' . '"';
        }
        if ($this->c('chkSyoSiyoR05') === true) {
            $strCsv .= ',"' . '詳細駐車場使用料' . '"';
        }
        if ($this->c('chkSyoSiyoR06') === true) {
            $strCsv .= ',"' . '詳細雑収入' . '"';
        }
        if ($this->c('chkSyoSiyoR07') === true) {
            $strCsv .= ',"' . '詳細直前割引額' . '"';
        }
        if ($this->c('chkSyoSiyoR08') === true) {
            $strCsv .= ',"' . 'ペナルティ' . '"';
        }
        if ($this->c('chkSyoSiyoR09') === true) {
            $strCsv .= ',"' . '詳細合計使用料' . '"';
        }
        if ($this->c('chkSyoSiyoR10') === true) {
            $strCsv .= ',"' . '詳細顧客負担額' . '"';
        }
        if ($this->c('chkSyoSiyoR11') === true) {
            $strCsv .= ',"' . '詳細市負担額' . '"';
        }
        if ($this->c('chkSyoSiyoR12') === true) {
            $strCsv .= ',"' . '調整額1内訳名' . '"';
        }
        if ($this->c('chkSyoSiyoR13') === true) {
            $strCsv .= ',"' . '加減算1' . '"';
        }
        if ($this->c('chkSyoSiyoR14') === true) {
            $strCsv .= ',"' . '調整額1金額' . '"';
        }
        if ($this->c('chkSyoSiyoR15') === true) {
            $strCsv .= ',"' . '費用種別1' . '"';
        }
        if ($this->c('chkSyoSiyoR16') === true) {
            $strCsv .= ',"' . '調整額2内訳名' . '"';
        }
        if ($this->c('chkSyoSiyoR17') === true) {
            $strCsv .= ',"' . '加減算2' . '"';
        }
        if ($this->c('chkSyoSiyoR18') === true) {
            $strCsv .= ',"' . '調整額2金額' . '"';
        }
        if ($this->c('chkSyoSiyoR19') === true) {
            $strCsv .= ',"' . '費用種別2' . '"';
        }
        // 予約詳細＞詳細使用料（chkSyoSyoSiyoR○○）の列
        if ($this->c('chkSyoSyoSiyoR01') === true) {
            $strCsv .= ',"' . '詳細施設基準使用料' . '"';
        }
        if ($this->c('chkSyoSyoSiyoR02') === true) {
            $strCsv .= ',"' . '詳細施施設延長使用料' . '"';
        }
        if ($this->c('chkSyoSyoSiyoR03') === true) {
            $strCsv .= ',"' . '詳細諸室基準使用料' . '"';
        }
        if ($this->c('chkSyoSyoSiyoR04') === true) {
            $strCsv .= ',"' . '詳細諸室延長使用料' . '"';
        }
        if ($this->c('chkSyoSyoSiyoR05') === true) {
            $strCsv .= ',"' . 'P券代' . '"';
        }
        if ($this->c('chkSyoSyoSiyoR06') === true) {
            $strCsv .= ',"' . '電気料' . '"';
        }
        if ($this->c('chkSyoSyoSiyoR07') === true) {
            $strCsv .= ',"' . '水道料' . '"';
        }
        if ($this->c('chkSyoSyoSiyoR08') === true) {
            $strCsv .= ',"' . '電話料' . '"';
        }
        // 予約詳細＞諸室情報（chkSyoSyoS○○）の列
        if ($this->c('chkSyoSyoS01') === true) {
            $strCsv .= ',"' . '諸室施設名' . '"';
        }
        if ($this->c('chkSyoSyoS02') === true) {
            $strCsv .= ',"' . '諸室部屋名' . '"';
        }
        if ($this->c('chkSyoSyoS03') === true) {
            $strCsv .= ',"' . '諸室開始時間' . '"';
        }
        if ($this->c('chkSyoSyoS04') === true) {
            $strCsv .= ',"' . '諸室終了時間' . '"';
        }
        if ($this->c('chkSyoSyoS05') === true) {
            $strCsv .= ',"' . '諸室使用料' . '"';
        }
        // 予約詳細＞備品情報（chkSyoBihin○○）の列
        if ($this->c('chkSyoBihin01') === true) {
            $strCsv .= ',"' . '所有種別' . '"';
        }
        if ($this->c('chkSyoBihin02') === true) {
            $strCsv .= ',"' . '備品区分' . '"';
        }
        if ($this->c('chkSyoBihin03') === true) {
            $strCsv .= ',"' . '保管施設' . '"';
        }
        if ($this->c('chkSyoBihin04') === true) {
            $strCsv .= ',"' . '保管部屋' . '"';
        }
        if ($this->c('chkSyoBihin05') === true) {
            $strCsv .= ',"' . '大分類' . '"';
        }
        if ($this->c('chkSyoBihin06') === true) {
            $strCsv .= ',"' . '中分類' . '"';
        }
        if ($this->c('chkSyoBihin07') === true) {
            $strCsv .= ',"' . '小分類' . '"';
        }
        if ($this->c('chkSyoBihin08') === true) {
            $strCsv .= ',"' . '規格コード' . '"';
        }
        if ($this->c('chkSyoBihin09') === true) {
            $strCsv .= ',"' . '備品名' . '"';
        }
        if ($this->c('chkSyoBihin10') === true) {
            $strCsv .= ',"' . '規格名' . '"';
        }
        if ($this->c('chkSyoBihin11') === true) {
            $strCsv .= ',"' . '単価' . '"';
        }
        if ($this->c('chkSyoBihin12') === true) {
            $strCsv .= ',"' . 'A課金' . '"';
        }
        if ($this->c('chkSyoBihin13') === true) {
            $strCsv .= ',"' . 'P課金' . '"';
        }
        if ($this->c('chkSyoBihin14') === true) {
            $strCsv .= ',"' . 'N課金' . '"';
        }
        if ($this->c('chkSyoBihin15') === true) {
            $strCsv .= ',"' . '延長課金' . '"';
        }
        if ($this->c('chkSyoBihin16') === true) {
            $strCsv .= ',"' . '越前使用数' . '"';
        }
        if ($this->c('chkSyoBihin17') === true) {
            $strCsv .= ',"' . 'A使用数' . '"';
        }
        if ($this->c('chkSyoBihin18') === true) {
            $strCsv .= ',"' . 'P使用数' . '"';
        }
        if ($this->c('chkSyoBihin19') === true) {
            $strCsv .= ',"' . 'N使用数' . '"';
        }
        if ($this->c('chkSyoBihin20') === true) {
            $strCsv .= ',"' . '越後使用数' . '"';
        }
        if ($this->c('chkSyoBihin21') === true) {
            $strCsv .= ',"' . '使用数計' . '"';
        }
        if ($this->c('chkSyoBihin22') === true) {
            $strCsv .= ',"' . '実予約数量' . '"';
        }
        if ($this->c('chkSyoBihin23') === true) {
            $strCsv .= ',"' . '備品備品使用料' . '"';
        }
        // 予約詳細＞打合せ情報（chkSyoUchi○○）の列
        if ($this->c('chkSyoUchi01') === true) {
            $strCsv .= ',"' . '催事名表示有無' . '"';
        }
        if ($this->c('chkSyoUchi02') === true) {
            $strCsv .= ',"' . '催事名備考' . '"';
        }
        if ($this->c('chkSyoUchi03') === true) {
            $strCsv .= ',"' . '時間表示有無' . '"';
        }
        if ($this->c('chkSyoUchi04') === true) {
            $strCsv .= ',"' . '時間備考' . '"';
        }
        if ($this->c('chkSyoUchi05') === true) {
            $strCsv .= ',"' . 'レイアウト' . '"';
        }
        if ($this->c('chkSyoUchi06') === true) {
            $strCsv .= ',"' . '使用予定人数1' . '"';
        }
        if ($this->c('chkSyoUchi07') === true) {
            $strCsv .= ',"' . '使用予定人数2' . '"';
        }
        if ($this->c('chkSyoUchi08') === true) {
            $strCsv .= ',"' . '備品使用' . '"';
        }
        if ($this->c('chkSyoUchi09') === true) {
            $strCsv .= ',"' . '映像有無' . '"';
        }
        if ($this->c('chkSyoUchi10') === true) {
            $strCsv .= ',"' . '映像備考' . '"';
        }
        if ($this->c('chkSyoUchi11') === true) {
            $strCsv .= ',"' . 'ケーブル種別' . '"';
        }
        if ($this->c('chkSyoUchi12') === true) {
            $strCsv .= ',"' . 'ケーブル備考' . '"';
        }
        if ($this->c('chkSyoUchi13') === true) {
            $strCsv .= ',"' . '持込有無' . '"';
        }
        if ($this->c('chkSyoUchi14') === true) {
            $strCsv .= ',"' . '持込備考' . '"';
        }
        if ($this->c('chkSyoUchi15') === true) {
            $strCsv .= ',"' . 'PC持込' . '"';
        }
        if ($this->c('chkSyoUchi16') === true) {
            $strCsv .= ',"' . 'PJ持込' . '"';
        }
        if ($this->c('chkSyoUchi17') === true) {
            $strCsv .= ',"' . '飲食有無' . '"';
        }
        if ($this->c('chkSyoUchi18') === true) {
            $strCsv .= ',"' . '飲食備考' . '"';
        }
        if ($this->c('chkSyoUchi19') === true) {
            $strCsv .= ',"' . '飲食業者名' . '"';
        }
        if ($this->c('chkSyoUchi20') === true) {
            $strCsv .= ',"' . '物販有無' . '"';
        }
        if ($this->c('chkSyoUchi21') === true) {
            $strCsv .= ',"' . '物販備考' . '"';
        }
        if ($this->c('chkSyoUchi22') === true) {
            $strCsv .= ',"' . '事前荷物有無' . '"';
        }
        if ($this->c('chkSyoUchi23') === true) {
            $strCsv .= ',"' . '事前荷物備考' . '"';
        }
        if ($this->c('chkSyoUchi24') === true) {
            $strCsv .= ',"' . '打合せ備考' . '"';
        }
        // 顧客情報（chkKok○○）の列
        if ($this->c('chkKok01') === true) {
            $strCsv .= ',"' . '顧客業種' . '"';
        }
        if ($this->c('chkKok02') === true) {
            $strCsv .= ',"' . '顧客顧客コード' . '"';
        }
        if ($this->c('chkKok03') === true) {
            $strCsv .= ',"' . '顧客顧客名漢字' . '"';
        }
        if ($this->c('chkKok04') === true) {
            $strCsv .= ',"' . '顧客顧客名カナ' . '"';
        }
        if ($this->c('chkKok05') === true) {
            $strCsv .= ',"' . '顧客〒' . '"';
        }
        if ($this->c('chkKok06') === true) {
            $strCsv .= ',"' . '顧客県' . '"';
        }
        if ($this->c('chkKok07') === true) {
            $strCsv .= ',"' . '顧客市区' . '"';
        }
        if ($this->c('chkKok08') === true) {
            $strCsv .= ',"' . '顧客町村番地' . '"';
        }
        if ($this->c('chkKok09') === true) {
            $strCsv .= ',"' . '顧客方書' . '"';
        }
        if ($this->c('chkKok10') === true) {
            $strCsv .= ',"' . '顧客代表者漢字' . '"';
        }
        if ($this->c('chkKok11') === true) {
            $strCsv .= ',"' . '顧客代表者カナ' . '"';
        }
        if ($this->c('chkKok12') === true) {
            $strCsv .= ',"' . '顧客役職' . '"';
        }
        if ($this->c('chkKok13') === true) {
            $strCsv .= ',"' . '顧客勤務先' . '"';
        }
        if ($this->c('chkKok14') === true) {
            $strCsv .= ',"' . '顧客電話番号' . '"';
        }
        if ($this->c('chkKok15') === true) {
            $strCsv .= ',"' . '顧客FAX' . '"';
        }
        if ($this->c('chkKok16') === true) {
            $strCsv .= ',"' . '顧客留意区分' . '"';
        }
        if ($this->c('chkKok17') === true) {
            $strCsv .= ',"' . '顧客担当者名' . '"';
        }
        if ($this->c('chkKok18') === true) {
            $strCsv .= ',"' . '顧客音注意' . '"';
        }
        if ($this->c('chkKok19') === true) {
            $strCsv .= ',"' . '顧客市負担可' . '"';
        }
        if ($this->c('chkKok20') === true) {
            $strCsv .= ',"' . '顧客収益団体' . '"';
        }
        if ($this->c('chkKok21') === true) {
            $strCsv .= ',"' . '顧客減免率' . '"';
        }
        if ($this->c('chkKok22') === true) {
            $strCsv .= ',"' . '顧客減免理由' . '"';
        }
        if ($this->c('chkKok23') === true) {
            $strCsv .= ',"' . '顧客顧客備考' . '"';
        }
        if ($this->c('chkKok24') === true) {
            $strCsv .= ',"' . '顧客照会対象外' . '"';
        }
        if ($this->c('chkKok25') === true) {
            $strCsv .= ',"' . '顧客事故コード' . '"';
        }
        if ($this->c('chkKok26') === true) {
            $strCsv .= ',"' . '顧客違反内容' . '"';
        }
        // 顧客情報＞担当者情報（chkKokTan○○）の列
        if ($this->c('chkKokTan01') === true) {
            $strCsv .= ',"' . '顧客No' . '"';
        }
        if ($this->c('chkKokTan02') === true) {
            $strCsv .= ',"' . '顧客連絡者名漢字' . '"';
        }
        if ($this->c('chkKokTan03') === true) {
            $strCsv .= ',"' . '顧客連絡者名カナ' . '"';
        }
        if ($this->c('chkKokTan04') === true) {
            $strCsv .= ',"' . '顧客所属' . '"';
        }
        if ($this->c('chkKokTan05') === true) {
            $strCsv .= ',"' . '顧客担当者電話番号' . '"';
        }
        if ($this->c('chkKokTan06') === true) {
            $strCsv .= ',"' . '顧客担当者FAX' . '"';
        }
        if ($this->c('chkKokTan07') === true) {
            $strCsv .= ',"' . '顧客携帯' . '"';
        }
        if ($this->c('chkKokTan08') === true) {
            $strCsv .= ',"' . '顧客メールアドレス１' . '"';
        }
        if ($this->c('chkKokTan09') === true) {
            $strCsv .= ',"' . '顧客メールアドレス２' . '"';
        }
        $strCsv = $this->remove($strCsv, 4) . "\r\n";
        $strCsvBW = '';
        // ここからデータ行：読んだ行ごとに、見出しと同じ順で選んだ列の値を並べる
        for ($rowCnt = 0; $rowCnt <= $workTable->count() - 1; $rowCnt++) {
            $strCsvW = '';
            $strCsvW .= '"' . $workTable->item($rowCnt, 'DMY') . '"';
            // 施設予約＞予約共通（chkYKyo○○）の列
            if ($this->c('chkYKyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '開始日') . '"';
            }
            if ($this->c('chkYKyo02終了日') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '終了日') . '"';
            }
            if ($this->c('chkYKyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用人数') . '"';
            }
            if ($this->c('chkYKyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約番号') . '"';
            }
            if ($this->c('chkYKyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約段階') . '"';
            }
            if ($this->c('chkYKyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先フラグ') . '"';
            }
            if ($this->c('chkYKyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '優先理由') . '"';
            }
            if ($this->c('chkYKyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催事規模') . '"';
            }
            if ($this->c('chkYKyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用目的') . '"';
            }
            if ($this->c('chkYKyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '内容') . '"';
            }
            if ($this->c('chkYKyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物名') . '"';
            }
            if ($this->c('chkYKyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催物略称') . '"';
            }
            if ($this->c('chkYKyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者1') . '"';
            }
            if ($this->c('chkYKyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者2') . '"';
            }
            if ($this->c('chkYKyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'WEB申込番号') . '"';
            }
            // 施設予約＞予約顧客情報（chkYKok○○）の列
            if ($this->c('chkYKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '業種') . '"';
            }
            if ($this->c('chkYKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客コード') . '"';
            }
            if ($this->c('chkYKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客名') . '"';
            }
            if ($this->c('chkYKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客略称') . '"';
            }
            if ($this->c('chkYKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収益フラグ') . '"';
            }
            if ($this->c('chkYKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '音注意フラグ') . '"';
            }
            if ($this->c('chkYKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '留意区分') . '"';
            }
            if ($this->c('chkYKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '郵便番号') . '"';
            }
            if ($this->c('chkYKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '県') . '"';
            }
            if ($this->c('chkYKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市区') . '"';
            }
            if ($this->c('chkYKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '町村番地') . '"';
            }
            if ($this->c('chkYKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '方書') . '"';
            }
            if ($this->c('chkYKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '代表者名') . '"';
            }
            if ($this->c('chkYKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '役職') . '"';
            }
            if ($this->c('chkYKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者名') . '"';
            }
            if ($this->c('chkYKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者所属') . '"';
            }
            if ($this->c('chkYKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者電話番号') . '"';
            }
            if ($this->c('chkYKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者FAX番号') . '"';
            }
            if ($this->c('chkYKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者携帯番号') . '"';
            }
            if ($this->c('chkYKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者メールアドレス') . '"';
            }
            if ($this->c('chkYKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担可否') . '"';
            }
            // 施設予約＞処理状況（chkYSyo○○）の列
            if ($this->c('chkYSyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '登録日') . '"';
            }
            if ($this->c('chkYSyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '仮予約締日') . '"';
            }
            if ($this->c('chkYSyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画書発行日') . '"';
            }
            if ($this->c('chkYSyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事業計画決裁済フラグ') . '"';
            }
            if ($this->c('chkYSyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書発行日') . '"';
            }
            if ($this->c('chkYSyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約申込書決裁中フラグ') . '"';
            }
            if ($this->c('chkYSyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約確認書発行日') . '"';
            }
            if ($this->c('chkYSyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '変更確認書発行日') . '"';
            }
            if ($this->c('chkYSyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合不要登録日') . '"';
            }
            if ($this->c('chkYSyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合済み登録日') . '"';
            }
            if ($this->c('chkYSyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約取消日') . '"';
            }
            if ($this->c('chkYSyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'イベ済日') . '"';
            }
            if ($this->c('chkYSyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'キャン中') . '"';
            }
            // 施設予約＞料金情報（chkYRyo○○）の列
            if ($this->c('chkYRyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担適用') . '"';
            }
            if ($this->c('chkYRyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免率') . '"';
            }
            if ($this->c('chkYRyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免理由') . '"';
            }
            if ($this->c('chkYRyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '後納') . '"';
            }
            if ($this->c('chkYRyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収入確定状態') . '"';
            }
            if ($this->c('chkYRyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求済額') . '"';
            }
            if ($this->c('chkYRyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入金済額') . '"';
            }
            // 施設予約＞使用料情報（chkYSiyo○○）の列
            if ($this->c('chkYSiyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設基準使用料') . '"';
            }
            if ($this->c('chkYSiyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設延長使用料') . '"';
            }
            if ($this->c('chkYSiyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室基準使用料') . '"';
            }
            if ($this->c('chkYSiyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室延長使用料') . '"';
            }
            if ($this->c('chkYSiyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '冷暖房使用料') . '"';
            }
            if ($this->c('chkYSiyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品使用料') . '"';
            }
            if ($this->c('chkYSiyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '駐車場使用料') . '"';
            }
            if ($this->c('chkYSiyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '雑収入') . '"';
            }
            if ($this->c('chkYSiyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'サポートサービス料') . '"';
            }
            if ($this->c('chkYSiyo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '直前割引額') . '"';
            }
            if ($this->c('chkYSiyo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別割引額') . '"';
            }
            if ($this->c('chkYSiyo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '特別加算額') . '"';
            }
            if ($this->c('chkYSiyo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ペナルティ額') . '"';
            }
            if ($this->c('chkYSiyo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '預り金') . '"';
            }
            if ($this->c('chkYSiyo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '合計使用料') . '"';
            }
            if ($this->c('chkYSiyo16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客負担額') . '"';
            }
            if ($this->c('chkYSiyo17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担額') . '"';
            }
            // 施設予約＞その他（chkYSono○○）の列
            if ($this->c('chkYSono01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約備考') . '"';
            }
            if ($this->c('chkYSono02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客備考') . '"';
            }
            if ($this->c('chkYSono03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '請求備考') . '"';
            }
            // 予約詳細＞詳細基本情報（chkSyoKihon○○）の列
            if ($this->c('chkSyoKihon01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '予約番号枝番') . '"';
            }
            if ($this->c('chkSyoKihon02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '枝番のみ') . '"';
            }
            if ($this->c('chkSyoKihon03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用日') . '"';
            }
            if ($this->c('chkSyoKihon04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '曜日') . '"';
            }
            if ($this->c('chkSyoKihon05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設名') . '"';
            }
            if ($this->c('chkSyoKihon06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '部屋名') . '"';
            }
            if ($this->c('chkSyoKihon07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '音注意') . '"';
            }
            if ($this->c('chkSyoKihon08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細キャン中') . '"';
            }
            if ($this->c('chkSyoKihon09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ネット利用') . '"';
            }
            if ($this->c('chkSyoKihon10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '回線工事') . '"';
            }
            // 予約詳細＞時間情報（chkSyoTime○○）の列
            if ($this->c('chkSyoTime01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '時間帯1') . '"';
            }
            if ($this->c('chkSyoTime02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '時間帯2') . '"';
            }
            if ($this->c('chkSyoTime03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '開始') . '"';
            }
            if ($this->c('chkSyoTime04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '終了') . '"';
            }
            if ($this->c('chkSyoTime05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '前延長') . '"';
            }
            if ($this->c('chkSyoTime06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '後延長') . '"';
            }
            if ($this->c('chkSyoTime07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '入館') . '"';
            }
            if ($this->c('chkSyoTime08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '準備時間帯') . '"';
            }
            if ($this->c('chkSyoTime09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '準備開始') . '"';
            }
            if ($this->c('chkSyoTime10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '準備終了') . '"';
            }
            if ($this->c('chkSyoTime11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '冷暖房有無') . '"';
            }
            if ($this->c('chkSyoTime12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '撤去時間帯') . '"';
            }
            if ($this->c('chkSyoTime13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '撤去開始') . '"';
            }
            if ($this->c('chkSyoTime14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '撤去終了') . '"';
            }
            if ($this->c('chkSyoTime15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '据置時間帯') . '"';
            }
            if ($this->c('chkSyoTime16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '据置開始') . '"';
            }
            if ($this->c('chkSyoTime17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '据置終了') . '"';
            }
            if ($this->c('chkSyoTime18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '退館') . '"';
            }
            // 予約詳細＞時間情報（本番）（chkSyoTimeH○○）の列
            if ($this->c('chkSyoTimeH101') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1リハ時間帯') . '"';
            }
            if ($this->c('chkSyoTimeH102') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1リハ開始') . '"';
            }
            if ($this->c('chkSyoTimeH103') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1リハ終了') . '"';
            }
            if ($this->c('chkSyoTimeH104') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1開場') . '"';
            }
            if ($this->c('chkSyoTimeH105') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1本番時間帯') . '"';
            }
            if ($this->c('chkSyoTimeH106') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1本番開始') . '"';
            }
            if ($this->c('chkSyoTimeH107') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1本番終了') . '"';
            }
            if ($this->c('chkSyoTimeH108') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1入場料') . '"';
            }
            if ($this->c('chkSyoTimeH109') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1冷暖房開始') . '"';
            }
            if ($this->c('chkSyoTimeH110') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1冷暖房終了') . '"';
            }
            if ($this->c('chkSyoTimeH111') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番1使用人数') . '"';
            }
            if ($this->c('chkSyoTimeH201') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2リハ時間帯') . '"';
            }
            if ($this->c('chkSyoTimeH202') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2リハ開始') . '"';
            }
            if ($this->c('chkSyoTimeH203') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2リハ終了') . '"';
            }
            if ($this->c('chkSyoTimeH204') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2開場') . '"';
            }
            if ($this->c('chkSyoTimeH205') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2本番時間帯') . '"';
            }
            if ($this->c('chkSyoTimeH206') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2本番開始') . '"';
            }
            if ($this->c('chkSyoTimeH207') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2本番終了') . '"';
            }
            if ($this->c('chkSyoTimeH208') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2入場料') . '"';
            }
            if ($this->c('chkSyoTimeH209') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2冷暖房開始') . '"';
            }
            if ($this->c('chkSyoTimeH210') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2冷暖房終了') . '"';
            }
            if ($this->c('chkSyoTimeH211') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番2使用人数') . '"';
            }
            if ($this->c('chkSyoTimeH301') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3リハ時間帯') . '"';
            }
            if ($this->c('chkSyoTimeH302') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3リハ開始') . '"';
            }
            if ($this->c('chkSyoTimeH303') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3リハ終了') . '"';
            }
            if ($this->c('chkSyoTimeH304') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3開場') . '"';
            }
            if ($this->c('chkSyoTimeH305') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3本番時間帯') . '"';
            }
            if ($this->c('chkSyoTimeH306') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3本番開始') . '"';
            }
            if ($this->c('chkSyoTimeH307') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3本番終了') . '"';
            }
            if ($this->c('chkSyoTimeH308') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3入場料') . '"';
            }
            if ($this->c('chkSyoTimeH309') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3冷暖房開始') . '"';
            }
            if ($this->c('chkSyoTimeH310') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3冷暖房終了') . '"';
            }
            if ($this->c('chkSyoTimeH311') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '本番3使用人数') . '"';
            }
            // 予約詳細＞料金情報（chkSyoRyo○○）の列
            if ($this->c('chkSyoRyo01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細減免率') . '"';
            }
            if ($this->c('chkSyoRyo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細減免理由') . '"';
            }
            if ($this->c('chkSyoRyo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細市負担適用') . '"';
            }
            if ($this->c('chkSyoRyo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '営利目的') . '"';
            }
            if ($this->c('chkSyoRyo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'リハ単') . '"';
            }
            if ($this->c('chkSyoRyo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ペナ有無') . '"';
            }
            if ($this->c('chkSyoRyo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '直前割引有無') . '"';
            }
            if ($this->c('chkSyoRyo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '調整有1') . '"';
            }
            if ($this->c('chkSyoRyo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '調整有2') . '"';
            }
            // 予約詳細＞予約使用料情報（chkSyoSiyoR○○）の列
            if ($this->c('chkSyoSiyoR01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設使用料') . '"';
            }
            if ($this->c('chkSyoSiyoR02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細諸室使用料') . '"';
            }
            if ($this->c('chkSyoSiyoR03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細冷暖房使用料') . '"';
            }
            if ($this->c('chkSyoSiyoR04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細備品使用料') . '"';
            }
            if ($this->c('chkSyoSiyoR05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細駐車場使用料') . '"';
            }
            if ($this->c('chkSyoSiyoR06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細雑収入') . '"';
            }
            if ($this->c('chkSyoSiyoR07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細直前割引額') . '"';
            }
            if ($this->c('chkSyoSiyoR08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ペナルティ') . '"';
            }
            if ($this->c('chkSyoSiyoR09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細合計使用料') . '"';
            }
            if ($this->c('chkSyoSiyoR10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細顧客負担額') . '"';
            }
            if ($this->c('chkSyoSiyoR11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細市負担額') . '"';
            }
            if ($this->c('chkSyoSiyoR12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '調整額1内訳名') . '"';
            }
            if ($this->c('chkSyoSiyoR13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '加減算1') . '"';
            }
            if ($this->c('chkSyoSiyoR14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '調整額1金額') . '"';
            }
            if ($this->c('chkSyoSiyoR15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '費用種別1') . '"';
            }
            if ($this->c('chkSyoSiyoR16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '調整額2内訳名') . '"';
            }
            if ($this->c('chkSyoSiyoR17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '加減算2') . '"';
            }
            if ($this->c('chkSyoSiyoR18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '調整額2金額') . '"';
            }
            if ($this->c('chkSyoSiyoR19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '費用種別2') . '"';
            }
            // 予約詳細＞詳細使用料（chkSyoSyoSiyoR○○）の列
            if ($this->c('chkSyoSyoSiyoR01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細施設基準使用料') . '"';
            }
            if ($this->c('chkSyoSyoSiyoR02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細施施設延長使用料') . '"';
            }
            if ($this->c('chkSyoSyoSiyoR03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細諸室基準使用料') . '"';
            }
            if ($this->c('chkSyoSyoSiyoR04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '詳細諸室延長使用料') . '"';
            }
            if ($this->c('chkSyoSyoSiyoR05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'P券代') . '"';
            }
            if ($this->c('chkSyoSyoSiyoR06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '電気料') . '"';
            }
            if ($this->c('chkSyoSyoSiyoR07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '水道料') . '"';
            }
            if ($this->c('chkSyoSyoSiyoR08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '電話料') . '"';
            }
            // 予約詳細＞諸室情報（chkSyoSyoS○○）の列
            if ($this->c('chkSyoSyoS01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室施設名') . '"';
            }
            if ($this->c('chkSyoSyoS02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室部屋名') . '"';
            }
            if ($this->c('chkSyoSyoS03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室開始時間') . '"';
            }
            if ($this->c('chkSyoSyoS04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室終了時間') . '"';
            }
            if ($this->c('chkSyoSyoS05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '諸室使用料') . '"';
            }
            // 予約詳細＞備品情報（chkSyoBihin○○）の列
            if ($this->c('chkSyoBihin01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '所有種別') . '"';
            }
            if ($this->c('chkSyoBihin02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品区分') . '"';
            }
            if ($this->c('chkSyoBihin03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '保管施設') . '"';
            }
            if ($this->c('chkSyoBihin04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '保管部屋') . '"';
            }
            if ($this->c('chkSyoBihin05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '大分類') . '"';
            }
            if ($this->c('chkSyoBihin06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '中分類') . '"';
            }
            if ($this->c('chkSyoBihin07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '小分類') . '"';
            }
            if ($this->c('chkSyoBihin08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '規格コード') . '"';
            }
            if ($this->c('chkSyoBihin09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品名') . '"';
            }
            if ($this->c('chkSyoBihin10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '規格名') . '"';
            }
            if ($this->c('chkSyoBihin11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '単価') . '"';
            }
            if ($this->c('chkSyoBihin12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'A課金') . '"';
            }
            if ($this->c('chkSyoBihin13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'P課金') . '"';
            }
            if ($this->c('chkSyoBihin14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'N課金') . '"';
            }
            if ($this->c('chkSyoBihin15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '延長課金') . '"';
            }
            if ($this->c('chkSyoBihin16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '越前使用数') . '"';
            }
            if ($this->c('chkSyoBihin17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'A使用数') . '"';
            }
            if ($this->c('chkSyoBihin18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'P使用数') . '"';
            }
            if ($this->c('chkSyoBihin19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'N使用数') . '"';
            }
            if ($this->c('chkSyoBihin20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '越後使用数') . '"';
            }
            if ($this->c('chkSyoBihin21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用数計') . '"';
            }
            if ($this->c('chkSyoBihin22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '実予約数量') . '"';
            }
            if ($this->c('chkSyoBihin23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品備品使用料') . '"';
            }
            // 予約詳細＞打合せ情報（chkSyoUchi○○）の列
            if ($this->c('chkSyoUchi01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催事名表示有無') . '"';
            }
            if ($this->c('chkSyoUchi02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '催事名備考') . '"';
            }
            if ($this->c('chkSyoUchi03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '時間表示有無') . '"';
            }
            if ($this->c('chkSyoUchi04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '時間備考') . '"';
            }
            if ($this->c('chkSyoUchi05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'レイアウト') . '"';
            }
            if ($this->c('chkSyoUchi06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用予定人数1') . '"';
            }
            if ($this->c('chkSyoUchi07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用予定人数2') . '"';
            }
            if ($this->c('chkSyoUchi08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品使用') . '"';
            }
            if ($this->c('chkSyoUchi09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '映像有無') . '"';
            }
            if ($this->c('chkSyoUchi10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '映像備考') . '"';
            }
            if ($this->c('chkSyoUchi11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ケーブル種別') . '"';
            }
            if ($this->c('chkSyoUchi12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'ケーブル備考') . '"';
            }
            if ($this->c('chkSyoUchi13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '持込有無') . '"';
            }
            if ($this->c('chkSyoUchi14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '持込備考') . '"';
            }
            if ($this->c('chkSyoUchi15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'PC持込') . '"';
            }
            if ($this->c('chkSyoUchi16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'PJ持込') . '"';
            }
            if ($this->c('chkSyoUchi17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '飲食有無') . '"';
            }
            if ($this->c('chkSyoUchi18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '飲食備考') . '"';
            }
            if ($this->c('chkSyoUchi19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '飲食業者名') . '"';
            }
            if ($this->c('chkSyoUchi20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '物販有無') . '"';
            }
            if ($this->c('chkSyoUchi21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '物販備考') . '"';
            }
            if ($this->c('chkSyoUchi22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事前荷物有無') . '"';
            }
            if ($this->c('chkSyoUchi23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事前荷物備考') . '"';
            }
            if ($this->c('chkSyoUchi24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '打合せ備考') . '"';
            }
            // 顧客情報（chkKok○○）の列
            if ($this->c('chkKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客業種') . '"';
            }
            if ($this->c('chkKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客コード') . '"';
            }
            if ($this->c('chkKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名漢字') . '"';
            }
            if ($this->c('chkKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客名カナ') . '"';
            }
            if ($this->c('chkKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客〒') . '"';
            }
            if ($this->c('chkKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客県') . '"';
            }
            if ($this->c('chkKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市区') . '"';
            }
            if ($this->c('chkKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客町村番地') . '"';
            }
            if ($this->c('chkKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客方書') . '"';
            }
            if ($this->c('chkKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者漢字') . '"';
            }
            if ($this->c('chkKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客代表者カナ') . '"';
            }
            if ($this->c('chkKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客役職') . '"';
            }
            if ($this->c('chkKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客勤務先') . '"';
            }
            if ($this->c('chkKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客電話番号') . '"';
            }
            if ($this->c('chkKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客FAX') . '"';
            }
            if ($this->c('chkKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客留意区分') . '"';
            }
            if ($this->c('chkKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者名') . '"';
            }
            if ($this->c('chkKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客音注意') . '"';
            }
            if ($this->c('chkKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客市負担可') . '"';
            }
            if ($this->c('chkKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客収益団体') . '"';
            }
            if ($this->c('chkKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免率') . '"';
            }
            if ($this->c('chkKok22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客減免理由') . '"';
            }
            if ($this->c('chkKok23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客顧客備考') . '"';
            }
            if ($this->c('chkKok24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客照会対象外') . '"';
            }
            if ($this->c('chkKok25') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客事故コード') . '"';
            }
            if ($this->c('chkKok26') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客違反内容') . '"';
            }
            // 顧客情報＞担当者情報（chkKokTan○○）の列
            if ($this->c('chkKokTan01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客No') . '"';
            }
            if ($this->c('chkKokTan02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名漢字') . '"';
            }
            if ($this->c('chkKokTan03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客連絡者名カナ') . '"';
            }
            if ($this->c('chkKokTan04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客所属') . '"';
            }
            if ($this->c('chkKokTan05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者電話番号') . '"';
            }
            if ($this->c('chkKokTan06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客担当者FAX') . '"';
            }
            if ($this->c('chkKokTan07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客携帯') . '"';
            }
            if ($this->c('chkKokTan08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス１') . '"';
            }
            if ($this->c('chkKokTan09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客メールアドレス２') . '"';
            }
            if ($strCsvBW !== $strCsvW) {
                $strCsv .= $this->remove($strCsvW, 3) . "\r\n";
                $strCsvBW = $strCsvW;
            }
        }
        $this->write($fileName, $strCsv);
        return true;
    }

    /**
     * 現行 CreateSonoCsv：CSV の中身を作って書く
     * 前半で見出し行（選んだ列の名前）、後半で読んだ行ごとのデータ行を作る。列の順は画面の枠の順（区切りのコメント）
     */
    private function CreateSonoCsv(string $fileName, No062Table $workTable): bool
    {
        $strWhere = '';
        $strCsv = '';
        $strCsv = '';
        $strCsv .= '"' . $workTable->col(0) . '"';
        // その他使用料情報（chkSono○○）の列
        if ($this->c('chkSono02') === true) {
            $strCsv .= ',"' . $workTable->col(1) . '"';
        }
        if ($this->c('chkSono03') === true) {
            $strCsv .= ',"' . $workTable->col(2) . '"';
        }
        if ($this->c('chkSono04') === true) {
            $strCsv .= ',"' . $workTable->col(3) . '"';
        }
        if ($this->c('chkSono05') === true) {
            $strCsv .= ',"' . $workTable->col(4) . '"';
        }
        if ($this->c('chkSono06') === true) {
            $strCsv .= ',"' . $workTable->col(5) . '"';
        }
        if ($this->c('chkSono07') === true) {
            $strCsv .= ',"' . $workTable->col(6) . '"';
        }
        if ($this->c('chkSono08') === true) {
            $strCsv .= ',"' . $workTable->col(7) . '"';
        }
        if ($this->c('chkSono09') === true) {
            $strCsv .= ',"' . $workTable->col(8) . '"';
        }
        if ($this->c('chkSono10') === true) {
            $strCsv .= ',"' . $workTable->col(9) . '"';
        }
        if ($this->c('chkSono11') === true) {
            $strCsv .= ',"' . $workTable->col(10) . '"';
        }
        if ($this->c('chkSono12') === true) {
            $strCsv .= ',"' . $workTable->col(11) . '"';
        }
        $strCsv .= "\r\n";
        $strCsvBW = '';
        // ここからデータ行：読んだ行ごとに、見出しと同じ順で選んだ列の値を並べる
        for ($rowCnt = 0; $rowCnt <= $workTable->count() - 1; $rowCnt++) {
            $strCsvW = '';
            $strCsvW .= '"' . $workTable->item($rowCnt, '使用日') . '"';
            // その他使用料情報（chkSono○○）の列
            if ($this->c('chkSono02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収入場所') . '"';
            }
            if ($this->c('chkSono03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客コード') . '"';
            }
            if ($this->c('chkSono04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客名漢字') . '"';
            }
            if ($this->c('chkSono05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '備品種別') . '"';
            }
            if ($this->c('chkSono06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '数量') . '"';
            }
            if ($this->c('chkSono07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '単価') . '"';
            }
            if ($this->c('chkSono08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用料金') . '"';
            }
            if ($this->c('chkSono09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '領収書番号') . '"';
            }
            if ($this->c('chkSono10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '確定フラグ') . '"';
            }
            if ($this->c('chkSono11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '確定年月日') . '"';
            }
            if ($this->c('chkSono12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'その他うち消費税') . '"';
            }
            if ($strCsvBW !== $strCsvW) {
                $strCsv .= $strCsvW . "\r\n";
                $strCsvBW = $strCsvW;
            }
        }
        $this->write($fileName, $strCsv);
        return true;
    }

    /**
     * 現行 CreateMemoCsv：CSV の中身を作って書く
     * 前半で見出し行（選んだ列の名前）、後半で読んだ行ごとのデータ行を作る。列の順は画面の枠の順（区切りのコメント）
     */
    private function CreateMemoCsv(string $fileName, No062Table $workTable): bool
    {
        $strWhere = '';
        $strCsv = '';
        $strCsv = '';
        $strCsv .= '"' . $workTable->col(0) . '"';
        // メモ情報（chkMemo○○）の列
        if ($this->c('chkMemo02') === true) {
            $strCsv .= ',"' . $workTable->col(1) . '"';
        }
        if ($this->c('chkMemo03') === true) {
            $strCsv .= ',"' . $workTable->col(2) . '"';
        }
        if ($this->c('chkMemo04') === true) {
            $strCsv .= ',"' . $workTable->col(3) . '"';
        }
        if ($this->c('chkMemo05') === true) {
            $strCsv .= ',"' . $workTable->col(4) . '"';
        }
        if ($this->c('chkMemo06') === true) {
            $strCsv .= ',"' . $workTable->col(5) . '"';
        }
        if ($this->c('chkMemo07') === true) {
            $strCsv .= ',"' . $workTable->col(6) . '"';
        }
        if ($this->c('chkMemo08') === true) {
            $strCsv .= ',"' . $workTable->col(7) . '"';
        }
        if ($this->c('chkMemo09') === true) {
            $strCsv .= ',"' . $workTable->col(8) . '"';
        }
        if ($this->c('chkMemo10') === true) {
            $strCsv .= ',"' . $workTable->col(9) . '"';
        }
        if ($this->c('chkMemo11') === true) {
            $strCsv .= ',"' . $workTable->col(10) . '"';
        }
        if ($this->c('chkMemo12') === true) {
            $strCsv .= ',"' . $workTable->col(11) . '"';
        }
        if ($this->c('chkMemo13') === true) {
            $strCsv .= ',"' . $workTable->col(12) . '"';
        }
        if ($this->c('chkMemo14') === true) {
            $strCsv .= ',"' . $workTable->col(13) . '"';
        }
        if ($this->c('chkMemo15') === true) {
            $strCsv .= ',"' . $workTable->col(14) . '"';
        }
        if ($this->c('chkMemo16') === true) {
            $strCsv .= ',"' . $workTable->col(15) . '"';
        }
        if ($this->c('chkMemo17') === true) {
            $strCsv .= ',"' . $workTable->col(16) . '"';
        }
        if ($this->c('chkMemo18') === true) {
            $strCsv .= ',"' . $workTable->col(17) . '"';
        }
        if ($this->c('chkMemo19') === true) {
            $strCsv .= ',"' . $workTable->col(18) . '"';
        }
        if ($this->c('chkMemo20') === true) {
            $strCsv .= ',"' . $workTable->col(19) . '"';
        }
        $strCsv .= "\r\n";
        $strCsvBW = '';
        // ここからデータ行：読んだ行ごとに、見出しと同じ順で選んだ列の値を並べる
        for ($rowCnt = 0; $rowCnt <= $workTable->count() - 1; $rowCnt++) {
            $strCsvW = '';
            $strCsvW .= '"' . $workTable->item($rowCnt, '対象日付') . '"';
            // メモ情報（chkMemo○○）の列
            if ($this->c('chkMemo02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '使用時間帯') . '"';
            }
            if ($this->c('chkMemo03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '施設名') . '"';
            }
            if ($this->c('chkMemo04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '部屋名') . '"';
            }
            if ($this->c('chkMemo05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '初回登録日時分秒') . '"';
            }
            if ($this->c('chkMemo06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '初回登録担当者') . '"';
            }
            if ($this->c('chkMemo07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '更新日時分秒') . '"';
            }
            if ($this->c('chkMemo08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '最新更新担当者') . '"';
            }
            if ($this->c('chkMemo09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ1登録担当者') . '"';
            }
            if ($this->c('chkMemo10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ種別1') . '"';
            }
            if ($this->c('chkMemo11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ1担当者') . '"';
            }
            if ($this->c('chkMemo12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ1') . '"';
            }
            if ($this->c('chkMemo13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ2登録担当者') . '"';
            }
            if ($this->c('chkMemo14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ種別2') . '"';
            }
            if ($this->c('chkMemo15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ2担当者') . '"';
            }
            if ($this->c('chkMemo16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ2') . '"';
            }
            if ($this->c('chkMemo17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ3登録担当者') . '"';
            }
            if ($this->c('chkMemo18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ種別3') . '"';
            }
            if ($this->c('chkMemo19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ3担当者') . '"';
            }
            if ($this->c('chkMemo20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メモ3') . '"';
            }
            if ($strCsvBW !== $strCsvW) {
                $strCsv .= $strCsvW . "\r\n";
                $strCsvBW = $strCsvW;
            }
        }
        $this->write($fileName, $strCsv);
        return true;
    }

    /**
     * 現行 CreateKokCsv：CSV の中身を作って書く
     * 前半で見出し行（選んだ列の名前）、後半で読んだ行ごとのデータ行を作る。列の順は画面の枠の順（区切りのコメント）
     */
    private function CreateKokCsv(string $fileName, No062Table $workTable): bool
    {
        $strWhere = '';
        $strCsv = '';
        $strCsv = '';
        $strCsv .= '" "';
        // 顧客情報（chkKok○○）の列
        if ($this->c('chkKok01') === true) {
            $strCsv .= ',"' . $workTable->col(1) . '"';
        }
        if ($this->c('chkKok02') === true) {
            $strCsv .= ',"' . $workTable->col(2) . '"';
        }
        if ($this->c('chkKok03') === true) {
            $strCsv .= ',"' . $workTable->col(3) . '"';
        }
        if ($this->c('chkKok04') === true) {
            $strCsv .= ',"' . $workTable->col(4) . '"';
        }
        if ($this->c('chkKok05') === true) {
            $strCsv .= ',"' . $workTable->col(5) . '"';
        }
        if ($this->c('chkKok06') === true) {
            $strCsv .= ',"' . $workTable->col(6) . '"';
        }
        if ($this->c('chkKok07') === true) {
            $strCsv .= ',"' . $workTable->col(7) . '"';
        }
        if ($this->c('chkKok08') === true) {
            $strCsv .= ',"' . $workTable->col(8) . '"';
        }
        if ($this->c('chkKok09') === true) {
            $strCsv .= ',"' . $workTable->col(9) . '"';
        }
        if ($this->c('chkKok10') === true) {
            $strCsv .= ',"' . $workTable->col(10) . '"';
        }
        if ($this->c('chkKok11') === true) {
            $strCsv .= ',"' . $workTable->col(11) . '"';
        }
        if ($this->c('chkKok12') === true) {
            $strCsv .= ',"' . $workTable->col(12) . '"';
        }
        if ($this->c('chkKok13') === true) {
            $strCsv .= ',"' . $workTable->col(13) . '"';
        }
        if ($this->c('chkKok14') === true) {
            $strCsv .= ',"' . $workTable->col(14) . '"';
        }
        if ($this->c('chkKok15') === true) {
            $strCsv .= ',"' . $workTable->col(15) . '"';
        }
        if ($this->c('chkKok16') === true) {
            $strCsv .= ',"' . $workTable->col(16) . '"';
        }
        if ($this->c('chkKok17') === true) {
            $strCsv .= ',"' . $workTable->col(17) . '"';
        }
        if ($this->c('chkKok18') === true) {
            $strCsv .= ',"' . $workTable->col(18) . '"';
        }
        if ($this->c('chkKok19') === true) {
            $strCsv .= ',"' . $workTable->col(19) . '"';
        }
        if ($this->c('chkKok20') === true) {
            $strCsv .= ',"' . $workTable->col(20) . '"';
        }
        if ($this->c('chkKok21') === true) {
            $strCsv .= ',"' . $workTable->col(21) . '"';
        }
        if ($this->c('chkKok22') === true) {
            $strCsv .= ',"' . $workTable->col(22) . '"';
        }
        if ($this->c('chkKok23') === true) {
            $strCsv .= ',"' . $workTable->col(23) . '"';
        }
        if ($this->c('chkKok24') === true) {
            $strCsv .= ',"' . $workTable->col(24) . '"';
        }
        if ($this->c('chkKok25') === true) {
            $strCsv .= ',"' . $workTable->col(25) . '"';
        }
        if ($this->c('chkKok26') === true) {
            $strCsv .= ',"' . $workTable->col(26) . '"';
        }
        // 顧客情報＞担当者情報（chkKokTan○○）の列
        if ($this->c('chkKokTan01') === true) {
            $strCsv .= ',"' . $workTable->col(27) . '"';
        }
        if ($this->c('chkKokTan02') === true) {
            $strCsv .= ',"' . $workTable->col(28) . '"';
        }
        if ($this->c('chkKokTan03') === true) {
            $strCsv .= ',"' . $workTable->col(29) . '"';
        }
        if ($this->c('chkKokTan04') === true) {
            $strCsv .= ',"' . $workTable->col(30) . '"';
        }
        if ($this->c('chkKokTan05') === true) {
            $strCsv .= ',"' . $workTable->col(31) . '"';
        }
        if ($this->c('chkKokTan06') === true) {
            $strCsv .= ',"' . $workTable->col(32) . '"';
        }
        if ($this->c('chkKokTan07') === true) {
            $strCsv .= ',"' . $workTable->col(33) . '"';
        }
        if ($this->c('chkKokTan08') === true) {
            $strCsv .= ',"' . $workTable->col(34) . '"';
        }
        if ($this->c('chkKokTan09') === true) {
            $strCsv .= ',"' . $workTable->col(35) . '"';
        }
        $strCsv = $this->remove($strCsv, 4) . "\r\n";
        $strCsvBW = '';
        // ここからデータ行：読んだ行ごとに、見出しと同じ順で選んだ列の値を並べる
        for ($rowCnt = 0; $rowCnt <= $workTable->count() - 1; $rowCnt++) {
            $strCsvW = '';
            $strCsvW .= '"' . $workTable->item($rowCnt, 'DMY') . '"';
            // 顧客情報（chkKok○○）の列
            if ($this->c('chkKok01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '業種') . '"';
            }
            if ($this->c('chkKok02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客コード') . '"';
            }
            if ($this->c('chkKok03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客名漢字') . '"';
            }
            if ($this->c('chkKok04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客名カナ') . '"';
            }
            if ($this->c('chkKok05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '〒') . '"';
            }
            if ($this->c('chkKok06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '県') . '"';
            }
            if ($this->c('chkKok07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市区') . '"';
            }
            if ($this->c('chkKok08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '町村番地') . '"';
            }
            if ($this->c('chkKok09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '方書') . '"';
            }
            if ($this->c('chkKok10') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '代表者漢字') . '"';
            }
            if ($this->c('chkKok11') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '代表者カナ') . '"';
            }
            if ($this->c('chkKok12') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '役職') . '"';
            }
            if ($this->c('chkKok13') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '勤務先') . '"';
            }
            if ($this->c('chkKok14') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '電話番号') . '"';
            }
            if ($this->c('chkKok15') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'FAX') . '"';
            }
            if ($this->c('chkKok16') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '留意区分') . '"';
            }
            if ($this->c('chkKok17') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者名') . '"';
            }
            if ($this->c('chkKok18') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '音注意') . '"';
            }
            if ($this->c('chkKok19') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '市負担可') . '"';
            }
            if ($this->c('chkKok20') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '収益団体') . '"';
            }
            if ($this->c('chkKok21') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免率') . '"';
            }
            if ($this->c('chkKok22') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '減免理由') . '"';
            }
            if ($this->c('chkKok23') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '顧客備考') . '"';
            }
            if ($this->c('chkKok24') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '照会対象外') . '"';
            }
            if ($this->c('chkKok25') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '事故コード') . '"';
            }
            if ($this->c('chkKok26') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '違反内容') . '"';
            }
            // 顧客情報＞担当者情報（chkKokTan○○）の列
            if ($this->c('chkKokTan01') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'No') . '"';
            }
            if ($this->c('chkKokTan02') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者名漢字') . '"';
            }
            if ($this->c('chkKokTan03') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '連絡者名カナ') . '"';
            }
            if ($this->c('chkKokTan04') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '所属') . '"';
            }
            if ($this->c('chkKokTan05') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者電話番号') . '"';
            }
            if ($this->c('chkKokTan06') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '担当者FAX') . '"';
            }
            if ($this->c('chkKokTan07') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, '携帯') . '"';
            }
            if ($this->c('chkKokTan08') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メールアドレス１') . '"';
            }
            if ($this->c('chkKokTan09') === true) {
                $strCsvW .= ',"' . $workTable->item($rowCnt, 'メールアドレス２') . '"';
            }
            if ($strCsvBW !== $strCsvW) {
                $strCsv .= $this->remove($strCsvW, 3) . "\r\n";
                $strCsvBW = $strCsvW;
            }
        }
        $this->write($fileName, $strCsv);
        return true;
    }

    /** 現行 YoyakuKyotu：施設予約（予約番号単位）の、選んだ項目の SQL の列を足す */
    private function YoyakuKyotu(string &$SqlText): void
    {
        if ($this->c('chkYKyo01') === true) {
            $SqlText = ',f_yoyakukyotu.staymd AS 開始日';
        }
        if ($this->c('chkYKyo02終了日') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.endymd AS 終了日';
        }
        if ($this->c('chkYKyo03') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.ninzu AS 使用人数';
        }
        if ($this->c('chkYKyo04') === true) {
            $SqlText = $SqlText . ',Trim(to_char(f_yoyakukyotu.ynendo,\'00\')) || Trim(to_char(f_yoyakukyotu.yrenbn, \'00000\')) AS 予約番号';
        }
        if ($this->c('chkYKyo06') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.usenflg WHEN 0 THEN \'\' ELSE \'優先あり\' END AS 優先フラグ';
        }
        if ($this->c('chkYKyo07') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.usenkbn AS 優先理由';
        }
        if ($this->c('chkYKyo08') === true) {
            $SqlText = $SqlText . ',saiji.nihong AS 催事規模';
        }
        if ($this->c('chkYKyo09') === true) {
            $SqlText = $SqlText . ',mokuteki.nihong AS 使用目的';
        }
        if ($this->c('chkYKyo10') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.jankbn AS 内容';
        }
        if ($this->c('chkYKyo11') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.moyonm AS 催物名';
        }
        if ($this->c('chkYKyo12') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.moyorya AS 催物略称';
        }
        if ($this->c('chkYKyo13') === true) {
            $SqlText = $SqlText . ',tanto1.nihong AS 担当者1';
        }
        if ($this->c('chkYKyo14') === true) {
            $SqlText = $SqlText . ',tanto2.nihong AS 担当者2';
        }
        if ($this->c('chkYKyo15') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.webflg WHEN 0 THEN \'\' ELSE Trim(to_char(f_yoyakukyotu.wentymd,\'00000000\')) || \'-\' || Trim(to_char(f_yoyakukyotu.wenthms, \'000000\')) END AS WEB申込番号';
        }
        if ($this->c('chkYKok02') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kokcd AS 顧客コード';
        }
        if ($this->c('chkYKok03') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kokkj AS 顧客名';
        }
        if ($this->c('chkYKok04') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kokrya AS 顧客略称';
        }
        if ($this->c('chkYKok05') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.rieflg WHEN 0 THEN \'公益\' ELSE \'収益\' END AS 収益フラグ';
        }
        if ($this->c('chkYKok06') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.otoflg WHEN 0 THEN \'\' ELSE \'音注意あり\' END AS 音注意フラグ';
        }
        if ($this->c('chkYKok07') === true) {
            $SqlText = $SqlText . ',A.nihong AS 留意区分';
        }
        if ($this->c('chkYKok08') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kokpst AS 郵便番号';
        }
        if ($this->c('chkYKok09') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.addr1 AS 県';
        }
        if ($this->c('chkYKok10') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.addr2 AS 市区';
        }
        if ($this->c('chkYKok11') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.addr3 AS 町村番地';
        }
        if ($this->c('chkYKok12') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.addr4 AS 方書';
        }
        if ($this->c('chkYKok13') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.daikj AS 代表者名';
        }
        if ($this->c('chkYKok14') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.daiyak AS 役職';
        }
        if ($this->c('chkYKok15') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.renkj AS 連絡者名';
        }
        if ($this->c('chkYKok16') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.rensyo AS 連絡者所属';
        }
        if ($this->c('chkYKok17') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.rentel AS 連絡者電話番号';
        }
        if ($this->c('chkYKok18') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.renfax AS 連絡者FAX番号';
        }
        if ($this->c('chkYKok19') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.renkei AS 連絡者携帯番号';
        }
        if ($this->c('chkYKok20') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.mail1 || \' / \' || f_yoyakukyotu.mail2 AS 連絡者メールアドレス';
        }
        if ($this->c('chkYKok21') === true) {
            $SqlText = $SqlText . ',CASE WHEN f_yoyakukyotu.sftnflg = 0 
                                       THEN \'市負担不可\' 
                                       ELSE \'市負担可\'
                                  END AS 市負担可否';
        }
        if ($this->c('chkYSyo01') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.entymd AS 登録日';
        }
        if ($this->c('chkYSyo02') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kypymd AS 仮予約確認書発行日';
        }
        if ($this->c('chkYSyo03') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kysymd AS 仮予約締日';
        }
        if ($this->c('chkYSyo04') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.jigyob AS 事業計画書発行日';
        }
        if ($this->c('chkYSyo05') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.jkcflg WHEN 0 THEN \'未決裁\' ELSE \'決裁中\' END AS 事業計画決裁中フラグ';
        }
        if ($this->c('chkYSyo06') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.jksflg WHEN 0 THEN \'未決裁\' ELSE \'決裁済\' END AS 事業計画決裁済フラグ';
        }
        if ($this->c('chkYSyo07') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.sinseb AS 予約申込書発行日';
        }
        if ($this->c('chkYSyo08') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.ymcflg WHEN 0 THEN \'未決裁\' ELSE \'決裁中\' END AS 予約申込書決裁中フラグ';
        }
        if ($this->c('chkYSyo09') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kyokab AS 予約確認書発行日';
        }
        if ($this->c('chkYSyo10') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.chgkyb AS 変更確認書発行日';
        }
        if ($this->c('chkYSyo11') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.uchiflg AS 打合不要登録日';
        }
        if ($this->c('chkYSyo12') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.uchiflg AS 打合済み登録日';
        }
        if ($this->c('chkYSyo13') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.torib AS 予約取消日';
        }
        if ($this->c('chkYSyo14') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.karitb AS イベ済日';
        }
        if ($this->c('chkYSyo15') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.cancflg WHEN 0 THEN \'\' ELSE \'キャン中\' END AS キャン中';
        }
        if ($this->c('chkYRyo01') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.tekiflg WHEN 0 THEN \'\' ELSE \'市負担あり\' END AS 市負担適用';
        }
        if ($this->c('chkYRyo02') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.genmri AS 減免率';
        }
        if ($this->c('chkYRyo03') === true) {
            $SqlText = $SqlText . ',genmen.nihong AS 減免理由';
        }
        if ($this->c('chkYRyo04') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.kounou WHEN 0 THEN \'\' ELSE \'後納あり\' END AS 後納';
        }
        if ($this->c('chkYRyo05') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakukyotu.kakflg WHEN 2 THEN \'確定済\' ELSE \'\' END AS 収入確定状態';
        }
        if ($this->c('chkYRyo06') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.seisum AS 請求済額';
        }
        if ($this->c('chkYRyo07') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.nyukin AS 入金済額';
        }
        if ($this->c('chkYSiyo01') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.skijyr AS 施設基準使用料';
        }
        if ($this->c('chkYSiyo02') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.sseencho AS 施設延長使用料';
        }
        if ($this->c('chkYSiyo03') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.syosir AS 諸室基準使用料';
        }
        if ($this->c('chkYSiyo04') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.syoencho AS 諸室延長使用料';
        }
        if ($this->c('chkYSiyo05') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.reir AS 冷暖房使用料';
        }
        if ($this->c('chkYSiyo06') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.bihinr AS 備品使用料';
        }
        if ($this->c('chkYSiyo07') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.cyusyar AS 駐車場使用料';
        }
        if ($this->c('chkYSiyo08') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.zatusyu AS 雑収入';
        }
        if ($this->c('chkYSiyo09') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.ssryo AS サポートサービス料';
        }
        if ($this->c('chkYSiyo10') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.warikin AS 直前割引額';
        }
        if ($this->c('chkYSiyo11') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.mchosgk AS 特別割引額';
        }
        if ($this->c('chkYSiyo12') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kchosgk AS 特別加算額';
        }
        if ($this->c('chkYSiyo13') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.penar AS ペナルティ額';
        }
        if ($this->c('chkYSiyo14') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.azukar AS 預り金';
        }
        if ($this->c('chkYSiyo15') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.gokeir AS 合計使用料';
        }
        if ($this->c('chkYSiyo16') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.kftng AS 顧客負担額';
        }
        if ($this->c('chkYSiyo17') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.sftng AS 市負担額';
        }
        if ($this->c('chkYSono01') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.biko1 AS 予約備考';
        }
        if ($this->c('chkYSono02') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.biko2 AS 顧客備考';
        }
        if ($this->c('chkYSono03') === true) {
            $SqlText = $SqlText . ',f_yoyakukyotu.seikyubiko AS 請求備考';
        }
    }

    /** 現行 YoyakuSyosai：予約詳細（枝番単位）の、選んだ項目の SQL の列を足す */
    private function YoyakuSyosai(string &$SqlText): void
    {
        if ($this->c('chkSyoKihon01') === true) {
            $SqlText = $SqlText . ',Trim(to_char(f_yoyakusyosai.ynendo,\'00\')) || Trim(to_char(f_yoyakusyosai.yrenbn, \'00000\')) || \'-\' || Trim(to_char(f_yoyakusyosai.yoyeda, \'000\')) AS 予約番号枝番';
        }
        if ($this->c('chkSyoKihon02') === true) {
            $SqlText = $SqlText . ',Trim(to_char(f_yoyakusyosai.yoyeda, \'000\')) AS 枝番のみ';
        }
        if ($this->c('chkSyoKihon03') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.siyoub AS 使用日';
        }
        if ($this->c('chkSyoKihon04') === true) {
            $SqlText = $SqlText . ',(ARRAY[\'日\',\'月\',\'火\',\'水\',\'木\',\'金\',\'土\'])[EXTRACT(DOW FROM to_timestamp(to_char(f_yoyakusyosai.siyoub, \'00000000\'), \'YYYYMMDD\'))+1] AS 曜日';
        }
        if ($this->c('chkSyoKihon07') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.otoflg WHEN 0 THEN \'\' ELSE \'音注意あり\' END AS 音注意';
        }
        if ($this->c('chkSyoKihon08') === true) {
            $SqlText = $SqlText . ',(CASE f_yoyakusyosai.canflg1 WHEN 1 THEN \'A\' ELSE \'\' END ) || (CASE f_yoyakusyosai.canflg2 WHEN 1 THEN \'P\' ELSE \'\' END ) || (CASE f_yoyakusyosai.canflg3 WHEN 1 THEN \'N\' ELSE \'\' END ) AS 詳細キャン中';
        }
        if ($this->c('chkSyoKihon09') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.net WHEN 0 THEN \'\' ELSE \'ネット利用あり\' END AS ネット利用';
        }
        if ($this->c('chkSyoKihon10') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.kkg WHEN 0 THEN \'\' ELSE \'回線工事あり\' END AS 回線工事';
        }
        if ($this->c('chkSyoTime01') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.siyouh1 AS 時間帯1';
        }
        if ($this->c('chkSyoTime02') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.siyouh2 AS 時間帯2';
        }
        if ($this->c('chkSyoTime03') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.statim AS 開始';
        }
        if ($this->c('chkSyoTime04') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.endtim AS 終了';
        }
        if ($this->c('chkSyoTime05') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.enchob AS 前延長';
        }
        if ($this->c('chkSyoTime06') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.enchoa AS 後延長';
        }
        if ($this->c('chkSyoTime07') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.nyukan AS 入館';
        }
        if ($this->c('chkSyoTime08') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.junbih AS 準備時間帯';
        }
        if ($this->c('chkSyoTime09') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.j_sta AS 準備開始';
        }
        if ($this->c('chkSyoTime10') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.j_end AS 準備終了';
        }
        if ($this->c('chkSyoTime11') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reikbn AS 冷暖房有無';
        }
        if ($this->c('chkSyoTime12') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.tekyoh AS 撤去時間帯';
        }
        if ($this->c('chkSyoTime13') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.t_sta AS 撤去開始';
        }
        if ($this->c('chkSyoTime14') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.t_end AS 撤去終了';
        }
        if ($this->c('chkSyoTime15') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.sueokih AS 据置時間帯';
        }
        if ($this->c('chkSyoTime16') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.s_sta AS 据置開始';
        }
        if ($this->c('chkSyoTime17') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.s_end AS 据置終了';
        }
        if ($this->c('chkSyoTime18') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.taikan AS 退館';
        }
        if ($this->c('chkSyoTimeH101') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.rihah1 AS 本番1リハ時間帯';
        }
        if ($this->c('chkSyoTimeH102') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.r_sta1 AS 本番1リハ開始';
        }
        if ($this->c('chkSyoTimeH103') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.r_end1 AS 本番1リハ終了';
        }
        if ($this->c('chkSyoTimeH104') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.kaijou1 AS 本番1開場';
        }
        if ($this->c('chkSyoTimeH105') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.honh1 AS 本番1本番時間帯';
        }
        if ($this->c('chkSyoTimeH106') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.h_sta1 AS 本番1本番開始';
        }
        if ($this->c('chkSyoTimeH107') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.h_end1 AS 本番1本番終了';
        }
        if ($this->c('chkSyoTimeH108') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.nyujou1 AS 本番1入場料';
        }
        if ($this->c('chkSyoTimeH109') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reista1 AS 本番1冷暖房開始';
        }
        if ($this->c('chkSyoTimeH110') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reiend1 AS 本番1冷暖房終了';
        }
        if ($this->c('chkSyoTimeH111') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.ninzu1 AS 本番1使用人数';
        }
        if ($this->c('chkSyoTimeH201') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.rihah2 AS 本番2リハ時間帯';
        }
        if ($this->c('chkSyoTimeH202') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.r_sta2 AS 本番2リハ開始';
        }
        if ($this->c('chkSyoTimeH203') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.r_end2 AS 本番2リハ終了';
        }
        if ($this->c('chkSyoTimeH204') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.kaijou2 AS 本番2開場';
        }
        if ($this->c('chkSyoTimeH205') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.honh2 AS 本番2本番時間帯';
        }
        if ($this->c('chkSyoTimeH206') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.h_sta2 AS 本番2本番開始';
        }
        if ($this->c('chkSyoTimeH207') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.h_end2 AS 本番2本番終了';
        }
        if ($this->c('chkSyoTimeH208') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.nyujou2 AS 本番2入場料';
        }
        if ($this->c('chkSyoTimeH209') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reista2 AS 本番2冷暖房開始';
        }
        if ($this->c('chkSyoTimeH210') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reiend2 AS 本番2冷暖房終了';
        }
        if ($this->c('chkSyoTimeH211') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.ninzu2 AS 本番2使用人数';
        }
        if ($this->c('chkSyoTimeH301') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.rihah3 AS 本番3リハ時間帯';
        }
        if ($this->c('chkSyoTimeH302') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.r_sta3 AS 本番3リハ開始';
        }
        if ($this->c('chkSyoTimeH303') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.r_end3 AS 本番3リハ終了';
        }
        if ($this->c('chkSyoTimeH304') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.kaijou3 AS 本番3開場';
        }
        if ($this->c('chkSyoTimeH305') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.honh3 AS 本番3本番時間帯';
        }
        if ($this->c('chkSyoTimeH306') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.h_sta3 AS 本番3本番開始';
        }
        if ($this->c('chkSyoTimeH307') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.h_end3 AS 本番3本番終了';
        }
        if ($this->c('chkSyoTimeH308') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.nyujou3 AS 本番3入場料';
        }
        if ($this->c('chkSyoTimeH309') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reista3 AS 本番3冷暖房開始';
        }
        if ($this->c('chkSyoTimeH310') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reiend3 AS 本番3冷暖房終了';
        }
        if ($this->c('chkSyoTimeH311') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.ninzu3 AS 本番3使用人数';
        }
        if ($this->c('chkSyoRyo01') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.genmri AS 詳細減免率';
        }
        if ($this->c('chkSyoRyo02') === true) {
            $SqlText = $SqlText . ',B.nihong AS 詳細減免理由';
        }
        if ($this->c('chkSyoRyo03') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.tekiflg WHEN 0 THEN \'\' ELSE \'市負担あり\' END AS 詳細市負担適用';
        }
        if ($this->c('chkSyoRyo04') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.eiri WHEN 0 THEN \'\' ELSE \'営利目的\' END AS 営利目的';
        }
        if ($this->c('chkSyoRyo05') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.rihatan WHEN 0 THEN \'\' ELSE \'リハ単\' END AS リハ単';
        }
        if ($this->c('chkSyoRyo06') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.penkbn WHEN 0 THEN \'\' ELSE \'ペナ有\' END AS ペナ有無';
        }
        if ($this->c('chkSyoRyo07') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.wariflg WHEN 0 THEN \'\' ELSE \'直割有\' END AS 直前割引有無';
        }
        if ($this->c('chkSyoRyo08') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.cyoflg1 WHEN 0 THEN \'\' ELSE \'調整1有\' END AS 調整有1';
        }
        if ($this->c('chkSyoRyo09') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.cyoflg2 WHEN 0 THEN \'\' ELSE \'調整2有\' END AS 調整有2';
        }
        if ($this->c('chkSyoSiyoR01') === true) {
            $SqlText = $SqlText . ',COALESCE(f_yoyakusyosai.skijyr,0) + COALESCE(f_yoyakusyosai.schokr,0) AS 施設使用料';
        }
        if ($this->c('chkSyoSiyoR02') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.syosir AS 詳細諸室使用料';
        }
        if ($this->c('chkSyoSiyoR03') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.reir AS 詳細冷暖房使用料';
        }
        if ($this->c('chkSyoSiyoR04') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.bihinr AS 詳細備品使用料';
        }
        if ($this->c('chkSyoSiyoR05') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.cyusyar AS 詳細駐車場使用料';
        }
        if ($this->c('chkSyoSiyoR06') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.zatur AS 詳細雑収入';
        }
        if ($this->c('chkSyoSiyoR07') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.warikin AS 詳細直前割引額';
        }
        if ($this->c('chkSyoSiyoR08') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.penar AS ペナルティ';
        }
        if ($this->c('chkSyoSiyoR09') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.gokeir AS 詳細合計使用料';
        }
        if ($this->c('chkSyoSiyoR10') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.kftng AS 詳細顧客負担額';
        }
        if ($this->c('chkSyoSiyoR11') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.sftng AS 詳細市負担額';
        }
        if ($this->c('chkSyoSiyoR12') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.uchinm1 AS 調整額1内訳名';
        }
        if ($this->c('chkSyoSiyoR13') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.cyoflg1 WHEN 0 THEN \'\' ELSE CASE f_yoyakusyosai.kgflg1 WHEN 0 THEN \'加算\' ELSE \'減算\' END END AS 加減算1';
        }
        if ($this->c('chkSyoSiyoR14') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.cyosgk1 AS 調整額1金額';
        }
        if ($this->c('chkSyoSiyoR15') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.hiyosyu1 
                                  WHEN 1 THEN \'施設使用料\'
                                  WHEN 2 THEN \'諸室使用料\'
                                  WHEN 3 THEN \'備品使用料\'
                                  WHEN 4 THEN \'雑収入\'
                                  ELSE \'\' 
                                  END AS 費用種別1';
        }
        if ($this->c('chkSyoSiyoR16') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.uchinm2 AS 調整額2内訳名';
        }
        if ($this->c('chkSyoSiyoR17') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.cyoflg2 WHEN 0 THEN \'\' ELSE CASE f_yoyakusyosai.kgflg2 WHEN 0 THEN \'加算\' ELSE \'減算\' END END AS 加減算2';
        }
        if ($this->c('chkSyoSiyoR18') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.cyosgk2 AS 調整額2金額';
        }
        if ($this->c('chkSyoSiyoR19') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.hiyosyu2 
                                  WHEN 1 THEN \'施設使用料\'
                                  WHEN 2 THEN \'諸室使用料\'
                                  WHEN 3 THEN \'備品使用料\'
                                  WHEN 4 THEN \'雑収入\'
                                  ELSE \'\' 
                                  END AS 費用種別2';
        }
        if ($this->c('chkSyoSyoSiyoR01') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.skijyr AS 詳細施設基準使用料';
        }
        if ($this->c('chkSyoSyoSiyoR02') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.schokr AS 詳細施施設延長使用料';
        }
        if ($this->c('chkSyoSyoSiyoR03') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.sskijyg AS 詳細諸室基準使用料';
        }
        if ($this->c('chkSyoSyoSiyoR04') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.sschokg AS 詳細諸室延長使用料';
        }
        if ($this->c('chkSyoSyoSiyoR05') === true) {
            $SqlText = $SqlText . ',COALESCE(P券.合計,0) AS P券代';
        }
        if ($this->c('chkSyoSyoSiyoR06') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.denkir AS 電気料';
        }
        if ($this->c('chkSyoSyoSiyoR07') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.suidor AS 水道料';
        }
        if ($this->c('chkSyoSyoSiyoR08') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.telr AS 電話料';
        }
        if ($this->c('chkSyoSyoS01') === true) {
            $SqlText = $SqlText . ',諸室.syosis AS 諸室施設名';
        }
        if ($this->c('chkSyoSyoS02') === true) {
            $SqlText = $SqlText . ',諸室.syohey AS 諸室部屋名';
        }
        if ($this->c('chkSyoSyoS03') === true) {
            $SqlText = $SqlText . ',諸室.statim AS 諸室開始時間';
        }
        if ($this->c('chkSyoSyoS04') === true) {
            $SqlText = $SqlText . ',諸室.endtim AS 諸室終了時間';
        }
        if ($this->c('chkSyoSyoS05') === true) {
            $SqlText = $SqlText . ',諸室.siyour AS 諸室使用料';
        }
        if ($this->c('chkSyoBihin01') === true) {
            $SqlText = $SqlText . ',備品.syosyb AS 所有種別';
        }
        if ($this->c('chkSyoBihin02') === true) {
            $SqlText = $SqlText . ',備品.備品区分 AS 備品区分';
        }
        if ($this->c('chkSyoBihin03') === true) {
            $SqlText = $SqlText . ',備品.備品施設 AS 保管施設';
        }
        if ($this->c('chkSyoBihin04') === true) {
            $SqlText = $SqlText . ',備品.備品部屋 AS 保管部屋';
        }
        if ($this->c('chkSyoBihin05') === true) {
            $SqlText = $SqlText . ',備品.daibun AS 大分類';
        }
        if ($this->c('chkSyoBihin06') === true) {
            $SqlText = $SqlText . ',備品.chubun AS 中分類';
        }
        if ($this->c('chkSyoBihin07') === true) {
            $SqlText = $SqlText . ',備品.syobun AS 小分類';
        }
        if ($this->c('chkSyoBihin08') === true) {
            $SqlText = $SqlText . ',備品.kikacd AS 規格コード';
        }
        if ($this->c('chkSyoBihin09') === true) {
            $SqlText = $SqlText . ',備品.備品名 AS 備品名';
        }
        if ($this->c('chkSyoBihin10') === true) {
            $SqlText = $SqlText . ',備品.規格名 AS 規格名';
        }
        if ($this->c('chkSyoBihin11') === true) {
            $SqlText = $SqlText . ',備品.tanka AS 単価';
        }
        if ($this->c('chkSyoBihin12') === true) {
            $SqlText = $SqlText . ',備品.kakina AS A課金';
        }
        if ($this->c('chkSyoBihin13') === true) {
            $SqlText = $SqlText . ',備品.kakinp AS P課金';
        }
        if ($this->c('chkSyoBihin14') === true) {
            $SqlText = $SqlText . ',備品.kakinn AS N課金';
        }
        if ($this->c('chkSyoBihin15') === true) {
            $SqlText = $SqlText . ',備品.kakinc AS 延長課金';
        }
        if ($this->c('chkSyoBihin16') === true) {
            $SqlText = $SqlText . ',備品.chozen AS 越前使用数';
        }
        if ($this->c('chkSyoBihin17') === true) {
            $SqlText = $SqlText . ',備品.gozen AS A使用数';
        }
        if ($this->c('chkSyoBihin18') === true) {
            $SqlText = $SqlText . ',備品.gogo AS P使用数';
        }
        if ($this->c('chkSyoBihin19') === true) {
            $SqlText = $SqlText . ',備品.yakan AS N使用数';
        }
        if ($this->c('chkSyoBihin20') === true) {
            $SqlText = $SqlText . ',備品.chogo AS 越後使用数';
        }
        if ($this->c('chkSyoBihin21') === true) {
            $SqlText = $SqlText . ',備品.gokei AS 使用数計';
        }
        if ($this->c('chkSyoBihin22') === true) {
            $SqlText = $SqlText . ',備品.jitusu AS 実予約数量';
        }
        if ($this->c('chkSyoBihin23') === true) {
            $SqlText = $SqlText . ',備品.bihryo AS 備品備品使用料';
        }
        if ($this->c('chkSyoUchi01') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.saidisp WHEN 1 THEN \'なし\'
                                  WHEN 2 THEN \'あり\'
                                  ELSE \'\' 
                                  END AS 催事名表示有無';
        }
        if ($this->c('chkSyoUchi02') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.saihsk AS 催事名備考';
        }
        if ($this->c('chkSyoUchi03') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.timedisp WHEN 1 THEN \'なし\'
                                  WHEN 2 THEN \'あり\'
                                  ELSE \'\' 
                                  END AS 時間表示有無';
        }
        if ($this->c('chkSyoUchi04') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.timehsk AS 時間備考';
        }
        if ($this->c('chkSyoUchi05') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.rayout WHEN 1 THEN \'スクール\'
                             WHEN 2 THEN \'シアター\'
                             WHEN 3 THEN \'スクール+シアター\'
                             WHEN 4 THEN \'ロの字\'
                             WHEN 5 THEN \'コの字\'
                             WHEN 6 THEN \'平土間\'
                             WHEN 7 THEN \'その他\'
                             ELSE \'\' 
                             END AS レイアウト';
        }
        if ($this->c('chkSyoUchi06') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.yotenin1 AS 使用予定人数1';
        }
        if ($this->c('chkSyoUchi07') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.yotenin2 AS 使用予定人数2';
        }
        if ($this->c('chkSyoUchi08') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.bihinsiyo WHEN 1 THEN \'無料備品のみ\'
                                  WHEN 2 THEN \'なし\'
                                  WHEN 3 THEN \'あり\'
                                  ELSE \'\' 
                                  END AS 備品使用';
        }
        if ($this->c('chkSyoUchi09') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.eizosiji WHEN 1 THEN \'PC音あり\'
                                  WHEN 2 THEN \'PC音なし\'
                                  WHEN 3 THEN \'DVD音あり\'
                                  WHEN 4 THEN \'DVD音なし\'
                                  ELSE \'\' 
                                  END AS 映像有無';
        }
        if ($this->c('chkSyoUchi10') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.eizohsk AS 映像備考';
        }
        if ($this->c('chkSyoUchi11') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.cablesiji WHEN 1 THEN \'D-Sub\'
                                  WHEN 2 THEN \'HDMI\'
                                  WHEN 3 THEN \'D-Sub+HDMI\'
                                  WHEN 4 THEN \'その他\'
                                  WHEN 5 THEN \'持込み\'
                                  ELSE \'\' 
                                  END AS ケーブル種別';
        }
        if ($this->c('chkSyoUchi12') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.cablehsk AS ケーブル備考';
        }
        if ($this->c('chkSyoUchi13') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.mochisiji WHEN 1 THEN \'なし\'
                                  WHEN 2 THEN \'あり\'
                                  ELSE \'\' 
                                  END AS 持込有無';
        }
        if ($this->c('chkSyoUchi14') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.mochihsk AS 持込備考';
        }
        if ($this->c('chkSyoUchi15') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.pcflg WHEN 1 THEN \'PC持込\'
                                  ELSE \'\' 
                                  END AS PC持込';
        }
        if ($this->c('chkSyoUchi16') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.pjflg WHEN 1 THEN \'PJ持込\'
                                  ELSE \'\' 
                                  END AS PJ持込';
        }
        if ($this->c('chkSyoUchi17') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.eatsiji WHEN 1 THEN \'あり\'
                                  WHEN 2 THEN \'なし\'
                                  ELSE \'\' 
                                  END AS 飲食有無';
        }
        if ($this->c('chkSyoUchi18') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.eathsk AS 飲食備考';
        }
        if ($this->c('chkSyoUchi19') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.gyonm AS 飲食業者名';
        }
        if ($this->c('chkSyoUchi20') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.buppsiji WHEN 1 THEN \'あり\'
                                  WHEN 2 THEN \'なし\'
                                  ELSE \'\' 
                                  END AS 物販有無';
        }
        if ($this->c('chkSyoUchi21') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.bupphsk AS 物販備考';
        }
        if ($this->c('chkSyoUchi22') === true) {
            $SqlText = $SqlText . ',CASE f_yoyakusyosai.nimosiji WHEN 1 THEN \'あり\'
                                  WHEN 2 THEN \'なし\'
                                  ELSE \'\' 
                                  END AS 事前荷物有無';
        }
        if ($this->c('chkSyoUchi23') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.nimohsk AS 事前荷物備考';
        }
        if ($this->c('chkSyoUchi24') === true) {
            $SqlText = $SqlText . ',f_yoyakusyosai.biko AS 打合せ備考';
        }
    }

    /** 現行 SupportService：サポートサービスの、選んだ項目の SQL の列を足す */
    private function SupportService(string &$SqlText): void
    {
        if ($this->c('chkSup01') === true) {
            $SqlText = $SqlText . ',f_supports.kokcd AS サポート顧客コード';
        }
        if ($this->c('chkSup02') === true) {
            $SqlText = $SqlText . ',f_supports.kokkj AS サポート団体名';
        }
        if ($this->c('chkSup03') === true) {
            $SqlText = $SqlText . ',f_supports.kokpst AS サポート〒';
        }
        if ($this->c('chkSup04') === true) {
            $SqlText = $SqlText . ',f_supports.addr1 AS サポート県';
        }
        if ($this->c('chkSup05') === true) {
            $SqlText = $SqlText . ',f_supports.addr2 AS サポート市区';
        }
        if ($this->c('chkSup06') === true) {
            $SqlText = $SqlText . ',f_supports.addr3 AS サポート町村番地';
        }
        if ($this->c('chkSup07') === true) {
            $SqlText = $SqlText . ',f_supports.addr4 AS サポート方書';
        }
        if ($this->c('chkSup08') === true) {
            $SqlText = $SqlText . ',f_supports.renkj AS サポート担当者名';
        }
        if ($this->c('chkSup09') === true) {
            $SqlText = $SqlText . ',f_supports.rentel AS サポート電話番号';
        }
        if ($this->c('chkSup10') === true) {
            $SqlText = $SqlText . ',f_supports.renfax AS サポートFAX';
        }
        if ($this->c('chkSup11') === true) {
            $SqlText = $SqlText . ',f_supports.renkei AS サポート携帯';
        }
        if ($this->c('chkSup12') === true) {
            $SqlText = $SqlText . ',f_supports.mail1 AS サポートメールアドレス';
        }
        if ($this->c('chkSup13') === true) {
            $SqlText = $SqlText . ',SS_shisetu1.sisenm  AS サポート利用エリア';
        }
        if ($this->c('chkSup14') === true) {
            $SqlText = $SqlText . ',f_supports.tsymd AS サポート提供日';
        }
        if ($this->c('chkSup15') === true) {
            $SqlText = $SqlText . ',f_supports.tstime AS サポート提供時間';
        }
        if ($this->c('chkSup16') === true) {
            $SqlText = $SqlText . ',CASE f_supports.kstime 
                                  WHEN 0 THEN \'回収不要\'
                                  ELSE \'\'
                                  END AS サポート回収不要';
        }
        if ($this->c('chkSup17') === true) {
            $SqlText = $SqlText . ',CASE f_supports.kstime 
                                  WHEN 0 THEN \'\'
                                  WHEN 1 THEN \'翌日可\'
                                  WHEN 2 THEN \'催事終了後\'
                                  ELSE \'日時指定\' 
                                  END AS サポート回収区分';
        }
        if ($this->c('chkSup18') === true) {
            $SqlText = $SqlText . ',CASE f_supports.kstime 
                                  WHEN 0 THEN \'\'
                                  WHEN 1 THEN \'\' 
                                  WHEN 2 THEN \'\' 
                                  ELSE f_supports.kstime || \' \' || f_supports.ketime
                                  END AS サポート日時指定';
        }
        if ($this->c('chkSup19') === true) {
            $SqlText = $SqlText . ',f_supports.moymd AS サポート申込期限';
        }
        if ($this->c('chkSup20') === true) {
            $SqlText = $SqlText . ',f_supports.heymd AS サポート変更期限';
        }
        if ($this->c('chkSup21') === true) {
            $SqlText = $SqlText . ',f_supports.cdmen AS サポートメニュー';
        }
        if ($this->c('chkSup22') === true) {
            $SqlText = $SqlText . ',SS1.nihong AS サポート種別';
        }
        if ($this->c('chkSup23') === true) {
            $SqlText = $SqlText . ',SS2.nihong AS サポートサービス名';
        }
        if ($this->c('chkSup24') === true) {
            $SqlText = $SqlText . ',f_supports.tanka AS サポート単価';
        }
        if ($this->c('chkSup25') === true) {
            $SqlText = $SqlText . ',f_supports.suryo AS サポート数量';
        }
        if ($this->c('chkSup26') === true) {
            $SqlText = $SqlText . ',f_supports.servgk AS サポートサービス料';
        }
        if ($this->c('chkSup27') === true) {
            $SqlText = $SqlText . ',f_supports.tesugk AS サポート手数料';
        }
        if ($this->c('chkSup28') === true) {
            $SqlText = $SqlText . ',SS3.nihong AS サポート提携企業名';
        }
        if ($this->c('chkSup29') === true) {
            $SqlText = $SqlText . ',SS_shisetu2.sisenm AS サポート提供施設';
        }
        if ($this->c('chkSup30') === true) {
            $SqlText = $SqlText . ',SS_heya.heyanm AS サポート提供部屋';
        }
        if ($this->c('chkSup31') === true) {
            $SqlText = $SqlText . ',f_supports.biko AS サポート備考';
        }
        if ($this->c('chkSup32') === true) {
            $SqlText = $SqlText . ',f_supports.hacyuno AS サポート発注書No';
        }
        if ($this->c('chkSup33') === true) {
            $SqlText = $SqlText . ',f_supports.hacymd AS サポート発注日';
        }
        if ($this->c('chkSup34') === true) {
            $SqlText = $SqlText . ',f_supports.hakymd AS サポート確認日';
        }
        if ($this->c('chkSup35') === true) {
            $SqlText = $SqlText . ',f_supports.hahymd AS サポート変更日';
        }
        if ($this->c('chkSup36') === true) {
            $SqlText = $SqlText . ',f_supports.torflg AS サポート取消';
        }
        if ($this->c('chkSup37') === true) {
            $SqlText = $SqlText . ',f_supports.rewymd AS サポート更新日';
        }
        if ($this->c('chkSup38') === true) {
            $SqlText = $SqlText . ',f_supports.kakymd AS サポート確定日';
        }
        if ($this->c('chkSup39') === true) {
            $SqlText = $SqlText . ',f_supports.sihaymd AS サポート支払日';
        }
    }

    /** 現行 Mitumori：見積の、選んだ項目の SQL の列を足す */
    private function Mitumori(string &$SqlText): void
    {
        if ($this->c('chkMitu01') === true) {
            $SqlText = $SqlText . ',f_mitumori.mituno AS 見積番号';
        }
        if ($this->c('chkMitu02') === true) {
            $SqlText = $SqlText . ',f_mitumori.siser AS 施設見積額';
        }
        if ($this->c('chkMitu03') === true) {
            $SqlText = $SqlText . ',f_mitumori.syosir AS 諸室見積額';
        }
        if ($this->c('chkMitu04') === true) {
            $SqlText = $SqlText . ',f_mitumori.bihinr AS 備品見積額';
        }
        if ($this->c('chkMitu05') === true) {
            $SqlText = $SqlText . ',f_mitumori.reir AS 冷暖房見積額';
        }
        if ($this->c('chkMitu06') === true) {
            $SqlText = $SqlText . ',f_mitumori.zatur AS 雑費見積額';
        }
        if ($this->c('chkMitu07') === true) {
            $SqlText = $SqlText . ',f_mitumori.cyusyar AS 駐車料見積額';
        }
        if ($this->c('chkMitu08') === true) {
            $SqlText = $SqlText . ',f_mitumori.sonotr AS その他見積額';
        }
        if ($this->c('chkMitu09') === true) {
            $SqlText = $SqlText . ',f_mitumori.gokeir AS 合計見積額';
        }
        if ($this->c('chkMitu10') === true) {
            $SqlText = $SqlText . ',f_mitumori.biko2 AS 見積備考';
        }
        if ($this->c('chkMitu11') === true) {
            $SqlText = $SqlText . ',f_mitumori.memo AS 見積メモ';
        }
        if ($this->c('chkMitu12') === true) {
            $SqlText = $SqlText . ',CASE f_mitumori.syurui 
                                  WHEN 0 THEN \'\'
                                  WHEN 1 THEN \'見積のみ\'
                                  WHEN 2 THEN \'サポートのみ\'
                                  ELSE \'\' 
                                  END AS 見積種類';
        }
        if ($this->c('chkMituMei01') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.siyoub AS 見積使用日';
        }
        if ($this->c('chkMituMei02') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.heyam AS 見積明細名';
        }
        if ($this->c('chkMituMei03') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.suryo AS 見積数量';
        }
        if ($this->c('chkMituMei04') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.tani AS 見積単位';
        }
        if ($this->c('chkMituMei05') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.tanka AS 見積単価';
        }
        if ($this->c('chkMituMei06') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.mitgak AS 見積見積額';
        }
        if ($this->c('chkMituMei07') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.biko AS 見積明細備考';
        }
        if ($this->c('chkMituMei08') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.suryoa AS 見積午前数';
        }
        if ($this->c('chkMituMei09') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.suryop AS 見積午後数';
        }
        if ($this->c('chkMituMei10') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.suryon AS 見積夜間数';
        }
        if ($this->c('chkMituMei11') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.suryoe AS 見積延長数';
        }
        if ($this->c('chkMituMei12') === true) {
            $SqlText = $SqlText . ',f_mitumorisyo.tesugk AS 見積サポート手数料';
        }
    }

    /** 現行 SekyuJoho：請求の、選んだ項目の SQL の列を足す */
    private function SekyuJoho(string &$SqlText): void
    {
        if ($this->c('chkSei01') === true) {
            $SqlText = $SqlText . ',Trim(to_char(sk.snendo ,\'00\')) || Trim(to_char(sk.srenbn, \'00000\')) || \'-\' || Trim(to_char(sk.seieda, \'000\')) AS 請求番号枝番';
        }
        if ($this->c('chkSei02') === true) {
            $SqlText = $SqlText . ',Sei1.nihong AS 請求種類';
        }
        if ($this->c('chkSei03') === true) {
            $SqlText = $SqlText . ',CASE sk.seikbn WHEN 0 THEN \'通常\' ELSE \'還付\' END AS 請求区分';
        }
        if ($this->c('chkSei04') === true) {
            $SqlText = $SqlText . ',sk.bunkbn AS 請求分割区分';
        }
        if ($this->c('chkSei05') === true) {
            $SqlText = $SqlText . ',sk.bunkok AS 請求分割先顧客コード';
        }
        if ($this->c('chkSei06') === true) {
            $SqlText = $SqlText . ',sk.seipst AS 請求〒';
        }
        if ($this->c('chkSei07') === true) {
            $SqlText = $SqlText . ',sk.addr1 AS 請求県';
        }
        if ($this->c('chkSei08') === true) {
            $SqlText = $SqlText . ',sk.addr2 AS 請求市区';
        }
        if ($this->c('chkSei09') === true) {
            $SqlText = $SqlText . ',sk.addr3 AS 請求町村番地';
        }
        if ($this->c('chkSei10') === true) {
            $SqlText = $SqlText . ',sk.addr4 AS 請求方書';
        }
        if ($this->c('chkSei11') === true) {
            $SqlText = $SqlText . ',sk.seikj AS 請求者名';
        }
        if ($this->c('chkSei12') === true) {
            $SqlText = $SqlText . ',sk.seitel AS 請求電話番号';
        }
        if ($this->c('chkSei13') === true) {
            $SqlText = $SqlText . ',sk.seikyb AS 請求請求日';
        }
        if ($this->c('chkSei14') === true) {
            $SqlText = $SqlText . ',sk.nouki AS 請求納期日';
        }
        if ($this->c('chkSei15') === true) {
            $SqlText = $SqlText . ',sk.nyusta AS 請求入金状態';
        }
        if ($this->c('chkSei16') === true) {
            $SqlText = $SqlText . ',sk.nougak AS 請求納入済額';
        }
        if ($this->c('chkSei17') === true) {
            $SqlText = $SqlText . ',sk.rewymd AS 請求最終更新日';
        }
        if ($this->c('chkSei18') === true) {
            $SqlText = $SqlText . ',skt.nihong AS 削除担当';
        }
        if ($this->c('chkSei19') === true) {
            $SqlText = $SqlText . ',sk.sisetr AS 施設請求額';
        }
        if ($this->c('chkSei20') === true) {
            $SqlText = $SqlText . ',sk.syosis AS 諸室請求額';
        }
        if ($this->c('chkSei21') === true) {
            $SqlText = $SqlText . ',sk.bihins AS 備品請求額';
        }
        if ($this->c('chkSei22') === true) {
            $SqlText = $SqlText . ',sk.reis AS 冷暖房請求額';
        }
        if ($this->c('chkSei23') === true) {
            $SqlText = $SqlText . ',sk.denkis AS 電気水道請求額';
        }
        if ($this->c('chkSei24') === true) {
            $SqlText = $SqlText . ',sk.sonots AS その他請求額';
        }
        if ($this->c('chkSei25') === true) {
            $SqlText = $SqlText . ',sk.ssryo AS サポート請求額';
        }
        if ($this->c('chkSei26') === true) {
            $SqlText = $SqlText . ',sk.gokeis AS 請求額合計';
        }
        if ($this->c('chkSei27') === true) {
            $SqlText = $SqlText . ',sk.syozei AS うち消費税額';
        }
        if ($this->c('chkSeiMei01') === true) {
            $SqlText = $SqlText . ',skm.siyoym AS 請求明細使用日';
        }
        if ($this->c('chkSeiMei02') === true) {
            $SqlText = $SqlText . ',skm.mei1 AS 請求明細名称1';
        }
        if ($this->c('chkSeiMei03') === true) {
            $SqlText = $SqlText . ',skm.mei2 AS 請求明細名称2';
        }
        if ($this->c('chkSeiMei04') === true) {
            $SqlText = $SqlText . ',skm.suryo AS 請求明細数量';
        }
        if ($this->c('chkSeiMei05') === true) {
            $SqlText = $SqlText . ',skm.tani AS 請求明細単位';
        }
        if ($this->c('chkSeiMei06') === true) {
            $SqlText = $SqlText . ',skm.tanka AS 請求明細単価';
        }
        if ($this->c('chkSeiMei07') === true) {
            $SqlText = $SqlText . ',skm.siryo AS 請求明細使用料';
        }
        if ($this->c('chkSeiMei08') === true) {
            $SqlText = $SqlText . ',skm.biko AS 請求明細備考';
        }
        if ($this->c('chkSeiMei09') === true) {
            $SqlText = $SqlText . ',skm.suryoa AS 請求明細午前数';
        }
        if ($this->c('chkSeiMei10') === true) {
            $SqlText = $SqlText . ',skm.suryop AS 請求明細午後数';
        }
        if ($this->c('chkSeiMei11') === true) {
            $SqlText = $SqlText . ',skm.suryon AS 請求明細夜間数';
        }
        if ($this->c('chkSeiMei12') === true) {
            $SqlText = $SqlText . ',skm.suryoe AS 請求明細延長数';
        }
        if ($this->c('chkSeiMei13') === true) {
            $SqlText = $SqlText . ',skm.bisykb AS 請求明細備品諸室区分';
        }
        if ($this->c('chkSeiMei14') === true) {
            $SqlText = $SqlText . ',skm.hsiscd AS 請求明細保管施設';
        }
        if ($this->c('chkSeiMei15') === true) {
            $SqlText = $SqlText . ',skm.hheycd AS 請求明細保管部屋';
        }
        if ($this->c('chkSeiMei16') === true) {
            $SqlText = $SqlText . ',CASE skm.penkbn WHEN 0 THEN \'\' ELSE \'ペナ有\' END AS 請求明細ペナルティ区分';
        }
    }

    /** 現行 NyukinJoho：入金の、選んだ項目の SQL の列を足す */
    private function NyukinJoho(string &$SqlText): void
    {
        if ($this->c('chkNyu01') === true) {
            $SqlText = $SqlText . ',Trim(to_char(f_nyukin.nnendo ,\'00\')) || Trim(to_char(f_nyukin.nrenbn, \'00000\')) AS 入金番号';
        }
        if ($this->c('chkNyu02') === true) {
            $SqlText = $SqlText . ',Trim(to_char(f_nyukin.snendo ,\'00\')) || Trim(to_char(f_nyukin.srenbn, \'00000\')) || \'-\' || Trim(to_char(f_nyukin.seieda, \'00\')) AS 入金請求番号枝番';
        }
        if ($this->c('chkNyu03') === true) {
            $SqlText = $SqlText . ',f_nyukin.nyukbn AS 入金区分';
        }
        if ($this->c('chkNyu04') === true) {
            $SqlText = $SqlText . ',CASE f_nyukin.nyuho WHEN 0 THEN \'現金\' ELSE \'振込\' END AS 入金方法';
        }
        if ($this->c('chkNyu05') === true) {
            $SqlText = $SqlText . ',Nyu1.nihong AS 入金口座';
        }
        if ($this->c('chkNyu06') === true) {
            $SqlText = $SqlText . ',f_nyukin.nyuymd AS 入金入金日';
        }
        if ($this->c('chkNyu07') === true) {
            $SqlText = $SqlText . ',f_nyukin.zandak AS 入金請求済残高';
        }
        if ($this->c('chkNyu08') === true) {
            $SqlText = $SqlText . ',Trim(to_char(f_nyukin.ryono, \'00000\')) || \'-\' || Trim(to_char(f_nyukin.ryoeda, \'00\')) AS 領収書番号枝番';
        }
        if ($this->c('chkNyu09') === true) {
            $SqlText = $SqlText . ',f_nyukin.syorib AS 入金処理日';
        }
        if ($this->c('chkNyu10') === true) {
            $SqlText = $SqlText . ',f_nyukin.kakflg AS 入金確定状態';
        }
        if ($this->c('chkNyu11') === true) {
            $SqlText = $SqlText . ',f_nyukin.kakymd AS 入金確定日';
        }
        if ($this->c('chkNyu12') === true) {
            $SqlText = $SqlText . ',f_nyukin.biko AS 入金備考';
        }
        if ($this->c('chkNyu13') === true) {
            $SqlText = $SqlText . ',f_nyukin.seikbn AS 入金請求区分';
        }
        if ($this->c('chkNyu14') === true) {
            $SqlText = $SqlText . ',f_nyukin.azukbn AS 入金預り金区分';
        }
        if ($this->c('chkNyu15') === true) {
            $SqlText = $SqlText . ',f_nyukin.sazukin AS 入金サポート預り金';
        }
        if ($this->c('chkNyu16') === true) {
            $SqlText = $SqlText . ',f_nyukin.syozei AS 入金うち消費税額';
        }
    }

    /** 現行 KokyakuJoho：顧客の、選んだ項目の SQL の列を足す */
    private function KokyakuJoho(string &$SqlText): void
    {
        if ($this->c('chkKok01') === true) {
            $SqlText = $SqlText . ',顧客.業種 AS 顧客業種';
        }
        if ($this->c('chkKok02') === true) {
            $SqlText = $SqlText . ',顧客.顧客コード AS 顧客顧客コード';
        }
        if ($this->c('chkKok03') === true) {
            $SqlText = $SqlText . ',顧客.顧客名漢字 AS 顧客顧客名漢字';
        }
        if ($this->c('chkKok04') === true) {
            $SqlText = $SqlText . ',顧客.顧客名カナ AS 顧客顧客名カナ';
        }
        if ($this->c('chkKok05') === true) {
            $SqlText = $SqlText . ',顧客.〒 AS 顧客〒';
        }
        if ($this->c('chkKok06') === true) {
            $SqlText = $SqlText . ',顧客.県 AS 顧客県';
        }
        if ($this->c('chkKok07') === true) {
            $SqlText = $SqlText . ',顧客.市区 AS 顧客市区';
        }
        if ($this->c('chkKok08') === true) {
            $SqlText = $SqlText . ',顧客.町村番地 AS 顧客町村番地';
        }
        if ($this->c('chkKok09') === true) {
            $SqlText = $SqlText . ',顧客.方書 AS 顧客方書';
        }
        if ($this->c('chkKok10') === true) {
            $SqlText = $SqlText . ',顧客.代表者漢字 AS 顧客代表者漢字';
        }
        if ($this->c('chkKok11') === true) {
            $SqlText = $SqlText . ',顧客.代表者カナ AS 顧客代表者カナ';
        }
        if ($this->c('chkKok12') === true) {
            $SqlText = $SqlText . ',顧客.役職 AS 顧客役職';
        }
        if ($this->c('chkKok13') === true) {
            $SqlText = $SqlText . ',顧客.勤務先 AS 顧客勤務先';
        }
        if ($this->c('chkKok14') === true) {
            $SqlText = $SqlText . ',顧客.電話番号 AS 顧客電話番号';
        }
        if ($this->c('chkKok15') === true) {
            $SqlText = $SqlText . ',顧客.FAX AS 顧客FAX';
        }
        if ($this->c('chkKok16') === true) {
            $SqlText = $SqlText . ',顧客.留意区分 AS 顧客留意区分';
        }
        if ($this->c('chkKok17') === true) {
            $SqlText = $SqlText . ',顧客.担当者名 AS 顧客担当者名';
        }
        if ($this->c('chkKok18') === true) {
            $SqlText = $SqlText . ',顧客.音注意 AS 顧客音注意';
        }
        if ($this->c('chkKok19') === true) {
            $SqlText = $SqlText . ',顧客.市負担可 AS 顧客市負担可';
        }
        if ($this->c('chkKok20') === true) {
            $SqlText = $SqlText . ',顧客.収益団体 AS 顧客収益団体';
        }
        if ($this->c('chkKok21') === true) {
            $SqlText = $SqlText . ',顧客.減免率 AS 顧客減免率';
        }
        if ($this->c('chkKok22') === true) {
            $SqlText = $SqlText . ',顧客.減免理由 AS 顧客減免理由';
        }
        if ($this->c('chkKok23') === true) {
            $SqlText = $SqlText . ',顧客.顧客備考 AS 顧客顧客備考';
        }
        if ($this->c('chkKok24') === true) {
            $SqlText = $SqlText . ',顧客.照会対象外 AS 顧客照会対象外';
        }
        if ($this->c('chkKok25') === true) {
            $SqlText = $SqlText . ',顧客.事故コード AS 顧客事故コード';
        }
        if ($this->c('chkKok26') === true) {
            $SqlText = $SqlText . ',顧客.違反内容 AS 顧客違反内容';
        }
        if ($this->c('chkKokTan01') === true) {
            $SqlText = $SqlText . ',顧客.No AS 顧客No';
        }
        if ($this->c('chkKokTan02') === true) {
            $SqlText = $SqlText . ',顧客.連絡者名漢字 AS 顧客連絡者名漢字';
        }
        if ($this->c('chkKokTan03') === true) {
            $SqlText = $SqlText . ',顧客.連絡者名カナ AS 顧客連絡者名カナ';
        }
        if ($this->c('chkKokTan04') === true) {
            $SqlText = $SqlText . ',顧客.所属 AS 顧客所属';
        }
        if ($this->c('chkKokTan05') === true) {
            $SqlText = $SqlText . ',顧客.担当者電話番号 AS 顧客担当者電話番号';
        }
        if ($this->c('chkKokTan06') === true) {
            $SqlText = $SqlText . ',顧客.担当者FAX AS 顧客担当者FAX';
        }
        if ($this->c('chkKokTan07') === true) {
            $SqlText = $SqlText . ',顧客.携帯 AS 顧客携帯';
        }
        if ($this->c('chkKokTan08') === true) {
            $SqlText = $SqlText . ',顧客.メールアドレス１ AS 顧客メールアドレス１';
        }
        if ($this->c('chkKokTan09') === true) {
            $SqlText = $SqlText . ',顧客.メールアドレス２ AS 顧客メールアドレス２';
        }
    }
}

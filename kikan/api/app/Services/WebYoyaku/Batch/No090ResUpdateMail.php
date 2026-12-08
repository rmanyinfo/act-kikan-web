<?php

declare(strict_types=1);

namespace App\Services\WebYoyaku\Batch;

/**
 * No.90 Web予約基幹登録の「予約システム緊急連絡」メールの本文（現行 ResUpdateProc の DEF_BODY・DEF_BODY2・DEF_BODY3）
 *
 * 文は現行のまま（改行は CRLF）。現行は各行の終わりを空白で揃えていたが、印刷で見えないので行末の空白は省いた。
 * 宛先は .env の WEBYOYAKU_BATCH_MAIL_TO（現行 ini の ml1）。送るかどうかは WebMailer（WEBYOYAKU_MAIL_SEND）に従う。
 * 2026-12-09 ふるやさん了承「連携バッチ5本を Laravel コマンドにする」
 */
final class No090ResUpdateMail
{
    /** 件名（4 種類とも同じ。現行のまま） */
    public const SUBJECT = '予約システム緊急連絡';

    private const LINE = '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━';

    /** 採番に 2 回失敗した（現行 DEF_BODY） */
    public static function saibanError(string $webNo, int $staymd, string $timekb, ?string $shisetu, ?string $heya): string
    {
        $body = self::lines([
            self::LINE, '予約システム緊急連絡', self::LINE,
            '以下のWEB申込の予約登録に失敗しました。', '',
            'Web申込番号：@webmousikomi', '予約年月日：@yoyakuymd', '予約時間帯：@yoyakutime', '施設名：@shisetunm', '部屋名：@heyanm', '',
            '自動的に再登録を実行しますが、予約状況を確認してください。',
            '登録されていない場合は手動で予約登録してください。',
        ]);
        // 現行の staymd.ToString("0000年00月00日")
        $ymd = sprintf('%04d年%02d月%02d日', intdiv($staymd, 10000), intdiv($staymd, 100) % 100, $staymd % 100);
        $body = str_replace(['@webmousikomi', '@yoyakuymd', '@yoyakutime'], [$webNo, $ymd, $timekb], $body);
        // 施設名・部屋名はマスタに無ければ置き換えない（現行のまま）
        if ($shisetu !== null) {
            $body = str_replace('@shisetunm', $shisetu, $body);
        }
        if ($heya !== null) {
            $body = str_replace('@heyanm', $heya, $body);
        }

        return $body;
    }

    /** 空いていなくて NG にした（現行 DEF_BODY2。2024-09-05 追加） */
    public static function ng(string $webNo, string $kokkj, string $kokcd): string
    {
        return str_replace(['@webmousikomi', '@kokkj', '@kokcd'], [$webNo, $kokkj, $kokcd], self::lines([
            self::LINE, 'NG 発生警告', self::LINE, '',
            '下記の申込がステータス「ＮＧ」になりました。', '',
            'Web申込番号：@webmousikomi', 'お客様名   ：@kokkj', 'お客様番号 ：@kokcd', '', '',
            '申込が重複している可能性があるため確認してください。', '',
            'WEB申込の処理前に他の予約が登録された可能性があるため確認してください。', '',
            '確定またはキャンセル配信するまで「NG」が継続します。',
            '「受付手続中」に変更を要する場合は保守業者に連絡してください。',
        ]));
    }

    /** 予約状況に予約番号が無くてキャンセルできなかった（現行 DEF_BODY3。2025-02-25 追加） */
    public static function cancelError(string $webNo, string $kokcd, string $sisecd, string $heyacd, int $staymd, string $siyouh1, string $siyouh2): string
    {
        return str_replace(
            ['@webmousikomi', '@kokcd', '@SiseCd', '@Heyacd', '@StaYmd', '@Siyouh1', '@Siyouh2'],
            [$webNo, $kokcd, $sisecd, $heyacd, (string) $staymd, $siyouh1, $siyouh2],
            self::lines([
                self::LINE, '処理エラー発生警告', self::LINE, '',
                '下記の申込がキャンセル処理出来ませんでした。', '',
                'Web申込番号：@webmousikomi', 'お客様番号 ：@kokcd', '施設コード ：@SiseCd', '部屋コード ：@Heyacd',
                '利用日     ：@StaYmd', '利用時間帯1：@Siyouh1', '利用時間帯2：@Siyouh2', '', '',
                '申込ステータスと予約の状態を確認し、保守業者に連絡してください。',
            ]),
        );
    }

    /**
     * 基幹への登録は確定したが、Web予約 DB の確定に失敗した（Web版で足した。2 つの DB をまたいで 1 つの確定にはできないため）
     * 2026-12-09 ふるやさん了承（README の「変える」1：Web予約側で失敗したらログと管理者メールで知らせる）
     */
    public static function webKakuteiError(string $webNo, string $kokcd): string
    {
        return str_replace(['@webmousikomi', '@kokcd'], [$webNo, $kokcd], self::lines([
            self::LINE, '処理エラー発生警告', self::LINE, '',
            '下記の申込は基幹システムへの登録は済みましたが、Web予約側の更新に失敗しました。', '',
            'Web申込番号：@webmousikomi', 'お客様番号 ：@kokcd', '',
            '次の回の処理で、基幹システムに登録済みの予約番号をWeb予約側に書き直します。',
            '申込ステータスと予約の状態を確認し、保守業者に連絡してください。',
        ]));
    }

    /** 現行の「Web申込番号」（wentymd と 6 けたの wenthms をつないだもの） */
    public static function webNo(int $wentymd, int $wenthms): string
    {
        return $wentymd . sprintf('%06d', $wenthms);
    }

    /** @param list<string> $lines */
    private static function lines(array $lines): string
    {
        return implode("\r\n", $lines);
    }
}

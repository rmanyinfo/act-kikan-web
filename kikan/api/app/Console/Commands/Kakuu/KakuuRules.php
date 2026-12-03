<?php

declare(strict_types=1);

namespace App\Console\Commands\Kakuu;

/**
 * 架空データ化の置き換えの決まり（どの表のどの列を、どう置き換えるか）
 *
 *   ・件数・金額・日付・コード（顧客コード・予約番号など）・関連のキーは変えない（照合コマンドが同じ結果になるように）
 *   ・名前・カナ・番地以下の住所・電話・FAX・メール・自由記入（備考・メモなど）・パスワードを置き換える
 *   ・所属（rensyo）・役職（daiyak）も置き換える（メールや電話が書かれていることがあったため）
 *   ・郵便番号・都道府県（addr1）・市区町村（addr2）は残す（地域の集計のため。番地以下と名前が無いので個人は分からない）
 *   ・空・NULL は空・NULL のまま（「入っているか」で分かれる処理を変えないため）
 *   ・同じ元の値は、同じ架空の値になる（顧客マスタと予約の顧客名がそろう）。
 *     元の値から作るが、実行ごとの乱数（ソルト）を混ぜて捨てるので、架空の値から元の値は分からない
 *
 * 規則：
 *   org        団体・会社名（例：若葉企画１２）        orgkn:<列>  その列の架空名のカナ
 *   psn        人の名前（例：佐藤　花子）              psnkn:<列>  その列の架空名のカナ
 *   tel        電話・FAX（000-1234-5678）             mail        メール（test12345678@example.com）
 *   addr3      番地（架空町3丁目12-4）                 addr4       建物（テストビル2階）
 *   ev         催物名（若葉 定期演奏会）               rya:<列>    その列の架空名の先頭15文字（略称）
 *   txt:<文>   決まった文に置き換える                  nopass      パスワード（0 を並べたもの。使えない）
 *   oppass     オペレーターのログイン用（テスト用の共通パスワード。実行時に渡す）
 *
 * 2026-12-02 古屋さん依頼「架空データ化を計画だけでなく実行まで（ローカル18で）」
 */
final class KakuuRules
{
    /** @return array<string, array<string, string>> 表 => [列 => 規則]（actdb2026 用） */
    public static function main(): array
    {
        $ren = [];
        for ($i = 1; $i <= 5; $i++) {
            $ren += [
                "renkj_{$i}" => 'psn', "renkn_{$i}" => "psnkn:renkj_{$i}", "rensyo_{$i}" => 'txt:テスト所属',
                "rentel_{$i}" => 'tel', "renfax_{$i}" => 'tel', "renkei_{$i}" => 'tel',
                "mail1_{$i}" => 'mail', "mail2_{$i}" => 'mail',
            ];
        }
        $seikyu = ['seikj' => 'org', 'seikn' => 'orgkn:seikj', 'addr3' => 'addr3', 'addr4' => 'addr4', 'seitel' => 'tel', 'deltan' => 'psn'];

        return [
            'm_kokyaku' => [
                'kokkj' => 'org', 'kokkn' => 'orgkn:kokkj', 'kokrya' => 'rya:kokkj', 'addr3' => 'addr3', 'addr4' => 'addr4',
                'daikj' => 'psn', 'daikn' => 'psnkn:daikj', 'daiyak' => 'txt:テスト役職', 'daikin' => 'org', 'daitel' => 'tel', 'daifax' => 'tel',
            ] + $ren + ['biko' => 'txt:テスト備考', 'kenkn1' => 'txt:テスト件名', 'kenkn2' => 'txt:テスト件名'],
            'f_yoyakukyotu' => [
                'moyonm' => 'ev', 'moyorya' => 'rya:moyonm', 'kokkj' => 'org', 'kokkn' => 'orgkn:kokkj', 'kokrya' => 'rya:kokkj',
                'addr3' => 'addr3', 'addr4' => 'addr4', 'daikj' => 'psn', 'daikn' => 'psnkn:daikj', 'daiyak' => 'txt:テスト役職',
                'renkj' => 'psn', 'renkn' => 'psnkn:renkj', 'rensyo' => 'txt:テスト所属', 'rentel' => 'tel', 'renfax' => 'tel', 'renkei' => 'tel',
                'mail1' => 'mail', 'mail2' => 'mail', 'kenkn1' => 'txt:テスト件名', 'kenkn2' => 'txt:テスト件名',
                'biko1' => 'txt:テスト備考', 'biko2' => 'txt:テスト備考', 'biko3' => 'txt:テスト備考',
                'seikyubiko' => 'txt:テスト請求備考', 'memo' => 'txt:テストメモ', 'tokkijk' => 'txt:テスト特記事項',
            ],
            'f_mitumori' => [
                'moyonm' => 'ev', 'kokkj' => 'org', 'kokkn' => 'orgkn:kokkj', 'addr3' => 'addr3',
                'daikj' => 'psn', 'daikn' => 'psnkn:daikj', 'daiyak' => 'txt:テスト役職', 'daitel' => 'tel', 'daifax' => 'tel',
                'renkj' => 'psn', 'renkn' => 'psnkn:renkj', 'rensyo' => 'txt:テスト所属', 'rentel' => 'tel', 'renfax' => 'tel', 'renkei' => 'tel',
                'mail1' => 'mail', 'mail2' => 'mail', 'biko2' => 'txt:テスト備考', 'memo' => 'txt:テストメモ',
            ],
            'f_seikyu' => $seikyu,
            'f_seikyu_rireki' => $seikyu,
            'f_seikyujyusyo' => ['seikj' => 'org', 'seikn' => 'orgkn:seikj', 'addr3' => 'addr3', 'addr4' => 'addr4', 'seitel' => 'tel'],
            'f_tanto' => [
                'renkj' => 'psn', 'renkn' => 'psnkn:renkj', 'rensyo' => 'txt:テスト所属', 'rentel' => 'tel', 'renfax' => 'tel', 'renkei' => 'tel',
                'mail1' => 'mail', 'mail2' => 'mail',
            ],
            'f_supports' => [
                'kokkj' => 'org', 'kokkn' => 'orgkn:kokkj', 'addr3' => 'addr3', 'addr4' => 'addr4',
                'renkj' => 'psn', 'renkn' => 'psnkn:renkj', 'rentel' => 'tel', 'renfax' => 'tel', 'renkei' => 'tel',
                'mail1' => 'mail', 'biko' => 'txt:テスト備考', 'kakbiko' => 'txt:テスト備考',
            ],
            'f_cancelmati' => ['kokkj' => 'org', 'renkj' => 'psn', 'rentel' => 'tel'],
            'f_sonotashiyoryo' => ['kokkj' => 'org'],
            'w_genmenmeisai' => ['kokkj' => 'org', 'daikj' => 'psn'],
            'w_bihingenmenmeisai' => ['kokkj' => 'org', 'daikj' => 'psn'],
            'web_kokyaku' => ['kokkj' => 'org', 'kokkn' => 'orgkn:kokkj', 'mail1_1' => 'mail', 'daitel' => 'tel', 'pass' => 'nopass'],
            'f_yoyakusyosai' => [
                'subnm1' => 'txt:テスト副題', 'subnm2' => 'txt:テスト副題', 'uchinm1' => 'txt:テスト内訳', 'uchinm2' => 'txt:テスト内訳',
                'biko' => 'txt:テスト備考', 'gyonm' => 'txt:テスト業者',
                'saihsk' => 'txt:テスト補足', 'timehsk' => 'txt:テスト補足', 'eizohsk' => 'txt:テスト補足', 'cablehsk' => 'txt:テスト補足',
                'mochihsk' => 'txt:テスト補足', 'eathsk' => 'txt:テスト補足', 'bupphsk' => 'txt:テスト補足', 'nimohsk' => 'txt:テスト補足',
            ],
            'f_yoyakujyokyo' => [
                'kbiko1' => 'txt:テスト規制備考', 'kbiko2' => 'txt:テスト規制備考', 'kbiko3' => 'txt:テスト規制備考',
                'o_kbiko1' => 'txt:テスト規制備考', 'o_kbiko2' => 'txt:テスト規制備考', 'o_kbiko3' => 'txt:テスト規制備考',
            ],
            'f_yoyakubiko' => ['biko' => 'txt:テスト備考'],
            // 取消の入金は備考に元の入金番号を書くので、番号だけの値は残す（txtno。2026-12-02 照合の結果から）
            'f_nyukin' => ['biko' => 'txtno:テスト備考'],
            'f_ihan' => ['biko' => 'txt:テスト備考', 'entname' => 'psn', 'updname' => 'psn'],
            'f_memo' => ['memo1' => 'txt:テストメモ', 'memo2' => 'txt:テストメモ', 'memo3' => 'txt:テストメモ'],
            'f_memorireki' => ['memo1' => 'txt:テストメモ', 'memo2' => 'txt:テストメモ', 'memo3' => 'txt:テストメモ'],
            'f_mitumorisyo' => ['biko' => 'txt:テスト備考'],
            'f_seikyumeisai' => ['biko' => 'txt:テスト備考'],
            'f_seikyumeisai_rireki' => ['biko' => 'txt:テスト備考'],
            'm_unyojyoken' => [
                'sichkj' => 'psn', 'sichkn' => 'psnkn:sichkj', 'rijikj' => 'psn', 'rijikn' => 'psnkn:rijikj', 'renkj' => 'psn',
                'kinnm1' => 'txt:テスト銀行', 'sitenm1' => 'txt:テスト支店', 'kouzkj1' => 'org', 'kouzkn1' => 'orgkn:kouzkj1',
            ],
            // オペレーター（職員）だけ。ほかの種類の nihong・pass は職員の情報ではない（使用目的・単価などの値）ので変えない
            // 退職した担当者は名前の先頭に「*」が付く（施設予約などの担当者コンボがこれで外す）ので、印は残す（psnstar。2026-12-03）
            'm_code#OPECD' => ['nihong' => 'psnstar', 'eisukn' => 'psnkn:nihong', 'pass' => 'oppass'],
        ];
    }

    /** @return array<string, array<string, string>> web_actdb2022 用 */
    public static function web(): array
    {
        return [
            'web_kokyaku' => ['kokkj' => 'org', 'kokkn' => 'orgkn:kokkj', 'mail1_1' => 'mail', 'daitel' => 'tel', 'pass' => 'nopass'],
            'web_mousikomi' => [
                'kokkj' => 'org', 'kokkn' => 'orgkn:kokkj', 'mail1' => 'mail', 'mail2' => 'mail', 'daitel' => 'tel',
                'ename' => 'ev', 'pname' => 'txt:テスト出演者', 'detailtxt' => 'txt:テスト詳細', 'memo' => 'txt:テストメモ',
            ],
            'tbl_manage' => ['pass' => 'nopass'],
        ];
    }

    /** 表の名前と、行の絞り込み（m_code#OPECD → m_code / cdsyu='OPECD'） */
    public static function target(string $key): array
    {
        if (str_contains($key, '#')) {
            [$t, $cd] = explode('#', $key, 2);

            return [$t, "cdsyu = '" . $cd . "'"];
        }

        return [$key, ''];
    }

    /**
     * 置き換えずに残す値（個人の情報ではない、システムが入れる決まった値）。
     *   確定・預り金の処理が作るダミー予約の催物名・件名。画面や照合がこの値で見分けているので変えない（2026-12-02）
     */
    public const KEEP_VALUES = ['サポートサービス確定', 'サポートサービス支払', '別紙のとおり', '月極駐車場', '預り金', 'サポートサービスアズカリキン', 'ベッシノトオリ'];

    /** 記号・空白だけの値（「/」「・」「全角の空白」など、空の代わりに入れているもの）も残す */
    public const KEEP_RE = '^[[:space:]　・/／.．,，:：\-－ー_＿*＊]*$';

    /** SQL：その値を残すか（空・NULL・記号だけ・決まった値） */
    public static function keepSql(string $e): string
    {
        $in = implode(',', array_map(fn ($v) => "'$v'", self::KEEP_VALUES));

        return "($e is null or $e ~ '" . self::KEEP_RE . "' or btrim($e) in ($in))";
    }

    // ---- 架空の値の材料（作り物の語。実在の顧客・職員とは関係ない） ----
    public const ORG1 = [
        ['青空', 'アオゾラ'], ['若葉', 'ワカバ'], ['朝日', 'アサヒ'], ['白山', 'ハクサン'], ['桜台', 'サクラダイ'], ['緑町', 'ミドリチョウ'],
        ['大川', 'オオカワ'], ['星野', 'ホシノ'], ['光風', 'コウフウ'], ['東山', 'ヒガシヤマ'], ['西浜', 'ニシハマ'], ['北原', 'キタハラ'],
        ['南台', 'ミナミダイ'], ['花園', 'ハナゾノ'], ['松風', 'マツカゼ'], ['竹林', 'チクリン'], ['梅里', 'ウメサト'], ['春日', 'カスガ'],
        ['秋桜', 'コスモス'], ['夏海', 'ナツミ'], ['冬木', 'フユキ'], ['山吹', 'ヤマブキ'], ['若草', 'ワカクサ'], ['銀河', 'ギンガ'],
        ['虹色', 'ニジイロ'], ['青葉', 'アオバ'], ['清流', 'セイリュウ'], ['港南', 'コウナン'], ['富士見', 'フジミ'], ['和光', 'ワコウ'],
    ];
    public const ORG2 = [
        ['企画', 'キカク'], ['音楽会', 'オンガクカイ'], ['合唱団', 'ガッショウダン'], ['商事', 'ショウジ'], ['工業', 'コウギョウ'],
        ['研究会', 'ケンキュウカイ'], ['協会', 'キョウカイ'], ['学園', 'ガクエン'], ['舞踊団', 'ブヨウダン'], ['実行委員会', 'ジッコウイインカイ'],
        ['クラブ', 'クラブ'], ['吹奏楽団', 'スイソウガクダン'], ['産業', 'サンギョウ'], ['同好会', 'ドウコウカイ'],
    ];
    public const SEI = [
        ['佐藤', 'サトウ'], ['鈴木', 'スズキ'], ['高橋', 'タカハシ'], ['田中', 'タナカ'], ['伊藤', 'イトウ'], ['渡辺', 'ワタナベ'],
        ['山本', 'ヤマモト'], ['中村', 'ナカムラ'], ['小林', 'コバヤシ'], ['加藤', 'カトウ'], ['吉田', 'ヨシダ'], ['山田', 'ヤマダ'],
        ['佐々木', 'ササキ'], ['山口', 'ヤマグチ'], ['松本', 'マツモト'], ['井上', 'イノウエ'], ['木村', 'キムラ'], ['林', 'ハヤシ'],
        ['斎藤', 'サイトウ'], ['清水', 'シミズ'], ['山崎', 'ヤマザキ'], ['森', 'モリ'], ['池田', 'イケダ'], ['橋本', 'ハシモト'],
    ];
    public const MEI = [
        ['太郎', 'タロウ'], ['花子', 'ハナコ'], ['一郎', 'イチロウ'], ['次郎', 'ジロウ'], ['美咲', 'ミサキ'], ['健太', 'ケンタ'],
        ['由美', 'ユミ'], ['翔', 'ショウ'], ['さくら', 'サクラ'], ['大輔', 'ダイスケ'], ['陽子', 'ヨウコ'], ['誠', 'マコト'],
        ['恵', 'メグミ'], ['直樹', 'ナオキ'], ['智子', 'トモコ'], ['拓也', 'タクヤ'], ['彩', 'アヤ'], ['隆', 'タカシ'],
    ];
    public const EV = ['定期演奏会', '発表会', '研修会', '説明会', '講演会', '展示会', '総会', 'セミナー', '記念式典', '交流会', 'コンサート', '公演'];
}

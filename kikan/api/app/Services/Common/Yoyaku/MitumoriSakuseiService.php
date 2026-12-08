<?php

declare(strict_types=1);

namespace App\Services\Common\Yoyaku;

use App\Repositories\Common\Yoyaku\MitumoriSakuseiRepository;

/**
 * 見積作成（現行 btnPrtMitumori_Click の SetMitumoriTable：No.8 施設予約・No.16 見積のみ登録）
 *
 *   ① 見積番号の採番（現行 MitumoriSaiban：m_saibankanri の MITUNO を 1 つ進める）
 *   ② 予約共通・予約詳細を読み、MitumoriSakusei で見積・見積明細・見積書を組み立てて書く
 *
 * 現行は採番を別のトランザクションで確定し、見積・明細・見積書を 1 行ずつ別に書いていた（途中で止まると、そこまでが残る）。
 * Web版は採番から書き込みまでを 1 つのトランザクションにした（止まったら何も残らない。採番も戻る）。
 * 現行で書けなかった見積書の行（数値の列に小数・空、文字の列に長すぎる値）は、現行と同じく書かずに「データの追加に失敗しました」を返す。
 * 現行は見積書の文字に「'」があると SQL が壊れて書けなかった。Web版はそのまま書く。
 * 2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」
 */
class MitumoriSakuseiService
{
    public function __construct(private readonly MitumoriSakuseiRepository $repo)
    {
    }

    /**
     * @param string $yoyano 予約番号（7 けた）
     * @return array{ok: bool, mitubn: int, messages: list<array{title: string, message: string}>}
     */
    public function sakusei(string $yoyano, string $variant, int $today): array
    {
        $fail = static fn (array $msgs): array => ['ok' => false, 'mitubn' => 0, 'messages' => [...$msgs, MitumoriSakusei::msg('見積データ作成に失敗しました。')]];
        if (preg_match('/^\d{7}$/', $yoyano) !== 1) {
            return $fail([]);
        }
        $ynendo = (int) substr($yoyano, 0, 2);
        $yrenbn = (int) substr($yoyano, 2, 5);
        try {
            return $this->repo->tx(function () use ($ynendo, $yrenbn, $variant, $today) {
                // 見積番号採番
                $s = $this->repo->saibanLock();
                if ($s === null) {
                    throw new MitumoriSakuseiStop([['title' => '採番エラー', 'message' => '採番情報が見つかりません。'], MitumoriSakusei::msg('見積番号の採番に失敗しました。')]);
                }
                $mitubn = $s['newno'] + 1;
                if ($s['maxno'] < $mitubn) {
                    throw new MitumoriSakuseiStop([['title' => '採番エラー', 'message' => "採番が最大値を超えました。\n管理者へ連絡してください。"], MitumoriSakusei::msg('見積番号の採番に失敗しました。')]);
                }
                $this->repo->saibanUpdate($mitubn, $today);

                $kyotu = $this->repo->kyotu($ynendo, $yrenbn);
                if ($kyotu === null) {
                    throw new MitumoriSakuseiStop([MitumoriSakusei::msg('予約情報が見つかりませんでした。')]);
                }
                $b = new MitumoriSakusei($this->repo->sources($ynendo, $yrenbn), $variant);
                $built = $b->build($mitubn, $kyotu, $this->repo->syosaiList($ynendo, $yrenbn), $this->repo->ssOnly($ynendo, $yrenbn), $today);

                $messages = $b->messages;
                $insErr = ['title' => '追加エラー', 'message' => 'データの追加に失敗しました'];
                if (! $this->repo->insertRow('f_mitumori', $built['mitu'])) {
                    throw new MitumoriSakuseiStop([$insErr]);
                }
                foreach ($built['mei'] as $r) {
                    if (! $this->repo->insertRow('f_mitumorimeisai', $r)) {
                        $messages[] = $insErr;
                    }
                }
                foreach ($built['syo'] as $r) {
                    if (! $this->repo->insertRow('f_mitumorisyo', $r)) {
                        $messages[] = $insErr;
                    }
                }

                return ['ok' => true, 'mitubn' => $mitubn, 'messages' => $messages];
            });
        } catch (MitumoriSakuseiStop $e) {
            return $fail($e->messages);
        }
    }
}

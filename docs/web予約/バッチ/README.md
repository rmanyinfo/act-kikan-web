# Web予約の連携バッチ（基幹 ⇔ Web予約）

<!-- 接続先・パスワード・メールアドレス・暗号の鍵は書かない -->

2026-12-08 依頼「連携バッチ5本は、まず VB ソースを読んで『何をしているか・読む/書くテーブル・起動のされ方』を 1 本ずつ短くまとめ、Laravel コマンド化の案を書く（実装はふるやさんの了承後）」。

現行ソースの場所：`☆20261126基幹Web移行資料\基幹ソース\act2026ソース.zip` の `act2026ソース/Web管理バッチ他/`（`Backup/`・日付付きフォルダは修正前の控え）。

## 一覧

| No | 名前（exe） | 何をする | 向き | メモ |
|---|---|---|---|---|
| 90 | Web予約基幹登録（ResUpdateProc） | Web の申込・キャンセルの指示を基幹の予約に入れる。空いていなければ NG＋メール | Web → 基幹 | [No090](No090_Web予約基幹登録.md) |
| 91 | 空き状況更新（ResInfCnvProc） | 直前割引の空き室数（明日〜7 日分）を基幹の予約状況から作り直す | 基幹 → Web | [No091](No091_空き状況更新.md) |
| 92 | 空き状況前後更新（ResInfCnvBAProc） | 空き室数を 1 日ずらす（今日以前を消し、7 日後を足す） | 基幹 → Web | [No092](No092_空き状況前後更新.md) |
| 93 | 顧客同期（CusSyncProg） | 基幹の顧客を Web予約の会員に足す・直す・消す | 基幹 → Web | [No093](No093_顧客同期.md) |
| 21 | 直前割引予約管理（actcity） | 職員用の画面。空き室数を手で直す・会員を直す。No.91 を起動する | － | [No021](No021_直前割引予約管理.md) |

### 5 本に共通すること

- どれも「画面が出て、すぐ 1 回処理して終わる」exe（actcity だけは普通の画面）。引数は無い。接続先は exe の横の ini（`db1`＝基幹、`db2`＝Web予約）。
- **何時・何分おきに動かしているかはソースに無い**（サーバーのタスクスケジューラで決めているはず）。本番サーバーのタスクの設定を見せてもらう必要がある。
- トランザクションがほぼ無く、エラーは何も言わずに終わる（`On Error GoTo`）。
- Npgsql 2.0 のため、新しい PostgreSQL（MD5 以外の認証）にはそのままつながらない（`docs/記録/抜け漏れ調査_20261204.md`）。また No.91 の SQL は PostgreSQL 15 以降で文法エラーになる（No091 のメモ）。**つまり、DB を新しくすると現行の exe のままでは動かない。**

## 作ったもの（2026-12-09）

2026-12-09 ふるやさん「続きやってください」→ 12/8 の案（下の「Laravel コマンド化の案」。「変える」1〜6 も了承済み）のとおり作った。

| No | コマンド | 処理（Service） | DB の読み書き（Repository） | SQL |
|---|---|---|---|---|
| 90 | `php artisan webyoyaku:no090-res-update [--dry-run]` | `Services/WebYoyaku/Batch/No090ResUpdateService.php`（メールの文は `No090ResUpdateMail.php`） | `Repositories/WebYoyaku/Batch/No090ResUpdateWebRepository.php`・`…KikanRepository.php` | `resources/sql/WebYoyaku/Batch/No090/` |
| 91 | `php artisan webyoyaku:no091-akisuu-rebuild [--dry-run] [--date=YYYYMMDD]` | `No091_092AkisuuService.php` の `rebuild` | `No091_092AkisuuWebRepository.php`・`…KikanRepository.php` | `…/Batch/No091_092/` |
| 92 | `php artisan webyoyaku:no092-akisuu-shift [--dry-run] [--date=YYYYMMDD]` | 同じ Service の `shift` | 同上 | 同上 |
| 93 | `php artisan webyoyaku:no093-kokyaku-sync [--dry-run]` | `No093KokyakuSyncService.php` | `No093KokyakuSyncWebRepository.php`・`…KikanRepository.php` | `…/Batch/No093/` |
| 21 | 画面は 2026-12-10 に `/manage/chokuzen/` へ移した（`docs/web予約/画面/No021_直前割引予約管理.md`）。「現在数で更新」＝ No.91 を `BatchRunner` から `No091_092AkisuuService::rebuild` で呼ぶ（同じロック・ログ） | － | － | － |

- コマンドの入口は `app/Console/Commands/WebYoyaku/`（共通の型 `WebYoyakuBatchCommand.php`）。重ねて動かさない・dry-run・書き込みの許可・ログは `Services/WebYoyaku/Batch/BatchRunner.php`・`BatchLog.php`。
- ロックの名前：No.90＝`no090`、No.91・92＝`akisuu`（同じ表を作るので共通）、No.93＝`no093`。前の回が動いていれば「前の回がまだ終わっていない」とログに書いて何もしない。
- ログ：`kikan/api/storage/logs/webyoyaku_batch-YYYYMMDD.log`（件数・書いた中身・エラー）。メールは `webyoyaku_mail-YYYYMMDD.log`（`WEBYOYAKU_MAIL_SEND=false` の間は送らずにログだけ）。
- `.env` に足したもの：`WEBYOYAKU_BATCH_MAIL_TO`（No.90 のメールの宛先＝現行 ini の `ml1`。空なら `WEBYOYAKU_ADMIN_PRINT_EMAIL`）・`WEBYOYAKU_BATCH_SCHEDULE`（既定 false）。
- 定時：`kikan/api/routes/console.php`（`WEBYOYAKU_BATCH_SCHEDULE=true` のときだけ載る。時刻は `.env` で変えられる。下の表）。サーバーへの登録は `deploy/server/1_設定用/定時バッチ登録.bat`（**用意だけ。まだ登録していない**）。


### 定時の時刻の設定（`.env`。2026-12-10 ふるやさん「.env で変えられるように」）

書かなければ既定（今の仮の時刻）。本番の時刻と No.93（CusSyncProg）が今も動いているかは**太田さん回答待ち**（確認事項 Excel「Web予約用」W-1・W-2）。分かったら `shared\.env` に書いて「2_困ったとき\設定だけ反映.bat」で効く（プログラムの直しは要らない）。

| 設定 | 既定 | 中身 |
|---|---|---|
| `WEBYOYAKU_BATCH_NO090_EVERY_MIN` | `5` | No.90 を何分おきに動かすか（1〜59。60 を割り切れる数がよい。範囲の外なら 5） |
| `WEBYOYAKU_BATCH_NO092_AT` | `00:05` | No.92（1 日ずらす）を毎日動かす時刻（HH:MM） |
| `WEBYOYAKU_BATCH_NO091_AT` | `00:10` | No.91（作り直す）を毎日動かす時刻。**No.92 より後にする** |
| `WEBYOYAKU_BATCH_NO093_AT` | `01:00` | No.93（顧客同期）を毎日動かす時刻 |
| `WEBYOYAKU_BATCH_NO093_ENABLED` | `true` | No.93 を載せるか（現行で動いていなければ `false`） |

- どれも `WEBYOYAKU_BATCH_SCHEDULE=true` のときだけ意味がある（NASB は false の決まり）。
- 時刻の形が正しくない（例 `25:00`）ときは、その 1 本だけ既定の時刻に戻す（スケジュール全体は止めない）。
- 効いているかは `php artisan schedule:list` で見られる（`WEBYOYAKU_BATCH_SCHEDULE=true` のとき）。

### 作るときに決めたこと（仮決め・案から細かくしたところ）

1. No.90 のトランザクションは「Web予約 DB の中で基幹 DB」を張る。基幹を確定 → Web予約を確定。Web予約の確定だけ失敗したら、ログと「処理エラー発生警告」メール（Web版で足した文）。**次の回は、同じ Web 申込（Web 登録日時・顧客）の予約共通（`webflg=1`）が基幹にあれば、基幹には書かず Web予約側に予約番号を書くだけにする**（二重登録の防止。Web版で足した）。
2. No.90 で途中のエラー・採番の 2 回失敗があったら、その指示は全部戻し、**この回の残りは次の回に回す**（後の申込が先に部屋を取らないように。採番は現行も同じ）。
3. No.90 の採番は基幹 Web と同じ `ShisetuShinkiService::saiban`（FOR UPDATE）。最大値を超えたときなども「失敗」として 1 秒後にもう 1 回。
4. 申込の区分は `wno` の順に見る（現行は並び指定なし）。キャンセルの予約番号は割り算で年度・連番に分ける（現行は文字の頭 2 けた）。
5. 申込が見つからない指示は、現行と同じく処理済みにしない（毎回ログに WARN が出る）。
6. No.93 の差（足す・上書き・消す）は PHP で出す（比べ方は現行の SQL と同じ。NULL の項目は「違う」にしない）。基幹 DB の写し（`web_kokyaku`）は現行どおり作り直す。
7. メールの本文は現行のまま（行末の空白だけ省いた）。宛先が空なら送らずに WARN。
8. dry-run は書かないので、同じ回の前の申込で埋まる区分も「空いている」と出る（ログに注意書きを出す）。

### 確かめたこと（2026-12-09、架空データ actdb2026_kakuu・web_actdb2022_kakuu）

- 4 本とも `--dry-run` で動く（No.90 は未処理の指示 101 件、No.93 は足す 68・上書き 37・消す 1）。`WEBYOYAKU_ALLOW_WRITE=false` なら `--dry-run` なしでも書かない。`--date` の形の誤りはエラー。ロック中は何もしない。
- 書き込みありの動き：2 つの DB を外側のトランザクションで包んで動かし、最後にロールバック（31 項目 OK）。
  - No.93：写しが会員の数と同じ・差の数が現行の SQL（写しと JOIN）と同じ・2 回目は足す/消す 0・足した会員のパスワードは空。
  - No.91：7 行・空き数が現行の 3 本の SQL と同じ・未処理の直前割引があると何もしない。No.92：今日以前が消え 7 日後が足され、手で直した数はそのまま。
  - No.90：既存の未処理 101 件＋作った申込（同じ申込で空き 2 区分・同じ所の重複 1 区分・続けてキャンセル）→ 予約共通（段階 1・Web フラグ 1・最大枝番 2）・予約詳細 2 行・予約状況（予約番号・枝番・`*`）・重複の区分は NG・キャン中／取消・採番が進む・申込に年度 4 けたと連番・全指示が処理済み・2 回目は 0 件・同じ申込の指示 0 が再び来ても基幹に足さない・予約番号の無いキャンセルはメール。
  - ロールバック後、未処理の指示 101 件・採番・写し・空き室数が元のまま。
- 確かめていないこと：Web予約側の確定だけが失敗する場合（わざと起こせない）・実際のメール送信・サーバーでの schedule:run。

## （将来）本番切替時の手順（要点）

> 12/9 ふるやさん：本番には上げない。NASB はテストサーバー。今は NASB（`WEBYOYAKU_BATCH_SCHEDULE=false`。定時では動かさず、手で `--dry-run` だけ）に載せるところまで（`docs/サーバー配置手順.md` の 9-4.）。以下は本番に上げると決まったときの手順。

1. 先に決めること（下の「先に決めること」1・2）：現行の 4 本の動く時刻（No.93 は今も動いているか）→ `.env` の `WEBYOYAKU_BATCH_NO09x_*` に書く（上の「定時の時刻の設定」）。メールの宛先（`WEBYOYAKU_BATCH_MAIL_TO`）。
2. サーバーの `shared\.env`：`WEBYOYAKU_ALLOW_WRITE=true`・`WEBYOYAKU_MAIL_SEND=true`（と `MAIL_*`）・`WEBYOYAKU_BATCH_MAIL_TO`・`WEB_DB_*`（本物の Web予約 DB。act_app に書き込みの権限が要る）。
3. 切り替えの前に、サーバーで 4 本を `--dry-run` で動かし、ログ（`webyoyaku_batch-YYYYMMDD.log`）の件数が変でないか見る。
4. **現行の exe のタスク（ResUpdateProc・ResInfCnvProc・ResInfCnvBAProc・CusSyncProg）を止める**（両方が動くと No.90 が二重に登録する）。actcity の「現在数で更新」も使わないよう伝える（exe の No.91 が動くため）。
5. `.env` に `WEBYOYAKU_BATCH_SCHEDULE=true` → env 反映 → `1_設定用\定時バッチ登録.bat`（管理者）。
6. 最初の日はログを見る（No.90 は 5 分おきに件数が出る）。戻すとき：タスク `ActKikanWebSchedule` を無効にして、現行の exe のタスクを戻す。

## Laravel コマンド化の案（12/8。12/9 に上のとおり作った）

### 置き方（開発ルール 2 章に合わせる）

| 種類 | 置き場所 |
|---|---|
| コマンド（入口。引数を受けて Service を呼ぶだけ） | `kikan/api/app/Console/Commands/WebYoyaku/No090ResUpdate.php` など |
| 処理 | `kikan/api/app/Services/WebYoyaku/Batch/No090ResUpdateService.php`・`No091_092AkisuuService.php`・`No093KokyakuSyncService.php` |
| DB の読み書き | `kikan/api/app/Repositories/WebYoyaku/Batch/…Repository.php` |
| SQL | `kikan/api/resources/sql/WebYoyaku/Batch/`（現行の SQL を名前付きバインドにして写す） |

| No | コマンド | 主な引数 |
|---|---|---|
| 90 | `php artisan webyoyaku:no090-res-update` | `--dry-run`（読むだけ。何をするかを出す） |
| 91 | `php artisan webyoyaku:no091-akisuu-rebuild` | `--dry-run` |
| 92 | `php artisan webyoyaku:no092-akisuu-shift` | `--dry-run`・`--date=YYYYMMDD`（確かめる用に「今日」を変える） |
| 93 | `php artisan webyoyaku:no093-kokyaku-sync` | `--dry-run` |

No.91 と 92 は同じ表（`web_akisuu`）の作り方違いなので、Service は 1 つにまとめる。

### 動き（現行と同じにする所・変える所）

**同じにする**：読む条件・書く値・順番・メールの件名と本文・時間帯（Z／A／P／N）の扱い・空き数の数え方（施設 21・部屋 3001〜3005）・`web_siji` の顧客 CD の形。

**変える（仮決め。了承をもらいたい所）**

1. **トランザクション**：申込 1 件（指示 1 件）ごとに、基幹 DB と Web予約 DB の両方でトランザクションを張る。基幹を書いて確定 → Web予約を書いて確定。Web予約側で失敗したら、ログと管理者メールで知らせる（2 つの DB をまたいで 1 つにはできないため）。No.91・92・93 は 1 回分を 1 つのトランザクションにする（途中で落ちて `web_akisuu` が空、をなくす）。
2. **採番**：基幹 Web の新規予約と同じ採番の部品（`No005` の採番）を使う。基幹 Web と同時に動いても同じ番号にならないように。
3. **処理済みにする指示**：現行の「何番目の申込か」の番号ではなく、処理した指示そのものを済みにする（No090 のくせ 2。現行のままだと別の指示に済みが付くことがある）。
4. **SQL はすべてバインド**（No.91 の文法エラーもこれで消える）。
5. **重ねて動かない**：同じコマンドが前の回の途中なら、今回は何もしないで終わる（Laravel のロック）。
6. **エラーを残す**：ログ（`storage/logs/webyoyaku_batch-YYYYMMDD.log`）に、何件見て何件入れたか・エラーを書く。No.90 はエラー時に管理者メール（現行の「予約システム緊急連絡」と同じ）。

### 安全のための決まり

- 書き込みは `WEBYOYAKU_ALLOW_WRITE=true` のときだけ（今の Web予約の API と同じ。基幹 DB への書き込みも、このバッチではこの設定に従う）。`false` のときは `--dry-run` と同じ動き。
- メールは `WebMailer`（`WEBYOYAKU_MAIL_SEND=true` のときだけ送る。それ以外はログ）。宛先（現行は ini の `ml1`。プリンターのメール印刷あて）は `.env` に新しく持つ（研修交流センター申込の印刷あて `WEBYOYAKU_ADMIN_PRINT_EMAIL` と同じでよいかは要確認）。
- 確かめ方：架空データ（`web_actdb2022_kakuu` と基幹の写し）で、トランザクションの中で動かして戻す。現行の exe を同じデータで動かした結果と、書いた行を比べる（できれば）。

### 動かし方（サーバー）

- Laravel のスケジュール（`routes/console.php`）に 4 本の時刻を書き、サーバーのタスクスケジューラには `php artisan schedule:run` を 1 分おきに 1 つだけ登録する（今の PHP 常駐タスクと同じ作り方。`deploy/server/1_設定用/` に bat を足す）。
- 時刻・間隔は**現行のタスクスケジューラの設定に合わせる**（要確認）。分かるまでの仮：No.90 は 5 分おき、No.92 は毎日 0:05、No.91 は毎日 0:10（92 のあと）、No.93 は毎日 1 回（`routes/console.php` は 1:00 にした）。
- actcity の「現在数で更新」は、Web管理（MN）に画面を作るときに API から No.91 を呼ぶ（actcity を画面ごと移すかは確認事項 57 の C）。

### 先に決めること・確かめること

1. 本番サーバーのタスクスケジューラで、4 本が何時・何分おきに動いているか（No.93 は今も動いているか）。
2. 切り替えの順番：新しいコマンドを動かす日に、現行の exe のタスクを止める（両方が動くと二重に登録される）。
3. 上の「変える」1〜6 でよいか。
4. Web予約 DB を当面別のまま使うか（棚卸しの決めること 2）。同じ DB にまとめるなら No.93 の写しの表は要らなくなる。

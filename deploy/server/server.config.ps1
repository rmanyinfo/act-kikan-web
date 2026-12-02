# ============================================================
#  社内サーバー（NASB）用の設定。サーバーの E:\act-kikan\ に置き、他の ps1 から読み込む。
#  サーバーに合わせて、ここだけ書き換える。パスワードは書かない（DB のパスワードは shared\.env にだけ書く）。
#  サーバー更新.bat はこのファイルを上書きしない（最初の1回だけ写す）。
#
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
#    NASB の調査結果に合わせて作り直し：Node・Composer・Git はサーバーに入れない。
#    ふるやさんの PC で作ったリリース zip（ビルド済みの画面と vendor 入り）を置いて更新する。
#    既存の Apache（80/443）・C:\php には触らない。別フォルダの PHP 8.5 で、別ポートで配信する。
# ============================================================

# この Web 版の置き場所（このファイルがあるフォルダ。ふつうは E:\act-kikan）
$BASE = $PSScriptRoot

# Web 版専用の PHP 8.5（既存の C:\php とは別。ZIP を展開して置く）
$PHP = Join-Path $BASE 'php\php.exe'

# 配信のポート（80・443 は既存の Apache が使っている）
$PORT = 8081

# 常駐させるタスクの名前（常駐登録.bat で登録する名前）
$TASK_NAME = 'ActKikanWeb'

# DB の準備ができたか。架空データ版の DB を置くまでは $false（DB への接続の確認を飛ばす）
$DB_READY = $false

# ============================================================
#  以下は触らなくて大丈夫です
# ============================================================
$INCOMING = Join-Path $BASE 'incoming'    # リリース zip を置くところ
$RELEASES = Join-Path $BASE 'releases'    # zip を展開したもの（版ごとのフォルダ。古い版も残す）
$CURRENT  = Join-Path $BASE 'current'     # いま配信している版（releases の中の1つを指すジャンクション）
$SHARED   = Join-Path $BASE 'shared'      # 版をまたいで使うもの（.env）
$ENV_FILE = Join-Path $SHARED '.env'
$LOG_DIR  = Join-Path $BASE 'log'

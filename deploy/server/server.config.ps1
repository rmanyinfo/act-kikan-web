# ============================================================
#  社内サーバー（NASB）用の設定。サーバーの E:\act-kikan\ に置き、他の ps1 から読み込む。
#  サーバーに合わせて、ここだけ書き換える。パスワードは書かない（DB のパスワードは shared\.env にだけ書く）。
#  サーバー更新.bat はこのファイルを上書きしない（最初の1回だけ写す）。
#
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
#    NASB の調査結果に合わせて作り直し：Node・Composer・Git はサーバーに入れない。
#    ふるやさんの PC で作ったリリース zip（ビルド済みの画面と vendor 入り）を置いて更新する。
#    既存の Apache（既存のテスト用 Web 予約サイトなど）・C:\php・C:\php8.4.28・C:\php8.5.13・htdocs には一切触らない。
#    E:\act-kikan\php に Web 版専用の PHP 8.5 を置き、組み込みサーバーで 8081 番に常駐させる（2026-12-02 ふるやさん決定）。
# ============================================================

# この Web 版の置き場所（このファイルがあるフォルダ。ふつうは E:\act-kikan）
$BASE = $PSScriptRoot

# Web 版専用の PHP 8.5（既存の C:\php・C:\php8.4.28・C:\php8.5.13 とは別。NTS の ZIP を展開して置く）
$PHP = Join-Path $BASE 'php\php.exe'

# 配信のポート（既存の Apache に Listen を足す。80・443 は既存のサイトが使っている）
$PORT = 8081

# 配信の方式：'builtin'（PHP の組み込みサーバーを 8081 で常駐。今の方式）。
#   2026-12-02 ふるやさん決定：NASB の Apache は既存のテスト用 Web 予約サイトなどを配信しているので触らない。'apache' の方式は使わない（道具は deploy\unused）
$SERVE_MODE = 'builtin'

# 既存の Apache（'builtin' の方式では使わない。初回確認で触っていないことを見るためだけに使う）
$APACHE_ROOT = 'C:\Apache24'
$APACHE_SERVICE = 'Apache2.4'

# Web 版を開いてよい社内 LAN の範囲（Apache の Require ip とファイアウォールに使う）
$LAN = '192.168.11.0/24'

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
$PHP_CGI  = Join-Path (Split-Path $PHP) 'php-cgi.exe'
$HTTPD    = Join-Path $APACHE_ROOT 'bin\httpd.exe'
$HTTPD_CONF = Join-Path $APACHE_ROOT 'conf\httpd.conf'
$ACT_CONF = Join-Path $APACHE_ROOT 'conf\extra\httpd-act-kikan.conf'
$ACT_INCLUDE = 'Include conf/extra/httpd-act-kikan.conf'

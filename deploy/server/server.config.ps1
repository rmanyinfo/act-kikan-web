# ============================================================
#  社内サーバー（NASB）用の設定。サーバーの E:\act-kikan\ に置き、他の ps1 から読み込む。
#  サーバーに合わせて、ここだけ書き換える。パスワードは書かない（DB のパスワードは shared\.env にだけ書く）。
#  サーバー更新.bat はこのファイルを上書きしない（最初の1回だけ写す）。
#
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
#    NASB の調査結果に合わせて作り直し：Node・Composer・Git はサーバーに入れない。
#    ふるやさんの PC で作ったリリース zip（ビルド済みの画面と vendor 入り）を置いて更新する。
#    2026-12-02 方針変更（古屋さん「Apache で動かしたい。環境使って」）：既存の Apache（C:\Apache24）に VirtualHost を足して 8081 番で配信する。
#    既存の htdocs・VirtualHost・C:\php8.4.28 には触らない。Web 版の VirtualHost だけ PHP 8.5（E:\act-kikan\php）を mod_fcgid で動かす（A案）。
# ============================================================

# この Web 版の置き場所（このファイルがあるフォルダ。ふつうは E:\act-kikan）
$BASE = $PSScriptRoot

# Web 版専用の PHP 8.5（既存の C:\php8.4.28 とは別。NTS の ZIP を展開して置く。Apache からは php-cgi.exe を使う）
$PHP = Join-Path $BASE 'php\php.exe'

# 配信のポート（既存の Apache に Listen を足す。80・443 は既存のサイトが使っている）
$PORT = 8081

# 配信の方式：'apache'（既存の Apache に VirtualHost を足す。今の方式）／'builtin'（PHP の組み込みサーバー。前の方式。使わない）
$SERVE_MODE = 'apache'

# 既存の Apache
$APACHE_ROOT = 'C:\Apache24'
$APACHE_SERVICE = 'Apache2.4'

# Web 版を開いてよい社内 LAN の範囲（Apache の Require ip とファイアウォールに使う）
$LAN = '192.168.11.0/24'

# （前の方式で使っていたタスクの名前。apache の方式では使わない）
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

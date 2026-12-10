# ============================================================
#  社内サーバー（NASB。テストサーバー）用の設定。サーバーの C:\act-kikan\ に置き、他の ps1 から読み込む。
#  サーバーに合わせて、ここだけ書き換える。パスワードは書かない（DB のパスワードは shared\.env にだけ書く）。
#  サーバー更新.bat はこのファイルを上書きしない（最初の1回だけ写す）。
#
#  2026-12-02 古屋さん依頼「社内サーバーに Web 版を載せて太田さんが見られるようにする」
#    Node・Composer・Git はサーバーに入れない。ふるやさんの PC で作ったリリース zip（ビルド済み・vendor 入り）を置いて更新する。
#  2026-12-02 ふるやさん決定「Apache に載せる形で」（PHP は A案）：
#    既存の Apache（C:\Apache24）に Listen 8081 と VirtualHost を足す（conf\extra\httpd-act-kikan.conf と Include 1行）。
#    既存のサイト・VirtualHost・mod_php（C:\php）・C:\php8.4.28・C:\php8.5.13・htdocs には触らない。
#    Web 版の PHP 8.5 は C:\act-kikan\php に別に置き、php-cgi.exe を FastCGI（127.0.0.1:$FCGI_PORT）で常駐させ、
#    Apache から mod_proxy_fcgi で渡す。
# ============================================================

# この Web 版の置き場所（このファイルがあるフォルダ。ふつうは C:\act-kikan）
$BASE = $PSScriptRoot

# Web 版専用の PHP 8.5（NTS の ZIP を展開して置く。既存の C:\php・C:\php8.4.28・C:\php8.5.13 とは別）
$PHP = Join-Path $BASE 'php\php.exe'

# Web 版のポート（既存の Apache に Listen を足す。80・443 は既存のサイトが使っている）
$PORT = 8081

# PHP 8.5（php-cgi.exe）が FastCGI で待つポート（このサーバーの中だけ。127.0.0.1）
$FCGI_PORT = 9085

# 既存の Apache
$APACHE_ROOT = 'C:\Apache24'
$APACHE_SERVICE = 'Apache2.4'

# Web 版を開いてよい社内 LAN の範囲（Apache の Require ip とファイアウォールに使う）
$LAN = '192.168.12.0/24'   # 2026-12-02 NASB は NIC2 192.168.12.31 → 2026-12-09 に 192.168.12.12 に変わった（固定するかは確認中。範囲は同じ /24）

# WordPress の写しの住所（初回確認で開いてみる。WordPress の DB の siteurl が読めればそちらを使う）
$WP_URL = 'http://192.168.12.12:8081/wp/'

# Apache の再起動の前後で応答を比べる既存のサイト（apache_env の VirtualHost から。名前のサイトは 127.0.0.1 に Host を付けて聞く）
$CHECK_SITES = @(
    'http://yoyaku.actcity-reserve.jp/', 'https://yoyaku.actcity-reserve.jp/',
    'http://responsive.actcity-reserve.jp/', 'https://responsive.actcity-reserve.jp/',
    'http://192.168.0.204/'
)

# 配信の方式：'apache'（既存の Apache ＋ PHP 8.5 の FastCGI 常駐）。'builtin'（組み込みサーバー）は使わない
$SERVE_MODE = 'apache'

# PHP 8.5 の FastCGI を常駐させるタスクの名前（1_設定用\常駐登録.bat で登録する）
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

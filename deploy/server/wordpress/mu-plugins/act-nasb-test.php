<?php
/**
 * Plugin Name: NASB テストサーバー用の止め（メール・自動更新・外部通知）
 * Description: 社内テストサーバー（NASB）の /wp/ で、メールを送らない・自動更新しない・検索エンジンに知らせない・ピンバックを出さないようにする。外せません（mu-plugins）。
 *
 * 1_設定用\WordPressを載せる.bat（scripts\wp_setup.ps1）が wp-content\mu-plugins\ に置く。
 * 元はリポジトリの deploy/server/wordpress/mu-plugins/act-nasb-test.php。
 *
 * 2026-12-09 ふるやさん決定：WordPress は作り直さず、最新版にしてそのまま NASB に載せる（本番には上げない）。
 *   NASB の写しから利用者・職員にメールが届かないように、ここで必ず止める。
 *   wp-config.php の WP_HTTP_BLOCK_EXTERNAL・DISABLE_WP_CRON・AUTOMATIC_UPDATER_DISABLED と二重にしてある
 *   （wp-config.php を手で作り直したときにも、メールだけは止まるように）。
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// ---- メールを送らない ----
// wp_mail の入口で止める（WordPress 5.7 から。false を返すと送らずに「失敗」で終わる）。
// 何を止めたかだけ PHP のログに 1 行残す（宛先は書かない。件名だけ）
add_filter(
	'pre_wp_mail',
	function ( $return, $atts ) {
		$subject = isset( $atts['subject'] ) ? (string) $atts['subject'] : '';
		error_log( '[NASB テスト] メールを送らずに止めました：' . mb_substr( $subject, 0, 80 ) );
		return false;
	},
	PHP_INT_MAX,
	2
);
// 念のため：wp_mail を通らずに PHPMailer を使うプラグインがあっても、宛先を空にして送れないようにする
add_action(
	'phpmailer_init',
	function ( $phpmailer ) {
		$phpmailer->clearAllRecipients();
	},
	PHP_INT_MAX
);

// ---- 自動更新をしない（wp-config.php の AUTOMATIC_UPDATER_DISABLED と同じ。プラグイン・テーマ・翻訳も） ----
add_filter( 'automatic_updater_disabled', '__return_true', PHP_INT_MAX );
add_filter( 'auto_update_core', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_plugin', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_theme', '__return_false', PHP_INT_MAX );
add_filter( 'auto_update_translation', '__return_false', PHP_INT_MAX );
// 更新の知らせのメール（自動更新の結果など）も出さない
add_filter( 'auto_core_update_send_email', '__return_false', PHP_INT_MAX );
add_filter( 'auto_plugin_update_send_email', '__return_false', PHP_INT_MAX );
add_filter( 'auto_theme_update_send_email', '__return_false', PHP_INT_MAX );

// ---- 外へ知らせない ----
// 検索エンジンに載せない（「検索エンジンでの表示」を「させない」と同じ。DB の値に関係なく）
add_filter( 'pre_option_blog_public', function () { return '0'; }, PHP_INT_MAX );
// 記事を保存したときのピンバック・更新通知（ping）を出さない
add_filter( 'pre_option_ping_sites', '__return_empty_string', PHP_INT_MAX );
add_filter( 'pre_option_default_pingback_flag', '__return_zero', PHP_INT_MAX );
add_action(
	'pre_ping',
	function ( &$links ) {
		$links = array();
	},
	PHP_INT_MAX
);
// XML-RPC（外からの投稿・ピンバックの受け口）を使わない
add_filter( 'xmlrpc_enabled', '__return_false', PHP_INT_MAX );

// ---- 管理画面に「テストサーバー」と出す（本番と取り違えないように） ----
add_action(
	'admin_notices',
	function () {
		echo '<div class="notice notice-warning"><p><strong>社内テストサーバー（NASB）の写しです。</strong>'
			. 'メール・自動更新・外部への通信・定時処理（WP-Cron）は止めてあります。ここで直しても本番のサイトには反映されません。</p></div>';
	}
);

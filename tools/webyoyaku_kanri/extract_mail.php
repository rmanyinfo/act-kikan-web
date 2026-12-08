<?php
// 現行 Settings.php の define から、Web管理（MN0003・MN0003_stopcan）のメール文を取り出す（最初の define が効くので最初のものだけ）
// 使い方：php extract_mail.php {現行の shared/modules/lib/Settings.php} > 出力 。出力を No136KanriMailText.php の中身にする
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
$src = file_get_contents($argv[1]);
$want = ['REGIST_MAIL_SUB','REGIST_MAIL_MSG','WITHIN2WEEK_MAIL_MSG','WITHIN2MON_MAIL_MSG','OUTOF2MON_MAIL_MSG','CANCEL_MAIL_SUB','CANCEL_MAIL_MSG','MNG_STOP_CANCEL_MAIL_SUB','MNG_STOP_CANCEL_MAIL_MSG'];
$t = token_get_all($src); $n = count($t); $out = [];
for ($i = 0; $i < $n; $i++) {
  if (is_array($t[$i]) && $t[$i][0] === T_STRING && $t[$i][1] === 'define') {
    $args = []; for ($j = $i + 1; $j < $n && $t[$j] !== ')'; $j++) if (is_array($t[$j]) && $t[$j][0] === T_CONSTANT_ENCAPSED_STRING) $args[] = eval('return ' . $t[$j][1] . ';');
    if (count($args) === 2 && in_array($args[0], $want, true) && !isset($out[$args[0]])) $out[$args[0]] = $args[1];
  }
}
foreach ($want as $k) { if (!isset($out[$k])) { fwrite(STDERR, "missing $k\n"); continue; }
  $v = str_replace("\r\n", "\n", $out[$k]);
  $q = chr(39); $bs = chr(92); echo "    public const $k = " . $q . str_replace([$bs, $q], [$bs . $bs, $bs . $q], $v) . $q . ";

";
  fwrite(STDERR, "$k: %s=" . substr_count($v, '%s') . " other%=" . preg_match_all('/%[^s]/', $v) . "\n");
}

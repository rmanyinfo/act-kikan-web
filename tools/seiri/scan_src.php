<?php
// ソース整理の計画用に、コメントの少なさ・長い関数・重複・ファイル構成を機械で数える（読むだけ。ファイルは変えない）
// 使い方：php tools/seiri/scan_src.php > 結果.txt（リポジトリのどこからでも）
// 2026-12-08 ふるやさん方針「人間も保守しやすいようにソースを校正してね」「ファイル構成ね」。整理の前後でこれを流し、減ったかを docs/ソース整理_計画.md に書く
$root = dirname(__DIR__, 2); // リポジトリの一番上
chdir($root);
$files = array_filter(explode("\n", shell_exec('git -c core.quotepath=false ls-files')), 'strlen');
$files = array_map(fn ($f) => trim($f, '"'), $files);
$files = array_map(fn ($f) => preg_replace_callback('/\\\\(\d{3})/', fn ($m) => chr(octdec($m[1])), $f), $files);
$src = array_values(array_filter($files, fn ($f) => preg_match('#^(kikan/api/(app|routes|config)|kikan/web/src)/.*\.(php|tsx?|css)$#', $f)));
$out = [];
$per = []; $funcs = [];
foreach ($src as $f) {
    $t = file_get_contents($f); $L = preg_split('/\r?\n/', $t);
    $code = 0; $com = 0; $inBlock = false;
    foreach ($L as $l) {
        $s = trim($l);
        if ($s === '') continue;
        if ($inBlock) { $com++; if (str_contains($s, '*/')) $inBlock = false; continue; }
        if (str_starts_with($s, '/*') || str_starts_with($s, '{/*')) { $com++; if (!str_contains($s, '*/')) $inBlock = true; continue; }
        if (str_starts_with($s, '//') || str_starts_with($s, '#') && str_ends_with($f, '.php')) { $com++; continue; }
        $code++;
        if (preg_match('#\s//\s#', $l)) $com += 0.5; // 行末コメント
    }
    $per[$f] = ['lines' => count($L), 'code' => $code, 'com' => $com];
    // 関数：宣言の行から、波かっこが閉じるまで
    $n = count($L);
    for ($i = 0; $i < $n; $i++) {
        $l = $L[$i]; $name = null;
        if (preg_match('/^\s*(?:public |private |protected |static |async |export |default )*function\s+(\w+)\s*\(/', $l, $m)) $name = $m[1];
        elseif (preg_match('/^\s*(?:export )?const\s+(\w+)\s*=\s*(?:async\s*)?(?:\([^)]*\)|\w+)\s*(?::\s*[^=]+)?=>\s*\{\s*$/', $l, $m)) $name = $m[1];
        elseif (preg_match('/^\s*(?:export )?const\s+(\w+)\s*=\s*(?:useCallback|useMemo)\(/', $l, $m)) $name = $m[1];
        if ($name === null) continue;
        $depth = 0; $started = false;
        for ($j = $i; $j < $n; $j++) {
            $c = preg_replace(["/'(?:\\\\.|[^'\\\\])*'/", '/"(?:\\\\.|[^"\\\\])*"/', '/`[^`]*`/', '#//.*$#'], '', $L[$j]);
            $o = substr_count($c, '{'); $cl = substr_count($c, '}');
            if ($o > 0) $started = true;
            $depth += $o - $cl;
            if ($started && $depth <= 0) break;
        }
        $len = $j - $i + 1;
        // 関数の前のコメント（直前 1 行が */ か //）
        $p = $i - 1; while ($p >= 0 && trim($L[$p]) === '') $p--;
        $doc = $p >= 0 && preg_match('#^\s*(\*/|\*|//|/\*\*)#', $L[$p]);
        $funcs[] = [$f, $name, $i + 1, $len, $doc];
    }
}
// 重複：空行・コメント・かっこだけの行を外し、空白を詰めた 8 行の並びが別の場所にもあるか
$W = 8; $hash = [];
foreach ($src as $f) {
    $L = preg_split('/\r?\n/', file_get_contents($f)); $norm = [];
    foreach ($L as $k => $l) {
        $s = preg_replace('/\s+/', '', $l);
        if ($s === '' || preg_match('#^(//|\*|/\*|\{|\}|\)|\]|\);|\},|\];|<\?php|use|import)#', $s) || strlen($s) < 12) continue;
        $norm[] = [$k + 1, $s];
    }
    for ($i = 0; $i + $W <= count($norm); $i++) {
        $key = md5(implode("\n", array_column(array_slice($norm, $i, $W), 1)));
        $hash[$key][] = [$f, $norm[$i][0]];
    }
}
$dupLines = []; $pairs = [];
foreach ($hash as $occ) {
    if (count($occ) < 2) continue;
    $fs = array_unique(array_column($occ, 0));
    foreach ($occ as [$f, $ln]) $dupLines[$f][$ln] = true;
    sort($fs);
    if (count($fs) >= 2) { $k = implode(' ⇔ ', array_slice($fs, 0, 3)) . (count($fs) > 3 ? ' ほか' . (count($fs) - 3) : ''); $pairs[$k] = ($pairs[$k] ?? 0) + 1; }
}
// ===== 出力 =====
$tot = ['files' => count($src), 'lines' => array_sum(array_column($per, 'lines'))];
echo "## 対象\n対象ファイル {$tot['files']}、行数 {$tot['lines']}\n\n";
// コメントの少ないファイル（コード 150 行以上で、コメント率が低い順）
$low = [];
foreach ($per as $f => $p) if ($p['code'] >= 150) $low[$f] = $p['com'] / max(1, $p['code']);
asort($low);
echo "## コメントの少ないファイル（コード150行以上）\n";
$cntLow = count(array_filter($low, fn ($r) => $r < 0.05));
echo "コメント率5%未満: $cntLow / " . count($low) . "\n";
foreach (array_slice($low, 0, 25, true) as $f => $r) printf("%s\tコード%d\tコメント率%.1f%%\n", $f, $per[$f]['code'], $r * 100);
// 長い関数
usort($funcs, fn ($a, $b) => $b[3] <=> $a[3]);
$c80 = count(array_filter($funcs, fn ($x) => $x[3] >= 80)); $c150 = count(array_filter($funcs, fn ($x) => $x[3] >= 150));
$nodoc = count(array_filter($funcs, fn ($x) => !$x[4] && $x[3] >= 30));
echo "\n## 長い関数\n関数 " . count($funcs) . "、80行以上 {$c80}、150行以上 {$c150}、30行以上で前にコメントが無い $nodoc\n";
foreach (array_slice($funcs, 0, 30) as [$f, $n, $l, $len, $d]) printf("%s:%d\t%s\t%d行%s\n", $f, $l, $n, $len, $d ? '' : '\tコメント無し');
// 重複
arsort($pairs);
$dupTot = array_sum(array_map('count', $dupLines));
echo "\n## 重複（8行以上同じ並び）\n重複している行（延べ）{$dupTot}、組み合わせ " . count($pairs) . "\n";
foreach (array_slice($pairs, 0, 25, true) as $k => $v) echo "$v\t$k\n";
$dl = array_map('count', $dupLines); arsort($dl);
echo "\n## 重複の多いファイル\n";
foreach (array_slice($dl, 0, 15, true) as $f => $v) echo "$v\t$f\n";
// ===== ファイル構成 =====
echo "\n## ファイル構成\n";
// 1) コントローラが大きい（業務の処理がコントローラにある）
echo "### 大きいコントローラ（300行以上）\n";
foreach ($per as $f => $p) if (str_contains($f, '/Controllers/') && $p['lines'] >= 300) echo "{$p['lines']}\t$f\n";
// 2) No. の付かないファイル（グループのフォルダの中）
echo "### No. の付かない画面・API（Common 以外）\n";
foreach ($src as $f) {
    if (preg_match('#/(Controllers|Services|Repositories|pages)/(Yoyaku|Kingaku|Ichiran|Master|Seikyu|Kanri)/([^/]+)$#', $f, $m) && !preg_match('/^No\d/', $m[3])) echo "$f\n";
}
// 3) 使われていないかもしれないもの（名前が自分以外のどこにも出てこない）
$all = ''; foreach ($files as $f) if (preg_match('/\.(php|tsx?|ps1|bat|json)$/', $f) && is_file($f)) $all .= "\n@@" . $f . "\n" . file_get_contents($f);
echo "### 使われていないかもしれないファイル（名前がほかのファイルに出てこない）\n";
$cand = array_filter($files, fn ($f) => preg_match('#^(kikan/api/(app|resources/sql|resources/templates)|kikan/web/src)/#', $f));
$unused = [];
foreach ($cand as $f) {
    $b = pathinfo($f, PATHINFO_FILENAME);
    if (strlen($b) < 3 || in_array($b, ['main', 'App', 'vite-env.d', 'index'])) continue;
    if (str_contains($f, 'Providers/') || str_contains($f, 'Console/Commands')) continue;
    $hits = substr_count($all, $b);
    $self = is_file($f) && preg_match('/\.(php|tsx?|json)$/', $f) ? substr_count(file_get_contents($f), $b) + substr_count($f, $b) : substr_count($f, $b) * 0;
    if ($hits - $self <= 0) $unused[] = $f;
}
foreach ($unused as $f) echo "$f\n";
echo "件数 " . count($unused) . "\n";
// 4) フォルダごとのファイル数（ばらばら・1 件だけのフォルダ）
echo "### 1 件だけのフォルダ・置き場所の重なり\n";
$dirs = [];
foreach ($files as $f) $dirs[dirname($f)][] = basename($f);
foreach ($dirs as $d => $fs) if (count($fs) === 1 && !str_starts_with($d, 'docs/画面') && !str_contains($d, 'resources/sql')) echo "$d\t{$fs[0]}\n";

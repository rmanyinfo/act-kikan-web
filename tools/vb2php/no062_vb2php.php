<?php
// No.62 の CSV の作り方（VB の OutPut・Create*Csv・SQL を作る Sub）を PHP に機械的に写す。
// 使い方: php vb2php.php <Act.CsvData.vb> > No062CsvData.php
[$_, $vbFile] = $argv;

$want = [
    'EndCSV_K_OutPut', 'EndCSV_SK_OutPut', 'EndCSV_SMK_OutPut', 'EndCSV_SNK_OutPut', 'SiyoCSV_OutPut', 'SonoCSV_OutPut', 'MemoCSV_OutPut', 'KokCSV_OutPut',
    'CreateEndCsv_K', 'CreateEndCsv_SMK', 'CreateEndCsv_SNK', 'CreateCsv_SK', 'CreateSonoCsv', 'CreateMemoCsv', 'CreateKokCsv',
    'YoyakuKyotu', 'YoyakuSyosai', 'SupportService', 'Mitumori', 'SekyuJoho', 'NyukinJoho', 'KokyakuJoho',
];

// ---- 論理行に分ける（文字の中の改行はつなぐ。文字の外の ' から後ろはコメント）
$src = str_replace("\r", '', (string) file_get_contents($vbFile));
$src = preg_replace('/^\x{FEFF}/u', '', $src);
$logical = [];
$cur = '';
$inStr = false;
foreach (explode("\n", $src) as $phys) {
    $line = $inStr ? $phys : ltrim($phys);
    $out = '';
    $n = mb_strlen($line);
    for ($i = 0; $i < $n; $i++) {
        $ch = mb_substr($line, $i, 1);
        if ($ch === '"') {
            $inStr = ! $inStr;
        } elseif ($ch === "'" && ! $inStr) {
            break;
        }
        $out .= $ch;
    }
    $cur .= $inStr ? $out . "\n" : rtrim($out);
    if (! $inStr) {
        if (trim($cur) !== '' && ! str_starts_with(trim($cur), '#')) {
            $logical[] = trim($cur);
        }
        $cur = '';
    }
}

$subs = [];
$s = null;
foreach ($logical as $l) {
    if (preg_match('/^(?:Private |Public )?(Sub|Function) (\w+)\((.*?)\)(?: As \w+)?(?: Handles .*)?$/u', $l, $m)) {
        $s = ['name' => $m[2], 'args' => $m[3], 'body' => []];
        continue;
    }
    if ($l === 'End Sub' || $l === 'End Function') {
        if ($s !== null) {
            $subs[$s['name']] = $s;
        }
        $s = null;
        continue;
    }
    if ($s !== null) {
        $s['body'][] = $l;
    }
}

function q(string $s): string
{
    return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $s) . "'";
}

/** 式（$where が true のときは日付をバインドの名前にする） */
function ex(string $s, bool $where = false): string
{
    $s = trim($s);
    $lits = [];
    $s = preg_replace_callback('/"((?:[^"]|"")*)"/u', function ($m) use (&$lits) {
        $lits[] = q(str_replace('""', '"', $m[1]));
        return '@L' . (count($lits) - 1) . '@';
    }, $s);
    $s = preg_replace_callback('/\b(dtp\w+)\.Value\.ToString\(@L(\d+)@\)/u', function ($m) use (&$lits, $where) {
        if ($lits[(int) $m[2]] !== "'yyyyMMdd'") {
            throw new RuntimeException('日付の書式: ' . $lits[(int) $m[2]]);
        }
        return $where ? "\$this->dp('{$m[1]}')" : "\$this->dv('{$m[1]}')";
    }, $s);
    $s = preg_replace('/\bNow\.ToString\(@L(\d+)@\)/u', '\$this->now(@L$1@)', $s);
    $s = preg_replace('/\bworkTable\.Rows\(rowCnt\)\.Item\(@L(\d+)@\)\.ToString\b/u', '\$workTable->item(\$rowCnt, @L$1@)', $s);
    $s = preg_replace('/\bworkTable\.Columns\((\d+)\)\.ToString\b/u', '\$workTable->col($1)', $s);
    $s = preg_replace('/\b(\w+)\.ToString\b/u', '\$$1', $s);
    $s = preg_replace('/\b((?:chk|rad)\w+)\.Checked\b/u', "\$this->c('$1')", $s);
    $s = preg_replace('/\b(cmb\w+)\.Text\b/u', "\$this->t('$1')", $s);
    $s = preg_replace('/\bvbCrLf\b/u', '"\r\n"', $s);
    $s = preg_replace('/(?<!\$)\b(strWhere|strOrder|SqlText|strCommandText|strOutPath|retval|strCsvW|strCsvBW|strCsv)\b(?!\')/u', '\$$1', $s);
    $s = preg_replace('/(?<=\s)[&+](?=\s)/u', '.', $s);
    $s = preg_replace('/\bTrue\b/u', 'true', $s);
    $s = preg_replace('/\bFalse\b/u', 'false', $s);
    $chk = preg_replace("/\\\$this->\w+\([^)]*\)|\\\$workTable->\w+\([^)]*\)|\\\$\w+|@L\d+@|\"\\\\r\\\\n\"/u", '', $s);
    if (preg_match('/[A-Za-z_]/u', preg_replace('/\b(true|false)\b/u', '', $chk))) {
        throw new RuntimeException('変換できない式: ' . $s . ' 〔' . $chk . '〕');
    }
    return preg_replace_callback('/@L(\d+)@/', fn ($m) => $lits[(int) $m[1]], $s);
}

function cond(string $s): string
{
    $parts = preg_split('/ (Or|And) /', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    $o = '';
    foreach ($parts as $i => $p) {
        if ($i % 2 === 1) {
            $o .= $p === 'Or' ? ' || ' : ' && ';
            continue;
        }
        if (preg_match('/^(.*?) (<>|=) (.*)$/u', $p, $m) === 1) {
            $o .= ex($m[1]) . ($m[2] === '=' ? ' === ' : ' !== ') . ex($m[3]);
        } else {
            $o .= ex($p);
        }
    }
    return $o;
}

function conv(array $body): string
{
    $o = '';
    $d = 2;
    $sel = [];
    $ind = fn () => str_repeat('    ', $d);
    $n = count($body);
    for ($k = 0; $k < $n; $k++) {
        $l = $body[$k];
        $p = str_repeat('    ', $d);
        if ($l === 'If sfd.ShowDialog() = DialogResult.OK Then') {
            // 現行：保存先を選ぶ（取り消しで終わり）。Web版はブラウザのダウンロードなので、名前だけ使う
            if (array_slice($body, $k + 1, 4) !== ['strOutPath = sfd.FileName', 'Else', 'Exit Sub', 'End If']) {
                throw new RuntimeException('SaveFileDialog の形が違う');
            }
            $o .= $p . "\$strOutPath = \$sfdFileName;\n";
            $k += 4;
        } elseif ($l === 'Try') {
            // 現行：ファイルに書く（失敗したら例外の画面を出して False）
            $o .= $p . "\$this->write(\$fileName, \$strCsv);\n";
            while ($body[$k] !== 'End Try') {
                $k++;
            }
        } elseif (preg_match('/^Dim sfd As New SaveFileDialog\(\)$|^sfd\.(InitialDirectory|Filter|Title) = |^ProgressBar1\.|^Dim retval As Integer$|^Dim tempName As String = ""$|^Dim strElement As String = ""$/u', $l)) {
            // 画面だけのもの・使わない変数
        } elseif (preg_match('/^sfd\.FileName = (.*)$/u', $l, $m)) {
            $o .= $p . '$sfdFileName = ' . ex($m[1]) . ";\n";
        } elseif (preg_match('/^Dim workTable As New DataTable$/u', $l)) {
            $o .= $p . "\$workTable = null;\n";
        } elseif (preg_match('/^Dim (\w+) As String(?: = "")?$/u', $l, $m)) {
            $o .= $p . "\${$m[1]} = '';\n";
        } elseif (preg_match('/^Dim (\w+) As New StringBuilder\(\)$/u', $l, $m)) {
            $o .= $p . "\${$m[1]} = '';\n";
        } elseif (preg_match('/^(?:Dim )?(strCommandText)(?: As String)? = My\.Resources\.(\w+)$/u', $l, $m)) {
            $o .= $p . "\$strCommandText = \$this->res('{$m[2]}');\n";
        } elseif (preg_match('/^Dim (strCommandText|strOrder) As String = (".*")$/u', $l, $m)) {
            $o .= $p . "\${$m[1]} = " . ex($m[2]) . ";\n";
        } elseif (preg_match('/^Call (\w+)\(SqlText\)$/u', $l, $m)) {
            $o .= $p . "\$this->{$m[1]}(\$SqlText);\n";
        } elseif (preg_match('/^strCommandText = strCommandText\.Replace\((".*?"), (.*)\)$/u', $l, $m)) {
            $o .= $p . '$strCommandText = str_replace(' . ex($m[1]) . ', ' . ex($m[2]) . ", \$strCommandText);\n";
        } elseif (preg_match('/^retval = Act\.DBAccess\.DBUtil\.LoadDataTable\(mstrSqlConnection, strCommandText, (strWhere), (strOrder|"")\, workTable\)$/u', $l, $m)) {
            $o .= $p . '[$retval, $workTable] = $this->load($strCommandText, $strWhere, ' . ex($m[2]) . ");\n";
        } elseif (preg_match('/^MessageBox\.Show\((.*), (".*?"), MessageBoxButtons\.OK, MessageBoxIcon\.(\w+)\)$/u', $l, $m)) {
            $o .= $p . '$this->msg(' . ex($m[1]) . ', ' . ex($m[2]) . ", '{$m[3]}');\n";
        } elseif (preg_match('/^If True = (\w+)\(strOutPath, workTable\) Then$/u', $l, $m)) {
            $o .= $p . "if (true === \$this->{$m[1]}(\$strOutPath, \$workTable)) {\n";
            $d++;
        } elseif (preg_match('/^If (\d) (=|<>) retval Then$/u', $l, $m)) {
            $o .= $p . "if ({$m[1]} " . ($m[2] === '=' ? '===' : '!==') . " \$retval) {\n";
            $d++;
        } elseif (preg_match('/^ElseIf (\d) = retval Then$/u', $l, $m)) {
            $o .= str_repeat('    ', $d - 1) . "} elseif ({$m[1]} === \$retval) {\n";
        } elseif (preg_match('/^Select Case (.*)$/u', $l, $m)) {
            $v = '$sc' . count($sel);
            $sel[] = ['v' => $v, 'first' => true];
            $o .= $p . "$v = " . ex($m[1]) . ";
";
        } elseif (preg_match('/^Case (Else|".*")$/u', $l, $m)) {
            $top = count($sel) - 1;
            $v = $sel[$top]['v'];
            if ($sel[$top]['first']) {
                if ($m[1] === 'Else') {
                    throw new RuntimeException('Case Else だけの Select');
                }
                $o .= $p . "if ($v === " . ex($m[1]) . ") {
";
                $d++;
                $sel[$top]['first'] = false;
            } elseif ($m[1] === 'Else') {
                $o .= str_repeat('    ', $d - 1) . "} else {
";
            } else {
                $o .= str_repeat('    ', $d - 1) . "} elseif ($v === " . ex($m[1]) . ") {
";
            }
        } elseif ($l === 'End Select') {
            $x = array_pop($sel);
            if (! $x['first']) {
                $d--;
                $o .= str_repeat('    ', $d) . "}
";
            }
        } elseif (preg_match('/^If (.*) Then$/u', $l, $m)) {
            $o .= $p . 'if (' . cond($m[1]) . ") {\n";
            $d++;
        } elseif (preg_match('/^ElseIf (.*) Then$/u', $l, $m)) {
            $o .= str_repeat('    ', $d - 1) . '} elseif (' . cond($m[1]) . ") {\n";
        } elseif ($l === 'Else') {
            $o .= str_repeat('    ', $d - 1) . "} else {\n";
        } elseif ($l === 'End If' || $l === 'Next') {
            $d--;
            $o .= str_repeat('    ', $d) . "}\n";
        } elseif ($l === 'For rowCnt = 0 To workTable.Rows.Count - 1') {
            $o .= $p . "for (\$rowCnt = 0; \$rowCnt <= \$workTable->count() - 1; \$rowCnt++) {\n";
            $d++;
        } elseif (preg_match('/^(\w+)\.Clear\(\)$/u', $l, $m)) {
            $o .= $p . "\${$m[1]} = '';\n";
        } elseif (preg_match('/^strCsv\.Remove\(0, (\d+)\)\.Append\(vbCrLf\)$/u', $l, $m)) {
            $o .= $p . "\$strCsv = \$this->remove(\$strCsv, {$m[1]}) . \"\\r\\n\";\n";
        } elseif (preg_match('/^strCsv\.Append\(strCsvW\.ToString\.Remove\(0, (\d+)\) \+ vbCrLf\)$/u', $l, $m)) {
            $o .= $p . "\$strCsv .= \$this->remove(\$strCsvW, {$m[1]}) . \"\\r\\n\";\n";
        } elseif (preg_match('/^(\w+)\.Append\((.*)\)$/u', $l, $m)) {
            $o .= $p . "\${$m[1]} .= " . ex($m[2]) . ";\n";
        } elseif (preg_match('/^(strWhere) = (.*)$/u', $l, $m)) {
            $o .= $p . "\$strWhere = " . ex($m[2], true) . ";\n";
        } elseif (preg_match('/^(strOrder|SqlText|strCsvBW) = (.*)$/us', $l, $m)) {
            $o .= $p . "\${$m[1]} = " . ex($m[2]) . ";\n";
        } elseif ($l === 'Return True' || $l === 'Return False') {
            $o .= $p . 'return ' . strtolower(substr($l, 7)) . ";\n";
        } else {
            throw new RuntimeException('変換できない行: ' . $l);
        }
    }
    if ($d !== 2) {
        throw new RuntimeException('ブロックの数が合わない: ' . $d);
    }
    return $o;
}

$methods = '';
foreach ($want as $name) {
    $s = $subs[$name] ?? throw new RuntimeException('無い: ' . $name);
    $body = conv($s['body']);
    if (str_starts_with($name, 'Create')) {
        $sig = "string \$fileName, No062Table \$workTable): bool";
        $methods .= "    /** 現行 {$name}：CSV の中身を作って書く */\n    private function {$name}($sig\n    {\n$body    }\n\n";
    } elseif (str_ends_with($name, '_OutPut')) {
        $methods .= "    /** 現行 {$name} */\n    public function {$name}(): void\n    {\n        \$sfdFileName = '';\n$body    }\n\n";
    } else {
        $methods .= "    /** 現行 {$name}：選んだ項目の SQL の列を足す */\n    private function {$name}(string &\$SqlText): void\n    {\n$body    }\n\n";
    }
}

$methods = preg_replace("/\n\n$/", "\n", $methods);
echo "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Services\\Ichiran;\n\n";
echo "/**\n * No.62 データ抽出（CSV出力）（現行 Act.CsvData の ActCsvData）の CSV の作り方\n *\n";
echo " * 現行の ○○CSV_OutPut（SQL を組み立てて読む）・Create○○Csv（CSV の中身）・YoyakuKyotu など（選んだ項目の列）を、\n";
echo " * tools/vb2php/no062_vb2php.php で行ごとにそのまま写したもの。手で直さず、写しなおすときはまとめて作りなおす。\n";
echo " * 画面の値（チェック・コンボ・日付）・SQL を読むところ・ファイルに書くところ・メッセージは No062CsvDataBase。\n";
echo " * 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」\n */\n";
echo "final class No062CsvData extends No062CsvDataBase\n{\n";
echo $methods;
echo "}\n";

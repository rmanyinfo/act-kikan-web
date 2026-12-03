<?php
// No.34 Aゾーン冷暖房指示書：現行の SetData・OutPutShori（VB）を kikan/api/app/Services/Ichiran/No034Reidanbo.php に機械的に写す道具
// 使い方: VB の SetData（Private Sub SetData 〜 End Sub）・OutPutShori をコメントと空行を除いて 1 行ずつにしたファイルを渡す
//   php no034_vb2php.php <SetData.txt> <OutPutShori.txt> <Act.Zuizi.Reidanboshiji.vb> > No034Reidanbo.php
// 2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」
[$_, $sdFile, $outFile, $vbFile] = $argv;

function lit(string $s): string
{
    return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $s) . "'";
}

function ex(string $s): string
{
    $s = trim($s);
    // 文字の部分を一時的に置きかえる
    $lits = [];
    $s = preg_replace_callback('/"((?:[^"]|"")*)"/u', function ($m) use (&$lits) {
        $lits[] = lit(str_replace('""', '"', $m[1]));
        return '@L' . (count($lits) - 1) . '@';
    }, $s);
    $s = preg_replace('/vdtTable\.Rows\(0 \+ Row\)\.Item\(@L(\d+)@\)\.ToString(\(\))?/u', '$r[@L$1@]', $s);
    $s = preg_replace('/\b(txt[A-Za-z]+\d*)\.Text\b/', "\$t['$1']", $s);
    $s = str_replace('dtpYoyakuymd.Value.ToString(@L', '$ymdText(@L', $s);
    $s = str_replace('Now.ToLongDateString', '$now', $s);
    $s = preg_replace('/\b(LargeHall\w+|MediumHall\w+)\b/', '\$$1', $s);
    $s = str_replace(' + ', ' . ', $s);
    if (preg_match('/[A-Za-z]+\(|\.[A-Za-z]/', preg_replace('/\$t\[[^\]]*\]|\$r\[[^\]]*\]/', '', $s))) {
        if (! str_contains($s, '$ymdText')) {
            throw new RuntimeException('変換できない式: ' . $s);
        }
    }
    $s = preg_replace('/\$ymdText\(@L\d+@\)/', '$ymdText', $s);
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
        if (preg_match('/^(.*?) (>=|<=|<>|=|<|>) (.*)$/u', $p, $m) !== 1) {
            throw new RuntimeException('変換できない条件: ' . $p);
        }
        [$_, $a, $op, $b] = $m;
        $a = ex($a);
        $b = ex($b);
        if ($op === '=') {
            $o .= "$a === $b";
        } elseif ($op === '<>') {
            $o .= "$a !== $b";
        } elseif (preg_match('/^\d+$/', $b)) {
            $o .= "$a $op $b";
        } else {
            // 現行は文字の比べ（Option Compare Binary）
            $o .= "strcmp($a, $b) $op 0";
        }
    }
    return $o;
}

function conv(array $lines, int $ind): string
{
    $o = '';
    $d = $ind;
    foreach ($lines as $l) {
        $l = trim($l);
        if (preg_match('/^If (.*) Then$/', $l, $m)) {
            $o .= str_repeat('    ', $d) . 'if (' . cond($m[1]) . ") {\n";
            $d++;
        } elseif (preg_match('/^ElseIf (.*) Then$/', $l, $m)) {
            $d--;
            $o .= str_repeat('    ', $d) . '} elseif (' . cond($m[1]) . ") {\n";
            $d++;
        } elseif ($l === 'Else') {
            $d--;
            $o .= str_repeat('    ', $d) . "} else {\n";
            $d++;
        } elseif ($l === 'End If') {
            $d--;
            $o .= str_repeat('    ', $d) . "}\n";
        } elseif (preg_match('/^(LabelMark\d+)\.Visible = True$/', $l, $m)) {
            $o .= str_repeat('    ', $d) . "\$v['{$m[1]}'] = true;\n";
        } elseif (preg_match('/^(\w+) \+= (\d+)$/', $l, $m)) {
            $o .= str_repeat('    ', $d) . "\${$m[1]} += {$m[2]};\n";
        } elseif (preg_match('/^Dim (\w+) As (?:String|Integer) = (.*)$/', $l, $m)) {
            $o .= str_repeat('    ', $d) . "\${$m[1]} = " . ex($m[2]) . ";\n";
        } elseif (preg_match('/^\.Cell\("([^"]+)"\)\.Value = (.*)$/u', $l, $m)) {
            $o .= str_repeat('    ', $d) . "\$x->text(" . lit($m[1]) . ', ' . ex($m[2]) . ");\n";
        } elseif (preg_match('/^(\S+) = (.*)$/u', $l, $m)) {
            $o .= str_repeat('    ', $d) . ex($m[1]) . ' = ' . ex($m[2]) . ";\n";
        } else {
            throw new RuntimeException('変換できない行: ' . $l);
        }
    }
    if ($d !== $ind) {
        throw new RuntimeException('If の数が合わない');
    }
    return $o;
}

$sd = file($sdFile, FILE_IGNORE_NEW_LINES);
$a = array_search('For i = 1 To ddt', $sd, true);
$b = array_search('Row += 1', $sd, true);
$body = array_slice($sd, $a + 1, $b - $a - 1);
$out = file($outFile, FILE_IGNORE_NEW_LINES);
$p = array_search('.Page.Start(SheetName, "1")', $out, true);
$q = array_search('.Page.End()', $out, true);
$obody = array_slice($out, $p + 1, $q - $p - 1);

// Clear・SetColor の TextBox の並び
$vb = str_replace("\r", '', (string) file_get_contents($vbFile));
preg_match('/Dim TextBox1\(\) As TextBox = \{(.*?)\}/s', $vb, $m1);
preg_match('/Dim TextBox2\(\) As TextBox = \{(.*?)\}/s', $vb, $m2);
preg_match('/Dim zikan\(\) As TextBox = \{(.*?)\}/s', $vb, $m3);
$names = fn ($s) => array_map('trim', explode(',', preg_replace('/\s+/', ' ', $s)));
$t1 = $names($m1[1]);
$t2 = $names($m2[1]);
$t3 = $names($m3[1]);
if ($t2 !== $t3 || count($t1) !== 44 || count($t2) !== 225) {
    throw new RuntimeException('Clear・SetColor の並びが思っていたのと違う');
}
$arr = fn ($a) => "[\n        " . implode(",\n        ", array_map(fn ($c) => implode(', ', array_map('lit', $c)), array_chunk($a, 10))) . ",\n    ]";

echo "<?php\n\ndeclare(strict_types=1);\n\nnamespace App\\Services\\Ichiran;\n\nuse App\\Services\\Common\\CellReport;\n\n";
echo "/**\n * No.34 Aゾーン冷暖房指示書（現行 Act.Zuizi.Reidanboshiji の ActZuiziReidansiji）の画面の値の入れ方と帳票の書き方\n *\n";
echo " * 現行の SetData（読んだ予約を画面の欄に入れる）・Clear・SetColor・OutPutShori（帳票）を、行ごとにそのまま写したもの。\n";
echo " * 欄の名前は現行の TextBox の名前（txtMoyonm1 など）。手で直さず、写しなおすときはまとめて作りなおす。\n";
echo " * 2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」\n */\n";
echo "final class No034Reidanbo\n{\n";
echo "    /** 現行 Clear：空にする欄（TextBox1） */\n    public const CLEAR_EMPTY = " . $arr($t1) . ";\n\n";
echo "    /** 現行 Clear：「-」にする欄（TextBox2）。SetColor で空なら「-」にして桃色にする欄も同じ */\n    public const CLEAR_DASH = " . $arr($t2) . ";\n\n";
echo "    /** @return array<string, string> 現行 Clear のあとの欄の値 */\n    public static function cleared(): array\n    {\n        return array_fill_keys(self::CLEAR_EMPTY, '') + array_fill_keys(self::CLEAR_DASH, '-');\n    }\n\n";
echo "    /**\n     * 現行 SetData：読んだ行（文字にしたもの）を順に欄へ入れる\n     *\n     * @param list<array<string, string>> \$rows\n     * @param array<string, string> \$t 欄の値（Clear のあと）\n     * @param array<string, bool> \$v 出す印（LabelMark）\n     */\n";
echo "    public static function setData(array \$rows, array &\$t, array &\$v): void\n    {\n        \$LargeHallcount = 1;\n        \$MediumHallcount = 1;\n        foreach (\$rows as \$r) {\n";
echo conv($body, 3);
echo "        }\n    }\n\n";
echo "    /**\n     * 現行 SetColor：空の欄を「-」にする（桃色にする欄の名前を返す）\n     *\n     * @param array<string, string> \$t\n     * @return list<string>\n     */\n";
echo "    public static function setColor(array &\$t): array\n    {\n        \$pink = [];\n        foreach (self::CLEAR_DASH as \$n) {\n            if ((\$t[\$n] ?? '') === '') {\n                \$t[\$n] = '-';\n                \$pink[] = \$n;\n            }\n        }\n\n        return \$pink;\n    }\n\n";
echo "    /**\n     * 現行 OutPutShori：欄の値を帳票に書く（ページの始め・終わりは呼ぶ側）\n     *\n     * @param array<string, string> \$t 欄の値\n     * @param string \$now 作成日（現行 Now.ToLongDateString）\n     * @param string \$ymdText 予約年月日（現行 yyyy年M月d日）\n     */\n";
echo "    public static function output(CellReport \$x, array \$t, string \$now, string \$ymdText): void\n    {\n";
echo conv($obody, 2);
echo "    }\n}\n";

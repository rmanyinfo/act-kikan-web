<?php
// No.62 の画面の連動（チェック・使える／使えない）を VB から TS に機械的に写す。
// 使い方: php vb2ts.php <Act.CsvData.vb> <Act.CsvData.Designer.vb> > No062CsvDataForm.ts
[$_, $vbFile, $desFile] = $argv;

$skip = ['New', 'ActCsvData_Load', 'ActCsvData_Shown', 'SettingComboBox', 'btnClose_Click', 'btnCSV_Click', 'btnCLR_Click'];

// ---- Designer：部品の種類・親・Controls.Add の順・最初の Checked / Enabled
$des = str_replace("\r", '', (string) file_get_contents($desFile));
preg_match_all('/Me\.(\w+) = New System\.Windows\.Forms\.(\w+)\(\)/u', $des, $m, PREG_SET_ORDER);
$type = [];
foreach ($m as $x) {
    $type[$x[1]] = $x[2];
}
preg_match_all('/^\s*Me\.(\w+)\.Controls\.Add\(Me\.(\w+)\)/mu', $des, $m, PREG_SET_ORDER);
$kids = [];
foreach ($m as $x) {
    $kids[$x[1]][] = $x[2];
}
preg_match_all('/^\s*Me\.(\w+)\.Checked = True/mu', $des, $m);
$checked0 = $m[1];
preg_match_all('/^\s*Me\.(\w+)\.Enabled = False/mu', $des, $m);
$disabled0 = $m[1];

// ---- VB：Sub ごとに分ける（コメント・空行・#Region を除く）
$vb = str_replace("\r", '', (string) file_get_contents($vbFile));
$lines = [];
foreach (explode("\n", $vb) as $l) {
    $l = trim($l);
    if ($l === '' || str_starts_with($l, "'") || str_starts_with($l, '#')) {
        continue;
    }
    // 行の後ろのコメント（文字の中でない ' から後ろ）
    $out = '';
    $inStr = false;
    for ($i = 0, $n = mb_strlen($l); $i < $n; $i++) {
        $ch = mb_substr($l, $i, 1);
        if ($ch === '"') {
            $inStr = ! $inStr;
        }
        if ($ch === "'" && ! $inStr) {
            break;
        }
        $out .= $ch;
    }
    $lines[] = rtrim($out);
}

$subs = [];
$cur = null;
foreach ($lines as $l) {
    if (preg_match('/^(?:Private |Public )?(Sub|Function) (\w+)\((.*?)\)(?: As \w+)?(?: Handles (.*))?$/u', $l, $mm)) {
        $cur = ['name' => $mm[2], 'args' => $mm[3], 'handles' => $mm[4] ?? '', 'kind' => $mm[1], 'body' => []];
        continue;
    }
    if ($l === 'End Sub' || $l === 'End Function') {
        if ($cur !== null) {
            $subs[] = $cur;
        }
        $cur = null;
        continue;
    }
    if ($cur !== null) {
        $cur['body'][] = $l;
    }
}

function q(string $s): string
{
    return "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $s) . "'";
}

function ex(string $s): string
{
    $s = trim($s);
    $lits = [];
    $s = preg_replace_callback('/"((?:[^"]|"")*)"/u', function ($m) use (&$lits) {
        $lits[] = q(str_replace('""', '"', $m[1]));
        return '@L' . (count($lits) - 1) . '@';
    }, $s);
    $s = preg_replace('/CType\(item, (CheckBox|RadioButton)\)\.Checked/u', 'this.chk(item)', $s);
    $s = preg_replace('/\b(\w+)\.Checked\b/u', "this.chk('$1')", $s);
    $s = preg_replace('/\b(\w+)\.Enabled\b/u', "this.en('$1')", $s);
    $s = preg_replace('/\b(cmb\w+)\.Text\b/u', "this.text('$1')", $s);
    $s = preg_replace('/\bNot /u', '!', $s);
    $s = preg_replace('/ And /u', ' && ', $s);
    $s = preg_replace('/ Or /u', ' || ', $s);
    $s = preg_replace('/ <> /u', ' !== ', $s);
    $s = preg_replace('/ = /u', ' === ', $s);
    $s = preg_replace('/\bTrue\b/u', 'true', $s);
    $s = preg_replace('/\bFalse\b/u', 'false', $s);
    $chk = preg_replace("/this\.\w+\((?:'[^']*'|item)\)|@L\d+@/u", '', $s);
    if (preg_match('/[A-Za-z_]\w*/u', preg_replace('/\b(true|false|Disp|ChkAll)\b/u', '', $chk))) {
        throw new RuntimeException('変換できない式: ' . $s);
    }
    return preg_replace_callback('/@L(\d+)@/', fn ($m) => $lits[(int) $m[1]], $s);
}

function conv(array $body): string
{
    $o = '';
    $d = 2;
    $ind = fn () => str_repeat('  ', $d);
    foreach ($body as $l) {
        if (preg_match('/^If (.*) Then$/u', $l, $m)) {
            if (preg_match('/^item\.GetType\.Equals\(GetType\((\w+)\)\)$/u', $m[1], $t)) {
                $o .= str_repeat('  ', $d) . "if (this.is(item, '{$t[1]}')) {\n";
            } else {
                $o .= str_repeat('  ', $d) . 'if (' . ex($m[1]) . ") {\n";
            }
            $d++;
        } elseif (preg_match('/^ElseIf (.*) Then$/u', $l, $m)) {
            $d--;
            $o .= str_repeat('  ', $d) . '} else if (' . ex($m[1]) . ") {\n";
            $d++;
        } elseif ($l === 'Else') {
            $d--;
            $o .= str_repeat('  ', $d) . "} else {\n";
            $d++;
        } elseif ($l === 'End If' || $l === 'Next') {
            $d--;
            $o .= str_repeat('  ', $d) . "}\n";
        } elseif (preg_match('/^For Each item As Control In (\w+)\.Controls$/u', $l, $m)) {
            $o .= str_repeat('  ', $d) . "for (const item of this.kids('{$m[1]}')) {\n";
            $d++;
        } elseif (preg_match('/^Dim (\w+) As Boolean = (True|False)$/u', $l, $m)) {
            $o .= str_repeat('  ', $d) . "let {$m[1]} = " . strtolower($m[2]) . "\n";
        } elseif (preg_match('/^(ChkAll) = (True|False)$/u', $l, $m)) {
            $o .= str_repeat('  ', $d) . "{$m[1]} = " . strtolower($m[2]) . "\n";
        } elseif (preg_match('/^Call (\w+)\((.*)\)$/u', $l, $m)) {
            $args = $m[2] === '' ? '' : implode(', ', array_map(fn ($a) => trim($a) === 'item' ? 'item' : ex($a), explode(',', $m[2])));
            $o .= str_repeat('  ', $d) . "this.{$m[1]}($args)\n";
        } elseif (preg_match('/^CType\(item, (\w+)\)\.(Checked|Enabled) = (.*)$/u', $l, $m)) {
            $fn = $m[2] === 'Checked' ? 'setChecked' : 'setEnabled';
            $o .= str_repeat('  ', $d) . "this.$fn(item, " . ex($m[3]) . ")\n";
        } elseif (preg_match('/^(\w+)\.(Checked|Enabled|Visible) = (.*)$/u', $l, $m)) {
            $fn = ['Checked' => 'setChecked', 'Enabled' => 'setEnabled', 'Visible' => 'setVisible'][$m[2]];
            $o .= str_repeat('  ', $d) . "this.$fn('{$m[1]}', " . ex($m[3]) . ")\n";
        } elseif (preg_match('/^(cmb\w+)\.Text = (.*)$/u', $l, $m)) {
            $o .= str_repeat('  ', $d) . "this.setText('{$m[1]}', " . ex($m[2]) . ")\n";
        } elseif (preg_match('/^(dtp\w+)\.Value = Now$/u', $l, $m)) {
            $o .= str_repeat('  ', $d) . "this.setToday('{$m[1]}')\n";
        } elseif (preg_match('/^(cmb\w+)\.SelectedValue = -1$/u', $l, $m)) {
            // 現行：DataSource の無いコンボの SelectedValue は入れても何も変わらない（空にならない）
            $o .= str_repeat('  ', $d) . "// 現行 {$m[1]}.SelectedValue = -1（DataSource が無いので何も変わらない）\n";
        } else {
            throw new RuntimeException('変換できない行: ' . $l);
        }
    }
    if ($d !== 2) {
        throw new RuntimeException('ブロックの数が合わない');
    }
    return $o;
}

$methods = '';
$events = [];
$hi = 0;
$done = [];
foreach ($subs as $s) {
    if (in_array($s['name'], $skip, true) || $s['kind'] === 'Function' || str_contains($s['name'], 'OutPut')) {
        continue;
    }
    if (in_array($s['name'], ['YoyakuKyotu', 'YoyakuSyosai', 'SupportService', 'Mitumori', 'SekyuJoho', 'NyukinJoho', 'KokyakuJoho'], true)) {
        continue;
    }
    $body = conv($s['body']);
    if ($s['handles'] !== '') {
        $hi++;
        $fn = 'h' . $hi . '_' . $s['name'];
        $methods .= "  /** 現行 {$s['name']}（Handles {$s['handles']}） */\n  $fn() {\n$body  }\n\n";
        foreach (explode(',', $s['handles']) as $h) {
            if (! preg_match('/^(\w+)\.(CheckedChanged|TextChanged)$/u', trim($h), $hm)) {
                throw new RuntimeException('Handles: ' . $h);
            }
            $events[$hm[1]][] = $fn;
        }
    } else {
        $args = trim($s['args']);
        $sig = match ($args) {
            '' => '',
            'Disp As Boolean' => 'Disp: boolean',
            'item As Control, Disp As Boolean' => 'item: string, Disp: boolean',
            default => throw new RuntimeException('引数: ' . $args),
        };
        $methods .= "  /** 現行 {$s['name']} */\n  {$s['name']}($sig) {\n$body  }\n\n";
    }
    $done[] = $s['name'];
}

// 使う部品だけの種類（kids に出てくるもの）
$all = [];
foreach ($kids as $p => $cs) {
    foreach ($cs as $c) {
        $all[$c] = $type[$c] ?? '?';
    }
}

echo "// No.62 データ抽出（CSV出力）の画面の連動（現行 Act.CsvData の ActCsvData）\n";
echo "//\n";
echo "// tools/vb2ts/no062_vb2ts.php で Act.CsvData.vb・Act.CsvData.Designer.vb から機械的に作ったもの。手で直さない。\n";
echo "// 現行の WinForms と同じく、チェックを変えたときだけ CheckedChanged が動き、続けて別のチェックが変わると、またその CheckedChanged が動く。\n";
echo "// 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」\n";
echo "/* eslint-disable */\n\n";
echo 'export const TYPES: Record<string, string> = ' . json_encode($all, JSON_UNESCAPED_UNICODE) . "\n\n";
echo "/** 現行 Designer の Controls.Add の順（For Each item In X.Controls の順） */\n";
echo 'export const KIDS: Record<string, string[]> = ' . json_encode($kids, JSON_UNESCAPED_UNICODE) . "\n\n";
echo 'export const CHECKED0: string[] = ' . json_encode($checked0, JSON_UNESCAPED_UNICODE) . "\n";
echo 'export const DISABLED0: string[] = ' . json_encode($disabled0, JSON_UNESCAPED_UNICODE) . "\n\n";
echo "export interface FormState {\n  /** Checked（CheckBox・RadioButton） */\n  c: Record<string, boolean>\n  /** Enabled（無い名前は使える） */\n  e: Record<string, boolean>\n  /** ComboBox の Text */\n  t: Record<string, string>\n  /** DefSet で今日にした DateTimePicker */\n  today: string[]\n  /** Visible（lblAlert） */\n  v: Record<string, boolean>\n}\n\n";
echo "export function initialState(): FormState {\n  const c: Record<string, boolean> = {}\n  for (const n of CHECKED0) c[n] = true\n  const e: Record<string, boolean> = {}\n  for (const n of DISABLED0) e[n] = false\n  return { c, e, t: {}, today: [], v: {} }\n}\n\n";
echo "const EVENTS: Record<string, string[]> = " . json_encode($events, JSON_UNESCAPED_UNICODE) . "\n\n";
echo "export class Form062 {\n  s: FormState\n\n  constructor(s: FormState) {\n    this.s = { c: { ...s.c }, e: { ...s.e }, t: { ...s.t }, today: [], v: { ...s.v } }\n  }\n\n";
echo "  kids(p: string): string[] {\n    return KIDS[p] ?? []\n  }\n\n";
echo "  is(n: string, t: string): boolean {\n    return TYPES[n] === t\n  }\n\n";
echo "  chk(n: string): boolean {\n    return this.s.c[n] === true\n  }\n\n";
echo "  en(n: string): boolean {\n    return this.s.e[n] !== false\n  }\n\n";
echo "  text(n: string): string {\n    return this.s.t[n] ?? ''\n  }\n\n";
echo "  private fire(n: string) {\n    for (const h of EVENTS[n] ?? []) (this as unknown as Record<string, () => void>)[h]()\n  }\n\n";
echo "  /** Checked を変える（変わったときだけ CheckedChanged。RadioButton は同じ枠のほかを外す） */\n";
echo "  setChecked(n: string, v: boolean) {\n    if (this.chk(n) === v) return\n    this.s.c[n] = v\n    if (v && TYPES[n] === 'RadioButton') {\n      for (const p of Object.keys(KIDS)) {\n        if (!KIDS[p].includes(n)) continue\n        for (const o of KIDS[p]) if (o !== n && TYPES[o] === 'RadioButton') this.setChecked(o, false)\n      }\n    }\n    this.fire(n)\n  }\n\n";
echo "  setEnabled(n: string, v: boolean) {\n    this.s.e[n] = v\n  }\n\n";
echo "  setVisible(n: string, v: boolean) {\n    this.s.v[n] = v\n  }\n\n";
echo "  /** ComboBox の Text を変える（変わったときだけ TextChanged） */\n";
echo "  setText(n: string, v: string) {\n    if (this.text(n) === v) return\n    this.s.t[n] = v\n    this.fire(n)\n  }\n\n";
echo "  setToday(n: string) {\n    this.s.today.push(n)\n  }\n\n";
echo $methods;
echo "}\n";
fwrite(STDERR, '写した Sub: ' . count($done) . "\n");

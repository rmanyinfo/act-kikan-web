<?php

declare(strict_types=1);

/**
 * 現行の画面設計（*.Designer.vb）から、部品の置き場所・大きさ・文字・色を取り出して一覧にする
 *
 *   E:\xampp\php\php.exe tools\designer\designer2json.php <Designer.vb> [--abs] [--json]
 *
 * 出力（既定は表）：名前・種類・親・Location（--abs のときはフォームの左上からの座標に直す）・Size・Font・Text・BackColor・ForeColor
 * GroupBox・Panel・TabPage の中の部品の Location は親からの相対なので、--abs で足し合わせる
 * （GroupBox・TabControl の枠の分のずれは足さない。必要なら画面で合わせる）。
 * 2026-12-02 古屋さん依頼「他の画面も Designer.vb の座標どおりに合わせる」
 */

$args = array_slice($argv, 1);
$file = null;
$abs = in_array('--abs', $args, true);
$json = in_array('--json', $args, true);
foreach ($args as $a) {
    if (! str_starts_with($a, '--')) {
        $file = $a;
    }
}
if ($file === null || ! is_file($file)) {
    fwrite(STDERR, "使い方: designer2json.php <Designer.vb> [--abs] [--json]\n");
    exit(1);
}
$text = (string) file_get_contents($file);
$text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
$lines = preg_split('/\r?\n/', $text);
// 2026-12-07 現行アプリとの見比べ（No.14「業種：」「留意区分：」が無い）で見つけた：InitializeComponent の中で
// 「Dim Label5 As System.Windows.Forms.Label」と宣言した部品（Me. の付かない部品）を拾っていなかった。
// こういう部品の行は「Me.」を付けて、ほかの部品と同じに読む
$locals = [];
foreach ($lines as $ln) {
    if (preg_match('/^\s*Dim (\w+) As System\.Windows\.Forms\.\w+/u', $ln, $m)) {
        $locals[] = $m[1];
    }
}
if ($locals !== []) {
    $alt = implode('|', array_map(static fn ($x) => preg_quote($x, '/'), $locals));
    foreach ($lines as &$ln) {
        // 行の頭（Label5.Text = …・Label5 = New …）と Controls.Add(Label5) の中
        $ln = preg_replace('/^(\s*)(' . $alt . ')\b(?=\s*[.=])/u', '$1Me.$2', $ln) ?? $ln;
        $ln = preg_replace('/Controls\.Add\((' . $alt . ')\)/u', 'Controls.Add(Me.$1)', $ln) ?? $ln;
    }
    unset($ln);
}

$ctl = [];
$parent = [];
// Controls.Add の順（WinForms は先に足した部品ほど手前に出る）
$addIdx = [];
$order = [];
$get = static function (string $name) use (&$ctl, &$order): array {
    if (! isset($ctl[$name])) {
        $ctl[$name] = ['name' => $name];
        $order[] = $name;
    }

    return $ctl[$name];
};
foreach ($lines as $ln) {
    $ln = trim($ln);
    if ($ln === '' || str_starts_with($ln, "'")) {
        continue;
    }
    // Me.X = New System.Windows.Forms.Button()
    // フォーム自身のプロパティ（Me.ClientSize = New Size(...) など）は部品ではない
    // 2026-12-04 No.62：部品の名前に日本語があるもの（chkCyu01利用終了日 など）も拾うため /u を付けた
    if (preg_match('/^Me\.(\w+) = New ([\w.]+)\(/u', $ln, $m) && ! in_array($m[1], ['AutoScaleDimensions', 'ClientSize', 'Font', 'Margin', 'Padding', 'Size', 'Location', 'MinimumSize', 'MaximumSize', 'Icon'], true)) {
        $c = $get($m[1]);
        $c['type'] = preg_replace('/^.*\./', '', $m[2]);
        $ctl[$m[1]] = $c;
        continue;
    }
    // Me.Parent.Controls.Add(Me.X)
    if (preg_match('/^Me\.(\w+)\.Controls\.Add\(Me\.(\w+)\)/u', $ln, $m)) {
        $parent[$m[2]] = $m[1];
        $addIdx[$m[2]] = count($addIdx);
        continue;
    }
    if (preg_match('/^Me\.Controls\.Add\(Me\.(\w+)\)/u', $ln, $m)) {
        $parent[$m[1]] = '(form)';
        $addIdx[$m[1]] = count($addIdx);
        continue;
    }
    // 2026-12-04 古屋さん依頼「チェックボックスの見た目を現行に合わせる」：Appearance（Button＝ボタンのように見える）と、印を付けたときの色（FlatAppearance.CheckedBackColor）
    if (preg_match('/^Me\.(\w+)\.(Appearance|FlatAppearance\.CheckedBackColor|FlatAppearance\.BorderColor)\s*=\s*(.+)$/u', $ln, $m)) {
        $c = $get($m[1]);
        if ($m[2] === 'Appearance') {
            $c['appearance'] = preg_replace('/^System\.Windows\.Forms\.\w+\./', '', $m[3]);
        } elseif ($m[2] === 'FlatAppearance.BorderColor') {
            $c['flatBorderColor'] = preg_replace('/^System\.Drawing\.(SystemColors|Color)\./', '', $m[3]);
        } else {
            $c['checkedBackColor'] = preg_replace('/^System\.Drawing\.(SystemColors|Color)\./', '', $m[3]);
        }
        $ctl[$m[1]] = $c;
        continue;
    }
    // Me.X.Prop = value   /  Me.Prop = value（フォーム）
    if (preg_match('/^Me\.(?:(\w+)\.)?(Location|Size|ClientSize|Font|Text|BackColor|ForeColor|TextAlign|Visible|Enabled|AutoSize|BorderStyle|FlatStyle|DropDownStyle|ReadOnly|Dock|Multiline|MaxLength|MaxByteLength|NumericOnly|NumericHyphenOnly|TabIndex|TabStop|UseVisualStyleBackColor|Format|CustomFormat|ScrollBars)\s*=\s*(.+)$/u', $ln, $m)) {
        $name = $m[1] !== '' ? $m[1] : '(form)';
        $c = $get($name);
        $prop = $m[2];
        $v = $m[3];
        switch ($prop) {
            case 'Location':
                if (preg_match('/Point\((-?\d+),\s*(-?\d+)\)/', $v, $p)) {
                    $c['x'] = (int) $p[1];
                    $c['y'] = (int) $p[2];
                }
                break;
            case 'Size':
            case 'ClientSize':
                if (preg_match('/Size\((\d+),\s*(\d+)\)/', $v, $p)) {
                    $c['w'] = (int) $p[1];
                    $c['h'] = (int) $p[2];
                }
                break;
            case 'Font':
                if (preg_match('/Font\("([^"]+)",\s*([\d.]+)!?(?:,\s*System\.Drawing\.FontStyle\.([\w.]+|\([^)]*\)))?/', $v, $p)) {
                    $c['font'] = $p[1];
                    $c['pt'] = (float) $p[2];
                    if (isset($p[3]) && str_contains($p[3], 'Bold')) {
                        $c['bold'] = true;
                    }
                }
                break;
            case 'Text':
                // 改行入りの文字（"..." & ChrW(13) & ChrW(10) & "..."、vbCrLf）も1つの文字にする
                $v2 = preg_replace('/"\s*&\s*(?:Global\.Microsoft\.VisualBasic\.)?(?:ChrW\(13\)\s*&\s*(?:Global\.Microsoft\.VisualBasic\.)?ChrW\(10\)|(?:Microsoft\.VisualBasic\.)?(?:Constants\.)?vbCrLf)\s*&\s*"/', "\n", $v);
                $c['text'] = preg_match('/^"(.*)"$/s', (string) $v2, $p) ? str_replace('""', '"', $p[1]) : $v;
                break;
            case 'BackColor':
            case 'ForeColor':
                $c[lcfirst($prop)] = preg_replace('/^System\.Drawing\.(SystemColors|Color)\./', '', $v);
                break;
            default:
                $c[lcfirst($prop)] = preg_replace('/^System\.Windows\.Forms\.\w+\./', '', $v);
        }
        $ctl[$name] = $c;
    }
}
foreach ($parent as $child => $p) {
    if (isset($ctl[$child])) {
        $ctl[$child]['parent'] = $p;
    }
}
if ($abs) {
    $absPos = function (string $n) use (&$absPos, $ctl): array {
        $c = $ctl[$n] ?? [];
        $x = $c['x'] ?? 0;
        $y = $c['y'] ?? 0;
        $p = $c['parent'] ?? '(form)';
        if ($p !== '(form)' && isset($ctl[$p])) {
            [$px, $py] = $absPos($p);
            $x += $px;
            $y += $py;
        }

        return [$x, $y];
    };
    foreach ($order as $n) {
        if ($n === '(form)') {
            continue;
        }
        [$ctl[$n]['ax'], $ctl[$n]['ay']] = $absPos($n);
    }
}
$rows = array_map(static fn ($n) => $ctl[$n], $order);

// --layout：画面の部品 DesignerForm（kikan/web/src/components/DesignerForm.tsx）に渡す形で出す
if (in_array('--layout', $args, true)) {
    $norm = [
        'ButtonNoFocus' => 'Button', 'CustomTextBox' => 'TextBox', 'MaskedTextBox' => 'TextBox', 'CustomComboBox' => 'ComboBox',
        'CheckBoxNoFocus' => 'CheckBox', 'RadioButtonNoFocus' => 'RadioButton', 'DataGridViewAutoNum' => 'DataGridView',
        // 2026-12-03 No.11 予約詳細の一覧（現行 Act.Yoyaku.ShisetuYoyakuSyosai.DataGridViewEx）も表として出す
        'DataGridViewEx' => 'DataGridView',
    ];
    $keep = ['Label', 'Button', 'TextBox', 'ComboBox', 'DateTimePicker', 'CheckBox', 'RadioButton', 'GroupBox', 'Panel', 'DataGridView',
        'TabControl', 'TabPage', 'PictureBox', 'ProgressBar', 'NumericUpDown', 'StatusStrip', 'ListBox'];
    $form = $ctl['(form)'] ?? [];
    // 描く順：Controls.Add の遅いものから（あとに描くほど手前になるので、現行の重なり方と同じになる）
    usort($rows, static fn ($a, $b) => ($addIdx[$b['name']] ?? -1) <=> ($addIdx[$a['name']] ?? -1));
    $out = ['form' => ['w' => $form['w'] ?? 0, 'h' => $form['h'] ?? 0, 'pt' => $form['pt'] ?? 9, 'back' => $form['backColor'] ?? null, 'text' => $form['text'] ?? ''], 'ctls' => []];
    $ta = static function (?string $v): ?string {
        if ($v === null || ! preg_match('/(Top|Middle|Bottom)(Left|Center|Right)/', $v, $m)) {
            return $v === null ? null : (str_contains($v, 'Right') ? 'TR' : (str_contains($v, 'Center') ? 'TC' : null));
        }

        return $m[1][0] . $m[2][0];
    };
    foreach ($rows as $c) {
        if (($c['name'] ?? '') === '(form)') {
            continue;
        }
        $t = $c['type'] ?? '';
        $t = $norm[$t] ?? $t;
        if (! in_array($t, $keep, true)) {
            continue;
        }
        $o = ['n' => $c['name'], 't' => $t];
        $p = $c['parent'] ?? '(form)';
        if ($p !== '(form)') {
            $o['p'] = $p;
        }
        foreach (['x' => 'x', 'y' => 'y', 'w' => 'w', 'h' => 'h', 'pt' => 'pt', 'b' => 'bold', 'text' => 'text', 'bc' => 'backColor', 'fc' => 'foreColor'] as $k => $src) {
            if (isset($c[$src])) {
                $o[$k] = $c[$src];
            }
        }
        if (isset($c['textAlign']) && ($a = $ta((string) $c['textAlign'])) !== null) {
            $o['ta'] = $a;
        }
        if (($c['visible'] ?? '') === 'False') {
            $o['hide'] = true;
        }
        if (($c['readOnly'] ?? '') === 'True') {
            $o['ro'] = true;
        }
        if (($c['multiline'] ?? '') === 'True') {
            $o['ml'] = true;
        }
        if (isset($c['maxLength']) && ctype_digit((string) $c['maxLength'])) {
            $o['max'] = (int) $c['maxLength'];
        }
        // 共通の入力欄 CustomTextBox の入力制限（2026-12-04 古屋さん依頼「共通の残り」）
        // mb＝Shift_JIS のバイト数の上限（初めの 65535 は書かない）、num＝'n' 数字だけ（頭の「-」は可）／'nh' 数字とハイフン
        if (isset($c['maxByteLength']) && ctype_digit((string) $c['maxByteLength']) && (int) $c['maxByteLength'] < 65535) {
            $o['mb'] = (int) $c['maxByteLength'];
        }
        if (($c['numericOnly'] ?? '') === 'True') {
            $o['num'] = 'n';
        } elseif (($c['numericHyphenOnly'] ?? '') === 'True') {
            $o['num'] = 'nh';
        }
        if (($c['borderStyle'] ?? '') === 'FixedSingle' || ($c['borderStyle'] ?? '') === 'Fixed3D') {
            $o['bs'] = $c['borderStyle'] === 'Fixed3D' ? '3d' : '1';
        }
        // 2026-12-04 古屋さん依頼「入力のボックスの色・デザインを現行に合わせる」
        // dd＝ComboBox の DropDownList（Windows では灰色のボタンのような見た目）、fs＝FlatStyle（'f'＝Flat・'p'＝Popup）
        if ($t === 'ComboBox' && ($c['dropDownStyle'] ?? '') === 'DropDownList') {
            $o['dd'] = true;
        }
        // ap＝CheckBox・RadioButton の Appearance.Button、cbc＝印を付けたときの背景色
        if (($t === 'CheckBox' || $t === 'RadioButton') && ($c['appearance'] ?? '') === 'Button') {
            $o['ap'] = true;
        }
        // fbc＝FlatAppearance.BorderColor（Flat の枠の色。無ければ文字の色）。2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」
        if (isset($c['flatBorderColor'])) {
            $o['fbc'] = $c['flatBorderColor'];
        }
        if (isset($c['checkedBackColor']) && ($t === 'CheckBox' || $t === 'RadioButton')) {
            $o['cbc'] = $c['checkedBackColor'];
        }
        if (($c['flatStyle'] ?? '') === 'Flat' || ($c['flatStyle'] ?? '') === 'Popup') {
            $o['fs'] = $c['flatStyle'] === 'Flat' ? 'f' : 'p';
        }
        if (isset($c['dock'])) {
            $o['dock'] = $c['dock'];
        }
        if (($c['autoSize'] ?? '') === 'True') {
            $o['auto'] = true;
        }
        // 2026-12-04 古屋さん依頼「見た目合わせの続き」：ti＝TabIndex（Tab キーで動く順）、ts＝TabStop が False（Tab キーで止まらない）
        if (isset($c['tabIndex']) && ctype_digit((string) $c['tabIndex'])) {
            $o['ti'] = (int) $c['tabIndex'];
        }
        if (($c['tabStop'] ?? '') === 'False') {
            $o['ts'] = false;
        }
        // 2026-12-04 古屋さん依頼「ボタン周りが現行とちょっと違う」：nv＝ボタンの UseVisualStyleBackColor が False（BackColor で塗る）。
        // True（または書いていなくて BackColor も無い）なら Windows の標準のボタンの色（BackColor は使わない）
        // sb＝複数行の TextBox の ScrollBars（Vertical・Horizontal・Both）。無ければスクロールバーは出ない
        if (isset($c['scrollBars']) && $c['scrollBars'] !== 'None') {
            $o['sb'] = $c['scrollBars'];
        }
        // df＝DateTimePicker の CustomFormat（Format = Custom のとき）。書いていなければ Long（2026年12月 4日）
        if ($t === 'DateTimePicker' && ($c['format'] ?? '') === 'Custom' && isset($c['customFormat']) && preg_match('/^"(.*)"$/s', (string) $c['customFormat'], $fm)) {
            $o['df'] = $fm[1];
        }
        if (in_array($t, ['Button', 'CheckBox', 'RadioButton'], true)) {
            $uv = $c['useVisualStyleBackColor'] ?? null;
            if ($uv === 'False' || ($uv === null && isset($c['backColor']))) {
                $o['nv'] = true;
            }
        }
        $out['ctls'][] = $o;
    }
    echo json_encode($out, JSON_UNESCAPED_UNICODE), "\n";
    exit(0);
}
if ($json) {
    echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
    exit(0);
}
foreach ($rows as $c) {
    $pos = isset($c['x']) ? ($abs && isset($c['ax']) ? "{$c['ax']},{$c['ay']}" : "{$c['x']},{$c['y']}") : '';
    $size = isset($c['w']) ? "{$c['w']}x{$c['h']}" : '';
    $font = isset($c['pt']) ? $c['pt'] . (! empty($c['bold']) ? 'B' : '') : '';
    $extra = [];
    foreach (['backColor', 'foreColor', 'textAlign', 'visible', 'borderStyle', 'autoSize', 'dock', 'readOnly'] as $k) {
        if (isset($c[$k])) {
            $extra[] = "{$k}={$c[$k]}";
        }
    }
    printf("%-24s %-16s %-18s %-10s %-9s %-6s %s %s\n", $c['name'], $c['type'] ?? '', $c['parent'] ?? '', $pos, $size, $font, isset($c['text']) ? '「' . str_replace(["\r", "\n"], ['', '\n'], $c['text']) . '」' : '', implode(' ', $extra));
}

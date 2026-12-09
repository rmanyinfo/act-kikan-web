<?php

namespace App\Services\Common;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Html;

/**
 * 印刷用の HTML（ブラウザの印刷・PDF）を作る Writer。
 * 2026-12-04 古屋さん依頼「AI 確認の NG の直し」：Excel の日本語の日付の書式（曜日・元号・和暦の年）を見えるとおりの文字にしてから書く（JpDateFormat）。
 *
 * 2026-12-04 古屋さん依頼「請求書の帳票　文字が崩れてるし円マークが出てる　縦書きになってる？直して　横にらみして」
 * 「領収書も左に寄ってるし崩れてる」：PhpSpreadsheet の HTML 出力が Excel（現行の VB-Report の印刷）と違うところを、全部の帳票に共通で直す。
 *   1. 文字の書式（「\ @」「@\ \ \ \ "様"」など）の「\」を消していなかった（日本語のフォントで「¥」に見えた）。
 *      空のセルにも書式の文字を出していた。→ 文字の書式は Excel と同じに文字にする（\x は x、"…" はそのまま、_x は空白）。空のセルは何も出さない
 *   2. 「折り返して全体を表示」が無いセルも折り返していた（狭い結合セルで 1 文字ずつ縦に並んだ）。
 *      → 折り返し無しのセルは折り返さず、Excel と同じに右のセルへはみ出して出す（white-space: nowrap）。表の幅は列の幅の合計で固定する
 *   3. 「縮小して全体を表示」を出していなかった → 入らない文字は小さくして入れる（印刷の前に画面で縮める）
 *   4. 縦書き（文字の向き 255）を横に出していた → 縦書きにする
 *   5. 用紙の大きさ（A4・A5 など）・水平/垂直の中央寄せ・拡大縮小（％・ページに合わせる）を出していなかった（領収書は A5 で中央寄せ）→ 出す
 */
class JpHtml extends Html
{
    /** 用紙（PageSetup の番号 → 幅・高さ mm、CSS の名前） */
    private const PAPER = [
        PageSetup::PAPERSIZE_A3 => [297, 420, 'A3'],
        PageSetup::PAPERSIZE_A4 => [210, 297, 'A4'],
        PageSetup::PAPERSIZE_A5 => [148, 210, 'A5'],
        PageSetup::PAPERSIZE_B4 => [257, 364, '257mm 364mm'],
        PageSetup::PAPERSIZE_B5 => [182, 257, '182mm 257mm'],
        PageSetup::PAPERSIZE_LETTER => [215.9, 279.4, 'letter'],
    ];

    /** 出すシート（null：全部）。親の sheetIndex は見えないので自分でも持つ */
    private ?int $jpSheet = 0;

    /** $only：そのシートだけ（CellReport の streamHtml。見本のシートの式を文字にしないため） */
    public function __construct(Spreadsheet $spreadsheet, ?Worksheet $only = null)
    {
        JpDateFormat::apply($spreadsheet, $only);
        self::applyTextFormat($spreadsheet, $only);
        self::keepNumericText($spreadsheet, $only);
        parent::__construct($spreadsheet);
    }

    public function setSheetIndex(int $sheetIndex): static
    {
        $this->jpSheet = $sheetIndex;

        return parent::setSheetIndex($sheetIndex);
    }

    public function writeAllSheets(): static
    {
        $this->jpSheet = null;

        return parent::writeAllSheets();
    }

    /** @return Worksheet[] 出すシート（親の generatePageDeclarations と同じ順・同じ番号） */
    private function jpSheets(): array
    {
        return $this->jpSheet === null ? $this->spreadsheet->getAllSheets() : [$this->spreadsheet->getSheet($this->jpSheet)];
    }

    /**
     * セルの CSS に足す：折り返し・縮小・縦書き。表（table.sheetN）に足す：中央寄せ・拡大縮小に使う値（印刷の前に下のスクリプトで使う）
     * CellReport はここの「table.sheetN …」をページの番号に付け替えて使うので、表のものはここに書く
     */
    public function buildCSS(bool $generateSurroundingHTML = true): array
    {
        $css = parent::buildCSS($generateSurroundingHTML);
        foreach ($this->spreadsheet->getCellXfCollection() as $index => $style) {
            $key = 'td.style' . $index . ', th.style' . $index;
            $al = $style->getAlignment();
            $rot = (int) $al->getTextRotation();
            if ($rot === Alignment::TEXTROTATION_STACK_PHPSPREADSHEET || $rot === Alignment::TEXTROTATION_STACK_EXCEL) {
                $css[$key]['writing-mode'] = 'vertical-rl';
                $css[$key]['text-orientation'] = 'upright';
                $css[$key]['white-space'] = 'pre';
            } elseif (! $al->getWrapText()) {
                $css[$key]['white-space'] = 'pre';
                if ($al->getShrinkToFit()) {
                    $css[$key]['--jp-shrink'] = '1';
                }
            } else {
                // 折り返すセル：Excel は日本語・英数字とも枠の幅で折り返す。改行は改行のまま
                $css[$key]['white-space'] = 'pre-wrap';
                $css[$key]['word-break'] = 'break-all';
            }
        }
        foreach ($this->jpSheets() as $ws) {
            $i = $ws->getParentOrThrow()->getIndex($ws);
            $p = $ws->getPageSetup();
            $m = $ws->getPageMargins();
            [$w, $h] = self::PAPER[$p->getPaperSize()] ?? self::PAPER[PageSetup::PAPERSIZE_A4];
            if ($p->getOrientation() === PageSetup::ORIENTATION_LANDSCAPE) {
                [$w, $h] = [$h, $w];
            }
            // 印刷できる幅・高さ（pt）
            $pw = $w * 72 / 25.4 - ($m->getLeft() + $m->getRight()) * 72;
            $ph = $h * 72 / 25.4 - ($m->getTop() + $m->getBottom()) * 72;
            $t = 'table.sheet' . $i;
            $css[$t]['--jp-pw'] = round($pw, 2);
            $css[$t]['--jp-ph'] = round($ph, 2);
            $css[$t]['--jp-scale'] = $p->getFitToPage() ? 0 : (int) ($p->getScale() ?? 100);
            $css[$t]['--jp-fitw'] = $p->getFitToPage() ? (int) $p->getFitToWidth() : 0;
            $css[$t]['--jp-fith'] = $p->getFitToPage() ? (int) $p->getFitToHeight() : 0;
            $css[$t]['--jp-hc'] = $p->getHorizontalCentered() ? 1 : 0;
            $css[$t]['--jp-vc'] = $p->getVerticalCentered() ? 1 : 0;
            // 既定の行の高さ：テンプレートの sheetFormatPr defaultRowHeight は読み込みで捨てられ、PhpSpreadsheet は Calibri の 15pt にしていた。
            // Excel（日本語版）は標準のフォントの大きさで決まる（ＭＳ Ｐゴシック 11 → 13.5pt）
            $dh = $ws->getDefaultRowDimension()->getRowHeight();
            if ($dh <= 0) {
                $size = (float) $this->spreadsheet->getDefaultStyle()->getFont()->getSize();
                $dh = [9 => 11.25, 10 => 12.0, 11 => 13.5, 12 => 14.25][(int) $size] ?? round($size * 1.25 / 0.75) * 0.75;
            }
            $css[$t . ' tr']['height'] = $dh . 'pt';
            // 既定の列の幅：幅を決めていない列を PhpSpreadsheet は 42pt にしていた（領収書は表が 4 倍の幅になって左に寄った）。
            // テンプレートの既定の列の幅（sheetFormatPr defaultColWidth）にする
            $dw = $ws->getDefaultColumnDimension()->getWidth();
            if ($dw > 0) {
                $pt = \PhpOffice\PhpSpreadsheet\Shared\Drawing::pixelsToPoints(
                    \PhpOffice\PhpSpreadsheet\Shared\Drawing::cellDimensionToPixels($dw, $this->spreadsheet->getDefaultStyle()->getFont())
                );
                $last = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($ws->getHighestColumn());
                $dims = $ws->getColumnDimensions();
                for ($c = 1; $c <= $last; $c++) {
                    $s = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
                    if (! isset($dims[$s]) || $dims[$s]->getWidth() < 0) {
                        $css[$t . ' col.col' . ($c - 1)]['width'] = $pt . 'pt';
                    }
                }
            }
        }
        // セルの中の余白なし・行の高さを文字で広げない（下のスクリプトで、空のセルの文字の大きさを 0 にする）
        $css['td, th']['padding'] = '0';
        $css['td, th']['line-height'] = '1.15';

        return $css;
    }

    /** 用紙の大きさを足した @page（親の @page のあとに書くので、こちらが使われる）と、印刷の前に表を整えるスクリプト */
    /**
     * セルの中の改行：親は改行を <br /> にして改行も残す（文字の飾りのあるセル＝リッチテキストは 2 回 <br /> にする）。
     * セルは white-space: pre（pre-wrap）なので、改行 1 つが 2 行・3 行ぶんになり、2 行目が行の高さの外に出て切れていた
     * （使用料入金チェック表の見出し「預り金（ｻﾎﾟｰﾄｻｰﾋﾞｽ）」）。改行は改行 1 つにする。
     * 2026-12-04 古屋さん依頼「入金チェックは上寄せになってる、おさまりが悪いとかなので直して　これも横にらみ全体直して」
     */
    public function generateSheetData(): string
    {
        return (string) preg_replace('#(?:<br\s*/?>)+(\r?\n)#', '$1', parent::generateSheetData());
    }

    public function generateStyles(bool $generateSurroundingHTML = true): string
    {
        $html = parent::generateStyles($generateSurroundingHTML);
        $page = '';
        foreach ($this->jpSheets() as $k => $ws) {
            $p = $ws->getPageSetup();
            $m = $ws->getPageMargins();
            $size = (self::PAPER[$p->getPaperSize()] ?? self::PAPER[PageSetup::PAPERSIZE_A4])[2];
            $size .= $p->getOrientation() === PageSetup::ORIENTATION_LANDSCAPE ? ' landscape' : ' portrait';
            $hf = self::headerFooterCss($ws);
            $page .= "      @page page{$k} { size: {$size}; margin: {$m->getTop()}in {$m->getRight()}in {$m->getBottom()}in {$m->getLeft()}in; {$hf}}" . PHP_EOL;
            if ($k === 0) {
                // 名前の無いページ（CellReport のページ・ブラウザの既定）も最初のシートと同じ用紙に
                $page .= "      @page { size: {$size}; margin: {$m->getTop()}in {$m->getRight()}in {$m->getBottom()}in {$m->getLeft()}in; {$hf}}" . PHP_EOL;
            }
        }
        $page .= '      @media print { .gridlines td, .gridlines th { border: none; } body { margin: 0; } }' . PHP_EOL;
        if ($generateSurroundingHTML) {
            $pos = strrpos($html, '</style>');
            $html = $pos === false ? $html . '<style type="text/css">' . $page . '</style>' : substr($html, 0, $pos) . $page . substr($html, $pos);
        } else {
            $html .= $page;
        }

        return $html . '    <script>' . self::SCRIPT . '</script>' . PHP_EOL;
    }

    /**
     * Excel のヘッダー・フッター（&L・&C・&R、&P ページ、&N 総ページ、&D 日付、&T 時刻、&A シート名）を @page の余白の箱にする。
     * 2026-12-04 古屋さん依頼「横にらみ」：今まで出していなかった（残高チェック表の題名・期間・出力日時・ページなど 8 本）
     */
    private static function headerFooterCss(Worksheet $ws): string
    {
        $hfo = $ws->getHeaderFooter();
        $css = '';
        foreach (['top' => $hfo->getOddHeader(), 'bottom' => $hfo->getOddFooter()] as $pos => $code) {
            if ($code === '') {
                continue;
            }
            $sec = ['C' => ''];
            $cur = 'C';
            $parts = preg_split('/(&[LCR])/', $code, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
            foreach ($parts as $pt) {
                if (preg_match('/^&([LCR])$/', $pt, $mm)) {
                    $cur = $mm[1];
                    $sec[$cur] = $sec[$cur] ?? '';
                } else {
                    $sec[$cur] = ($sec[$cur] ?? '') . $pt;
                }
            }
            foreach (['L' => 'left', 'C' => 'center', 'R' => 'right'] as $k => $name) {
                $t = $sec[$k] ?? '';
                if (trim($t) === '') {
                    continue;
                }
                $size = preg_match('/&(\d+)/', $t, $sm) ? (int) $sm[1] : 9;
                $bold = str_contains($t, '太字') || str_contains($t, '&B');
                $t = (string) preg_replace('/&"[^"]*"|&\d+|&[BIUSXYEO]/', '', $t);
                $out = [];
                $buf = '';
                $flush = static function () use (&$buf, &$out): void {
                    if ($buf !== '') {
                        $out[] = '"' . addcslashes($buf, '"\\') . '"';
                        $buf = '';
                    }
                };
                for ($i = 0, $n = mb_strlen($t); $i < $n; $i++) {
                    $ch = mb_substr($t, $i, 1);
                    $nx = $i + 1 < $n ? mb_substr($t, $i + 1, 1) : '';
                    if ($ch === '&' && $nx !== '') {
                        $i++;
                        match ($nx) {
                            'P' => [$flush(), $out[] = 'counter(page)'],
                            'N' => [$flush(), $out[] = 'counter(pages)'],
                            'D' => $buf .= date('Y/m/d'),
                            'T' => $buf .= date('H:i'),
                            'A' => $buf .= $ws->getTitle(),
                            '&' => $buf .= '&',
                            default => null,
                        };
                    } else {
                        $buf .= $ch;
                    }
                }
                $flush();
                if ($out === []) {
                    continue;
                }
                $css .= "@{$pos}-{$name} { content: " . implode(' ', $out) . "; font-family: 'ＭＳ Ｐゴシック'; font-size: {$size}pt;" . ($bold ? ' font-weight: bold;' : '') . ' } ';
            }
        }

        return $css;
    }

    /**
     * 印刷の前に表を整える（document.write のあと、読み込みが終わったとき）
     *   ・表の幅を列の幅の合計で固定（はみ出す文字で列が広がらないように。table-layout: fixed で幅 0 にすると、列の幅の合計になる）
     *   ・縮小のセル（--jp-shrink）は、入るまで文字を小さくする
     *   ・拡大縮小：％（--jp-scale）、ページに合わせる（--jp-fitw・--jp-fith）
     *   ・垂直の中央寄せ（--jp-vc）：1 ページに入る表は、上の余白をあけて真ん中に
     */
    private const SCRIPT = <<<'JS'
(function(){
function jp(){
  var shrink=[];
  for(var s=0;s<document.styleSheets.length;s++){var rs;try{rs=document.styleSheets[s].cssRules;}catch(e){continue;}
    for(var r=0;r<rs.length;r++){var x=rs[r];if(x.style&&x.style.getPropertyValue('--jp-shrink')){shrink.push(x.selectorText);}}}
  var tables=document.querySelectorAll('table');
  for(var i=0;i<tables.length;i++){var t=tables[i];if(t.getAttribute('data-jp')){continue;}t.setAttribute('data-jp','1');
    if(t.querySelector('col')){t.style.tableLayout='fixed';t.style.width='0';}
    t.classList.remove('gridlines');}
  // 行の高さ：Excel は決めた高さのまま（文字が入らなければ切る）。HTML は中身で行が広がるので、広がった行の空のセルは文字の大きさを 0 に、
  // 文字のあるセルは高さを決めて切る
  var rh={};
  for(var s2=0;s2<document.styleSheets.length;s2++){var rs2;try{rs2=document.styleSheets[s2].cssRules;}catch(e){continue;}
    for(var r3=0;r3<rs2.length;r3++){var y=rs2[r3];if(y.style&&/^table\.\S+ tr(\.row\d+)?$/.test(y.selectorText||'')&&y.style.height){rh[y.selectorText]=y.style.height;}}}
  var trs=document.querySelectorAll('table tr'),grow=[];
  for(var q=0;q<trs.length;q++){var tr=trs[q],tbl=tr.closest('table');if(!tbl){continue;}var tc='table.'+tbl.className.split(' ')[0];
    var hv=rh[tc+' tr.'+(tr.className.split(' ')[0]||'x')]||rh[tc+' tr'];if(!hv){continue;}
    var ex=!!rh[tc+' tr.'+(tr.className.split(' ')[0]||'x')];
    var hp=parseFloat(hv)*(hv.indexOf('pt')>0?96/72:1);if(tr.offsetHeight>hp+1){grow.push([tr,hp,ex]);}}
  // 2026-12-04：高さを決めていない行（Excel の自動の高さ）は、折り返した文字に合わせて広がる（Excel と同じ）。ただし結合したセルは
  // Excel でも行の高さを決めるときに見ないので、横につないだセルだけ 1 行の高さで切る（No.41 財団用で、2 段の文字が重なっていた）
  for(var g=0;g<grow.length;g++){var cells=grow[g][0].children;
    for(var u=0;u<cells.length;u++){var cl=cells[u];if(cl.rowSpan>1){continue;}if(!grow[g][2]&&cl.colSpan<2){continue;}
      if(!cl.textContent.replace(/\s/g,'')&&!cl.querySelector('img')){cl.style.fontSize='0';cl.style.lineHeight='0';}
      else if(!cl.getAttribute('data-jph')){cl.setAttribute('data-jph','1');var hd=document.createElement('div');var va=getComputedStyle(cl).verticalAlign;hd.style.cssText='height:'+grow[g][1]+'px;overflow:hidden;display:flex;flex-direction:column;justify-content:'+(va==='middle'?'center':va==='bottom'?'flex-end':'flex-start')+';';
        while(cl.firstChild){hd.appendChild(cl.firstChild);}cl.appendChild(hd);}}}
  if(shrink.length){var tds=document.querySelectorAll(shrink.join(','));
    for(var j=0;j<tds.length;j++){var d=tds[j];if(!d.textContent.replace(/\s/g,'')){continue;}
      var fs=parseFloat(getComputedStyle(d).fontSize),n=0;
      while(d.scrollWidth>d.clientWidth+1&&fs>3&&n<40){fs=fs*0.92;d.style.fontSize=fs+'px';n++;}}}
  // はみ出す文字：Excel は隣の空のセルにだけはみ出し、文字のあるセルの手前で切る（先に全部測ってから直す）
  // 2026-12-04 古屋さん依頼「残りの帳票を出して確かめる」：右寄せ（中央寄せ）の文字は、Excel では左（両側）の空のセルへはみ出す。
  // HTML はいつも右へはみ出すので、入る場合も左へずらして出す（変更取消申込書の「担当：」が右の担当者名に重なっていた）
  var all=document.querySelectorAll('td'),fix=[];
  // 右寄せの文字が左にはみ出して使う空のセルに印を付ける（左寄せの文字は、その印のあるセルの手前で切る。重なって読めなくなるため。
  // 変更取消申込書の「受付:」は、左の担当者名のはみ出しより先に出す）
  for(var a0=0;a0<all.length;a0++){var e0=all[a0];if(e0.scrollWidth<=e0.clientWidth+1){continue;}var s0=getComputedStyle(e0);
    if(s0.whiteSpace!=='pre'||(s0.textAlign!=='right'&&s0.textAlign!=='end')){continue;}
    var need=e0.scrollWidth-e0.clientWidth;for(var n0=e0.previousElementSibling;n0&&need>0;n0=n0.previousElementSibling){if(n0.textContent.replace(/\s/g,'')){break;}n0.setAttribute('data-jpr','1');need-=n0.offsetWidth;}}
  for(var a=0;a<all.length;a++){var e=all[a];if(e.getAttribute('data-jpc')||e.scrollWidth<=e.clientWidth+1){continue;}
    var st=getComputedStyle(e);if(st.whiteSpace!=='pre'||st.writingMode!=='horizontal-tb'){continue;}
    var al=st.textAlign,room=0,dir=(al==='right'||al==='end')?'previousElementSibling':'nextElementSibling';
    for(var nb=e[dir];nb;nb=nb[dir]){if(nb.textContent.replace(/\s/g,'')||nb.querySelector('img')||(dir==='nextElementSibling'&&nb.getAttribute('data-jpr'))){break;}room+=nb.offsetWidth;}
    if(al==='center'){var r2=0;for(var pb=e.previousElementSibling;pb;pb=pb.previousElementSibling){if(pb.textContent.replace(/\s/g,'')){break;}r2+=pb.offsetWidth;}room=2*Math.min(room,r2);}
    if(e.scrollWidth>e.clientWidth+room+1){fix.push([e,e.clientWidth+room,al]);}
    else if(al==='right'||al==='end'||al==='center'){fix.push([e,Math.min(e.scrollWidth,e.clientWidth+room),al]);}}
  for(var f=0;f<fix.length;f++){var fe=fix[f][0];fe.setAttribute('data-jpc','1');var sp=document.createElement('div');
    sp.style.cssText='overflow:hidden;white-space:pre;width:'+fix[f][1]+'px;'+(fix[f][2]==='right'||fix[f][2]==='end'?'margin-left:'+(fe.clientWidth-fix[f][1])+'px;display:flex;justify-content:flex-end;':fix[f][2]==='center'?'margin-left:'+((fe.clientWidth-fix[f][1])/2)+'px;text-align:center;':'');
    while(fe.firstChild){sp.appendChild(fe.firstChild);}fe.appendChild(sp);}
  // 2026-12-04 古屋さん依頼「印刷のレイアウトは崩れてる」：同じ用紙・同じ拡大縮小のページは同じ倍率にする（Excel の拡大縮小はシートで 1 つ。ページごとに大きさが変わらないように）
  var jpl=[],zmin={};
  for(var k=0;k<tables.length;k++){var tb=tables[k];if(tb.getAttribute("data-jpz")){continue;}var cs=getComputedStyle(tb);
    var pw=parseFloat(cs.getPropertyValue('--jp-pw'))*96/72,ph=parseFloat(cs.getPropertyValue('--jp-ph'))*96/72;
    var sc=parseFloat(cs.getPropertyValue('--jp-scale')),fw=parseFloat(cs.getPropertyValue('--jp-fitw')),fh=parseFloat(cs.getPropertyValue('--jp-fith'));
    var hc=parseFloat(cs.getPropertyValue('--jp-hc'))===1,vc=parseFloat(cs.getPropertyValue('--jp-vc'))===1;
    // 印刷する範囲：Excel は文字・画像・罫線・塗りのあるセルまでを印刷する（書式だけの空の列・行は印刷しない）
    var tr0=tb.getBoundingClientRect(),ew=0,eh=0,cl2=tb.querySelectorAll('td,img');
    for(var x2=0;x2<cl2.length;x2++){var el=cl2[x2],ok=el.tagName==='IMG';
      if(!ok){if(el.textContent.replace(/\s/g,'')){ok=true;}else{var es=getComputedStyle(el);
        ok=(es.borderTopStyle!=='none'&&parseFloat(es.borderTopWidth)>0)||(es.borderBottomStyle!=='none'&&parseFloat(es.borderBottomWidth)>0)||(es.borderLeftStyle!=='none'&&parseFloat(es.borderLeftWidth)>0)||(es.borderRightStyle!=='none'&&parseFloat(es.borderRightWidth)>0)||(es.backgroundColor!=='rgba(0, 0, 0, 0)'&&es.backgroundColor!=='rgb(255, 255, 255)');}}
      if(ok){var br=el.getBoundingClientRect();ew=Math.max(ew,br.right-tr0.left);eh=Math.max(eh,br.bottom-tr0.top);}}
    if(ew<=0||eh<=0){ew=tb.offsetWidth;eh=tb.offsetHeight;}
    var z=1;if(sc>0&&sc!==100){z=sc/100;}else if(sc===0){
      if(fw>0){z=Math.min(z,fw*pw/ew);}if(fh>0){z=Math.min(z,fh*ph/eh);}}
    // 用紙に入らないシート：現行は VB-Report の OverFit = True（Act.Common Report.vb ReportOptionSet「ページを画面に合わせる」）で、見本のシート 1 枚を 1 ページに出す（請求書は A4 に縮めて入る）。
    // 幅は用紙に合わせて縮める。高さは 1.5 倍までなら縮める（それより長いものは何ページにも分けて出す帳票）。
    // 2026-12-04 古屋さん依頼「横にらみ全体直して」：拡大縮小が 100% 以外（入金日計表 95% など）でも同じにする（40 行目のあとの 2 行が次の紙に出ていた）
    // 2026-12-04：「次のページ数に合わせる」（横 1・縦 自動）のテンプレートも同じ（OverFit で 1 ページ）。No.42 提携企業別明細で、最後の 2 行と計が次の紙に出ていた
    if(sc>0){if(ew*z>pw){z=pw/ew;}}if(sc>=0&&eh*z>ph&&eh*z<=ph*1.5){z=ph/eh;}
    var gk=[pw,ph,sc,fw,fh].join(',');zmin[gk]=Math.min(zmin[gk]===undefined?z:zmin[gk],z);jpl.push([tb,gk,ew,eh,pw,ph,hc,vc]);}
  for(var q=0;q<jpl.length;q++){var tb=jpl[q][0],z=zmin[jpl[q][1]],ew=jpl[q][2],eh=jpl[q][3],pw=jpl[q][4],ph=jpl[q][5],hc=jpl[q][6],vc=jpl[q][7];
    tb.setAttribute('data-jpz','1');
    if(z!==1){tb.style.zoom=z;}
    // 印刷する範囲の外（右・下の空の列・行）は出さない。中央寄せはその範囲で
    // 2026-12-04：下の罫線（セルの外へ半分出る）が切れないよう、高さに 2px 足す（用紙の高さまで）。No.41 財団用の最後の行の下の線が出ていなかった
    // 2026-12-09 古屋さん確認（No.24 NG「出力したPDFの右のグリッド線が消えてる」）：右の罫線も同じく半分外へ出るので、幅にも 2px 足す（用紙の幅まで）
    var wr=document.createElement('div'),ww=Math.min(ew*z+2,pw),wh=Math.min(eh*z+2,ph);
    wr.style.cssText='overflow:hidden;width:'+ww+'px;'+(eh*z<=ph?'height:'+wh+'px;':'')+(hc?'margin-left:auto;margin-right:auto;':'')+(vc&&wh<ph?'margin-top:'+((ph-wh)/2)+'px;':'');
    tb.style.marginLeft='0';tb.style.marginRight='0';tb.parentNode.insertBefore(wr,tb);wr.appendChild(tb);}
}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',jp);}else{jp();}
window.addEventListener('load',jp);
window.addEventListener('beforeprint',jp);
})();
JS;

    /**
     * 文字の書式（@ のある書式）を、Excel と同じ見え方の文字にする。
     *   ・空のセル：何も出さない（Excel は空のセルに書式の文字を出さない）
     *   ・文字のセル：書式の文字の部分（4 つ目、1 つしか無いときはそれ）で、@ を値に、"…" と \x を文字に、_x を空白にする
     *   ・数のセル：文字だけの書式なら、そのままの数（標準）
     */
    public static function applyTextFormat(Spreadsheet $book, ?Worksheet $only = null): void
    {
        $targets = [];
        foreach ($book->getCellXfCollection() as $i => $xf) {
            $code = $xf->getNumberFormat()->getFormatCode();
            $sec = self::textSection($code);
            if ($sec !== null) {
                $targets[$i] = $sec;
            }
        }
        if ($targets === []) {
            return;
        }
        // 書式だけ変えた xf を 1 つずつ作っておく（セルごとに書式を変えると遅いので）
        $alt = static function (int $xf, string $code) use ($book): int {
            $st = clone $book->getCellXfByIndex($xf);
            $st->getNumberFormat()->setFormatCode($code);
            $same = $book->getCellXfByHashCode($st->getHashCode());
            if ($same instanceof \PhpOffice\PhpSpreadsheet\Style\Style) {
                return $same->getIndex();
            }
            $book->addCellXf($st);

            return $st->getIndex();
        };
        $toText = [];
        $toGeneral = [];
        foreach ($only !== null ? [$only] : $book->getWorksheetIterator() as $ws) {
            foreach ($ws->getCellCollection()->getCoordinates() as $c) {
                $cell = $ws->getCell($c);
                $xf = $cell->getXfIndex();
                if (! isset($targets[$xf])) {
                    continue;
                }
                $v = $cell->getValue();
                if ($cell->isFormula()) {
                    try {
                        $v = $cell->getCalculatedValue();
                    } catch (\Throwable) {
                        continue;
                    }
                }
                if ($v instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
                    $v = $v->getPlainText();
                }
                if ($v === null || $v === '') {
                    $cell->setValueExplicit(null, DataType::TYPE_NULL);
                    $cell->setXfIndex($toGeneral[$xf] ??= $alt($xf, 'General'));
                } elseif (is_string($v)) {
                    $cell->setValueExplicit(self::renderText($targets[$xf], $v), DataType::TYPE_STRING);
                    $cell->setXfIndex($toText[$xf] ??= $alt($xf, '@'));
                } elseif (is_int($v) || is_float($v)) {
                    if ($cell->isFormula()) {
                        $cell->setValueExplicit($v, DataType::TYPE_NUMERIC);
                    }
                    $cell->setXfIndex($toGeneral[$xf] ??= $alt($xf, 'General'));
                }
            }
        }
    }

    /**
     * 数字だけの文字のセル（例：予約番号「2305184」を文字で書いたもの）は、Excel では書式に関係なくそのまま出る。
     * PhpSpreadsheet の HTML は文字でも数として書式に通す（No.39 サポートサービス一覧で、書式が h:mm の予約番号の列が「0:00」になっていた）。
     * Web 版の Excel（ダウンロード）とそろえるため、こういうセルの書式を「@」（文字）にする。2026-12-04
     */
    public static function keepNumericText(Spreadsheet $book, ?Worksheet $only = null): void
    {
        $alt = [];
        foreach ($only !== null ? [$only] : $book->getWorksheetIterator() as $ws) {
            foreach ($ws->getCellCollection()->getCoordinates() as $c) {
                $cell = $ws->getCell($c);
                if ($cell->getDataType() !== DataType::TYPE_STRING) {
                    continue;
                }
                $v = $cell->getValue();
                if (! is_string($v) || ! is_numeric($v)) {
                    continue;
                }
                $xf = $cell->getXfIndex();
                $code = $book->getCellXfByIndex($xf)->getNumberFormat()->getFormatCode();
                if ($code === 'General' || $code === '@' || $code === '') {
                    continue;
                }
                if (! isset($alt[$xf])) {
                    $st = clone $book->getCellXfByIndex($xf);
                    $st->getNumberFormat()->setFormatCode('@');
                    $same = $book->getCellXfByHashCode($st->getHashCode());
                    if ($same instanceof \PhpOffice\PhpSpreadsheet\Style\Style) {
                        $alt[$xf] = $same->getIndex();
                    } else {
                        $book->addCellXf($st);
                        $alt[$xf] = $st->getIndex();
                    }
                }
                $cell->setXfIndex($alt[$xf]);
            }
        }
    }

    /** 書式の中の文字の部分（@ のある部分）。@ が無い・書き直しの要らない書式（@ だけ）は null */
    private static function textSection(string $code): ?string
    {
        if ($code === '@' || ! str_contains($code, '@')) {
            return null;
        }
        $secs = [];
        $cur = '';
        $q = false;
        for ($i = 0, $n = strlen($code); $i < $n; $i++) {
            $ch = $code[$i];
            if ($ch === '"') {
                $q = ! $q;
            } elseif (! $q && $ch === '\\' && $i + 1 < $n) {
                $cur .= $ch . $code[++$i];

                continue;
            } elseif (! $q && $ch === ';') {
                $secs[] = $cur;
                $cur = '';

                continue;
            }
            $cur .= $ch;
        }
        $secs[] = $cur;
        $sec = count($secs) >= 4 ? $secs[3] : (count($secs) === 1 ? $secs[0] : null);
        if ($sec === null || ! preg_match('/@/', (string) preg_replace('/"[^"]*"|\\\\./u', '', $sec))) {
            return null;
        }

        return $sec;
    }

    /** 文字の部分を値で組み立てる */
    private static function renderText(string $sec, string $value): string
    {
        $out = '';
        $chars = mb_str_split($sec);
        $n = count($chars);
        for ($i = 0; $i < $n; $i++) {
            $ch = $chars[$i];
            if ($ch === '"') {
                while (++$i < $n && $chars[$i] !== '"') {
                    $out .= $chars[$i];
                }
            } elseif ($ch === '\\') {
                $out .= $chars[++$i] ?? '';
            } elseif ($ch === '@') {
                $out .= $value;
            } elseif ($ch === '_') {
                $i++;
                $out .= ' ';
            } elseif ($ch === '*') {
                $i++;
            } elseif ($ch === '[') {
                while (++$i < $n && $chars[$i] !== ']') {
                }
            } else {
                $out .= $ch;
            }
        }

        return $out;
    }
}

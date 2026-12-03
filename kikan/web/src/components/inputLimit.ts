// 現行の共通の入力欄 CustomTextBox（Act.ControlLibrary）の入力制限
//   MaxByteLength     … Shift_JIS のバイト数の上限（全角 2・半角 1）
//   NumericOnly       … 数字だけ（いちばん頭の「-」は可）
//   NumericHyphenOnly … 数字とハイフンだけ
// layouts/*.json の mb・num（tools/designer/designer2json.php が Designer.vb から書き出す）を DesignerForm が使う。
// 2026-12-04 古屋さん依頼「No.4 メニュー・共通の残り（No.65/67/68/69/70）」

export interface Limit {
  /** バイト数の上限 */
  mb?: number
  /** 'n' 数字だけ、'nh' 数字とハイフン */
  num?: string
}

/** Shift_JIS のバイト数（ASCII と半角カナは 1、それ以外は 2 とみなす） */
export function sjisBytes(s: string): number {
  let n = 0
  for (const ch of s) n += /^[\x00-\x7F｡-ﾟ]$/.test(ch) ? 1 : 2
  return n
}

/** 頭から bytes バイトまでに切る（全角の途中では切らない。現行 CutByte） */
export function cutBytes(s: string, bytes: number): string {
  let out = ''
  let n = 0
  for (const ch of s) {
    const b = sjisBytes(ch)
    if (n + b > bytes) break
    out += ch
    n += b
  }
  return out
}

/** 現行 StrConv(c, vbNarrow) の数字・ハイフンだけ（全角の「０」〜「９」「－」「ー」を半角にして比べる） */
function narrow(ch: string): string {
  const c = ch.charCodeAt(0)
  if (c >= 0xff10 && c <= 0xff19) return String.fromCharCode(c - 0xfee0)
  if (ch === '－') return '-'
  return ch
}

export interface LimitResult {
  /** 入れる値（null は入れない＝前のまま） */
  value: string | null
  /** 貼り付けで出すメッセージ */
  message?: string
}

/**
 * 前の値 prev から next に変わるときの入力制限（現行 OnChar・OnPaste）。
 * 変わったところ（前と後ろの同じ所を除いた所）を、打った文字・貼り付けた文字とみなして調べる。
 *  - 数字だけ：数字以外は入れない（いちばん頭に入れる「-」は可）。貼り付けのときは「数値以外が入力されました」
 *  - 数字とハイフン：数字・「-」以外は入れない。貼り付けのときは「数値、ハイフン以外が入力されました」
 *  - バイト数：入りきらない分を切る（入る所が無ければ入れない）
 */
export function applyLimit(prev: string, next: string, lim: Limit, pasted: boolean): LimitResult {
  if (!lim.mb && !lim.num) return { value: next }
  // 前と後ろの同じ所
  let head = 0
  while (head < prev.length && head < next.length && prev[head] === next[head]) head++
  let tail = 0
  while (tail < prev.length - head && tail < next.length - head && prev[prev.length - 1 - tail] === next[next.length - 1 - tail]) tail++
  const removed = prev.slice(head, prev.length - tail)
  let inserted = next.slice(head, next.length - tail)
  if (inserted === '') return { value: next }

  if (lim.num === 'n' || lim.num === 'nh') {
    const chars = [...inserted]
    for (let i = 0; i < chars.length; i++) {
      const c = narrow(chars[i])
      if (c >= '0' && c <= '9') continue
      if (c === '-' && (lim.num === 'nh' || (head === 0 && i === 0))) continue
      return pasted ? { value: null, message: lim.num === 'n' ? '数値以外が入力されました' : '数値、ハイフン以外が入力されました' } : { value: null }
    }
  }
  if (lim.mb) {
    const remain = lim.mb - (sjisBytes(prev) - sjisBytes(removed))
    if (remain <= 0) return { value: null }
    if (sjisBytes(inserted) > remain) {
      inserted = cutBytes(inserted, remain)
      if (inserted === '') return { value: null }
    }
  }
  return { value: prev.slice(0, head) + inserted + prev.slice(prev.length - tail) }
}

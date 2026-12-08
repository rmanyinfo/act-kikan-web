// 現行の jquery.validationEngine（Web管理 MN0002・MN0003 の入力の確かめ）と同じ見た目の吹き出し
//   ・見た目は現行の shared/css/validationEngine.jquery.css をそのまま使う（.formError・.formErrorContent・.formErrorArrow）
//   ・吹き出しは入力欄の右上（topRight：欄の右端から 30px 左、欄の上に重ねる）。押すと消える
//   ・文言と確かめ方は現行の jquery.validationEngine-ja.js のもの（下の RULES）
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { useLayoutEffect, useRef, useState } from 'react'

/** 現行 jquery.validationEngine-ja.js の規則（使うものだけ）。空の欄は required 以外は確かめない（現行のまま） */
export const RULES = {
  required: (v: string) => (v.trim() === '' ? '* 必須項目です' : null),
  integer: (v: string) => (v !== '' && !/^[-+]?\d+$/.test(v) ? '* 整数を半角で入力してください' : null),
  date: (v: string) => (v !== '' && !/^\d{4}[/-](0?[1-9]|1[012])[/-](0?[1-9]|[12][0-9]|3[01])$/.test(v) ? '* 日付は半角で YYYY-MM-DD の形式で入力してください' : null),
  email: (v: string) =>
    v !== '' && !/^((([a-z]|\d|[!#$%&'*+\-/=?^_`{|}~]|[ -퟿豈-﷏ﷰ-￯])+(\.([a-z]|\d|[!#$%&'*+\-/=?^_`{|}~]|[ -퟿豈-﷏ﷰ-￯])+)*)|((\x22)((((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(([\x01-\x08\x0b\x0c\x0e-\x1f\x7f]|\x21|[\x23-\x5b]|[\x5d-\x7e]|[ -퟿豈-﷏ﷰ-￯])|(\\([\x01-\x09\x0b\x0c\x0d-\x7f]|[ -퟿豈-﷏ﷰ-￯]))))*(((\x20|\x09)*(\x0d\x0a))?(\x20|\x09)+)?(\x22)))@((([a-z]|\d|[ -퟿豈-﷏ﷰ-￯])|(([a-z]|\d|[ -퟿豈-﷏ﷰ-￯])([a-z]|\d|-|\.|_|~|[ -퟿豈-﷏ﷰ-￯])*([a-z]|\d|[ -퟿豈-﷏ﷰ-￯])))\.)+(([a-z]|[ -퟿豈-﷏ﷰ-￯])|(([a-z]|[ -퟿豈-﷏ﷰ-￯])([a-z]|\d|-|\.|_|~|[ -퟿豈-﷏ﷰ-￯])*([a-z]|[ -퟿豈-﷏ﷰ-￯])))\.?$/i.test(v)
      ? '* アドレスが正しくありません'
      : null,
  maxSize: (n: number) => (v: string) => (v.length > n ? `* ${n}文字以下にしてください` : null),
}

export type Rule = (v: string) => string | null

/** 規則を順に当て、最初に引っかかった文言（現行は 1 つの欄で引っかかったものを <br/> でつないでいたが、ここで使う欄は 1 つずつしか引っかからない） */
export function validate(v: string, rules: Rule[]): string | null {
  for (const r of rules) {
    const m = r(v)
    if (m) return m
  }
  return null
}

/**
 * 吹き出し。入力欄のすぐ前に置く（現行の field.before(prompt) と同じ）。forRef の欄の右上に出す
 */
export function ValidationPrompt({ text, forRef, onClose }: {
  text: string | null
  forRef: React.RefObject<HTMLElement | null>
  onClose: () => void
}) {
  const ref = useRef<HTMLDivElement>(null)
  const [pos, setPos] = useState<{ top: number; left: number; marginTop: number } | null>(null)

  useLayoutEffect(() => {
    const p = ref.current
    const f = forRef.current
    if (!text || !p || !f) return
    // 現行 _calculatePosition（topRight）：left＝欄の左＋欄の幅−30、top＝欄の上、marginTop＝−吹き出しの高さ
    const cb = (p.offsetParent as HTMLElement | null) ?? document.body
    const fr = f.getBoundingClientRect()
    const cr = cb.getBoundingClientRect()
    const isBody = cb === document.body && getComputedStyle(cb).position === 'static'
    const cs = getComputedStyle(f)
    const width = fr.width - parseFloat(cs.paddingLeft) - parseFloat(cs.paddingRight) - parseFloat(cs.borderLeftWidth) - parseFloat(cs.borderRightWidth)
    const top = isBody ? fr.top + window.scrollY : fr.top - cr.top + cb.scrollTop
    const left = isBody ? fr.left + window.scrollX : fr.left - cr.left + cb.scrollLeft
    setPos({ top, left: left + width - 30, marginTop: -p.offsetHeight })
  }, [text, forRef])

  if (!text) return null
  return (
    <div
      ref={ref}
      className="formError"
      onClick={onClose}
      style={{ position: 'absolute', top: pos?.top ?? 0, left: pos?.left ?? 0, marginTop: pos?.marginTop ?? 0, opacity: pos ? 0.87 : 0 }}
    >
      <div className="formErrorContent">{text}</div>
      <div className="formErrorArrow">
        {[10, 9, 8, 7, 6, 5, 4, 3, 2, 1].map((n) => <div key={n} className={`line${n}`} />)}
      </div>
    </div>
  )
}

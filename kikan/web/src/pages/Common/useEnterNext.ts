// Enter で次の入力へ移る共通部品（現行 Act.BaseForm.Hanyo の FormHanyo と同じ動き）
//
// 現行（FormHanyo.vb）：
//   ・Enter        → 次のコントロールへ（SelectNextControl）
//   ・Shift+Enter  → 前のコントロールへ
//   ・Ctrl+Enter   → 何もしない
//   ・Enter の入力そのもの（ビープ音）は消す
// 現行の画面はほとんどが FormHanyo を継承しているので、Web版の画面もこれを使う。
//
// 使い方：
//   const formRef = useRef<HTMLDivElement>(null)
//   useEnterNext(formRef)
//   return <div ref={formRef}> ... 入力欄 ... </div>
//
// Enter を自分で使う部品（複数行の入力欄、ボタン、送信したい欄など）は data-enter="self" を付けると対象外になる。
// 2026-12-01 古屋さん依頼（共通部品①：Enter で次の入力へ）
import { useEffect, type RefObject } from 'react'

/** Tab で移れる要素（無効・非表示・tabindex=-1 は除く） */
const FOCUSABLE = [
  'input:not([type="hidden"])',
  'select',
  'textarea',
  'button',
  'a[href]',
  '[tabindex]',
]
  .map((s) => `${s}:not([disabled]):not([tabindex="-1"])`)
  .join(',')

function isVisible(el: HTMLElement): boolean {
  return el.offsetParent !== null || el.getClientRects().length > 0
}

/** 範囲内でフォーカスできる要素を、画面の順番（tabIndex を考慮）で並べる */
export function focusableElements(root: HTMLElement): HTMLElement[] {
  // 現行の SelectNextControl は読み取り専用の欄にも止まるので、ここでも除かない
  const all = Array.from(root.querySelectorAll<HTMLElement>(FOCUSABLE)).filter(isVisible)
  // tabIndex が正の数のものを先に（小さい順）、残りは書いた順（現行の TabIndex 順に相当）
  const positive = all.filter((el) => el.tabIndex > 0).sort((a, b) => a.tabIndex - b.tabIndex)
  const rest = all.filter((el) => el.tabIndex <= 0)
  return [...positive, ...rest]
}

/** 現行の SelectNextControl(ActiveControl, forward, tabStopOnly=True, nested=True, wrap=True) と同じく、端では反対側へ回る */
export function moveFocus(root: HTMLElement, from: HTMLElement, forward: boolean): void {
  const list = focusableElements(root)
  if (list.length === 0) return
  const i = list.indexOf(from)
  const next = i < 0 ? list[0] : list[(i + (forward ? 1 : -1) + list.length) % list.length]
  next.focus()
  if (next instanceof HTMLInputElement && (next.type === 'text' || next.type === 'number' || next.type === '')) {
    next.select()
  }
}

export function useEnterNext(rootRef: RefObject<HTMLElement>): void {
  useEffect(() => {
    const root = rootRef.current
    if (!root) return

    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key !== 'Enter' || e.ctrlKey || e.altKey || e.metaKey || e.isComposing) return
      const target = e.target as HTMLElement | null
      if (!target || !root.contains(target)) return
      // Enter を自分で使う部品は対象外
      if (target.closest('[data-enter="self"]')) return
      if (target instanceof HTMLTextAreaElement) return
      if (target instanceof HTMLButtonElement || target instanceof HTMLAnchorElement) return

      e.preventDefault()
      moveFocus(root, target, !e.shiftKey)
    }

    root.addEventListener('keydown', onKeyDown)
    return () => root.removeEventListener('keydown', onKeyDown)
  }, [rootRef])
}

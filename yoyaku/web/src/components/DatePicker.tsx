// 現行の jQuery UI datepicker（日本語の設定 jquery.ui.datepicker-ja.js）と同じ見た目・動きの日付の選択
//   ・Web管理 MN0002 の「開催日」で使う（現行 $('#staymdfrom').datepicker()）
//   ・見た目は現行の shared/css/base/jquery.ui.all.css をそのまま使う（#ui-datepicker-div と同じクラスの組み立て）
//   ・欄を押す（フォーカス）と欄の下に出る。日を押すと「yyyy/mm/dd」が入って閉じる。外を押す・Esc で閉じる
//   ・欄に日付が入っていれば、その月を出す。今日は ui-state-highlight、選んでいる日は ui-state-active
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { useEffect, useRef, useState } from 'react'
import { createPortal } from 'react-dom'

const DAY_NAMES = ['日曜日', '月曜日', '火曜日', '水曜日', '木曜日', '金曜日', '土曜日']
const DAY_MIN = ['日', '月', '火', '水', '木', '金', '土']

const pad = (n: number) => String(n).padStart(2, '0')

/** 欄の文字を日付にする（現行は dateFormat 'yy/mm/dd' で読めなければ今日の月） */
function parse(v: string): Date | null {
  const m = /^(\d{4})\/(\d{1,2})\/(\d{1,2})$/.exec(v.trim())
  if (!m) return null
  const d = new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]))
  return d.getMonth() === Number(m[2]) - 1 ? d : null
}

/**
 * input に付ける。open は欄にフォーカスがあるとき true にする（親が持つ）
 */
export function DatePicker({ anchor, value, open, onSelect, onClose }: {
  anchor: React.RefObject<HTMLInputElement | null>
  value: string
  open: boolean
  onSelect: (v: string) => void
  onClose: () => void
}) {
  const sel = parse(value)
  const [view, setView] = useState(() => {
    const b = sel ?? new Date()
    return { y: b.getFullYear(), m: b.getMonth() }
  })
  const box = useRef<HTMLDivElement>(null)
  const [pos, setPos] = useState({ top: 0, left: 0 })

  // 開くたびに、欄の日付（無ければ今日）の月にする・欄の下に置く
  useEffect(() => {
    if (!open) return
    const b = parse(anchor.current?.value ?? '') ?? new Date()
    setView({ y: b.getFullYear(), m: b.getMonth() })
    const r = anchor.current?.getBoundingClientRect()
    if (r) setPos({ top: r.bottom + window.scrollY, left: r.left + window.scrollX })
  }, [open, anchor])

  // 外を押したら閉じる・Esc で閉じる
  useEffect(() => {
    if (!open) return
    const down = (e: MouseEvent) => {
      const t = e.target as Node
      if (box.current?.contains(t) || anchor.current?.contains(t)) return
      onClose()
    }
    const key = (e: KeyboardEvent) => {
      if (e.key === 'Escape' || e.key === 'Tab') onClose()
    }
    document.addEventListener('mousedown', down)
    document.addEventListener('keydown', key)
    return () => {
      document.removeEventListener('mousedown', down)
      document.removeEventListener('keydown', key)
    }
  }, [open, anchor, onClose])

  if (!open) return null

  const first = new Date(view.y, view.m, 1)
  const days = new Date(view.y, view.m + 1, 0).getDate()
  const cells: (number | null)[] = [...Array<null>(first.getDay()).fill(null), ...Array.from({ length: days }, (_, i) => i + 1)]
  while (cells.length % 7 !== 0) cells.push(null)
  const weeks: (number | null)[][] = []
  for (let i = 0; i < cells.length; i += 7) weeks.push(cells.slice(i, i + 7))
  const today = new Date()
  const move = (n: number) => setView((v) => {
    const d = new Date(v.y, v.m + n, 1)
    return { y: d.getFullYear(), m: d.getMonth() }
  })

  return createPortal(
    <div
      ref={box}
      id="ui-datepicker-div"
      className="ui-datepicker ui-widget ui-widget-content ui-helper-clearfix ui-corner-all"
      style={{ position: 'absolute', top: pos.top, left: pos.left, zIndex: 1, display: 'block' }}
    >
      <div className="ui-datepicker-header ui-widget-header ui-helper-clearfix ui-corner-all">
        <a className="ui-datepicker-prev ui-corner-all" title="<前" onClick={() => move(-1)}>
          <span className="ui-icon ui-icon-circle-triangle-w">&lt;前</span>
        </a>
        <a className="ui-datepicker-next ui-corner-all" title="次>" onClick={() => move(1)}>
          <span className="ui-icon ui-icon-circle-triangle-e">次&gt;</span>
        </a>
        <div className="ui-datepicker-title">
          <span className="ui-datepicker-year">{view.y}</span>年&nbsp;<span className="ui-datepicker-month">{view.m + 1}月</span>
        </div>
      </div>
      <table className="ui-datepicker-calendar">
        <thead>
          <tr>
            {DAY_MIN.map((d, i) => (
              <th key={d} className={i === 0 || i === 6 ? 'ui-datepicker-week-end' : undefined}><span title={DAY_NAMES[i]}>{d}</span></th>
            ))}
          </tr>
        </thead>
        <tbody>
          {weeks.map((w, wi) => (
            <tr key={wi}>
              {w.map((d, i) => {
                const we = i === 0 || i === 6 ? ' ui-datepicker-week-end' : ''
                if (d === null) {
                  return <td key={i} className={`${we} ui-datepicker-other-month ui-datepicker-unselectable ui-state-disabled`}>&nbsp;</td>
                }
                const isToday = today.getFullYear() === view.y && today.getMonth() === view.m && today.getDate() === d
                const isSel = !!sel && sel.getFullYear() === view.y && sel.getMonth() === view.m && sel.getDate() === d
                return (
                  <td key={i} className={`${we}${isSel ? ' ui-datepicker-current-day' : ''}${isToday ? ' ui-datepicker-today' : ''}`}>
                    <a
                      className={`ui-state-default${isToday ? ' ui-state-highlight' : ''}${isSel ? ' ui-state-active' : ''}`}
                      href="#"
                      onClick={(e) => {
                        e.preventDefault()
                        onSelect(`${view.y}/${pad(view.m + 1)}/${pad(d)}`)
                      }}
                    >
                      {d}
                    </a>
                  </td>
                )
              })}
            </tr>
          ))}
        </tbody>
      </table>
    </div>,
    document.body,
  )
}

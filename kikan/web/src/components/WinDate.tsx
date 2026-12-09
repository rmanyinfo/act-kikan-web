import type { CSSProperties, KeyboardEvent } from 'react'
import { dtpText } from './DesignerForm'

/**
 * 日付の欄（現行 DateTimePicker）。見える文字は現行の書式（Format が Long なら「2026年12月 4日」、df を渡すと CustomFormat）。
 * 入力・カレンダーはブラウザの日付の欄のまま（文字だけ透明にして上に重ねる。DesignerForm の DateTimePicker と同じ作り）。
 * 座標で置かない画面（管理帳票の条件など）で使う。style は外枠（大きさ・置き場所）。
 * 2026-12-04 古屋さん依頼「全体見直して　グリッドや色など」（入金一覧の日付が 2026/07/06 の形だった）
 * 2026-12-09 古屋さん確認「日付を直接入力するときに表示が変になる」：max で年を 4 桁にし、打っている間はブラウザの文字を見せる（win-theme.css）
 */
export default function WinDate({
  value,
  onChange,
  label,
  df,
  disabled,
  style,
  onKeyDown,
  onBlur,
}: {
  value: string
  onChange: (v: string) => void
  label: string
  df?: string
  disabled?: boolean
  style?: CSSProperties
  onKeyDown?: (e: KeyboardEvent<HTMLInputElement>) => void
  onBlur?: () => void
}) {
  return (
    <span style={{ position: 'relative', display: 'inline-block', width: 120, height: 22, flexShrink: 0, ...style }}>
      <input
        type="date" max="9999-12-31"
        className="win-input win-dtp"
        style={{ width: '100%', height: '100%' }}
        value={value}
        disabled={disabled}
        aria-label={label}
        onChange={(e) => e.target.value && onChange(e.target.value)}
        onKeyDown={onKeyDown}
        onBlur={onBlur}
      />
      <span className="win-dtp-text" aria-hidden="true" style={{ color: disabled ? '#6D6D6D' : undefined }}>
        {dtpText(value, df)}
      </span>
    </span>
  )
}

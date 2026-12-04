import type { ReactNode } from 'react'

/**
 * 一覧の中のボタン（現行 DataGridViewButtonColumn・FlatStyle = Standard）。全部の一覧でこれを使う。
 * 現行は Windows の標準のボタンを、セルの 1px 内側に描く（セルいっぱいにはならない。まわり 1px はセルの色＝選んだ行の色が見える）。
 * 色はこの PC（Windows 11）で DataGridView を描いて測った値：中 #FDFDFD・枠 #D0D0D0（下 #BABABA）・角は少し丸い。
 * 文字は一覧の文字と同じ（現行もセルの Font）。
 * 2026-12-04 古屋さん依頼「ボタンと選択の色の差がある」「ボタンとかも」
 */
export default function GridButton({
  children,
  onClick,
  disabled,
}: {
  children: ReactNode
  onClick?: () => void
  disabled?: boolean
}) {
  return (
    <button type="button" className="win-grid-btn" disabled={disabled} onClick={onClick}>
      {children}
    </button>
  )
}

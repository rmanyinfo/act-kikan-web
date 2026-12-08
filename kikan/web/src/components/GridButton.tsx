import type { ReactNode } from 'react'

/**
 * 一覧の中のボタン（現行 DataGridViewButtonColumn・FlatStyle = Standard）。全部の一覧でこれを使う。
 * 現行は Windows の標準のボタンを、セルの 1px 内側に描く（セルいっぱいにはならない。まわり 1px はセルの色＝選んだ行の色が見える）。
 * 色は古屋さんの現行の画像（No.24 の確定の一覧）に合わせた：中 #E1E1E1・枠 #ADADAD・角なし（Windows 10 の標準のボタンと同じ）。
 * （この PC の Windows 11 で描くと中 #FDFDFD・角が少し丸い。画像と違うため画像を優先。docs/記録/見た目の差分_20261204.md）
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

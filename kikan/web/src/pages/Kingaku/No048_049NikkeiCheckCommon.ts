// No.48 入金日計表チェック・No.49 収入日計表チェックで同じもの（2026-12-08 ソース整理：2 画面に同じ並びで書いてあったのをここにまとめた。中身は前のまま）

export type Row = Record<string, string | number | boolean | null>

export const pad = (n: number) => String(n).padStart(2, '0')
export const isoOf = (d: Date) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
export const todayIso = () => isoOf(new Date())
export const ymdOf = (iso: string) => iso.replace(/-/g, '')
export const str = (v: unknown) => (v === null || v === undefined ? '' : String(v))
export const comma = (n: number) => n.toLocaleString('ja-JP')
/** 現行 CInt（「1,234」も数に） */
export const num = (v: unknown) => Number(str(v).replace(/,/g, '')) || 0

/** 左のタブの数の上限（現行 mdtCsv1〜7） */
export const MAX_TABS = 7

/** 行の色（現行の DataGridView の BackColor）：白＝Window、灰色＝ControlLight、薄い黄色＝LightYellow */
export const GRAY = '#E3E3E3'
export const WHITE = '#FFFFFF'
export const YELLOW = '#FFFFE0'
export interface Colors {
  row: Record<number, string>
  cell: Record<string, string>
}
export const noColors = (): Colors => ({ row: {}, cell: {} })

export interface CsvFile {
  ymd: string
  ver: string
  text: string
}
export interface LeftTab {
  ver: string
  ymd: string
  rows: Row[]
  colors: Colors
}
export interface Dlg {
  message: string
  title: string
  resolve: (ok: boolean) => void
}

/** 現行 TextFieldParser（, 区切り・"" で囲む） */
export function parseCsv(text: string): string[][] {
  const out: string[][] = []
  let row: string[] = []
  let f = ''
  let q = false
  for (let i = 0; i < text.length; i++) {
    const c = text[i]
    if (q) {
      if (c === '"' && text[i + 1] === '"') {
        f += '"'
        i++
      } else if (c === '"') q = false
      else f += c
    } else if (c === '"') q = true
    else if (c === ',') {
      row.push(f)
      f = ''
    } else if (c === '\n' || c === '\r') {
      if (c === '\r' && text[i + 1] === '\n') i++
      row.push(f)
      out.push(row)
      row = []
      f = ''
    } else f += c
  }
  if (f !== '' || row.length > 0) {
    row.push(f)
    out.push(row)
  }
  return out
}

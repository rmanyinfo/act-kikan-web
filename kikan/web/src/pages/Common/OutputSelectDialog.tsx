// 出力様式選択（現行 Act.BaseForm.OutputSelect の FormOutputSelect）
//   タイトル「出力様式選択」、選択肢「プリンタ」「EXCEL」「PDF」（初期はプリンタ）、OK / Cancel。
//   現行どおり、PDF・EXCEL は呼ぶ側で出さないようにできる（vblnPdfPrint / vblnExcelPrint）。
//   Web版では、ほかの画面でも使えるよう CSV とプレビューも足せるようにした（初期は出さない）。
// 2026-12-01 古屋さん依頼「共通部品②」
import { useEffect, useState } from 'react'
import DesignerForm, { type DLayout } from '../../components/DesignerForm'
import { Pos } from '../../components/Pos'
import WinDialog from '../../components/WinDialog'
import outLayout from '../../layouts/outputselect.json'

export type OutputMode = 'print' | 'preview' | 'excel' | 'pdf' | 'csv'

interface Props {
  show: boolean
  /** OK のとき選んだ様式、Cancel のとき null */
  onClose: (mode: OutputMode | null) => void
  pdf?: boolean
  excel?: boolean
  csv?: boolean
  preview?: boolean
}

const LABELS: Record<OutputMode, string> = {
  print: 'プリンタ',
  preview: 'プレビュー',
  excel: 'EXCEL',
  pdf: 'PDF',
  csv: 'CSV',
}

export default function OutputSelectDialog({ show, onClose, pdf = true, excel = true, csv = false, preview = false }: Props) {
  const [mode, setMode] = useState<OutputMode>('print')

  // 現行：開いたときは「プリンタ」が選ばれていて、OK にフォーカス（FormOutputSelect_Shown）
  useEffect(() => {
    if (!show) return
    setMode('print')
    setTimeout(() => (document.querySelector('.modal button[data-name="btnOK"]') as HTMLButtonElement | null)?.focus(), 200)
  }, [show])

  const modes: OutputMode[] = ['print', ...(preview ? ['preview' as const] : []), ...(excel ? ['excel' as const] : []), ...(pdf ? ['pdf' as const] : []), ...(csv ? ['csv' as const] : [])]

  // 配置・文字は現行 FormOutputSelect.Designer.vb どおり（layouts/outputselect.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  // 現行の3つ（プリンタ・EXCEL・PDF）にない様式（プレビュー・CSV）は、その下に足して OK・Cancel を下げる
  const extra = modes.filter((m) => m === 'preview' || m === 'csv')
  const base = outLayout as DLayout
  const lay: DLayout = {
    form: { ...base.form, h: base.form.h + 22 * extra.length },
    ctls: base.ctls.map((c) => (c.n === 'btnOK' || c.n === 'btnCancel' ? { ...c, y: (c.y ?? 0) + 22 * extra.length } : c)),
  }
  const RB: Record<string, OutputMode> = { rbtPrint: 'print', rbtExcel: 'excel', rbtPDF: 'pdf' }
  return (
    <WinDialog show={show} layout={lay} onHide={() => onClose(null)}>
      <DesignerForm
        layout={lay}
        show={{ rbtExcel: excel, rbtPDF: pdf }}
        field={(c) => (RB[c.n] ? { checked: mode === RB[c.n], onCheck: () => setMode(RB[c.n]) } : undefined)}
        onButton={(n) => (n === 'btnOK' ? onClose(mode) : n === 'btnCancel' ? onClose(null) : undefined)}
      >
        {extra.map((m, i) => (
          <Pos key={m} x={16} y={107 + 22 * i} noFill>
            <label className="win-radio">
              <input type="radio" name="outputMode" checked={mode === m} onChange={() => setMode(m)} />
              {LABELS[m]}
            </label>
          </Pos>
        ))}
      </DesignerForm>
    </WinDialog>
  )
}
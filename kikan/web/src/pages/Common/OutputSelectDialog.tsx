// 出力様式選択（現行 Act.BaseForm.OutputSelect の FormOutputSelect）
//   タイトル「出力様式選択」、選択肢「プリンタ」「EXCEL」「PDF」（初期はプリンタ）、OK / Cancel。
//   現行どおり、PDF・EXCEL は呼ぶ側で出さないようにできる（vblnPdfPrint / vblnExcelPrint）。
//   Web版では、ほかの画面でも使えるよう CSV とプレビューも足せるようにした（初期は出さない）。
// 2026-12-01 古屋さん依頼「共通部品②」
import { useEffect, useRef, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'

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
  const okRef = useRef<HTMLButtonElement>(null)

  // 現行：開いたときは「プリンタ」が選ばれていて、OK にフォーカス（FormOutputSelect_Shown）
  useEffect(() => {
    if (show) setMode('print')
  }, [show])

  const modes: OutputMode[] = ['print', ...(preview ? ['preview' as const] : []), ...(excel ? ['excel' as const] : []), ...(pdf ? ['pdf' as const] : []), ...(csv ? ['csv' as const] : [])]

  return (
    <Modal show={show} onHide={() => onClose(null)} onEntered={() => okRef.current?.focus()} centered size="sm" backdrop="static">
      <Modal.Header className="py-2">
        <Modal.Title as="h6" className="mb-0">
          出力様式選択
        </Modal.Title>
      </Modal.Header>
      <Modal.Body>
        <div className="fw-bold mb-2">出力様式選択</div>
        {modes.map((m) => (
          <label key={m} className="d-flex align-items-center gap-2 mb-1">
            <input type="radio" name="outputMode" checked={mode === m} onChange={() => setMode(m)} />
            {LABELS[m]}
          </label>
        ))}
      </Modal.Body>
      <Modal.Footer className="py-1">
        <Button ref={okRef} size="sm" variant="light" className="border px-3" onClick={() => onClose(mode)}>
          OK
        </Button>
        <Button size="sm" variant="light" className="border px-3" onClick={() => onClose(null)}>
          Cancel
        </Button>
      </Modal.Footer>
    </Modal>
  )
}

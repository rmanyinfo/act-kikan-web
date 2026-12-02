// 現行のサブ画面（ShowDialog で開く Form）を、同じ大きさのダイアログで出す
//
//   <WinDialog show layout={layout} onHide={…}>
//     <DesignerForm layout={layout} … />
//   </WinDialog>
//
// 題名の帯は現行の Form.Text、中身の大きさは ClientSize（layouts/*.json の form）。
// 2026-12-02 古屋さん依頼「他の画面も Designer.vb の座標どおりに合わせる」
import type { ReactNode } from 'react'
import { Modal } from 'react-bootstrap'
import type { DLayout } from './DesignerForm'

interface Props {
  show: boolean
  layout: DLayout
  /** 題名を変えるとき（既定は現行の Form.Text） */
  title?: string
  /** ×（ウィンドウの閉じるボタン）を押したとき。渡さなければ×を出さない */
  onHide?: () => void
  children: ReactNode
}

export default function WinDialog({ show, layout, title, onHide, children }: Props) {
  return (
    <Modal show={show} onHide={onHide} centered backdrop="static" dialogClassName="win-dialog-size" style={{ ['--win-dialog-w' as string]: `${layout.form.w + 2}px` }}>
      <Modal.Header closeButton={!!onHide}>
        <Modal.Title as="h6" className="mb-0">
          {title ?? layout.form.text}
        </Modal.Title>
      </Modal.Header>
      <Modal.Body className="p-0" style={{ overflow: 'auto' }}>
        {children}
      </Modal.Body>
    </Modal>
  )
}

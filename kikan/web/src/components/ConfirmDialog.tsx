// 確認（現行の MessageBox.Show(..., MessageBoxButtons.OKCancel, MessageBoxIcon.Question)）
// 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
import { Button, Modal } from 'react-bootstrap'

interface Props {
  title: string
  message: string | null
  onClose: (ok: boolean) => void
  /** 「キャンセル」を既定にする（現行 MessageBoxDefaultButton.Button2）。2026-12-02 No.14 で追加 */
  defaultCancel?: boolean
  /** ボタンの文字（現行 MessageBoxButtons.YesNo なら「はい」「いいえ」）。2026-12-02 No.14 で追加 */
  okText?: string
  cancelText?: string
}

export default function ConfirmDialog({ title, message, onClose, defaultCancel = false, okText = 'OK', cancelText = 'キャンセル' }: Props) {
  return (
    <Modal show={message !== null} onHide={() => onClose(false)} centered backdrop="static">
      <Modal.Header className="py-2">
        <Modal.Title as="h6" className="mb-0">
          {title}
        </Modal.Title>
      </Modal.Header>
      <Modal.Body className="msg-body">{message}</Modal.Body>
      <Modal.Footer className="py-1">
        <Button size="sm" variant="light" className="border px-4" onClick={() => onClose(true)} autoFocus={!defaultCancel}>
          {okText}
        </Button>
        <Button size="sm" variant="light" className="border px-3" onClick={() => onClose(false)} autoFocus={defaultCancel}>
          {cancelText}
        </Button>
      </Modal.Footer>
    </Modal>
  )
}

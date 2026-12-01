// 現行の MessageBox.Show の代わり（タイトル・文言・OK ボタン）
// 複数のメッセージは、OK を押すたびに順番に出す（現行で続けて MessageBox が出ていた所を再現するため）。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
import { Button, Modal } from 'react-bootstrap'
import type { Message } from '../api'

interface Props {
  messages: Message[]
  /** OK を押したとき（残りのメッセージを渡す） */
  onClose: (rest: Message[]) => void
}

export default function MessageDialog({ messages, onClose }: Props) {
  const current = messages[0]
  const close = () => onClose(messages.slice(1))

  return (
    <Modal show={current !== undefined} onHide={close} centered backdrop="static" size="sm">
      {current && (
        <>
          <Modal.Header className="py-2">
            <Modal.Title as="h6" className="mb-0">
              {current.title || ' '}
            </Modal.Title>
          </Modal.Header>
          <Modal.Body className="msg-body">{current.message}</Modal.Body>
          <Modal.Footer className="py-1">
            <Button size="sm" variant="light" className="border px-4" onClick={close} autoFocus>
              OK
            </Button>
          </Modal.Footer>
        </>
      )}
    </Modal>
  )
}

// No.14 違反データ入力（現行 FormKokyakuTourokuIhan）
//
// 現行のまま再現したもの：
//   ・事故コード（m_code JIKOCD）・登録日（今日）・違反内容（140文字）・登録担当者・編集担当者
//   ・追加：登録担当者＝ログイン名、「削除」は押せない。編集：編集担当者＝ログイン名
//   ・事故コードを選んだとき、違反内容が空ならコードの名称を入れる
//   ・「登録/更新」：事故コードが空なら「事故コードを選択してください。」
//   ・「削除」：「削除しますか。」（いいえが既定）→ 一覧から消す（DB に書くのは顧客の「登録/更新」のとき。現行と同じ）
//   ・「クリア」：事故コード・登録日（今日）・違反内容を戻す
// 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
import { useEffect, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'
import type { Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import { todayNum, type Code, type Ihan } from './No014Types'

const TITLE = '違反データ入力'

/** yyyyMMdd ⇔ input[type=date] の yyyy-MM-dd */
const toInput = (n: number) => {
  const t = String(n).padStart(8, '0')
  return `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}`
}
const fromInput = (v: string) => Number(v.replace(/-/g, '')) || todayNum()

interface Props {
  show: boolean
  mode: 'add' | 'edit'
  row: Ihan | null
  jiko: Code[]
  loginName: string
  /** 登録/更新（data）・削除（'delete'）・閉じる（null） */
  onClose: (result: Omit<Ihan, 'key'> | 'delete' | null) => void
}

export default function No014IhanDialog({ show, mode, row, jiko, loginName, onClose }: Props) {
  const [jikocd, setJikocd] = useState('')
  const [entymd, setEntymd] = useState(todayNum())
  const [biko, setBiko] = useState('')
  const [entname, setEntname] = useState('')
  const [updname, setUpdname] = useState('')
  const [messages, setMessages] = useState<Message[]>([])
  const [confirmDel, setConfirmDel] = useState(false)

  useEffect(() => {
    if (!show) return
    if (mode === 'add' || !row) {
      setJikocd('')
      setEntymd(todayNum())
      setBiko('')
      setEntname(loginName)
      setUpdname(row?.updname ?? '')
    } else {
      setJikocd(row.jikocd)
      setEntymd(row.entymd)
      setBiko(row.biko)
      setEntname(row.entname)
      setUpdname(loginName)
    }
  }, [show, mode, row, loginName])

  const changeJiko = (cd: string) => {
    setJikocd(cd)
    // 現行 cmbJikocd_Validating：違反内容が空なら、事故コードの名称を入れる
    if (cd !== '' && biko === '') setBiko(jiko.find((j) => j.cd === cd)?.nihong ?? '')
  }

  const ok = () => {
    if (jikocd === '') {
      setMessages([{ title: '警告', message: '事故コードを選択してください。' }])
      return
    }
    onClose({ jikocd, entymd, biko, entname, updname })
  }

  return (
    <Modal show={show} onHide={() => onClose(null)} centered backdrop="static" size="lg">
      <Modal.Header className="py-2">
        <Modal.Title as="h6" className="mb-0">
          {TITLE}
        </Modal.Title>
      </Modal.Header>
      <Modal.Body>
        <div className="d-flex align-items-center mb-2">
          <span className="no014-label">事故コード ：</span>
          <select className="win-input" style={{ width: 260, height: 24 }} value={jikocd} onChange={(e) => changeJiko(e.target.value)} autoFocus>
            <option value="" />
            {jiko.map((j) => (
              <option key={j.cd} value={j.cd}>
                {j.cd} : {j.nihong ?? ''}
              </option>
            ))}
          </select>
        </div>
        <div className="d-flex align-items-center mb-2">
          <span className="no014-label">登録日 ：</span>
          <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={toInput(entymd)} onChange={(e) => setEntymd(fromInput(e.target.value))} />
        </div>
        <div className="d-flex align-items-start mb-2">
          <span className="no014-label">違反内容 ：</span>
          <textarea className="win-input" style={{ width: 520, height: 90 }} maxLength={140} value={biko} onChange={(e) => setBiko(e.target.value)} />
        </div>
        <div className="d-flex align-items-center gap-4">
          <span>
            登録担当者：<span className="win-input no014-value d-inline-block" style={{ width: 160 }}>{entname}</span>
          </span>
          <span>
            編集担当者：<span className="win-input no014-value d-inline-block" style={{ width: 160 }}>{updname}</span>
          </span>
        </div>
      </Modal.Body>
      <Modal.Footer className="py-1">
        <Button size="sm" variant="light" className="border" onClick={ok}>
          登録/更新
        </Button>
        <Button
          size="sm"
          variant="light"
          className="border"
          onClick={() => {
            setJikocd('')
            setEntymd(todayNum())
            setBiko('')
          }}
        >
          クリア
        </Button>
        <Button size="sm" variant="light" className="border" disabled={mode === 'add'} onClick={() => setConfirmDel(true)}>
          削除
        </Button>
        <Button size="sm" variant="light" className="border" onClick={() => onClose(null)}>
          閉じる
        </Button>
      </Modal.Footer>
      <MessageDialog messages={messages} onClose={setMessages} />
      <ConfirmDialog
        title="警告"
        message={confirmDel ? '削除しますか。' : null}
        defaultCancel
        onClose={(yes) => {
          setConfirmDel(false)
          if (yes) onClose('delete')
        }}
      />
    </Modal>
  )
}

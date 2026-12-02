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
import type { Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no014ihan.json'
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

  // 配置・文字・色は現行 FormKokyakuTourokuIhan.Designer.vb どおり（layouts/no014ihan.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'cmbJikocd':
        return { value: jikocd, onChange: changeJiko, items: jiko.map((j) => ({ value: j.cd, label: `${j.cd} : ${j.nihong ?? ''}` })) }
      case 'dtpEntymd':
        return { value: toInput(entymd), onChange: (v) => setEntymd(fromInput(v)) }
      case 'txtBiko':
        return { value: biko, onChange: setBiko, maxLength: 140 }
      case 'txtEntname':
        return { value: entname }
      case 'txtUpdname':
        return { value: updname }
    }
    return undefined
  }
  const onButton = (n: string) => {
    if (n === 'btnUpd') ok()
    else if (n === 'btnClr') {
      setJikocd('')
      setEntymd(todayNum())
      setBiko('')
    } else if (n === 'btnDel') setConfirmDel(true)
    else if (n === 'btnClose') onClose(null)
  }

  return (
    <WinDialog show={show} layout={layout as DLayout} title={TITLE} onHide={() => onClose(null)}>
      <DesignerForm layout={layout as DLayout} field={field} onButton={onButton} disabled={(n) => n === 'btnDel' && mode === 'add'} />      <MessageDialog messages={messages} onClose={setMessages} />
      <ConfirmDialog
        title="警告"
        message={confirmDel ? '削除しますか。' : null}
        defaultCancel
        onClose={(yes) => {
          setConfirmDel(false)
          if (yes) onClose('delete')
        }}
      />
    </WinDialog>
  )
}

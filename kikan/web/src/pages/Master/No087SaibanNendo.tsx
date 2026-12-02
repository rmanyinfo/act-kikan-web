// No.87 システム採番年度更新（現行 マスターメンテナンス/saibanNendoKoushin の frmMain。システム管理メニュー「採番年度更新」）
//
// 現行のまま再現したもの：
//   ・見出し「システム採番年度更新処理」、入金番号：NYUNO・領収書番号：RYONO・予約番号：YOYANO・指令番号：SIRENO の
//     使用年度（SIYOUY）と最新番号（NEWNO）、「更新後」＝今年・0、背景 RosyBrown
//   ・「管理パスワード」を入れて「更新」→「伝票番号を表示の値に年度更新します。本当に更新してよろしいですか？」（OK／キャンセル）
//     → 4つとも使用年度＝更新後の年、最新番号＝0 →「伝票番号 年度更新を実施しました。」、表示も更新後の値にする
//   ・更新のあと（キャンセルでも）パスワード欄を空にする
// Web版で変えたところ：現行はパスワードがプログラムの中にあり、一致したときだけ「更新」が押せた。
//   Web版はパスワードをブラウザに渡さないので、入力があれば押せて、サーバーで比べる（違えば「管理パスワードが違います。」）
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useCallback, useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DLayout } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import { Pos } from '../../components/Pos'
import layout from '../../layouts/no087.json'

const TITLE = 'システム採番年度更新'
const API = '/master/no087'

interface Row {
  saisyu: string
  siyouy: number | null
  newno: number | null
}

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No087SaibanNendo({ onClose }: Props) {
  const [rows, setRows] = useState<Row[]>([])
  const [newSiyouy, setNewSiyouy] = useState(0)
  const [newNewno, setNewNewno] = useState(0)
  const [pw, setPw] = useState('')
  const [confirm, setConfirm] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const load = useCallback(async () => {
    try {
      const r = await apiGet<{ rows: Row[]; newSiyouy: number; newNewno: number }>(API)
      setRows(r.rows)
      setNewSiyouy(r.newSiyouy)
      setNewNewno(r.newNewno)
    } catch (e) {
      fail(e)
    }
  }, [])

  useEffect(() => {
    document.title = TITLE
    void load()
  }, [load])

  const update = async () => {
    try {
      const r = await apiSend<{ messages: Message[] }>('POST', API, { password: pw, siyouy: newSiyouy })
      // 現行：表示も更新後の値にする
      setRows(rows.map((x) => ({ ...x, siyouy: newSiyouy, newno: newNewno })))
      setMessages(r.messages)
    } catch (e) {
      fail(e)
    }
    setPw('')
  }

  // 配置・文字・色は現行 frmMain.Designer.vb どおり（layouts/no087.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const lbl = (saisyu: string, col: 'siyouy' | 'newno') => {
    const r = rows.find((x) => x.saisyu === saisyu)
    return r ? String(r[col] ?? '') : ''
  }
  const TEXT: Record<string, () => string> = {
    lblNyunoSiyouy: () => lbl('NYUNO', 'siyouy'),
    lblNyunoNewno: () => lbl('NYUNO', 'newno'),
    lblRyonoSiyouy: () => lbl('RYONO', 'siyouy'),
    lblRyonoNewno: () => lbl('RYONO', 'newno'),
    lblYoyanoSiyouy: () => lbl('YOYANO', 'siyouy'),
    lblYoyanoNewno: () => lbl('YOYANO', 'newno'),
    lblSirenoSiyouy: () => lbl('SIRENO', 'siyouy'),
    lblSirenoNewno: () => lbl('SIRENO', 'newno'),
    lblNewSiyouy: () => (newSiyouy ? String(newSiyouy) : ''),
    lblNewNewno: () => String(newNewno),
  }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        text={(c) => TEXT[c.n]?.()}
        field={(c) => (c.n === 'txtPswd' ? { value: pw, onChange: setPw, type: 'password', maxLength: 20 } : undefined)}
        onButton={(n) => n === 'btnUpdate' && setConfirm(true)}
        disabled={(n) => n === 'btnUpdate' && pw === ''}
      >
        {/* 現行の画面には閉じるボタンが無い（ウィンドウの×で閉じる）。Web 版は戻る手段として右上に置く */}
        <Pos x={870} y={8} w={88} h={40}>
          <Button variant="light" className="win-dark" onClick={onClose}>
            閉じる
          </Button>
        </Pos>
      </DesignerForm>
      <ConfirmDialog
        title={TITLE}
        message={confirm ? '伝票番号を表示の値に年度更新します。\n本当に更新してよろしいですか？' : null}
        onClose={(yes) => {
          setConfirm(false)
          if (yes) void update()
          else setPw('')
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

// No.34 Aゾーン冷暖房指示書（現行 Act.Zuizi.Reidanboshiji の ActZuiziReidansiji「Aゾーン冷暖房指示書」。汎用フォーム FormHanyo）
//
// 現行のまま再現したもの：
//   ・画面の並び・大きさは現行の Designer.vb のまま（layouts/no034.json）
//   ・「表示」：欄をクリアして、予約年月日の予約を読み、大ホール・中ホール・コングレスセンターの欄に入れる（入れ方はサーバー。現行のコードを写した）。
//     入らなかった時間の欄は「-」で桃色。0 件は「対象となる予約がありません」。部屋が 3 件より多いときは赤い「＊」
//   ・欄は手で直せる。「印刷」「Excel」は画面の欄の値をそのまま帳票に書く（Excel のファイル名は「yyyyMMdd」＋シート名）
//   ・「クリア」：予約年月日を今日にして欄をクリア。「閉じる」
// 2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no034.json'
import { downloadFile, openPrintPreview } from '../Common/download'

const TITLE = 'Ａゾーン冷暖房指示書'
const API = '/ichiran/no034'
const layout = layoutJson as DLayout

const pad = (n: number) => String(n).padStart(2, '0')
const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}

export default function No034Reidanbo({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string, title = TITLE) => setMessages((m) => [...m, { title, message }])

  const [ymd, setYmd] = useState(today)
  // 欄の値（現行の TextBox の名前ごと）・クリアしたときの値・桃色の欄・出す印
  const [t, setT] = useState<Record<string, string>>({})
  const [cleared, setCleared] = useState<Record<string, string>>({})
  const [pink, setPink] = useState<string[]>([])
  const [show, setShow] = useState<Record<string, boolean>>({})
  const [busy, setBusy] = useState(false)

  useEffect(() => {
    document.title = TITLE
    apiGet<{ t: Record<string, string> }>(`${API}/init`)
      .then((r) => {
        setCleared(r.t)
        setT(r.t)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 現行 Clear：欄を空・「-」に戻して、色と印を戻す */
  const clear = () => {
    setT(cleared)
    setPink([])
    setShow({})
  }

  /** 現行 btnRead_Click：Clear → ReadShori → SetColor */
  const read = async () => {
    clear()
    try {
      const r = await apiGet<{ count: number; t: Record<string, string>; show: Record<string, boolean>; pink: string[] }>(
        `${API}/read?${new URLSearchParams({ ymd: ymd.replace(/-/g, '') }).toString()}`,
      )
      setT(r.t)
      setPink(r.pink)
      setShow(r.show)
      if (r.count === 0) say('対象となる予約がありません', '')
    } catch (err) {
      fail(err)
    }
  }

  /** 現行 btnPrint_Click・btnExcel_Click → OutPutShori */
  const output = async (mode: 'print' | 'excel') => {
    if (busy) return
    setBusy(true)
    const d = ymd.replace(/-/g, '')
    const body = { ymd: d, t }
    try {
      if (mode === 'excel') await downloadFile(`${API}/output`, { ...body, format: 'xlsx' }, `${d}${TITLE}.xlsx`)
      else await openPrintPreview(`${API}/output`, { ...body, format: 'html' }, true)
    } catch (err) {
      fail(err)
    } finally {
      setBusy(false)
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnRead':
        return void read()
      case 'btnExcel':
        return void output('excel')
      case 'btnPrint':
        return void output('print')
      case 'btnClear':
        // 現行 Button4_Click：予約年月日を今日にしてクリア
        setYmd(today())
        return clear()
      case 'btnClose':
        return onClose()
    }
  }

  const field = (c: DCtl): FieldBind | undefined => {
    if (c.n === 'dtpYoyakuymd') return { value: ymd, type: 'date', onChange: (v) => v && setYmd(v) }
    if (c.t === 'TextBox')
      return {
        value: t[c.n] ?? '',
        onChange: (v) => setT((p) => ({ ...p, [c.n]: v })),
        // 現行 SetColor：入らなかった時間の欄は桃色
        style: pink.includes(c.n) ? { background: 'pink' } : undefined,
      }
    return undefined
  }

  return (
    <div className="p-2">
      <DesignerForm layout={layout} field={field} onButton={onButton} disabled={(n) => busy && (n === 'btnPrint' || n === 'btnExcel')} show={show} />
      {/* 現行 FormHanyo のステータスバー */}
      <div className="win-status" style={{ width: layout.form.w, height: 22 }}>
        <span className="win-status-item">作成日時：{__BUILD_AT__}</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user?.loginName ?? ''}</span>
      </div>
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

// No.95 予約状況作成処理（現行 基幹管理用プログラムソース/予約状況作成処理 の f_yoyakujyokyoTK・Form1。管理用の単独のプログラム）
//
// 現行のまま再現したもの：
//   ・見出し「予約状況データ作成」、開始日「～」終了日（初めはどちらも今日）、「実行」、プログレスバー
//   ・「実行」で、期間の 1 日ごとに決まった 154 の施設・部屋の予約状況の空の行を足す（もうある行は足さない）
//   ・終わると「n件情報を追加しました」を出し、OK で画面を閉じる
// Web版で変えたところ：現行は 1 行ずつ足してプログレスバーを進めていた。Web版はサーバーで 1 回で足すので、
//   実行中はバーを動かさず「実行」を押せなくし、終わったらバーを最後まで進める。
//   メニューには無い（現行も単独のプログラム）。アドレス #/master/no095 で開く。閉じるとシステム管理メニューへ。
// 2026-12-04 古屋さん依頼「取りこぼし一覧」
import { useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DLayout } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import { Pos } from '../../components/Pos'
import layout from '../../layouts/no095.json'

const TITLE = '予約状況データ作成'
const API = '/master/no095'

interface Props {
  user: LoginUser
  onClose: () => void
}

function todayIso(): string {
  const d = new Date()
  const p = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
}

export default function No095JyokyoSakusei({ onClose }: Props) {
  const [sta, setSta] = useState(todayIso())
  const [end, setEnd] = useState(todayIso())
  const [busy, setBusy] = useState(false)
  const [done, setDone] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])

  useEffect(() => {
    document.title = TITLE
  }, [])

  const run = async () => {
    setBusy(true)
    setDone(false)
    try {
      const r = await apiSend<{ added: number; messages: Message[] }>('POST', API, { sta, end })
      setDone(true)
      setMessages(r.messages)
    } catch (e) {
      setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
    }
    setBusy(false)
  }

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        field={(c) => {
          if (c.n === 'dtpStartDay') return { value: sta, type: 'date', onChange: (v) => v !== '' && setSta(v), disabled: busy }
          if (c.n === 'dtpEndDay') return { value: end, type: 'date', onChange: (v) => v !== '' && setEnd(v), disabled: busy }
          if (c.n === 'ProgressBar1') return { value: done ? '100' : '0' }
          return undefined
        }}
        onButton={(n) => n === 'btnDisp' && void run()}
        disabled={(n) => n === 'btnDisp' && busy}
      >
        {/* 現行の画面には閉じるボタンが無い（ウィンドウの×で閉じる）。Web 版は戻る手段として右上に置く */}
        <Pos x={300} y={8} w={62} h={26}>
          <Button size="sm" variant="light" className="border" onClick={onClose} disabled={busy}>
            閉じる
          </Button>
        </Pos>
      </DesignerForm>
      <MessageDialog
        messages={messages}
        onClose={(rest) => {
          setMessages(rest)
          // 現行：件数を出したあと画面を閉じる（Me.Close）
          if (rest.length === 0 && done) onClose()
        }}
      />
    </div>
  )
}

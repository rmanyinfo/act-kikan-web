// No.8 施設予約の子画面「特記事項」（現行 TokkiSelect）
//
// ・特記事項（m_code TOKKI）を一覧に出し、いまの値（wkTokkiCD：2 桁の番号をカンマでつないだもの）を選んだ状態にする
// ・一覧はクリックで選ぶ・はずす（現行 SelectionMode.MultiSimple）
// ・設定：6 件以上なら「特記事項の設定は5件まででお願いします。」。番号と名前（全角空白でつなぐ）を施設予約に返す
// ・キャンセル：何も変えずに閉じる
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）特記事項」
import { useEffect, useState } from 'react'
import { ApiError, apiGet, type Message } from '../../api'
import DesignerForm, { type DLayout } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no008_TokkiSelect.json'

type Item = { cd: string; nm: string }

interface Props {
  /** いまの値（例 "01,03"） */
  value: string
  /** 設定したとき：番号（カンマつなぎ）と名前（全角空白つなぎ。現行 lblTokki） */
  onSet: (cd: string, names: string) => void
  onClose: () => void
}

export default function No008TokkiDialog({ value, onSet, onClose }: Props) {
  const [list, setList] = useState<Item[]>([])
  const [sel, setSel] = useState<Set<number>>(new Set())
  const [messages, setMessages] = useState<Message[]>([])

  useEffect(() => {
    apiGet<{ list: Item[] }>('/yoyaku/no008/tokki')
      .then((r) => {
        setList(r.list)
        // 現行 InitForm：いまの値の番号と同じ行を選ぶ
        const sp = value.split(',')
        setSel(new Set(r.list.map((x, i) => (sp.includes(x.cd) ? i : -1)).filter((i) => i >= 0)))
      })
      .catch((e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: '特記事項', message: String(e) }]))
  }, [value])

  const toggle = (i: number) =>
    setSel((s) => {
      const n = new Set(s)
      if (n.has(i)) n.delete(i)
      else n.add(i)
      return n
    })

  const onButton = (n: string) => {
    if (n === 'btnNG') return onClose()
    if (n !== 'btnOK') return
    if (sel.size > 5) return setMessages([{ title: '施設予約', message: '特記事項の設定は5件まででお願いします。' }])
    // 現行 btnOK_Click：一覧の並び順で、番号はカンマ、名前は全角空白（最後にも付く）でつなぐ
    const picked = list.filter((_, i) => sel.has(i))
    onSet(
      picked.map((x) => x.cd).join(','),
      picked.map((x) => `${x.nm.trim()}　`).join(''),
    )
    onClose()
  }

  const listBox = (
    <div style={{ width: '100%', height: '100%', overflowY: 'auto', background: '#fff', border: '1px solid #7a7a7a', fontSize: 12 }}>
      {list.map((x, i) => (
        <div
          key={x.cd}
          role="option"
          aria-selected={sel.has(i)}
          onClick={() => toggle(i)}
          style={{ cursor: 'default', padding: '0 2px', whiteSpace: 'nowrap', background: sel.has(i) ? '#0078d7' : undefined, color: sel.has(i) ? '#fff' : undefined }}
        >
          {`${x.cd} : ${x.nm}`}
        </div>
      ))}
    </div>
  )

  return (
    <WinDialog show layout={layout as DLayout}>
      <DesignerForm layout={layout as DLayout} onButton={onButton} render={{ lstTokki: listBox }} />
      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}

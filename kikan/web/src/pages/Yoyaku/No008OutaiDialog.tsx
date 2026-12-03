// No.8 施設予約の子画面「応対備考 登録/更新」（現行 FormBikoOT_UPD）
//
// ・開くと施設予約で選んでいる応対区分の備考を一覧に出す。編集欄は「(今日 ログインした人)」
// ・一覧の行をクリック → 削除を押せる（更新は押せない）。ダブルクリック → 備考を編集欄に写して更新を押せる（削除は押せない）
// ・新規：区分が「全て」なら止める →「入力された内容にて備考を新規登録しても、よろしいですか？」→ 書く
// ・更新・削除：それぞれ確認してから書く。書いたら編集欄を戻し、一覧を読み直す
// ・昇順・降順：押すたびに並びを変える（ボタンの文字が「昇順」なら昇順）
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）応対編集」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no008_FormBikoOT_UPD.json'

const API = '/yoyaku/no008/outai'

interface Row {
  bikokb: number
  entymd: number
  enthms: number
  tantcd: number
  biko: string
  updymd: string
}
type Code = { cd: string; nm: string }

interface Props {
  yoyano: string
  /** 応対区分の候補（施設予約のコンボと同じ m_code OUTAI。先頭が「全て」） */
  outaiList: Code[]
  /** 施設予約で選んでいる応対区分 */
  outai: string
  onClose: () => void
}

export default function No008OutaiDialog({ yoyano, outaiList, outai: initOutai, onClose }: Props) {
  const [outai, setOutai] = useState(initOutai || outaiList[0]?.cd || '')
  const [asc, setAsc] = useState(true)
  const [rows, setRows] = useState<Row[]>([])
  const [head, setHead] = useState('')
  const [text, setText] = useState('')
  const [entymd, setEntymd] = useState('')
  // 選んだ行（現行 setYMD・setHMS・setKbn・setTanto）と、押せるボタン
  const picked = useRef<Row | null>(null)
  const [canUpd, setCanUpd] = useState(false)
  const [canDel, setCanDel] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ title: string; message: string; then: () => void } | null>(null)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: '応対備考', message: String(e) }])
  const no = encodeURIComponent(yoyano)

  /** 一覧を読む（現行 bikoSet）。編集欄の見出しも作り直す */
  const load = (o: string, a: boolean, resetText: boolean) =>
    apiGet<{ rows: Row[]; loginName: string; today: string }>(`${API}?yoyano=${no}&bikokb=${Number(o) || 0}&desc=${a ? 0 : 1}`)
      .then((r) => {
        setRows(r.rows)
        const h = `(${r.today} ${r.loginName})`
        setHead(h)
        if (resetText) setText(h)
      })
      .catch(fail)

  useEffect(() => {
    void load(outai, asc, true)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 書いたあと（現行：編集欄を戻し、登録日を消し、ボタンを戻して読み直す。削除のあとは更新ボタンの状態を変えない） */
  const after = (method: 'POST' | 'PUT' | 'DELETE') => {
    setEntymd('')
    if (method !== 'DELETE') setCanUpd(false)
    setCanDel(false)
    return load(outai, asc, true)
  }

  const write = (method: 'POST' | 'PUT' | 'DELETE', body: Record<string, unknown>) => {
    setBusy(true)
    apiSend(method, API, { yoyano, ...body })
      .then(() => after(method))
      .catch(fail)
      .finally(() => setBusy(false))
  }

  const ask = (title: string, message: string, then: () => void) => setConfirm({ title, message, then })

  const onButton = (n: string) => {
    if (n === 'btnClose') return onClose()
    if (n === 'btnSort') {
      const a = !asc
      setAsc(a)
      return void load(outai, a, false)
    }
    if (n === 'btnNew') {
      if (outai === (outaiList[0]?.cd ?? '') || outai === '')
        return setMessages([{ title: '備考新規登録', message: '新規登録の場合は、応対区分を「全て」以外で、選択してください' }])
      return ask('備考新規登録', '入力された内容にて備考を新規登録しても、よろしいですか？', () => write('POST', { bikokb: Number(outai), biko: text }))
    }
    const p = picked.current
    if (!p) return
    if (n === 'btnUpd')
      return ask('備考更新', '備考内容を更新しても、よろしいですか？', () =>
        write('PUT', { bikokb: p.bikokb, entymd: p.entymd, enthms: p.enthms, biko: text }),
      )
    if (n === 'btnDel')
      return ask('備考削除', '選択されている備考を削除しても、よろしいですか？', () =>
        write('DELETE', { bikokb: p.bikokb, entymd: p.entymd, enthms: p.enthms, tantcd: p.tantcd }),
      )
  }

  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'cmbOutai':
        return {
          value: outai,
          noBlank: true,
          items: outaiList.map((x) => ({ value: x.cd, label: `${x.cd} : ${x.nm}` })),
          disabled: busy,
          onChange: (v) => {
            // 現行 cmbOutai_SelectedIndexChanged：更新・削除を押せなくして読み直す
            setOutai(v)
            setCanUpd(false)
            setCanDel(false)
            void load(v, asc, false)
          },
        }
      case 'txtHensyu':
        return { value: text, disabled: busy, onChange: setText }
      case 'txtEntymd':
        return { value: entymd, readOnly: true }
    }
    return undefined
  }

  const ymd = (v: number) => {
    const s = String(v).padStart(8, '0')
    return `${s.slice(0, 4)}/${s.slice(4, 6)}/${s.slice(6, 8)}`
  }

  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <tbody>
          {rows.map((r) => (
            <tr
              key={`${r.bikokb}-${r.entymd}-${r.enthms}-${r.tantcd}`}
              style={picked.current === r ? { background: '#0078d7', color: '#fff' } : undefined}
              onClick={() => {
                // 現行 dgvBiko_CellClick：削除だけ押せる
                picked.current = r
                setCanUpd(false)
                setCanDel(true)
              }}
              onDoubleClick={() => {
                // 現行 dgvBiko_CellDoubleClick：備考を編集欄に写し、更新だけ押せる
                picked.current = r
                setText(`${r.biko} ${head}`)
                setEntymd(ymd(r.entymd))
                setCanUpd(true)
                setCanDel(false)
              }}
            >
              <td style={{ width: 640, whiteSpace: 'pre-wrap', textAlign: 'left' }}>{r.biko}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <WinDialog show layout={layout as DLayout}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        text={(c) => (c.n === 'btnSort' ? (asc ? '昇順' : '降順') : undefined)}
        disabled={(n) => n !== 'btnClose' && (busy || (n === 'btnUpd' && !canUpd) || (n === 'btnDel' && !canDel))}
        render={{ dgvBiko: grid }}
      />
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        okText="はい"
        cancelText="いいえ"
        defaultCancel
        onClose={(ok) => {
          const c = confirm
          setConfirm(null)
          if (ok) c?.then()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}

// No.11 予約詳細の子画面「諸室予約一覧」（現行 FormSubSyoshitu）
//
// ・開くと、その予約詳細の主室に付く諸室を一覧にし、登録済みの諸室を重ねて出す（GET /yoyaku/no011/syoshitu）
// ・予約のチェック・開始・終了の入力・全クリア・再計算は、現行のセルのイベントと同じ処理をサーバーでして、画面の値を返してもらう
// ・登録/更新で諸室を書き直して閉じる。戻るは「保存しないで画面を閉じます」を聞いてから閉じる
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）諸室」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no011_FormSubSyoshitu.json'

const TITLE = '予約詳細'
const API = '/yoyaku/no011/syoshitu'

interface Row {
  yoyaku: boolean
  heyanm: string
  syohey: string
  kai: string
  statim: string
  endtim: string
  siyour: string
  gaisen: number
  gaisnm: string
  timkbn: number
  syosis: string
  syucd: string
  /** 表示区分（0 標準・1 延長・2 無料） */
  heyakbn: number
}
interface State {
  statim: string
  endtim: string
  intim: string
  outtim: string
  genmri: string
  tgenmri: string
  chkGT: boolean
  total: string
  daichu: boolean
  rows: Row[]
}
type Act = 'check' | 'sta' | 'end' | 'clear' | 'calc' | 'inout'

interface Props {
  yoyano: string
  eda: number
  /** 閉じたとき（登録したら true） */
  onClose: (saved: boolean) => void
}

export default function No011SyoshituDialog({ yoyano, eda, onClose }: Props) {
  const [st, setSt] = useState<State | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const [busy, setBusy] = useState(false)
  const [askClose, setAskClose] = useState(false)
  // 絞込（現行 radAll・radDef・radEnc・radMur と chkInputDsp）
  const [filter, setFilter] = useState<'radAll' | 'radDef' | 'radEnc' | 'radMur'>('radAll')
  const [inputOnly, setInputOnly] = useState(false)
  // 打っている途中の時間（行番号:列 → 文字）。抜けたときにサーバーで確かめる
  const [draft, setDraft] = useState<Record<string, string>>({})
  const stRef = useRef<State | null>(null)
  stRef.current = st

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const q = `yoyano=${encodeURIComponent(yoyano)}&eda=${eda}`

  useEffect(() => {
    apiGet<State>(`${API}?${q}`).then(setSt).catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** セルの操作をサーバーへ（現行のセルのイベント）。止められたら false */
  const cell = (act: Act, idx: number, value: unknown, base?: State): Promise<boolean> => {
    const s = base ?? stRef.current
    if (!s) return Promise.resolve(false)
    setBusy(true)
    return apiSend<{ state: State; messages: Message[] }>('POST', `${API}/cell?${q}`, { act, idx, value, state: s })
      .then((r) => {
        setSt(r.state)
        if (r.messages.length > 0) setMessages(r.messages)
        return r.messages.length === 0
      })
      .catch((e) => {
        fail(e)
        return false
      })
      .finally(() => setBusy(false))
  }

  const touroku = () => {
    if (!st) return
    setBusy(true)
    apiSend<{ message: string }>('POST', `${API}/touroku?${q}`, { state: st })
      .then(() => onClose(true))
      .catch(fail)
      .finally(() => setBusy(false))
  }

  const onButton = (n: string) => {
    if (n === 'btnClose') return setAskClose(true)
    if (n === 'btnClr') return void cell('clear', -1, null)
    if (n === 'btnCalc') return void cell('calc', -1, null)
    if (n === 'btnTouroku') return touroku()
  }

  const setVal = (k: keyof State, v: string) => setSt((x) => (x ? { ...x, [k]: v } : x))

  const field = (c: DCtl): FieldBind | undefined => {
    if (!st) return c.t === 'TextBox' ? { value: '', readOnly: true } : undefined
    switch (c.n) {
      case 'txtStatim':
        return { value: st.statim, readOnly: true, align: 'right' }
      case 'txtEndtim':
        return { value: st.endtim, readOnly: true, align: 'right' }
      case 'txtAll':
        return { value: st.total, readOnly: true, align: 'right' }
      case 'txtINtim':
      case 'txtOUTtim': {
        const k = c.n === 'txtINtim' ? 'intim' : 'outtim'
        const key = `io:${k}`
        return {
          value: draft[key] ?? st[k],
          align: 'right',
          maxLength: 4,
          inputMode: 'numeric',
          disabled: busy,
          onChange: (v) => setDraft((d) => ({ ...d, [key]: v })),
          onBlur: () => {
            if (draft[key] === undefined) return
            const v = draft[key]
            void cell('inout', k === 'intim' ? 0 : 1, v).then((ok) => {
              if (ok) setDraft(({ [key]: _, ...rest }) => rest)
            })
          },
        }
      }
      case 'txtGenmri':
        return { value: st.genmri, align: 'right', inputMode: 'numeric', disabled: busy, onChange: (v) => setVal('genmri', v.replace(/[^0-9]/g, '')) }
      case 'txtTGenmri':
        return { value: st.tgenmri, align: 'right', inputMode: 'numeric', disabled: busy, onChange: (v) => setVal('tgenmri', v.replace(/[^0-9]/g, '')) }
      case 'chkGT':
        // 減免適用（現行 chkGT_CheckedChanged：入れたら主室の減免率、外したら 0）
        return { checked: st.chkGT, disabled: busy, onCheck: (v) => setSt((x) => (x ? { ...x, chkGT: v, tgenmri: v ? x.genmri : '0' } : x)) }
      case 'chkInputDsp':
        return { checked: inputOnly, onCheck: setInputOnly }
      case 'radAll':
      case 'radDef':
      case 'radEnc':
      case 'radMur':
        return { checked: filter === c.n, onCheck: (v) => v && setFilter(c.n as typeof filter) }
    }
    return undefined
  }

  /** 絞込（現行 ShiborikomiShori：表示区分と「入力データのみ表示」＝料金が空でない行） */
  const kbn = { radAll: -1, radDef: 0, radEnc: 1, radMur: 2 }[filter]
  const shown = (st?.rows ?? []).map((r, i) => ({ r, i })).filter(({ r }) => (kbn < 0 || r.heyakbn === kbn) && (!inputOnly || r.siyour !== ''))

  const timeCell = (i: number, col: 'statim' | 'endtim', r: Row) => {
    const key = `${i}:${col}`
    return (
      <input
        className="border-0 w-100 text-end"
        style={{ background: 'transparent' }}
        value={draft[key] ?? r[col]}
        maxLength={4}
        inputMode="numeric"
        disabled={busy}
        onChange={(e) => {
          const v = e.target.value
          setDraft((d) => ({ ...d, [key]: v }))
        }}
        onBlur={() => {
          if (draft[key] === undefined) return
          void cell(col === 'statim' ? 'sta' : 'end', i, draft[key]).then((ok) => {
            if (ok) setDraft(({ [key]: _, ...rest }) => rest)
          })
        }}
      />
    )
  }

  const GRAY = { background: '#D3D3D3' }
  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {(
              [
                ['予約', 70],
                ['部屋名', 350],
                ['開始', 70],
                ['終了', 70],
                ['料金', 120],
              ] as [string, number][]
            ).map(([h, w]) => (
              <th key={h} style={{ width: w, cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {shown.map(({ r, i }) => (
            <tr key={i}>
              <td style={{ textAlign: 'center' }}>
                <input type="checkbox" className="win-grid-chk" checked={r.yoyaku} disabled={busy} onChange={(e) => void cell('check', i, e.target.checked)} />
              </td>
              <td style={GRAY}>{r.heyanm}</td>
              <td>{timeCell(i, 'statim', r)}</td>
              <td>{timeCell(i, 'endtim', r)}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.siyour}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <WinDialog show layout={layout as DLayout}>
      <DesignerForm layout={layout as DLayout} field={field} onButton={onButton} disabled={(n) => n !== 'btnClose' && (busy || !st)} render={{ dgvSyoshitu: grid }} />
      <ConfirmDialog
        title="諸室予約"
        message={askClose ? '保存しないで画面を閉じます' : null}
        okText="OK"
        cancelText="キャンセル"
        defaultCancel
        onClose={(ok) => {
          setAskClose(false)
          if (ok) onClose(false)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}

// No.11 予約詳細の子画面「雑収入一覧」（現行 FormSubZatu）
//
// ・開くとサーバーで予約詳細を「備品使用中」にする（ほかの端末で使用中なら「強制的に画面を開きますか？」を聞く）
// ・数を入れると、その行の数量計・実数量・料金を出す（現行 RowGokeiCalc）。使用料合計は再計算・全クリアで出す（現行どおり）
// ・登録で雑収入を書き直して閉じる。戻るは「保存しないで画面を閉じます」を聞いてから、備品使用中をはずして閉じる
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）雑収入」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no011_FormSubZatu.json'

const TITLE = '雑収入'
const API = '/yoyaku/no011/zatu'

interface Row {
  zatunm: string
  tanka: number
  key: string
  /** 越前・午前・午後・夜間・越後 */
  q: string[]
  sukei: string
  jitusu: string
  gokeir: string
}
interface Data {
  rows: Row[]
  /** 実数量に数える時間帯（現行 KAKIN_CHK_SEC） */
  kakin: boolean[]
  /** 入力できる時間帯（現行 SIYOU_CHK_SEC） */
  edit: boolean[]
  uketuk: string
  saisyu: string
  genmcd: string
  genmri: number
  total: string
}
interface Confirm {
  id: string
  title: string
  message: string
  yesNo: boolean
  defaultCancel: boolean
}
type Code = { cd: string; nm: string }

interface Props {
  yoyano: string
  eda: number
  /** 担当者の候補（No.11 のコンボと同じ m_code OPECD） */
  tanto: Code[]
  onClose: (saved: boolean) => void
}

/** VB の CInt（.5 は偶数へ） */
const cint = (x: number): number => {
  const f = Math.floor(x)
  const d = x - f
  if (Math.abs(d - 0.5) < 1e-9) return f % 2 === 0 ? f : f + 1
  return Math.round(x)
}
/** 現行の書式 "#,###"（0 は空） */
const fmt = (n: number): string => (n === 0 ? '' : n.toLocaleString('ja-JP'))
const toInt = (s: string): number => (/^\d+$/.test(s.trim()) ? parseInt(s.trim(), 10) : 0)

export default function No011ZatuDialog({ yoyano, eda, tanto, onClose }: Props) {
  const [d, setD] = useState<Data | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const [busy, setBusy] = useState(false)
  const [confirm, setConfirm] = useState<(Confirm & { then: (ok: boolean) => void }) | null>(null)
  const [draft, setDraft] = useState<Record<string, string>>({})
  const dRef = useRef<Data | null>(null)
  dRef.current = d

  const q = `yoyano=${encodeURIComponent(yoyano)}&eda=${eda}`
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const open = (force: boolean) => {
    setBusy(true)
    apiSend<Data | { confirm: Confirm }>('POST', `${API}/open?${q}`, { force })
      .then((r) => {
        if ('confirm' in r) {
          // 使用中：いいえなら開かずに閉じる（現行は備品使用中を変えない）
          setConfirm({ ...r.confirm, then: (ok) => (ok ? open(true) : onClose(false)) })
          return
        }
        setD(r)
      })
      .catch((e) => {
        fail(e)
      })
      .finally(() => setBusy(false))
  }

  useEffect(() => {
    open(false)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  /** 行の計算（現行 RowGokeiCalc と、行を離れるときの空の数の扱い） */
  const rowCalc = (r: Row, x: Data): Row => {
    const n = r.q.map(toInt)
    const sukei = n.reduce((a, b) => a + b, 0)
    const jitusu = n.reduce((a, b, i) => a + (x.kakin[i] ? b : 0), 0)
    const gokei = cint((r.tanka * jitusu * (100 - x.genmri)) / 100)
    const qq = sukei === 0 ? ['', '', '', '', ''] : r.q.map((v) => (v.trim() === '' ? '0' : v.trim()))
    return { ...r, q: qq, sukei: sukei === 0 ? '' : String(sukei), jitusu: sukei === 0 ? '' : fmt(jitusu), gokeir: sukei === 0 ? '' : fmt(gokei) }
  }
  /** 全部の行の計算と使用料合計（現行 AllGokeiCalc） */
  const allCalc = (x: Data): Data => {
    let total = 0
    const rows = x.rows.map((r) => {
      const c = rowCalc(r, x)
      total += toInt(c.gokeir.replace(/,/g, ''))
      return c
    })
    return { ...x, rows, total: total.toLocaleString('ja-JP') }
  }

  /** 数のセルを抜けたとき（現行 CellValidating → CellValueChanged・RowValidating） */
  const commit = (i: number, j: number) => {
    const key = `${i}:${j}`
    const v = draft[key]
    const x = dRef.current
    if (v === undefined || !x) return
    if (v.trim() !== '' && !/^\d+$/.test(v.trim())) {
      setMessages([{ title: '備品予約', message: '数値が正しくありません。' }])
      return
    }
    const r = { ...x.rows[i], q: x.rows[i].q.map((y, k) => (k === j ? v.trim() : y)) }
    const c = rowCalc(r, x)
    if (toInt(c.gokeir.replace(/,/g, '')) > 99999999) {
      setMessages([{ title: TITLE, message: '最大料金の制限を越えています。' }])
      return
    }
    setDraft(({ [key]: _, ...rest }) => rest)
    setD({ ...x, rows: x.rows.map((y, k) => (k === i ? c : y)) })
  }

  const touroku = (answers: Record<string, boolean>) => {
    const x = dRef.current
    if (!x) return
    if (Object.keys(draft).length > 0) return setMessages([{ title: '備品予約', message: '数値が正しくありません。' }])
    setBusy(true)
    const qs = Object.fromEntries(x.rows.map((r) => [r.key, r.q]))
    apiSend<{ ok: true } | { confirm: Confirm }>('POST', `${API}/touroku?${q}`, { q: qs, uketuk: x.uketuk, saisyu: x.saisyu, answers })
      .then((r) => {
        if ('confirm' in r) {
          setConfirm({ ...r.confirm, then: (ok) => ok && touroku({ ...answers, [r.confirm.id]: true }) })
          return
        }
        onClose(true)
      })
      .catch(fail)
      .finally(() => setBusy(false))
  }

  const close = () =>
    setConfirm({
      id: 'close',
      title: TITLE,
      message: '保存しないで画面を閉じます',
      yesNo: false,
      defaultCancel: true,
      then: (ok) => {
        if (!ok) return
        // 閉じたら備品使用中をはずす（現行 FormClosed）
        apiSend('POST', `${API}/close?${q}`, {})
          .catch(() => undefined)
          .finally(() => onClose(false))
      },
    })

  const onButton = (n: string) => {
    if (n === 'btnClose') return close()
    if (!d) return
    if (n === 'btnClr') {
      setDraft({})
      return setD(allCalc({ ...d, rows: d.rows.map((r) => ({ ...r, q: ['', '', '', '', ''] })) }))
    }
    if (n === 'btnCalc') return setD(allCalc(d))
    if (n === 'btnTouroku') return touroku({})
  }

  const tantoItems = tanto.map((c) => ({ value: c.cd, label: `${c.cd} : ${c.nm}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    if (!d) return c.t === 'TextBox' ? { value: '', readOnly: true } : undefined
    switch (c.n) {
      case 'txtAll':
        return { value: d.total, readOnly: true, align: 'right' }
      case 'cmbUketuk':
      case 'cmbSaisyu': {
        const k = c.n === 'cmbUketuk' ? 'uketuk' : 'saisyu'
        return { value: tantoItems.some((t) => t.value === d[k]) ? d[k] : '', items: tantoItems, disabled: busy, onChange: (v) => setD({ ...d, [k]: v }) }
      }
    }
    return undefined
  }

  const GRAY = { background: '#D3D3D3' }
  const COLS: [string, number][] = [
    ['雑収入名', 230],
    ['単価', 60],
    ['越前', 45],
    ['午前', 45],
    ['午後', 45],
    ['夜間', 45],
    ['越後', 45],
    ['数量計', 75],
    ['実数量', 75],
    ['料金', 85],
  ]
  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {COLS.map(([h, w]) => (
              <th key={h} style={{ width: w, cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {(d?.rows ?? []).map((r, i) => (
            <tr key={r.key}>
              <td style={GRAY}>{r.zatunm}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.tanka.toLocaleString('ja-JP')}</td>
              {r.q.map((v, j) => {
                const key = `${i}:${j}`
                const can = !!d?.edit[j]
                return (
                  <td key={j} style={can ? undefined : GRAY}>
                    <input
                      className="border-0 w-100 text-end"
                      style={{ background: 'transparent' }}
                      value={draft[key] ?? v}
                      readOnly={!can}
                      disabled={busy}
                      inputMode="numeric"
                      onChange={(e) => {
                        const t = e.target.value
                        setDraft((x) => ({ ...x, [key]: t }))
                      }}
                      onBlur={() => commit(i, j)}
                    />
                  </td>
                )
              })}
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.sukei === '' ? '' : toInt(r.sukei).toLocaleString('ja-JP')}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.jitusu}</td>
              <td style={{ ...GRAY, textAlign: 'right' }}>{r.gokeir}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <WinDialog show layout={layout as DLayout}>
      <DesignerForm layout={layout as DLayout} field={field} onButton={onButton} disabled={(n) => n !== 'btnClose' && (busy || !d)} render={{ dgvZatu: grid }} />
      <ConfirmDialog
        title={confirm?.title ?? TITLE}
        message={confirm?.message ?? null}
        okText={confirm?.yesNo ? 'はい' : 'OK'}
        cancelText={confirm?.yesNo ? 'いいえ' : 'キャンセル'}
        defaultCancel={confirm?.defaultCancel ?? true}
        onClose={(ok) => {
          const c = confirm
          setConfirm(null)
          c?.then(ok)
        }}
      />
      <MessageDialog
        messages={messages}
        onClose={(m) => {
          setMessages(m)
          // 開けなかったとき（読めない・書き込み停止など）は閉じる
          if (m.length === 0 && !dRef.current && !confirm) onClose(false)
        }}
      />
    </WinDialog>
  )
}

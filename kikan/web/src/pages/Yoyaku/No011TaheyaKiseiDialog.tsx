// No.11 予約詳細の子画面「他部屋規制」（現行 FormTaheyaKisei）
//
// ・上の枠：予約詳細の使用日・時間帯・時間・延長・施設・部屋・予約番号（現行どおり曜日は空）
// ・一覧：この予約詳細が規制の元になっている予約状況（規制日・時間帯・対象施設・対象部屋・規制区分・備考）
// ・行をクリック → 下の入力欄に写す
// ・追加：時間帯・施設・部屋・規制区分を確かめ、同じ日・施設・部屋で時間帯が重なる行があれば止める（現行の比べ方のまま）
// ・選択行を削除・全て削除：隣接規制（規制区分 1）は消せない。確認してから一覧から消す
// ・登録/更新：確認してからサーバーに「開いたときの一覧」と「いまの一覧」を送る。書けなかった時間帯の知らせ →「登録しました。」
// ・戻る：一覧を変えて登録していなければ「未登録の…破棄してもよろしいですか。」→「画面を閉じます」
// ・取消した予約詳細（torflg = 2）は「追加」を押せない。ほかの人が編集中なら「追加」「選択行を削除」「全て削除」を押せない
// 2026-12-03 古屋さん依頼「No.8・No.11 区切り5（子画面）他部屋規制」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no011_FormTaheyaKisei.json'

const TITLE = '他部屋規制'
const API = '/yoyaku/no011/taheya'

export interface TaheyaRow {
  ymd: number
  h1: string
  h2: string
  sisenm: string
  heyanm: string
  kiseinm: string
  kisei: string
  biko: string
  sisecd: string
  heyacd: string
}
type Code = { cd: string; nm: string }
type Heya = { sisecd: string; heyacd: string; heyanm: string }

/** 上の枠に出す予約詳細の値（現行 Taheya 構造体） */
export interface TaheyaHead {
  yoyano: string
  yoyeda: string
  /** 使用日（yyyy-mm-dd） */
  siyoub: string
  siyouh1: string
  siyouh2: string
  statim: string
  endtim: string
  enchob: string
  enchoa: string
  siseNm: string
  heyaNm: string
  maxeda: string
}

interface Props {
  head: TaheyaHead
  /** ほかの人が編集中（現行 mblnDisp） */
  disp: boolean
  onClose: () => void
}

/** 一覧の列（現行 SettingTaheyauGrid の幅・寄せ） */
const COLS: [string, number, 'center' | 'left', (r: TaheyaRow) => string][] = [
  ['規制日', 100, 'center', (r) => String(r.ymd)],
  ['時間帯1', 70, 'center', (r) => r.h1],
  ['時間帯2', 70, 'center', (r) => r.h2],
  ['対象施設', 150, 'left', (r) => r.sisenm],
  ['対象部屋', 150, 'left', (r) => r.heyanm],
  ['規制区分', 100, 'left', (r) => r.kiseinm],
  ['備考', 530, 'left', (r) => r.biko],
]

/** yyyy-mm-dd → yyyyMMdd の数 */
const ymdNum = (s: string) => Number(s.replace(/-/g, '')) || 0
/** yyyyMMdd の数 → yyyy-mm-dd */
const ymdStr = (n: number) => {
  const s = String(n).padStart(8, '0')
  return `${s.slice(0, 4)}-${s.slice(4, 6)}-${s.slice(6, 8)}`
}
/** 現行の DateTimePicker（Long）の文字：2017年4月1日 */
const longDate = (s: string) => {
  const [y, m, d] = s.split('-').map(Number)
  return y ? `${y}年${m}月${d}日` : ''
}

export default function No011TaheyaKiseiDialog({ head, disp, onClose }: Props) {
  const [rows, setRows] = useState<TaheyaRow[]>([])
  // 開いたときの一覧（現行 mdtKiseiB。登録のあとも読み直さない）
  const before = useRef<TaheyaRow[]>([])
  const [shisetu, setShisetu] = useState<Code[]>([])
  const [heyaAll, setHeyaAll] = useState<Heya[]>([])
  const [kiseiList, setKiseiList] = useState<Code[]>([])
  const [torflg, setTorflg] = useState(0)
  const [cur, setCur] = useState(-1)
  // 入力欄
  const [ymd, setYmd] = useState(head.siyoub)
  const [sise, setSise] = useState('')
  const [heya, setHeya] = useState('')
  const [h1, setH1] = useState('')
  const [h2, setH2] = useState('')
  const [kisei, setKisei] = useState('')
  const [biko, setBiko] = useState('')
  // 登録ボタン（押せる・赤紫）と、一覧を変えたが登録していない印（現行 GridUPD_F）
  const [tou, setTou] = useState(false)
  const [dirty, setDirty] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ title: string; message: string; then: () => void } | null>(null)

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const q = `yoyano=${encodeURIComponent(head.yoyano)}&eda=${encodeURIComponent(head.yoyeda)}`

  useEffect(() => {
    apiGet<{ rows: TaheyaRow[]; heya: Heya[]; kisei: Code[]; shisetu: Code[]; torflg: number }>(`${API}?${q}`)
      .then((r) => {
        setRows(r.rows)
        before.current = r.rows
        setCur(r.rows.length > 0 ? 0 : -1)
        setHeyaAll(r.heya)
        setKiseiList(r.kisei)
        setShisetu(r.shisetu)
        setTorflg(r.torflg)
      })
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const siseItems = shisetu.map((x) => ({ value: x.cd, label: `${x.cd} : ${x.nm}` }))
  const heyaItems = heyaAll.filter((x) => x.sisecd === sise).map((x) => ({ value: x.heyacd, label: `${x.heyacd} : ${x.heyanm}` }))
  const kiseiItems = kiseiList.map((x) => ({ value: x.cd, label: `${x.cd} : ${x.nm}` }))
  const labelOf = (items: { value: string; label: string }[], v: string) => items.find((x) => x.value === v)?.label ?? ''

  const ask = (title: string, message: string, then: () => void) => setConfirm({ title, message, then })
  const warn = (message: string, title = TITLE) => setMessages([{ title, message }])

  /** 一覧を変えた（登録を押せるようにし、赤紫にする） */
  const changed = (next: TaheyaRow[]) => {
    setRows(next)
    setCur((c) => (next.length === 0 ? -1 : Math.min(Math.max(c, 0), next.length - 1)))
    setTou(true)
    setDirty(true)
  }

  /** 追加（現行 btnGridUPD_Click） */
  const add = () => {
    if (h1 === '' && h2 === '') return warn('使用時間帯が未入力です。')
    const ok = ['AP', 'AN', 'PN', 'A', 'P', 'N', 'Z'].includes(h1 + h2) && h1 !== ''
    if (!ok) return warn('使用時間帯に誤りがあります。')
    if (sise === '') return warn('対象施設が選択されていません。')
    if (heya === '') return warn('対象部屋が選択されていません。')
    if (kisei === '') return warn('規制区分が選択されていません。')
    // 名前は現行どおりコンボの文字から切り出す（施設「01 : 」・部屋「0001 : 」・規制区分「1 : 」の後ろ）
    const sisenm = labelOf(siseItems, sise).substring(5)
    const heyanm = labelOf(heyaItems, heya).substring(7)
    const n = ymdNum(ymd)
    // 同じ日・施設名・部屋名で、時間帯が重なる行があれば止める（現行の比べ方のまま）
    const dup = rows.some(
      (r) =>
        r.ymd === n &&
        r.sisenm === sisenm &&
        r.heyanm === heyanm &&
        (h1 === 'Z' || r.h1 === h1 || r.h2 === h1 || ((r.h1 === h2 || r.h2 === h2) && h2 !== '')),
    )
    if (dup) return warn('既に規制指定されているので追加できません。')
    changed([...rows, { ymd: n, h1, h2, sisenm, heyanm, kiseinm: labelOf(kiseiItems, kisei).substring(4), kisei, biko, sisecd: sise, heyacd: heya }])
  }

  const onButton = (n: string) => {
    if (n === 'btnClose') {
      // 現行 btnClose_Click
      const close = () => ask(TITLE, '画面を閉じます', onClose)
      if (dirty) return ask('施設予約', '未登録の他部屋規制データがあります。破棄してもよろしいですか。', close)
      return close()
    }
    if (n === 'btnGridUPD') return add()
    if (n === 'btnGridDel') {
      if (cur < 0 || cur >= rows.length) return warn('行を選択してください', '')
      if (rows[cur].kisei === '1') return warn('隣接規制は削除できません', '')
      return ask(TITLE, '選択されている規制情報を削除してもよろしいですか？', () => changed(rows.filter((_, i) => i !== cur)))
    }
    if (n === 'btnGridAllDel') {
      if (rows.some((r) => r.kisei === '1')) return warn('隣接規制が含まれているため全件削除できません', '')
      return ask(TITLE, '表示されている全ての規制情報を削除してもよろしいですか？', () => changed([]))
    }
    if (n === 'btnTouroku') {
      return ask(TITLE, '規制情報を登録してもよろしいですか？', () => {
        setBusy(true)
        apiSend<{ ok: true; message: string; warnings: Message[] }>('POST', `${API}/touroku`, {
          yoyano: head.yoyano,
          eda: head.yoyeda,
          before: before.current,
          rows,
        })
          .then((r) => setMessages([...r.warnings, { title: TITLE, message: r.message }]))
          .catch(fail)
          .finally(() => {
            // 現行：登録できなかったときも、登録ボタンを戻し、未登録の印をはずす
            setBusy(false)
            setTou(false)
            setDirty(false)
          })
      })
    }
  }

  const ro = (v: string): FieldBind => ({ value: v, readOnly: true })
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtsiyoub':
        return ro(longDate(head.siyoub))
      case 'txtyoub':
        return ro('') // 現行どおり空（New の中で消している）
      case 'txtSiyouh1':
        return ro(head.siyouh1)
      case 'txtSiyouh2':
        return ro(head.siyouh2)
      case 'txtStatim':
        return ro(head.statim)
      case 'txtEndtim':
        return ro(head.endtim)
      case 'txtEnchoB':
        return ro(head.enchob)
      case 'txtEnchoA':
        return ro(head.enchoa)
      case 'txtSiseNm':
        return ro(head.siseNm)
      case 'txtHeyaNm':
        return ro(head.heyaNm)
      case 'txtYoyano':
        return ro(head.yoyano)
      case 'txtYoyeda':
        return ro(head.yoyeda)
      case 'txtMaxeda':
        return ro(head.maxeda)
      case 'dtpSiyoub':
        return { value: ymd, type: 'date', disabled: busy, onChange: (v) => v && setYmd(v) }
      case 'cmbSisecd':
        return {
          value: sise,
          items: siseItems,
          disabled: busy,
          onChange: (v) => {
            // 現行 SetSisetuName：部屋のコンボを作り直す
            setSise(v)
            setHeya('')
          },
        }
      case 'cmbHeyacd':
        return { value: heya, items: heyaItems, disabled: busy, onChange: setHeya }
      case 'cmbSiyouh1':
        return {
          value: h1,
          items: ['A', 'P', 'N', 'Z'].map((x) => ({ value: x, label: x })),
          disabled: busy,
          onChange: (v) => {
            // 現行 SetSiyou2：Z なら時間帯2を空にして押せなくする
            setH1(v)
            if (v === 'Z') setH2('')
          },
        }
      case 'cmbSiyouh2':
        return { value: h2, items: ['A', 'P', 'N'].map((x) => ({ value: x, label: x })), disabled: busy || h1 === 'Z', onChange: setH2 }
      case 'cmbKisei':
        return { value: kisei, items: kiseiItems, disabled: busy, onChange: setKisei }
      case 'txtbiko':
        return { value: biko, disabled: busy, onChange: setBiko }
    }
    return undefined
  }

  /** 行をクリック → 入力欄に写す（現行 dgvKisei_Click） */
  const pick = (i: number) => {
    const r = rows[i]
    setCur(i)
    setYmd(ymdStr(r.ymd))
    setSise(r.sisecd)
    setHeya(r.heyacd)
    setH1(r.h1)
    setH2(r.h2)
    setKisei(r.kisei)
    setBiko(r.biko)
  }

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
          {rows.map((r, i) => (
            <tr key={i} onClick={() => pick(i)} style={i === cur ? { background: '#0078d7', color: '#fff' } : undefined}>
              {COLS.map(([h, , a, v]) => (
                <td key={h} style={{ textAlign: a }}>
                  {v(r)}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  const disabled = (n: string): boolean => {
    if (n === 'btnClose') return false
    if (busy) return true
    if (n === 'btnTouroku') return !tou
    if (n === 'btnGridUPD') return torflg === 2 || disp
    if (n === 'btnGridDel' || n === 'btnGridAllDel') return disp
    return false
  }

  return (
    <WinDialog show layout={layout as DLayout}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={disabled}
        buttonClass={(n) => (n === 'btnTouroku' && tou ? 'win-fc-fuchsia' : undefined)}
        render={{ dgvKisei: grid }}
      />
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        okText="OK"
        cancelText="キャンセル"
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

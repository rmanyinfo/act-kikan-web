// No.20 キャンセル待ち照会（現行 Act.Yoyaku.CancelMatiSyokai の FormCancelMatiSyokai）
//
// 現行のまま再現したもの：
//   ・検索条件：顧客コード・顧客名（含む）・連絡者名（含む）・被キャンセル待ち予約番号（7 桁・枝番 2 桁にそろえる）・登録担当者・
//     使用日（「指定する」のとき）・使用時間帯・使用施設・使用部屋（連絡者TEL は現行も探すのに使っていない）
//   ・状態：その日・施設・部屋（分けた部屋・含む部屋も）に時間帯が重なる予約があれば「キャンセル待ち」、なければ「予約可能」
//   ・表示対象（全て・キャンセル待ち・予約可能）で絞る。0 件なら「条件に合うデータが見つかりませんでした」
//   ・訂正：その行のキャンセル待ち入力（No.19）を開き、閉じたら検索し直す
//   ・キャンセル待ち印刷：検索した全部の行（表示対象の絞り込みに関係なく）を「キャンセル待ち一覧表」に出す。0 件なら「対象データがありません。」
//   ・予約番号を受け取って開いたときはすぐ検索する（No.8「キャンセル待ち照会」から）
// Web版で変えたところ（docs/画面/No019・020_キャンセル待ち.md）：
//   ・並びは入力日時の順（現行は決めていなかった）
//   ・コンボは選ぶだけ
// 2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no020.json'
import no019Layout from '../../layouts/no019.json'
import { downloadFile, openPrintPreview } from '../Common/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import OutputSelectDialog, { type OutputMode } from '../Common/OutputSelectDialog'
import { useEnterNext } from '../Common/useEnterNext'
import No019CancelMatiNyuryoku from './No019CancelMatiNyuryoku'

const TITLE = 'キャンセル待ち照会'
const API = '/yoyaku/no020'

/** 現行 SettingDataGridColumns */
const COLUMNS: KanriColumn[] = [
  { key: '訂正', caption: '訂正', width: 50, button: '訂正' },
  { key: '状態', caption: '状態', width: 100 },
  { key: '入力日時', caption: '入力日時', width: 150 },
  { key: '担当者コード', caption: '担当者コード', width: 50 },
  { key: '担当者名', caption: '担当者名', width: 100 },
  { key: '予約番号', caption: '予約番号', width: 70 },
  { key: '予約枝番', caption: '予約枝番', width: 30 },
  { key: '施設コード', caption: '施設コード', width: 30 },
  { key: '施設名', caption: '施設名', width: 120 },
  { key: '部屋コード', caption: '部屋コード', width: 50 },
  { key: '部屋名', caption: '部屋名', width: 150 },
  { key: '使用日', caption: '使用日', width: 100 },
  { key: '使用時間帯１', caption: '使用時間帯１', width: 20 },
  { key: '使用時間帯２', caption: '使用時間帯２', width: 20 },
  { key: '顧客コード', caption: '顧客コード', width: 60 },
  { key: '顧客名', caption: '顧客名', width: 250 },
  { key: '連絡者名漢字', caption: '連絡者名漢字', width: 100 },
  { key: '連絡者電話番号', caption: '連絡者電話番号', width: 100 },
  { key: '備考', caption: '備考', width: 290 },
]

interface Item {
  cd: string
  name: string
}
type Show = 'all' | 'mati' | 'kanou'

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
/** 現行 txtYoyakuNo_Leave・txtYoyakuEda_Leave：数字なら桁をそろえる */
const padNum = (v: string, n: number) => (v !== '' && /^\s*[+-]?\d+\s*$/.test(v) ? String(Math.abs(Number(v))).padStart(n, '0') : v)

interface Props {
  user?: LoginUser
  /** 現行 New(vstrYoybn)：予約番号（受け取ったらすぐ検索する） */
  yoyano?: string
  onClose: () => void
}

export default function No020CancelMatiSyokai({ yoyano: initYoyano = '', onClose }: Props) {
  const [tantoList, setTantoList] = useState<Item[]>([])
  const [shisetuList, setShisetuList] = useState<Item[]>([])
  const [heyaList, setHeyaList] = useState<Item[]>([])
  const [kokcd, setKokcd] = useState('')
  const [koknm, setKoknm] = useState('')
  const [rennm, setRennm] = useState('')
  const [rentel, setRentel] = useState('')
  const [yoyano, setYoyano] = useState(initYoyano)
  const [eda, setEda] = useState('')
  const [tanto, setTanto] = useState('')
  const [siyoub, setSiyoub] = useState(false)
  const [sta, setSta] = useState(today())
  const [end, setEnd] = useState(today())
  const [gozen, setGozen] = useState(false)
  const [gogo, setGogo] = useState(false)
  const [yakan, setYakan] = useState(false)
  const [sisecd, setSisecd] = useState('')
  const [heyacd, setHeyacd] = useState('')
  const [show, setShow] = useState<Show>('all')
  const [rows, setRows] = useState<KanriRow[]>([])
  // 印刷は最後に検索した結果（現行 mdtMati）。その時の条件で出し直す
  const lastCond = useRef<Record<string, unknown> | null>(null)
  const [edit, setEdit] = useState<string | null>(null)
  const [out, setOut] = useState(false)
  const [busy, setBusy] = useState(false)
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const cond = (over: Partial<{ yoyano: string }> = {}) => ({
    yoyano: over.yoyano ?? yoyano,
    eda,
    tanto,
    kokcd,
    koknm,
    rennm,
    siyoub: siyoub ? [sta, end] : null,
    gozen,
    gogo,
    yakan,
    sisecd,
    heyacd,
  })

  // 現行 Search_Syori
  const search = async (c = cond()) => {
    if (busy) return
    setBusy(true)
    try {
      const r = await apiSend<{ rows: KanriRow[]; messages: Message[] }>('POST', `${API}/search`, c)
      setRows(r.rows.map((x, i) => ({ ...x, __i: String(i) })))
      lastCond.current = c
      if (r.messages.length > 0) setMessages(r.messages)
    } catch (e) {
      // 現行：午前＋夜間は一覧を消してからメッセージ
      setRows([])
      lastCond.current = null
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  useEffect(() => {
    document.title = TITLE
    apiGet<{ tanto: Item[]; shisetu: Item[] }>('/yoyaku/no019/combos')
      .then((r) => {
        setTantoList(r.tanto)
        setShisetuList(r.shisetu)
      })
      .catch(fail)
    if (initYoyano !== '') void search(cond({ yoyano: initYoyano }))
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 現行 SetSisetuName：施設を選ぶと部屋を出す
  useEffect(() => {
    if (sisecd === '') {
      setHeyaList([])
      setHeyacd('')
      return
    }
    apiGet<{ list: Item[] }>(`/yoyaku/no019/heya?sisecd=${encodeURIComponent(sisecd)}`)
      .then((r) => {
        setHeyaList(r.list)
        setHeyacd('')
      })
      .catch(fail)
  }, [sisecd])

  // 現行 btnClear_Click（表示対象はそのまま）
  const clear = () => {
    setYoyano('')
    setEda('')
    setTanto('')
    setKokcd('')
    setKoknm('')
    setRennm('')
    setSisecd('')
    setHeyacd('')
    setGozen(false)
    setGogo(false)
    setYakan(false)
    setSiyoub(false)
    setSta(today())
    setEnd(today())
    setRows([])
    lastCond.current = null
    formRef.current?.querySelector<HTMLInputElement>('[aria-label="txtYoyakuNo"]')?.focus()
  }

  // 現行 btnCancelMatiPrint_Click → 出力様式選択 → PrintCancelMati
  const print = () => {
    if (rows.length === 0 || !lastCond.current) return setMessages([{ title: TITLE, message: '対象データがありません。' }])
    setOut(true)
  }
  const output = async (mode: OutputMode) => {
    const c = lastCond.current
    if (!c) return
    try {
      if (mode === 'excel') await downloadFile(`${API}/print`, { ...c, format: 'xlsx' }, 'キャンセル待ち一覧表.xlsx')
      else await openPrintPreview(`${API}/print`, { ...c, format: 'html' }, true)
    } catch (e) {
      fail(e)
    }
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return onClose()
      case 'btnSearch':
        return void search()
      case 'btnClear':
        return clear()
      case 'btnCancelMatiPrint':
        return print()
    }
  }

  const items = (list: Item[]) => list.map((x) => ({ value: x.cd, label: `${x.cd} : ${x.name}` }))
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtKokCd':
        return { value: kokcd, onChange: setKokcd }
      case 'txtKokNm':
        return { value: koknm, onChange: setKoknm }
      case 'txtRenNm':
        return { value: rennm, onChange: setRennm }
      // 連絡者TEL：現行も入れられるが、探すのには使っていない
      case 'CustomTextBox1':
        return { value: rentel, onChange: setRentel }
      case 'txtYoyakuNo':
        return { value: yoyano, onChange: setYoyano, onBlur: () => setYoyano((v) => padNum(v, 7)) }
      case 'txtYoyakuEda':
        return { value: eda, onChange: setEda, onBlur: () => setEda((v) => padNum(v, 2)) }
      case 'cmbTanto1':
        return { value: tanto, onChange: setTanto, items: items(tantoList) }
      case 'chkSiyoub':
        return { checked: siyoub, onCheck: setSiyoub }
      case 'dtpStaymd':
        return { value: sta, onChange: (v) => v !== '' && setSta(v), type: 'date', disabled: !siyoub }
      case 'dtpEndymd':
        return { value: end, onChange: (v) => v !== '' && setEnd(v), type: 'date', disabled: !siyoub }
      case 'chkGozen':
        return { checked: gozen, onCheck: setGozen }
      case 'chkGogo':
        return { checked: gogo, onCheck: setGogo }
      case 'chkYakan':
        return { checked: yakan, onCheck: setYakan }
      case 'cmbSisecd':
        return { value: sisecd, onChange: setSisecd, items: items(shisetuList) }
      // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行は部屋のコンボを使えなくしない（施設を選ぶ前は候補が空なだけ）
      case 'cmbHeyacd':
        return { value: heyacd, onChange: setHeyacd, items: items(heyaList) }
      // 現行 ShiborikomiShori
      case 'rbtAll':
        return { checked: show === 'all', onCheck: () => setShow('all') }
      case 'rbtMati':
        return { checked: show === 'mati', onCheck: () => setShow('mati') }
      case 'rbtKanou':
        return { checked: show === 'kanou', onCheck: () => setShow('kanou') }
    }
    return undefined
  }

  const view = show === 'all' ? rows : rows.filter((r) => r['状態'] === (show === 'mati' ? 'キャンセル待ち' : '予約可能'))

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        onButton={onButton}
        disabled={(n) => (n === 'btnSearch' ? busy : false)}
        render={{
          dgvMati: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={COLUMNS}
              rows={view}
              rowKey={(r) => String(r.__i)}
              storageKey="No020CancelMatiSyokai"
              startEmpty={false}
              hideToolbar
              // 現行 dgvMati_CellContentClick：「訂正」でキャンセル待ち入力を開き、閉じたら検索し直す
              onCellButton={(r) => setEdit(String(r['入力日時']))}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      {edit !== null && (
        <WinDialog
          show
          layout={no019Layout as DLayout}
          onHide={() => {
            setEdit(null)
            void search()
          }}
        >
          <No019CancelMatiNyuryoku
            enttim={edit}
            inDialog
            onClose={() => {
              setEdit(null)
              void search()
            }}
          />
        </WinDialog>
      )}
      <OutputSelectDialog
        show={out}
        onClose={(m) => {
          setOut(false)
          if (m) void output(m)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

// No.26 請求対象検索（現行 Act.Seikyu.SeikyuTaisho の FormSeikyuTaisho）
//
// 現行のまま再現したもの：
//   ・検索条件：基準日・担当者（空の行＋「コード : 名前」）・ゼロ円精算（チェックすると市負担は外れて押せない）・市負担
//   ・検索：検索中は「データ検索中」。予約ごとに請求状態（請求の種類をつないだもの）と次回請求種類を出す。無ければ「対象データがありません。」
//     市負担のときは、一覧の最後に「請求種類」の列が足される（現行の SQL の列名の違いのため）
//   ・絞込（全て・３割・７割・全額・精算・エラー）は読んだ一覧をその場で絞る。現行のまま：次回請求種類は「３割」（全角）で出るが
//     絞り込みは「3割」（半角）で比べるため、３割・７割を選ぶと 0 行になる（確認事項 60）
//   ・行を選ぶと「料金情報」：No.23 請求情報をその予約で開く（新しいタブ）。No.23 から開いたときは、その予約を No.23 に返して閉じる
//   ・請求対象Excel出力：一覧に出ている行を「請求対象検索結果.xlsx」に（現行は保存先を選んで保存。Web版はダウンロード）
//   ・クリア：基準日・担当者・絞込・一覧・市負担を初めに（現行のまま：ゼロ円精算は戻さない）
// 2026-12-04 古屋さん依頼「お金：No.25・26 検索」
import { useEffect, useMemo, useRef, useState } from 'react'
import { ApiError, apiGet, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layoutJson from '../../layouts/no026.json'
import { downloadFile } from '../../lib/download'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../../lib/useEnterNext'
import { ymdFmt } from './No025SeikyuKensaku'

const TITLE = '請求対象検索'
const API = '/seikyu/no026'
const layout = layoutJson as DLayout

const pad = (n: number) => String(n).padStart(2, '0')
const todayIso = () => {
  const d = new Date()
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
const isoToYmd = (s: string) => Number(s.replace(/-/g, '')) || 0
const comma = (v: unknown) => (v === null || v === undefined || v === '' ? '' : Number(v).toLocaleString('ja-JP'))

/** 現行 SettingDataGridView の列（幅・書式） */
const COLUMNS: KanriColumn[] = [
  { key: '予約番号', caption: '予約番号', width: 80 },
  { key: '催物名', caption: '催物名', width: 250 },
  { key: '使用開始日', caption: '使用開始日', width: 90, format: ymdFmt },
  { key: '使用終了日', caption: '使用終了日', width: 90, format: ymdFmt },
  { key: '顧客名称漢字', caption: '顧客名称漢字', width: 220 },
  { key: '請求状態', caption: '請求状態', width: 110 },
  { key: '次回請求種類', caption: '次回請求種類', width: 100 },
  { key: '使用料金', caption: '使用料金', width: 80, align: 'right', format: comma },
  { key: '請求済額', caption: '請求済額', width: 80, align: 'right', format: comma },
  { key: '市負担額', caption: '市負担額', width: 80, align: 'right', format: comma },
  { key: '入金済額', caption: '入金済額', width: 80, align: 'right', format: comma },
  { key: '担当者', caption: '担当者', width: 80 },
]
const COL_SEISYU: KanriColumn = { key: '請求種類', caption: '請求種類', width: 100 }

/** 絞込のボタン → 比べる値（現行 ShiborikomiShori）と Excel の「絞込」に書く文字（ボタンの文字） */
const FILTER: Record<string, [string, string]> = {
  rbtAll: ['', '全て'], rbt3: ['3割', '３割'], rbt7: ['7割', '７割'], rbtZen: ['全額', '全額'], rbtSeisan: ['精算', '精算'], rbtError: ['エラー', 'エラー'],
}

interface Props {
  /** No.23 請求情報から開いたとき（現行 dllCall = "DLL"）：料金情報で選んだ予約番号（7 桁）を返す。選んでいなければ '' */
  dll?: { onPick: (yoyano: string) => void }
  onClose: () => void
}

export default function No026SeikyuTaisho({ dll, onClose }: Props) {
  const [messages, setMessages] = useState<Message[]>([])
  const formRef = useRef<HTMLDivElement>(null)
  useEnterNext(formRef)
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const [tantoList, setTantoList] = useState<{ cd: string; name: string }[]>([])
  const [kijyun, setKijyun] = useState(todayIso())
  const [tanto, setTanto] = useState('')
  const [sftn, setSftn] = useState(false)
  const [zero, setZero] = useState(false)
  const [filter, setFilter] = useState('rbtAll')
  const [rows, setRows] = useState<KanriRow[]>([])
  const [sftnCols, setSftnCols] = useState(false)
  const [sel, setSel] = useState<string | null>(null)
  const [ryokinOn, setRyokinOn] = useState(false)
  const [excelOn, setExcelOn] = useState(false)
  const [busy, setBusy] = useState(false)
  const shown = useRef<KanriRow[]>([])

  useEffect(() => {
    if (!dll) document.title = TITLE
    apiGet<{ tanto: { cd: string; name: string }[] }>(`${API}/init`)
      .then((x) => setTantoList(x.tanto))
      .catch(fail)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  const view = useMemo(() => {
    const v = FILTER[filter]?.[0] ?? ''
    return v === '' ? rows : rows.filter((r) => r['次回請求種類'] === v)
  }, [rows, filter])

  /** 現行 btnSearch_Click */
  const search = async () => {
    setBusy(true)
    setRyokinOn(false)
    setExcelOn(false)
    setRows([])
    const q = new URLSearchParams({ kijyun: String(isoToYmd(kijyun)), tanto, sftn: sftn ? '1' : '0', zero: zero ? '1' : '0' })
    try {
      const r = await apiGet<{ rows: KanriRow[]; sftn: boolean }>(`${API}/search?${q}`)
      setRows(r.rows.map((x, i) => ({ ...x, __i: i })))
      setSftnCols(r.sftn)
      setSel(null)
      setExcelOn(r.rows.length > 0)
    } catch (e) {
      fail(e)
    } finally {
      setBusy(false)
    }
  }

  /** 現行 btnRyokin_Click */
  const ryokin = () => {
    const row = sel === null ? undefined : view.find((r) => String(r.__i) === sel)
    if (dll) return dll.onPick(row ? String(row['予約番号']) : '')
    if (!row) return
    // 現行：料金情報（Act.Seikyu.SeikyuNyuryokuStart.exe）を予約番号で別に開く。Web版は新しいタブで No.23 を開く
    window.open(`${window.location.pathname}#/seikyu/no023?yoyano=${String(row['予約番号'])}&from=no026`, '_blank')
  }

  /** 現行 FuncExcelCreate（一覧に出ている行。並べ替えたらその順） */
  const excel = async () => {
    try {
      await downloadFile(
        `${API}/excel`,
        { kijyun: isoToYmd(kijyun), siborikomi: FILTER[filter]?.[1] ?? '', rows: shown.current.map(({ __i, ...r }) => (void __i, r)) },
        '請求対象検索結果.xlsx',
      )
      setMessages([{ title: 'Excel出力', message: 'Excel出力完了しました。' }])
    } catch (e) {
      fail(e)
    }
  }

  /** 現行 ResetForm */
  const reset = () => {
    setKijyun(todayIso())
    setTanto('')
    setFilter('rbtAll')
    setRows([])
    setSel(null)
    setSftn(false)
    setRyokinOn(false)
    setExcelOn(false)
  }

  const field = (c: DCtl): FieldBind | undefined => {
    if (FILTER[c.n]) {
      return {
        checked: filter === c.n,
        // 現行 ShiborikomiShori：絞ると選んでいない状態に、料金情報は押せない、Excel は行があれば押せる
        onCheck: () => {
          setFilter(c.n)
          setSel(null)
          setRyokinOn(false)
          const v = FILTER[c.n][0]
          setExcelOn((v === '' ? rows : rows.filter((r) => r['次回請求種類'] === v)).length > 0)
        },
      }
    }
    switch (c.n) {
      case 'dtpKijyun':
        return { value: kijyun, type: 'date', onChange: (v) => v && setKijyun(v) }
      case 'cmbTanto':
        return { value: tanto, items: tantoList.map((t) => ({ value: t.cd, label: `${t.cd} : ${t.name}` })), onChange: setTanto }
      case 'ChkSftn':
        return { checked: sftn, disabled: zero, onCheck: setSftn }
      case 'chkZeroS':
        return {
          checked: zero,
          // 現行 chkZeroS_CheckedChanged：ゼロ円精算にすると市負担は外れて押せない
          onCheck: (v) => {
            setZero(v)
            if (v) setSftn(false)
          },
        }
    }
    return undefined
  }

  const onButton = (n: string) => {
    switch (n) {
      case 'btnClose':
        return dll ? dll.onPick('') : onClose()
      case 'btnSearch':
        return void search()
      case 'btnClear':
        return reset()
      case 'btnRyokin':
        return ryokin()
      case 'btnOutExcel':
        return void excel()
    }
  }

  return (
    <div className="p-2" ref={formRef}>
      <DesignerForm
        layout={layout}
        field={field}
        onButton={onButton}
        disabled={(n) => (n === 'btnRyokin' ? !ryokinOn : n === 'btnOutExcel' ? !excelOn : n === 'btnSearch' ? busy : false)}
        show={{ pnlSearch: busy }}
        render={{
          ststStatus: null,
          prbSearch: <div className="progress" style={{ height: '100%' }}><div className="progress-bar progress-bar-striped progress-bar-animated" style={{ width: '100%' }} /></div>,
          dgvSeikyu: (
            <KanriList
              // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
              noRowNum
              columns={sftnCols ? [...COLUMNS, COL_SEISYU] : COLUMNS}
              rows={view}
              rowKey={(r) => String(r.__i)}
              storageKey="No026SeikyuTaisho"
              startEmpty={false}
              hideToolbar
              selectedKey={sel}
              // 現行 dgvSeikyu_CellClick：行を選ぶと料金情報が押せる
              onSelect={(r) => {
                if (!r) return
                setSel(String(r.__i))
                setRyokinOn(true)
              }}
              onViewChange={(v) => {
                shown.current = v
              }}
              onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
            />
          ),
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

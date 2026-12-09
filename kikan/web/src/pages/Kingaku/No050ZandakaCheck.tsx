// No.50 残高チェック表（現行 Act.Kakutei.ZandakaCheck の FormZandakaCheck）
//
// 会計の総勘定元帳の CSV（前受金・未収金・預り金）を選び、「入力」でデータ期間を見て、「チェック表出力」で
// 予約側（確定済の収入・入金・還付・サポート）と並べたチェック表を出す（プリンタ＝印刷のプレビュー、Excel＝ダウンロード）。
//   ・入力：CSV の 4 行目の 1 つめの欄に「前受金」などがあるか、1 行目のデータ期間の始めが 4/1 かを見る（現行どおり）
//   ・出力：CSV の中身をサーバーに送って、サーバーで読んでチェック表にする（No050ZandakaCheck）。
//     現行と同じく 1 日ずつ SQL を読むので、1 年分は数分かかる（現行は進み具合の棒。Web版は「作成中」の文字）
// Web版で変えたところ（確認事項 67）：
//   ・CSV は「参照」でパソコンのファイルを選ぶ（現行と同じ）。中身はサーバーに送って読む（サーバーには置かない）
// 2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiSend, type Message } from '../../api'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import { Pos } from '../../components/Pos'
import layoutJson from '../../layouts/no050.json'
import { downloadFile, openPrintPreview } from '../../lib/download'

const TITLE = '残高チェック表'
const API = '/kingaku/no050'
const layout = layoutJson as DLayout

type Kind = 1 | 2 | 3
const NAMES: Record<Kind, string> = { 1: '前受金', 2: '未収金', 3: '預り金' }
const KINDS: Kind[] = [1, 2, 3]

interface Side {
  file: string
  text: string
  sta: string
  end: string
  /** 「入力」が済んで出力できる（現行 btnChkOutN・radPriN・radExeN の Enabled） */
  ready: boolean
  /** プリンタ（現行 radPriN。起動時は Excel） */
  pri: boolean
}
const empty = (pri = false): Side => ({ file: '', text: '', sta: '', end: '', ready: false, pri })

const pad = (n: number) => String(n).padStart(2, '0')

/** 和暦の元号 → 元年の西暦（現行 CDate は日本のカルチャで「令和4年4月1日」「平成31年3月31日」も読む） */
const ERAS: [RegExp, number][] = [
  [/^(令和|令|R)/i, 2019],
  [/^(平成|平|H)/i, 1989],
  [/^(昭和|昭|S)/i, 1926],
  [/^(大正|大|T)/i, 1912],
  [/^(明治|明|M)/i, 1868],
]

/**
 * 現行 CDate(…).ToString("yyyy/MM/dd")。読めなければ null
 *   西暦：2024/4/1・2024-04-01・2024.4.1・2024年4月1日
 *   和暦：令和4年4月1日・令和元年5月1日・R4/4/1・H31.3.31（2026-12-08 太田さんの社内サーバーでの動作検証：会計の CSV の
 *         データ期間が「令和◯年◯月◯日」で、前は「前受金CSVのデータ期間が読めません」で止まっていた）
 *   全角の数字も読む
 */
function slashOf(v: string): string | null {
  let s = v.replace(/[０-９]/g, (c) => String.fromCharCode(c.charCodeAt(0) - 0xfee0)).trim()
  let base: number | null = null
  for (const [re, y] of ERAS) {
    const m = re.exec(s)
    if (m) {
      base = y
      s = s.slice(m[0].length).trim()
      break
    }
  }
  const m = /^(\d{1,4}|元)\s*[/\-年.]\s*(\d{1,2})\s*[/\-月.]\s*(\d{1,2})\s*日?$/.exec(s)
  if (!m) return null
  const n = m[1] === '元' ? 1 : Number(m[1])
  // 元号なしの 2 桁の年は .NET の既定（TwoDigitYearMax 2049）と同じく 00〜49 → 20xx、50〜99 → 19xx
  if (base === null && m[1].length !== 4 && m[1].length !== 2) return null
  const year = base !== null ? base + n - 1 : m[1].length === 2 ? (n < 50 ? 2000 + n : 1900 + n) : n
  const d = new Date(year, Number(m[2]) - 1, Number(m[3]))
  if (d.getMonth() !== Number(m[2]) - 1) return null
  return `${year}/${pad(Number(m[2]))}/${pad(Number(m[3]))}`
}

const lines = (text: string) => {
  const ls = text.split(/\r\n|\r|\n/)
  if (ls.length > 0 && ls[ls.length - 1] === '') ls.pop()
  return ls
}

/**
 * 現行 btnChkOutN のあとの txtEndymdN（明細の最後の日。前受金・未収金は日付のある最後の行、預り金は最後から 2 つめの行）。
 * サーバーの CSV_read と同じ読み方（「","」以外の , を外す。月が 3 より大きければ始めの年、そうでなければ次の年）
 */
function endOf(text: string, sta: string, kind: Kind): string {
  const year = Number(sta.slice(0, 4))
  const days = lines(text)
    .slice(8)
    .map((l) => {
      const t = l.replace(/","/g, '"|"').replace(/,/g, '').replace(/\|/g, ',').split(',')
      const md = (t[0] ?? '').replace(/"/g, '')
      if (md === '') return ''
      const m = Number((t[0] ?? '').slice(1, (t[0] ?? '').indexOf('/'))) || 0
      return slashOf(`${m > 3 ? year : year + 1}/${md}`) ?? ''
    })
  const body = days.slice(0, -1)
  if (kind === 3) return body[body.length - 1] ?? ''
  return [...body].reverse().find((d) => d !== '') ?? ''
}

export default function No050ZandakaCheck({ onClose }: { onClose: () => void }) {
  const [messages, setMessages] = useState<Message[]>([])
  const fail = (e: unknown) => setMessages((m) => [...m, ...(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])])
  const say = (message: string) => setMessages((m) => [...m, { title: TITLE, message }])
  const [sides, setSides] = useState<Record<Kind, Side>>({ 1: empty(), 2: empty(), 3: empty() })
  const [busy, setBusy] = useState<Kind | null>(null)
  /** 作っている間の進み具合（現行 ProgressBarN の代わり） */
  const [progress, setProgress] = useState('')
  const fileRef = useRef<HTMLInputElement>(null)
  const [picking, setPicking] = useState<Kind>(1)

  useEffect(() => {
    document.title = TITLE
  }, [])

  const put = (k: Kind, v: Partial<Side>) => setSides((s) => ({ ...s, [k]: { ...s[k], ...v } }))

  /** 現行 btnFileN_Click：ファイルを選ぶ（現行はファイルの場所の文字。Web版はファイル名） */
  const pick = async (list: FileList | null) => {
    const f = list?.[0]
    if (!f) return
    const text = new TextDecoder('shift_jis').decode(await f.arrayBuffer())
    put(picking, { file: f.name, text })
  }

  /** 現行 btnInpN_Click：4 行目の 1 つめの欄で種類を、1 行目の 5・6 つめの欄でデータ期間を見る */
  const inp = (k: Kind) => {
    const s = sides[k]
    const ls = lines(s.text)
    const h = (ls[0] ?? '').split(',')
    if (ls.length > 3) {
      const t0 = (ls[3] ?? '').split(',')[0] ?? ''
      if (!t0.includes(NAMES[k])) return say(`${NAMES[k]}CSVではありません`)
      const sta = slashOf((h[4] ?? '').replace(/"/g, ''))
      const end = slashOf((h[5] ?? '').replace(/"/g, ''))
      if (sta === null || end === null) return say(`${NAMES[k]}CSVのデータ期間が読めません`)
      put(k, { sta, end })
      if (sta.slice(5, 10) !== '04/01') return say(`${NAMES[k]}CSVのデータが4/1からの情報ではありません`)
    }
    put(k, { ready: true })
  }

  /**
   * 現行 btnChkOutN_Click → PrintCheckReport
   * 2026-12-08 太田さんの社内サーバーでの動作検証「1 年分は数分かかる」：1 回で 1 年分を作るとサーバーの待ち時間（120 秒。延ばさない）を
   * 超えるため、月ごとにサーバーを呼んで SQL を読み（prefetch）、最後にまとめて渡してチェック表を作る（中身は 1 回で作るのと同じ）。
   * 作っている間は「◯月分を読んでいます（n／12）」を出す（現行は進み具合の棒）
   */
  const out = async (k: Kind) => {
    const s = sides[k]
    // 2026-12-09 太田さんの動作検証（12/8 シート2「Web版では結果のExcelが出力されません」）への対応：
    // 印刷は、数分待ったあとに画面を開くとブラウザがポップアップとして止めるので、押したときに開いておく
    const win = s.pri ? window.open('', '_blank') : undefined
    if (win) win.document.write('<p style="font-family:sans-serif">チェック表を作成しています…（数分かかります）</p>')
    setBusy(k)
    try {
      const end = [s.end, endOf(s.text, s.sta, k)].filter((d) => d !== '').sort().pop() ?? s.sta
      const months: { from: string | null; to: string | null; label: string }[] = []
      let y = Number(s.sta.slice(0, 4))
      let m = Number(s.sta.slice(5, 7))
      const last = end.slice(0, 7)
      for (;;) {
        const ym = `${y}/${pad(m)}`
        const lastDay = new Date(y, m, 0).getDate()
        months.push({ from: months.length === 0 ? null : `${y}${pad(m)}01`, to: `${y}${pad(m)}${pad(lastDay)}`, label: `${m}月分` })
        if (ym >= last || months.length >= 24) break
        m++
        if (m > 12) {
          m = 1
          y++
        }
      }
      // 最後の月は終わりを決めない（CSV の日付がデータ期間より後でも読む）
      months[months.length - 1].to = null
      const results: Record<string, unknown> = {}
      for (let i = 0; i < months.length; i++) {
        setProgress(`${months[i].label}を読んでいます（${i + 1}／${months.length}）`)
        const r = await apiSend<{ results: Record<string, unknown> }>('POST', `${API}/prefetch`, {
          kind: k, csv: s.text, sta: s.sta, from: months[i].from, to: months[i].to,
        })
        Object.assign(results, r.results)
      }
      setProgress('チェック表を作っています')
      const body = { kind: k, csv: s.text, sta: s.sta, format: s.pri ? 'html' : 'xlsx', results: JSON.stringify(results) }
      if (s.pri) await openPrintPreview(`${API}/check`, body, true, win)
      else {
        // Excel はブラウザのダウンロードに保存される（現行のように保存先は聞かない）。気づけるように、できたことと名前を出す
        const name = await downloadFile(`${API}/check`, body, `${NAMES[k]}残高チェック表.xlsx`)
        say(`${name} を作成しました。ブラウザのダウンロード（保存先のフォルダ）を確認してください。`)
      }
      const lastDay = endOf(s.text, s.sta, k)
      if (lastDay !== '') put(k, { end: lastDay })
    } catch (e) {
      win?.close()
      fail(e)
    } finally {
      setBusy(null)
      setProgress('')
    }
  }

  const field = (c: DCtl): FieldBind | undefined => {
    const m = /^(txtCSV|txtStaymd|txtEndymd|radPri|radExe)([123])$/.exec(c.n)
    if (!m) return undefined
    const k = Number(m[2]) as Kind
    const s = sides[k]
    switch (m[1]) {
      // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行はファイル名の欄が白い（打てる）。Web版は「参照」で選ぶので打てないが、色は現行と同じ白
      case 'txtCSV':
        return { value: s.file, readOnly: true, style: { background: '#fff' } }
      // 2026-12-04 古屋さん依頼「入力のボックスの色を現行に合わせる」：現行はデータ期間の欄が Enabled=False（灰色で打てない。「入力」で入る）
      case 'txtStaymd':
        return { value: s.sta, align: 'center', disabled: true }
      case 'txtEndymd':
        return { value: s.end, align: 'center', disabled: true }
      case 'radPri':
        return { checked: s.pri, disabled: !s.ready || busy !== null, onCheck: (v) => v && put(k, { pri: true }) }
      case 'radExe':
        return { checked: !s.pri, disabled: !s.ready || busy !== null, onCheck: (v) => v && put(k, { pri: false }) }
    }
    return undefined
  }

  const onButton = (n: string) => {
    if (n === 'btnClose') return onClose()
    // 現行 btnCLR_Click → DefDisp（プリンタ・Excel の選びはそのまま）
    if (n === 'btnCLR') return setSides((s) => ({ 1: empty(s[1].pri), 2: empty(s[2].pri), 3: empty(s[3].pri) }))
    const m = /^(btnFile|btnInp|btnChkOut)([123])$/.exec(n)
    if (!m) return
    const k = Number(m[2]) as Kind
    if (m[1] === 'btnFile') {
      setPicking(k)
      return fileRef.current?.click()
    }
    if (m[1] === 'btnInp') return inp(k)
    return void out(k)
  }

  const disabled = (n: string) => {
    const m = /^(btnInp|btnChkOut)([123])$/.exec(n)
    if (!m) return busy !== null && /^btn(File|CLR)/.test(n)
    const s = sides[Number(m[2]) as Kind]
    return m[1] === 'btnInp' ? s.file === '' || busy !== null : !s.ready || busy !== null
  }

  return (
    <div className="p-2">
      {/* 現行は「残高チェック表作成」（Label3）が同じ場所の「入金確定」（Label2）の上に重なって隠している */}
      <DesignerForm layout={layout} field={field} onButton={onButton} disabled={disabled} show={{ Label2: false }}>
        {/* 現行 ProgressBarN の場所に、作っている間だけ出す */}
        {KINDS.map((k) =>
          busy === k ? (
            <Pos key={k} x={491 + 15 + 63} y={276 + [33, 124, 215][k - 1] + 60} w={316} h={18} noFill style={{ fontSize: 12, color: '#2e8b57' }}>
              <span>作成中です。{progress}…</span>
            </Pos>
          ) : null,
        )}
        <input
          ref={fileRef}
          type="file"
          accept=".csv,.CSV"
          style={{ display: 'none' }}
          aria-label="会計データCSV"
          onChange={(e) => {
            void pick(e.target.files)
            e.target.value = ''
          }}
        />
      </DesignerForm>
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

// No.78 コードマスタ メンテナンス（現行 マスターメンテナンス/codeMst の frmMain）
//
// 現行の流れ：
//   コード種別（「種別：名称」のコンボ）を選ぶ → 一覧に出る（最後の行の「*」で新規）
//   一覧の「選択」→ 下の入力欄に出る（コード・コード種別名称は変更不可）→ 更新／削除
//   「*」→ 入力欄が空になる（コード種別名称は一覧の1行目の名称で固定）→ 新規登録
//   新規登録・更新・削除は「…を新規登録します。よろしいですか？」の確認のあと実行し、結果を出す
//   「クリア」で表示を消す、「閉じる」で終わる
//   Enter で次の欄へ（clsKey.KeyEnter）。「データ (数字)」は数字・小数点・マイナスだけ（clsKey.KeyNum）
//
// Web版で変えたところ（docs/画面/No078_コードマスタメンテナンス.md）：
//   ・一覧は共通の KanriList を使う（簡易絞込・並替が付く。最初から全件を出す）。「選択」は行の Enter／ダブルクリック、「*」は「新規」ボタン
//   ・パスワード（オペレーターのパスワード）は画面に出さない。「設定あり」とだけ出し、入力したときだけ書き換える
//   ・登録・更新・削除は、書き込みを止めている環境（既定）では「書き込み停止中」と出る
// 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」
import { useCallback, useEffect, useRef, useState, type KeyboardEvent } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import { Pos, PosLabel, WinCanvas, WinColor } from '../../components/Pos'
import KanriList, { type KanriColumn, type KanriRow } from '../Common/KanriList'
import { useEnterNext } from '../../lib/useEnterNext'

const TITLE = 'コードマスタ メンテナンス'
const API = '/master/no078'
/** 現行の区切り記号（_DIV_MARK） */
const DIV_MARK = '：'

interface CdsyuRow {
  cdsyu: string
  cdsynm: string | null
}

interface CodeRow extends KanriRow {
  cd: string
  cdsynm: string | null
  nihong: string | null
  eisukn: string | null
  suuji: number | null
  has_pass: boolean
  entymd: number | null
  rewymd: number | null
}

type Mode = 'none' | 'new' | 'edit'

interface Form {
  cd: string
  cdsynm: string
  nihong: string
  eisukn: string
  suuji: string
  pass: string
  hasPass: boolean
  entymd: string // yyyy-mm-dd
  rewymd: string
}

const EMPTY: Form = { cd: '', cdsynm: '', nihong: '', eisukn: '', suuji: '', pass: '', hasPass: false, entymd: '', rewymd: '' }

/** 現行 OtoDS：yyyymmdd の数 → 表示用 yyyy/mm/dd */
function otoDS(v: unknown): string {
  const s = v === null || v === undefined ? '' : String(v)
  return /^\d{8}$/.test(s) ? `${s.substring(0, 4)}/${s.substring(4, 6)}/${s.substring(6, 8)}` : ''
}

function ymdToIso(v: unknown): string {
  const s = otoDS(v)
  return s ? s.replace(/\//g, '-') : ''
}

function todayIso(): string {
  const d = new Date()
  const p = (n: number) => String(n).padStart(2, '0')
  return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`
}

const COLUMNS: KanriColumn[] = [
  { key: 'cd', caption: 'コード', width: 100 },
  { key: 'cdsynm', caption: 'コード種別名称', width: 220 },
  { key: 'nihong', caption: 'データ（日本語）', width: 260 },
  { key: 'eisukn', caption: 'データ（カナ）', width: 200 },
  { key: 'suuji', caption: 'データ（数字）', width: 110, align: 'right' },
  { key: 'pass_view', caption: 'データ（パスワード）', width: 140 },
  { key: 'entymd_view', caption: '登録年月日', width: 110 },
  { key: 'rewymd_view', caption: '最終更新日', width: 110 },
]

interface Props {
  user: LoginUser
  onClose: () => void
}

// 現行の frmMain にはステータスバーが無いので、ログイン名は出さない（user は呼ぶ側との揃えのため受け取るだけ）
export default function No078CodeMst({ onClose }: Props) {
  const [cdsyuList, setCdsyuList] = useState<CdsyuRow[]>([])
  const [cdsyuText, setCdsyuText] = useState('') // 現行の cmbCdsyu.Text（「種別：名称」）
  const [rows, setRows] = useState<CodeRow[]>([])
  const [mode, setMode] = useState<Mode>('none')
  const [form, setForm] = useState<Form>(EMPTY)
  const [messages, setMessages] = useState<Message[]>([])
  const [confirm, setConfirm] = useState<{ message: string; run: () => Promise<void> } | null>(null)
  const formRef = useRef<HTMLDivElement>(null)
  const cdRef = useRef<HTMLInputElement>(null)
  const nihongRef = useRef<HTMLInputElement>(null)
  useEnterNext(formRef)

  const cdsyu = cdsyuText.split(DIV_MARK)[0]
  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const loadCdsyu = useCallback(async () => {
    try {
      setCdsyuList((await apiGet<{ rows: CdsyuRow[] }>(`${API}/cdsyu`)).rows)
    } catch (e) {
      fail(e)
    }
  }, [])

  // 現行 dgvListDataSet：種別が1〜6文字のときだけ一覧を読む。読んだら入力欄をリセット
  const loadCodes = useCallback(async (syu: string) => {
    setMode('none')
    setForm(EMPTY)
    if (syu.length < 1 || syu.length > 6) {
      setRows([])
      return
    }
    try {
      const r = (await apiGet<{ rows: CodeRow[] }>(`${API}/codes?cdsyu=${encodeURIComponent(syu)}`)).rows
      setRows(
        r.map((x) => ({
          ...x,
          pass_view: x.has_pass ? '（設定あり）' : '',
          entymd_view: otoDS(x.entymd),
          rewymd_view: otoDS(x.rewymd),
        })),
      )
    } catch (e) {
      fail(e)
    }
  }, [])

  useEffect(() => {
    document.title = TITLE
    void loadCdsyu()
  }, [loadCdsyu])

  // 「選択」：入力欄に出す（コード・コード種別名称は変更不可。フォーカスは「データ (日本語)」）
  const select = (r: KanriRow) => {
    const x = r as CodeRow
    setForm({
      cd: x.cd,
      cdsynm: x.cdsynm ?? '',
      nihong: x.nihong ?? '',
      eisukn: x.eisukn ?? '',
      suuji: x.suuji === null || x.suuji === undefined ? '' : String(x.suuji),
      pass: '',
      hasPass: x.has_pass,
      entymd: ymdToIso(x.entymd),
      rewymd: ymdToIso(x.rewymd),
    })
    setMode('edit')
    setTimeout(() => nihongRef.current?.focus(), 0)
  }

  // 「*」：新規（コード種別名称は一覧の1行目の名称で固定。日付は今日）
  const newRow = () => {
    const t = todayIso()
    setForm({ ...EMPTY, cdsynm: rows[0]?.cdsynm ?? '', entymd: t, rewymd: t })
    setMode('new')
    setTimeout(() => cdRef.current?.focus(), 0)
  }

  const body = () => ({
    cdsyu,
    cd: form.cd,
    cdsynm: form.cdsynm,
    nihong: form.nihong,
    eisukn: form.eisukn,
    suuji: form.suuji,
    pass: form.pass,
    entymd: form.entymd.replace(/-/g, ''),
    rewymd: form.rewymd.replace(/-/g, ''),
  })

  const ask = (verb: string, run: () => Promise<void>) =>
    setConfirm({ message: `コード種別：「${cdsyuText}」　コード：「${form.cd}」　を${verb}します。\n\nよろしいですか？`, run })

  const write = async (method: 'POST' | 'PUT' | 'DELETE', payload: unknown, after: (r: { rewymd?: number }) => Promise<void>) => {
    try {
      const r = await apiSend<{ messages: Message[]; rewymd?: number }>(method, `${API}/codes`, payload)
      setMessages(r.messages)
      await after(r)
    } catch (e) {
      fail(e)
    }
  }

  const onAddNew = () =>
    ask('新規登録', () =>
      write('POST', body(), async () => {
        await loadCdsyu()
        await loadCodes(cdsyu)
      }),
    )
  const onUpdate = () =>
    ask('更新', () =>
      write('PUT', body(), async (r) => {
        if (r.rewymd) setForm((f) => ({ ...f, rewymd: ymdToIso(r.rewymd) }))
        await loadCodes(cdsyu)
      }),
    )
  const onDelete = () =>
    ask('削除', () =>
      write('DELETE', { cdsyu, cd: form.cd }, async () => {
        await loadCdsyu()
        await loadCodes(cdsyu)
      }),
    )

  // 「クリア」：種別の選択・一覧・入力欄を消す
  const onClear = () => {
    setCdsyuText('')
    setRows([])
    setMode('none')
    setForm(EMPTY)
  }

  // 「データ (数字)」は数字・小数点・マイナス・BackSpace だけ（現行 clsKey.KeyNum(dpoint=True, minus=True)）
  const onSuujiKey = (e: KeyboardEvent<HTMLInputElement>) => {
    if (e.key.length === 1 && !/[0-9.\-]/.test(e.key) && !e.ctrlKey) e.preventDefault()
  }

  const ro = mode === 'none'
  const set = (k: keyof Form) => (e: { target: { value: string } }) => setForm((f) => ({ ...f, [k]: e.target.value }))

  // 配置は現行 frmMain.Designer.vb の Location・Size どおり（ClientSize 1584×861、BackColor Tan、Font 11.25pt）
  // 2026-12-02 古屋さん依頼「グリッドやボタンの見た目が現行と違う。合わせる」
  return (
    <div className="p-2" ref={formRef}>
      <WinCanvas w={1584} h={861} back={WinColor.tan} pt={11.25}>
        <PosLabel x={691} y={48} pt={20} color={WinColor.orangeRed}>
          {TITLE}
        </PosLabel>
        <Pos x={1387} y={13} w={88} h={47}>
          <Button variant="light" className="win-dark" onClick={onClear}>
            クリア
          </Button>
        </Pos>
        <Pos x={1483} y={13} w={88} h={47}>
          <Button variant="light" className="win-dark" onClick={onClose}>
            閉じる
          </Button>
        </Pos>

        <PosLabel x={24} y={107} pt={12} htmlFor="cmbCdsyu">
          コード種別：
        </PosLabel>
        <Pos x={112} y={104} w={363} h={24} pt={12}>
          <select
            id="cmbCdsyu"
            className="win-input"
            value={cdsyuText}
            onChange={(e) => {
              setCdsyuText(e.target.value)
              void loadCodes(e.target.value.split(DIV_MARK)[0])
            }}
          >
            <option value=""></option>
            {cdsyuList.map((c) => {
              const t = `${c.cdsyu}${DIV_MARK}${c.cdsynm ?? ''}`
              return (
                <option key={c.cdsyu + (c.cdsynm ?? '')} value={t}>
                  {t}
                </option>
              )
            })}
          </select>
        </Pos>
        {/* 現行は一覧の最後の行「*」。Web 版はボタン（一覧の右上の空き） */}
        <Pos x={485} y={104} w={80} h={24}>
          <Button size="sm" variant="light" disabled={cdsyu === ''} onClick={newRow} title="現行の一覧の最後の行「*」">
            ＊ 新規
          </Button>
        </Pos>

        <Pos x={12} y={148} w={1559} h={316}>
          <KanriList
            // 現行 RowHeadersVisible = False（行番号なし）。2026-12-04 古屋さん依頼「グリッドの左に数字現行はない　全体見直して」
            noRowNum
            columns={COLUMNS}
            rows={rows}
            rowKey={(r) => String(r.cd)}
            storageKey="No078CodeMst"
            startEmpty={false}
            hideToolbar
            onOpen={select}
            onMessage={(title, message) => setMessages([{ title: title || TITLE, message }])}
          />
        </Pos>

        <PosLabel x={144} y={512} w={152} h={22} pt={12}>
          コード
        </PosLabel>
        <Pos x={304} y={512} w={209} h={23} pt={12}>
          <input ref={cdRef} className="win-input" maxLength={10} value={form.cd} readOnly={mode !== 'new'} onChange={set('cd')} aria-label="コード" />
        </Pos>
        <PosLabel x={144} y={544} w={152} h={22} pt={12}>
          コード種別名称
        </PosLabel>
        <Pos x={304} y={544} w={729} h={23} pt={12}>
          <input className="win-input" maxLength={40} value={form.cdsynm} readOnly aria-label="コード種別名称" />
        </Pos>
        <PosLabel x={144} y={576} w={152} h={22} pt={12}>
          データ (日本語)
        </PosLabel>
        <Pos x={304} y={576} w={729} h={23} pt={12}>
          <input ref={nihongRef} className="win-input" maxLength={40} value={form.nihong} readOnly={ro} onChange={set('nihong')} aria-label="データ (日本語)" />
        </Pos>
        <PosLabel x={144} y={608} w={152} h={22} pt={12}>
          データ (カナ)
        </PosLabel>
        <Pos x={304} y={608} w={729} h={23} pt={12}>
          <input className="win-input" maxLength={20} value={form.eisukn} readOnly={ro} onChange={set('eisukn')} aria-label="データ (カナ)" />
        </Pos>
        <PosLabel x={144} y={640} w={152} h={22} pt={12}>
          データ (数字)
        </PosLabel>
        <Pos x={304} y={640} w={152} h={23} pt={12}>
          <input className="win-input" maxLength={20} value={form.suuji} readOnly={ro} onChange={set('suuji')} onKeyDown={onSuujiKey} inputMode="decimal" aria-label="データ (数字)" />
        </Pos>
        <PosLabel x={144} y={672} w={152} h={22} pt={12}>
          データ (パスワード)
        </PosLabel>
        <Pos x={304} y={672} w={152} h={23} pt={12}>
          <input
            type="password"
            className="win-input"
            maxLength={20}
            value={form.pass}
            readOnly={ro}
            onChange={set('pass')}
            autoComplete="new-password"
            placeholder={form.hasPass ? '（設定あり）' : ''}
            aria-label="データ (パスワード)"
          />
        </Pos>
        {mode === 'edit' && (
          <PosLabel x={464} y={676} pt={9}>
            入力したときだけ変更します
          </PosLabel>
        )}

        <Pos x={1289} y={508} w={88} h={47} bold>
          <Button variant="light" disabled={mode !== 'new'} onClick={onAddNew}>
            新規登録
          </Button>
        </Pos>
        <Pos x={1289} y={567} w={88} h={47} bold>
          <Button variant="light" disabled={mode !== 'edit'} onClick={onUpdate}>
            更新
          </Button>
        </Pos>
        <Pos x={1289} y={628} w={88} h={47}>
          <Button variant="light" className="win-dark" disabled={mode !== 'edit'} onClick={onDelete}>
            削除
          </Button>
        </Pos>

        <PosLabel x={1144} y={720} w={104} h={22} pt={12}>
          登録年月日
        </PosLabel>
        <Pos x={1256} y={720} w={152} h={22}>
          <input type="date" max="9999-12-31" className="win-input" value={form.entymd} disabled={ro} onChange={set('entymd')} aria-label="登録年月日" />
        </Pos>
        <PosLabel x={1144} y={752} w={104} h={22} pt={12}>
          最終更新日
        </PosLabel>
        <Pos x={1256} y={752} w={152} h={22}>
          {/* 現行：更新のときはシステム日付になる（2018.01.31[016]）。新規のときは入力した日付 */}
          <input type="date" max="9999-12-31" className="win-input" value={form.rewymd} disabled={mode !== 'new'} onChange={set('rewymd')} aria-label="最終更新日" />
        </Pos>
      </WinCanvas>
      <ConfirmDialog
        title={TITLE}
        message={confirm?.message ?? null}
        onClose={(ok) => {
          const c = confirm
          setConfirm(null)
          if (ok && c) void c.run()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

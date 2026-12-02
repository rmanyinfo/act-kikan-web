// No.84 サポートサービス・雑収入 メンテナンス（現行 マスターメンテナンス/ZaSS の frmZaSS。システム管理メニュー「サポートサービス・雑収入」）
//
// 現行のまま再現したもの（画面の部品ごとの動きを、現行のイベントの順に合わせている）：
//   ・サポートサービス／雑収入：切り替えると画面を空にし、大分類（89～90／88）を読み直す。雑収入ではサポートサービス情報を入力できない
//   ・大分類 → 中分類 → 一覧（名称）。提供可／提供不可／全部 で絞る。最後の行「*」で「分類/名称新規登録」を開く
//   ・「選択」：名称を上の欄に出し、備品共通があれば読む（なければ初期値。締切日は 7・3・99・3・3）
//   ・名称の「更新」：「変更してもよろしいですか」→ 名称・カナを更新（結果のメッセージなし）→ 一覧を読み直して名称欄を空にする
//   ・「登録/更新」：使用料の適用開始日の順番（画面の日付の文字で比べる。確認事項 11）→ サポートサービスなら提携企業・FAX・手数料の適用開始日
//     →「登録（更新）してもよろしいですか」→「登録（更新）が完了しました。」。キャンセルしても、選んだ行を読み直す
//   ・「削除」：選んだ行があるときだけ「削除してもよろしいですか」→「削除が完了しました。」→ 入力欄を空にする
//   ・書き込みに失敗したときは、現行と同じくメッセージを出さない
//   ・「一覧表Excel」：サポートサービス／雑収入・大分類・中分類で絞ってテンプレート（サポート雑収入一覧表.xlsx）に出す
//   ・「コードマスタ」：コードマスタ（No.78）を別の画面で開く。戻ってきたら提携企業を読み直す
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useEffect, useRef, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'
import { downloadFile } from '../Common/download'
import No084AddDialog, { type AddedRow } from './No084AddDialog'

const TITLE = 'サポートサービス・雑収入 メンテナンス'
const CHECK_TITLE = 'サポートサービス・雑収入メンテナンス登録'
const API = '/master/no084'
const N = [1, 2, 3, 4] as const

type Mode = 'ss' | 'za'
type Filter = 'ok' | 'ng' | 'all'
type Code = { cd: string; nm: string; kn: string }
type Tk = { cd: string; nm: string; fax: string }
type Row = AddedRow
type F = Record<string, string>

const today = () => {
  const d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}
const toInput = (v: unknown) => {
  const t = String(v ?? '')
  return t.length >= 8 ? `${t.substring(0, 4)}-${t.substring(4, 6)}-${t.substring(6, 8)}` : today()
}
const ymd = (s: string) => s.replace(/-/g, '')
// 現行の DateTimePicker（長い形式）に出ている文字。順番のチェックはこの文字どうしで比べている（確認事項 11）
const longText = (s: string) => {
  const [y, m, d] = s.split('-')
  return `${y}年${Number(m)}月${Number(d)}日`
}
// 現行 CInt(Val(x)).ToString
const valText = (v: unknown) => {
  const m = /^\s*[+-]?\d+/.exec(String(v ?? ''))
  return m ? String(parseInt(m[0], 10)) : '0'
}

// 現行 dtpInit
const dtpInit = (f: F): F => ({
  ...f,
  dSvr1: today(),
  dSvr2: '2199-12-29',
  dSvr3: '2199-12-30',
  dSvr4: '2199-12-31',
  dTsry1: today(),
  dTsry2: '2199-12-29',
  dTsry3: '2199-12-30',
  dTsry4: '2199-12-31',
  entymd: today(),
  rewymd: today(),
})
const SIMEKIRI = { mousim: '3', hensim: '3', oline: '99', mousimo: '7', hensimo: '3' }
const blank = (): F =>
  dtpInit({
    sbt: '', kbn: '', tei: '0', tani: '', svr1: '', svr2: '', svr3: '', svr4: '', bihfki: '', huzoku: '',
    tkigyo: '', fax: '', tsry1: '', tsry2: '', tsry3: '', tsry4: '', ...SIMEKIRI,
  })

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No084ZaSS({ user, onClose }: Props) {
  const [mode, setMode] = useState<Mode>('ss')
  const [filter, setFilter] = useState<Filter>('ok')
  const [daiList, setDaiList] = useState<Code[]>([])
  const [chuList, setChuList] = useState<Code[]>([])
  const [tani, setTani] = useState<{ cd: string; nm: string }[]>([])
  const [tkigyo, setTkigyo] = useState<Tk[]>([])
  const [daibun, setDaibun] = useState('')
  const [daichu, setDaichu] = useState('')
  const [rows, setRows] = useState<Row[] | null>(null) // null＝一覧なし（「*」の行も出ない）
  const [dgvIndex, setDgvIndex] = useState(-1)
  const [strCD, setStrCD] = useState('')
  const [updateFlg, setUpdateFlg] = useState(false)
  const [nm, setNm] = useState('')
  const [kana, setKana] = useState('')
  const [f, setF] = useState<F>(blank())
  const [ssEnabled, setSsEnabled] = useState(true)
  const [torokuEnabled, setTorokuEnabled] = useState(false)
  const [sbtEnabled, setSbtEnabled] = useState(true)
  const [addDlg, setAddDlg] = useState(false)
  const [confirm, setConfirm] = useState<{ title: string; message: string; run: (yes: boolean) => Promise<void> } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  // 非同期の処理の中で最新の値を使うため
  const fRef = useRef(f)
  fRef.current = f

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])
  const firstTani = (list = tani) => list[0]?.cd ?? ''

  const loadCombos = async (m: Mode, init = false) => {
    const r = await apiGet<{ daibun: Code[]; tani: { cd: string; nm: string }[]; tkigyo: Tk[] }>(`${API}/combos?mode=${m}`)
    setDaiList(r.daibun)
    setTani(r.tani)
    setTkigyo(r.tkigyo)
    if (init) setF((x) => ({ ...x, tani: r.tani[0]?.cd ?? '' }))
  }

  useEffect(() => {
    document.title = TITLE
    loadCombos('ss', true).catch(fail)
    // 現行「コードマスタ」から戻ったら提携企業を読み直す（現行は codeMst.exe の終了を待って read_Tkigyo）
    const onFocus = () => {
      apiGet<{ tkigyo: Tk[] }>(`${API}/combos?mode=ss`)
        .then((r) => setTkigyo(r.tkigyo))
        .catch(() => undefined)
    }
    window.addEventListener('focus', onFocus)
    return () => window.removeEventListener('focus', onFocus)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [])

  // 現行 clear_Readdata
  const clearReaddata = () => {
    setF({ ...blank(), tei: '', tani: '' })
    setRows(null)
    setNm('')
    setKana('')
    setTorokuEnabled(false)
    setSsEnabled(true)
    setSbtEnabled(true)
    setDaibun('')
    setDaichu('')
    setChuList([])
  }

  const changeMode = (m: Mode) => {
    setMode(m)
    clearReaddata()
    if (m === 'za') setSsEnabled(false)
    loadCombos(m).catch(fail)
  }

  // 現行 read_Data（大分類と中分類が選ばれているときだけ。中分類が空のときは一覧をそのままにする）
  const readData = async (dai = daibun, chu = daichu, flt = filter) => {
    if (dai === '' || chu === '') return
    try {
      const r = await apiGet<{ rows: Code[] }>(`${API}/list?daichu=${encodeURIComponent(chu)}&filter=${flt}`)
      const dn = daiList.find((x) => x.cd === dai)?.nm ?? ''
      const cn = chuList.find((x) => x.cd === chu)?.nm ?? ''
      setRows(r.rows.map((x) => ({ cd: x.cd, dai: dn, chu: cn, nm: x.nm, kn: x.kn })))
    } catch (e) {
      fail(e)
    }
  }

  const changeDaibun = async (dai: string) => {
    setDaibun(dai)
    setDaichu('')
    try {
      const r = await apiGet<{ rows: Code[] }>(`${API}/chubun?daibun=${encodeURIComponent(dai)}`)
      setChuList(r.rows)
    } catch (e) {
      fail(e)
    }
  }

  // 提携企業を選ぶと FAX番号を出す（現行 cmbTkigyo_TextChanged。空にしたときは FAX番号はそのまま）
  const withTkigyo = (x: F, cd: string): F => {
    if (cd === x.tkigyo) return x
    const hit = tkigyo.find((t) => t.cd === cd)
    return hit ? { ...x, tkigyo: cd, fax: hit.fax } : { ...x, tkigyo: '' }
  }

  // 現行 chk_Bihnkyotu：備品共通を読む（なければ初期値）。返り値は「あった」かどうか
  const chkBihin = async (cd: string, base: F, m = mode): Promise<void> => {
    try {
      const r = await apiGet<{ row: Record<string, unknown> | null }>(`${API}/bihin?cd=${encodeURIComponent(cd)}`)
      const b = r.row
      if (b) {
        const t2 = valText(b.tanicd).padStart(2, '0')
        let x: F = {
          ...base,
          tani: tani.find((t) => t.cd.startsWith(t2))?.cd ?? '',
          tei: String(b.kaskbn ?? '') === '0' ? '0' : '1',
          bihfki: String(b.bihfki ?? ''),
          huzoku: String(b.huzoku ?? ''),
          entymd: toInput(b.entymd),
          rewymd: toInput(b.rewymd),
        }
        for (const n of N) {
          x[`svr${n}`] = valText(b[`siyou${n}`])
          x[`dSvr${n}`] = toInput(b[`tekib${n}`])
        }
        if (m === 'ss') {
          const tk = String(b.tkigyo ?? '').trim()
          x = withTkigyo(x, tk === '' ? '' : (tkigyo.find((t) => t.cd.startsWith(tk))?.cd ?? ''))
          for (const n of N) {
            x[`tsry${n}`] = valText(b[`tsiyou${n}`])
            x[`dTsry${n}`] = toInput(b[`ttekib${n}`])
          }
          for (const k of ['mousim', 'hensim', 'mousimo', 'hensimo', 'oline']) x[k] = String(b[k] ?? '')
        } else {
          setSsEnabled(false)
        }
        setF(x)
        setUpdateFlg(true)
      } else {
        setF({ ...dtpInit(base), tei: '0', tani: firstTani(), mousim: '7', hensim: '3', oline: '99', mousimo: '3', hensimo: '3' })
      }
    } catch (e) {
      fail(e)
    }
  }

  // 現行 dgvResult_CellContentClick（i が rows.length なら「*」の行）
  const clickRow = async (i: number) => {
    const row = rows?.[i]
    setDgvIndex(i)
    setNm(row?.nm ?? '')
    setKana(row?.kn ?? '')
    setStrCD(row?.cd ?? '')
    setUpdateFlg(false)
    const after = (x: F): F => ({ ...x, sbt: mode === 'ss' ? '3' : '1', kbn: mode === 'ss' ? '7' : '5' })
    setTorokuEnabled(true)
    setSbtEnabled(false)
    if (row && row.dai !== '' && row.chu !== '' && row.cd !== '') {
      await chkBihin(row.cd, after(fRef.current))
    } else {
      // 現行 20210908 No076：新分類登録のときは入力欄を初期化してから「分類/名称新規登録」を開く
      const x: F = { ...dtpInit(fRef.current), tei: '0', tani: firstTani(), tkigyo: '', fax: '', bihfki: '', huzoku: '' }
      for (const n of N) {
        x[`svr${n}`] = ''
        x[`tsry${n}`] = ''
      }
      setF(after({ ...x, ...SIMEKIRI }))
      setAddDlg(true)
    }
  }

  const addClosed = (added: AddedRow | null) => {
    setAddDlg(false)
    if (added) setRows((r) => [...(r ?? []), added]) // 現行：「*」の行に入れて、新しい「*」の行を足す
  }

  // 名称の「更新」（現行 btnCodeUpd_Click → update_Mcode。キャンセルしても一覧を読み直す）
  const codeUpd = () =>
    setConfirm({
      title: '更新',
      message: '変更してもよろしいですか',
      run: async (yes) => {
        const cd = dgvIndex >= 0 ? (rows?.[dgvIndex]?.cd ?? '') : ''
        if (yes && cd !== '') {
          try {
            await apiSend('PUT', `${API}/name`, { cd, nihong: nm, eisukn: kana })
          } catch (e) {
            fail(e)
          }
        }
        await readData()
        setDgvIndex(-1)
        setNm('')
        setKana('')
      },
    })

  const check = (): string | null => {
    for (const [a, b, n] of [[1, 2, 2], [2, 3, 3], [3, 4, 4]] as const) {
      if (longText(f[`dSvr${a}`]) >= longText(f[`dSvr${b}`])) return `使用料適用開始日${n}を${a}より後に設定してください。`
    }
    if (mode === 'za') return null // 現行 20251202：雑収入は提携企業名ほかをチェックしない
    if (f.tkigyo === '') return '提携企業名を選択してください。'
    if (f.fax.length <= 0 || f.fax.length > 10) return '提携企業FAX番号を正しく入力してください。'
    for (const [a, b, n] of [[1, 2, 2], [2, 3, 3], [3, 4, 4]] as const) {
      if (longText(f[`dTsry${a}`]) >= longText(f[`dTsry${b}`])) return `手数料適用開始日${n}を${a}より後に設定してください。`
    }
    return null
  }

  const values = () => {
    const v: Record<string, string> = {
      tanicd: f.tani.substring(0, 2), bihkbn: f.kbn.substring(0, 1), kaskbn: f.tei.substring(0, 1),
      bihfki: f.bihfki, huzoku: f.huzoku, tkigyo: f.tkigyo, tkifax: f.fax,
      mousim: f.mousim, mousimo: f.mousimo, oline: f.oline, hensim: f.hensim, hensimo: f.hensimo, entymd: ymd(f.entymd),
    }
    for (const n of N) {
      v[`siyou${n}`] = f[`svr${n}`]
      v[`tekib${n}`] = ymd(f[`dSvr${n}`])
      v[`tsiyou${n}`] = f[`tsry${n}`]
      v[`ttekib${n}`] = ymd(f[`dTsry${n}`])
    }
    return v
  }

  // 現行 btnToroku_Click → addup_Bihinkyotu → read_Master → chk_Bihnkyotu
  const toroku = () => {
    const ng = check()
    if (ng) return setMessages([{ title: CHECK_TITLE, message: ng }])
    const isUpd = updateFlg
    setConfirm({
      title: isUpd ? '更新' : '登録',
      message: isUpd ? '更新してもよろしいですか' : '登録してもよろしいですか',
      run: async (yes) => {
        let cd = strCD
        if (yes) {
          try {
            const r = await apiSend<{ messages: Message[]; cd: string | null }>(isUpd ? 'PUT' : 'POST', `${API}/bihin`, {
              cd: strCD,
              daichu,
              mode,
              values: values(),
            })
            setMessages(r.messages)
            if (!isUpd && r.cd) {
              cd = r.cd
              setStrCD(r.cd)
              setUpdateFlg(true)
            }
          } catch (e) {
            fail(e)
            if (e instanceof ApiError && e.messages[0]?.title === '登録エラー') return
          }
        }
        if (cd.length >= 6) await chkBihin(cd, fRef.current)
      },
    })
  }

  // 現行 delete_Bihnkyotu
  const del = () => {
    if (strCD === '') return
    setConfirm({
      title: '削除',
      message: '削除してもよろしいですか',
      run: async (yes) => {
        if (!yes) return
        try {
          const r = await apiSend<{ messages: Message[]; ok: boolean }>('DELETE', `${API}/bihin`, { cd: strCD })
          if (!r.ok) return
          setMessages(r.messages)
          await chkBihin(strCD, fRef.current)
          setF((x) => {
            const y: F = { ...x, tei: '0', tani: firstTani(), bihfki: '', huzoku: '', tkigyo: '', fax: '' }
            for (const n of N) {
              y[`svr${n}`] = ''
              y[`tsry${n}`] = ''
            }
            return y
          })
        } catch (e) {
          fail(e)
        }
      },
    })
  }

  const excel = async () => {
    try {
      await downloadFile(`${API}/excel`, { mode, daibun, chubun: daichu }, 'サポート雑収入一覧表.xlsx')
    } catch (e) {
      fail(e)
    }
  }

  const set = (k: string, val: string) => setF({ ...f, [k]: val })
  const digits = (k: string, val: string) => set(k, val.replace(/[^0-9]/g, '')) // 現行 KeyPress_CTR：数字だけ
  const numBox = (k: string, max: number, width = 90, enabled = true) => (
    <input className="win-input text-end" style={{ width, height: 24 }} maxLength={max} value={f[k]} disabled={!enabled} aria-label={k} onChange={(e) => digits(k, e.target.value)} />
  )
  const dateBox = (k: string, enabled = true) => (
    <input type="date" className="win-input" style={{ width: 150, height: 24 }} value={f[k]} disabled={!enabled} aria-label={k} onChange={(e) => e.target.value && set(k, e.target.value)} />
  )
  const radio = <T extends string>(name: string, value: T, cur: T, label: string, on: (v: T) => void) => (
    <label className="win-radio me-3">
      <input type="radio" name={name} checked={cur === value} onChange={() => on(value)} /> {label}
    </label>
  )

  return (
    <div className="p-3" style={{ maxWidth: 1400, background: 'tan', minHeight: 861, fontSize: 13 }}>
      <div className="d-flex align-items-start mb-2">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button variant="light" className="border me-2" style={{ width: 100, height: 47, fontSize: 12 }} onClick={() => void excel()}>
          一覧表Excel
        </Button>
        <Button
          className="me-2"
          style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }}
          onClick={() => {
            // 現行 btnClear_Click：空にして サポートサービス・提供可 に戻す
            clearReaddata()
            setMode('ss')
            setFilter('ok')
            loadCombos('ss').catch(fail)
          }}
        >
          クリア
        </Button>
        <Button style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={onClose}>
          閉じる
        </Button>
      </div>

      <fieldset className="border rounded px-2 pb-2 mb-2">
        <legend className="float-none w-auto px-1 fs-6 mb-0">分類および名称</legend>
        <div className="d-flex align-items-center gap-3 mb-2 flex-wrap">
          <span>
            {radio('mode', 'ss', mode, 'サポートサービス', changeMode)}
            {radio('mode', 'za', mode, '雑収入', changeMode)}
          </span>
          <span>大分類：</span>
          <select className="win-input" style={{ width: 220, height: 26 }} value={daibun} aria-label="大分類" onChange={(e) => void changeDaibun(e.target.value)}>
            <option value="" />
            {daiList.map((d) => (
              <option key={d.cd} value={d.cd}>
                {d.cd} : {d.nm}
              </option>
            ))}
          </select>
          <span>中分類：</span>
          <select
            className="win-input"
            style={{ width: 260, height: 26 }}
            value={daichu}
            aria-label="中分類"
            onChange={(e) => {
              setDaichu(e.target.value)
              void readData(daibun, e.target.value)
            }}
          >
            <option value="" />
            {chuList.map((d) => (
              <option key={d.cd} value={d.cd}>
                {d.cd} : {d.nm}
              </option>
            ))}
          </select>
          <span className="ms-3">
            {(['ok', 'ng', 'all'] as const).map((k) => (
              <span key={k}>
                {radio('filter', k, filter, { ok: '提供可', ng: '提供不可', all: '全部' }[k], (v) => {
                  setFilter(v)
                  void readData(daibun, daichu, v)
                })}
              </span>
            ))}
          </span>
        </div>
        <div className="d-flex gap-3">
          <div className="kanri-grid" style={{ height: 260, width: 900, background: '#fff' }}>
            <table style={{ tableLayout: 'fixed' }}>
              <thead>
                <tr>
                  <th style={{ width: 60 }} />
                  <th style={{ width: 100 }}>大分類</th>
                  <th style={{ width: 100 }}>中分類</th>
                  <th style={{ width: 310 }}>名称</th>
                  <th style={{ width: 310 }}>名称カナ</th>
                </tr>
              </thead>
              <tbody>
                {rows &&
                  [...rows, null].map((r, i) => (
                    <tr key={i} className={i === dgvIndex ? 'selected' : undefined}>
                      <td>
                        <button type="button" className="win-btn-cell" onClick={() => void clickRow(i)}>
                          {r ? '選択' : '*'}
                        </button>
                      </td>
                      <td>{r?.dai}</td>
                      <td>{r?.chu}</td>
                      <td>{r?.nm}</td>
                      <td>{r?.kn}</td>
                    </tr>
                  ))}
              </tbody>
            </table>
          </div>
          <div style={{ width: 360 }}>
            <div className="d-flex align-items-center gap-2 mb-2">
              <span style={{ width: 80 }} className="text-end">
                名称：
              </span>
              <input className="win-input" style={{ width: 260 }} maxLength={24} value={nm} aria-label="名称" onChange={(e) => setNm(e.target.value)} />
            </div>
            <div className="d-flex align-items-center gap-2 mb-2">
              <span style={{ width: 80 }} className="text-end">
                名称カナ：
              </span>
              <input className="win-input" style={{ width: 200 }} maxLength={20} value={kana} aria-label="名称カナ" onChange={(e) => setKana(e.target.value)} />
            </div>
            <div className="d-flex gap-2 justify-content-end">
              <Button size="sm" variant="light" className="border px-3" onClick={codeUpd}>
                更新
              </Button>
              <Button size="sm" variant="light" className="border px-3" onClick={() => window.open('#/master/no078', '_blank')}>
                コードマスタ
              </Button>
            </div>
          </div>
        </div>
      </fieldset>

      <div className="d-flex gap-2">
        <fieldset className="border rounded px-2 pb-2" style={{ flex: 1 }}>
          <legend className="float-none w-auto px-1 fs-6 mb-0">運用情報</legend>
          <div className="d-flex align-items-center gap-2 mb-1 flex-wrap">
            <span>所有種別：</span>
            <select className="win-input" style={{ width: 60 }} value={f.sbt} disabled={!sbtEnabled} aria-label="所有種別" onChange={(e) => set('sbt', e.target.value)}>
              <option value="" />
              <option value="1">1</option>
              <option value="3">3</option>
            </select>
            <span className="ms-2">備品区分</span>
            <select className="win-input" style={{ width: 60 }} value={f.kbn} disabled={!sbtEnabled} aria-label="備品区分" onChange={(e) => set('kbn', e.target.value)}>
              <option value="" />
              <option value="5">5</option>
              <option value="7">7</option>
            </select>
            <span className="ms-2">提供可否</span>
            <select className="win-input" style={{ width: 90 }} value={f.tei} aria-label="提供可否" onChange={(e) => set('tei', e.target.value)}>
              <option value="" />
              <option value="0">0：可</option>
              <option value="1">1：不可</option>
            </select>
            <span className="ms-2">提供単位</span>
            <select className="win-input" style={{ width: 140 }} value={f.tani} aria-label="提供単位" onChange={(e) => set('tani', e.target.value)}>
              <option value="" />
              {tani.map((t) => (
                <option key={t.cd} value={t.cd}>
                  {t.cd}：{t.nm}
                </option>
              ))}
            </select>
          </div>
          {N.map((n) => (
            <div key={n} className="d-flex align-items-center gap-2 mb-1">
              <span className="text-nowrap" style={{ width: 140 }}>使用（サービス）料{n}</span>
              {numBox(`svr${n}`, 8)}
              <span className="ms-2 text-nowrap">適用開始日</span>
              {dateBox(`dSvr${n}`)}
            </div>
          ))}
          <div className="d-flex align-items-start gap-2 mb-1">
            <span style={{ width: 140 }}>備品付記</span>
            <textarea className="win-input" style={{ width: 420, height: 60 }} maxLength={1024} value={f.bihfki} aria-label="備品付記" onChange={(e) => set('bihfki', e.target.value)} />
          </div>
          <div className="d-flex align-items-center gap-2">
            <span style={{ width: 140 }}>備考（付属品等）</span>
            <input className="win-input" style={{ width: 420 }} maxLength={78} value={f.huzoku} aria-label="備考" onChange={(e) => set('huzoku', e.target.value)} />
          </div>
        </fieldset>

        <fieldset className="border rounded px-2 pb-2" style={{ flex: 1 }}>
          <legend className="float-none w-auto px-1 fs-6 mb-0">サポートサービス情報</legend>
          <div className="d-flex align-items-center gap-2 mb-1">
            <span style={{ width: 130 }}>提携企業名：</span>
            <select className="win-input" style={{ width: 260 }} value={f.tkigyo} disabled={!ssEnabled} aria-label="提携企業名" onChange={(e) => setF(withTkigyo(f, e.target.value))}>
              <option value="" />
              {tkigyo.map((t) => (
                <option key={t.cd} value={t.cd}>
                  {t.cd}：{t.nm}
                </option>
              ))}
            </select>
          </div>
          <div className="d-flex align-items-center gap-2 mb-1">
            <span style={{ width: 130 }}>提携企業FAX番号：</span>
            <input className="win-input" style={{ width: 140 }} value={f.fax} disabled={!ssEnabled} aria-label="提携企業FAX番号" onChange={(e) => digits('fax', e.target.value)} />
          </div>
          {N.map((n) => (
            <div key={n} className="d-flex align-items-center gap-2 mb-1">
              <span style={{ width: 130 }}>手数料率{n}</span>
              {numBox(`tsry${n}`, 8, 70, ssEnabled)}％
              <span className="ms-2 text-nowrap">適用開始日</span>
              {dateBox(`dTsry${n}`, ssEnabled)}
            </div>
          ))}
          {(
            [
              ['mousim', '標準申込締切日：　提供日の', '日前', 5],
              ['hensim', '標準変更締切日：　提供日の', '日前', 5],
              ['oline', '標準扱数量：　提供数量', 'までは標準扱いとし、超えた場合は大口とする', 8],
              ['mousimo', '大口申込締切日：　提供日の', '日前', 5],
              ['hensimo', '大口変更締切日：　提供日の', '日前', 5],
            ] as const
          ).map(([k, a, b, max]) => (
            <div key={k} className="d-flex align-items-center gap-2 mb-1">
              <span style={{ width: 200 }}>{a}</span>
              {numBox(k, max, 60, ssEnabled)}
              <span>{b}</span>
            </div>
          ))}
        </fieldset>
      </div>

      <div className="d-flex align-items-center gap-2 mt-2">
        <span>登録年月日</span>
        {dateBox('entymd')}
        <span className="ms-3">最終更新日</span>
        {dateBox('rewymd')}
        <span className="ms-auto" />
        <Button variant="light" className="border" style={{ width: 100, height: 40 }} disabled={!torokuEnabled} onClick={toroku}>
          登録/更新
        </Button>
        <Button style={{ width: 88, height: 40, background: '#646464', color: '#fff', border: 'none' }} onClick={del}>
          削除
        </Button>
      </div>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.84</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <No084AddDialog show={addDlg} daibun={daibun} daichu={daichu} onClose={addClosed} />
      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (run) void run(yes)
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

// No.85「音注意」規制設定（現行 マスターメンテナンス/Kisei の Kiseifrm。システム管理メニュー「「音注意」規制設定」）
//
// 現行のまま再現したもの：
//   ・一覧（選択・規制元施設／部屋／時間帯・規制先施設／部屋／時間帯。規制元の施設・部屋の順）。選んだ行は薄緑
//   ・予約する場所（規制元）・規制する場所（規制先）：施設（「コード : 名称」）、部屋（貸出の部屋）、時間帯（午前・午後・夜間のチェック）
//     最初は時間帯が全部チェック。規制元の時間帯を変えると、規制先の同じ時間帯も同じにする
//     規制元と規制先が同じ施設・部屋なら「規制先施設、部屋と同じ施設、部屋は選択できません」で規制先を空にする
//   ・時間帯が規制元・規制先のどちらかで1つもないと、ボタンは押せない
//   ・新規登録：施設・部屋が選ばれていなければ「選択されていない項目があります。施設、部屋が選択されているか確認してください。」
//     「データを登録してよろしいですか」→ 時間帯の組み合わせごとに登録（全部チェックなら 午前-午前・午後-午後・夜間-夜間、
//     それ以外は規制元×規制先）。同じものがあれば飛ばす →「登録が完了しました」
//   ・一覧の「選択」→ その行を入力欄に出す → 更新（時間帯は規制元・規制先とも1つだけ。でなければ「時間帯が複数選択されています。」）・削除
//   ・クリア：施設・部屋を空、時間帯を全部チェック、新規登録の状態に。閉じる：「規制画面を閉じてよろしいですか」
// Web版で変えたところ：現行は一覧が空のとき新規登録しても何も登録されなかった（同じ行かを調べる処理の都合）。Web版は登録する
// 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
import { useCallback, useEffect, useState } from 'react'
import { Button } from 'react-bootstrap'
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import MessageDialog from '../../components/MessageDialog'

const TITLE = '「音注意」規制設定'
const API = '/master/no085'
const T = ['A', 'P', 'N'] as const
const TNAME: Record<string, string> = { A: '午前', P: '午後', N: '夜間' }

interface Kisei {
  msisecd: string
  mheyacd: string
  msiyouh: string
  ksisecd: string
  kheyacd: string
  ksiyouh: string
  msisenm: string
  mheyanm: string
  ksisenm: string
  kheyanm: string
}
interface Heya {
  sisecd: string
  heyacd: string
  heyanm: string | null
}

interface Props {
  user: LoginUser
  onClose: () => void
}

export default function No085Kisei({ user, onClose }: Props) {
  const [sisetsu, setSisetsu] = useState<{ cd: string; nm: string }[]>([])
  const [heya, setHeya] = useState<Heya[]>([])
  const [rows, setRows] = useState<Kisei[]>([])
  const [ms, setMs] = useState('')
  const [mh, setMh] = useState('')
  const [ks, setKs] = useState('')
  const [kh, setKh] = useState('')
  const [y, setY] = useState([true, true, true])
  const [k, setK] = useState([true, true, true])
  const [sel, setSel] = useState<Kisei | null>(null) // 選んだ行（更新・削除の元）
  const [confirm, setConfirm] = useState<{ title: string; message: string; run: () => Promise<void> } | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  const load = useCallback(async () => {
    try {
      const r = await apiGet<{ rows: Kisei[] }>(`${API}/list`)
      setRows(r.rows)
    } catch (e) {
      fail(e)
    }
  }, [])

  useEffect(() => {
    document.title = TITLE
    apiGet<{ sisetsu: { cd: string; nm: string }[]; heya: Heya[] }>(`${API}/combos`)
      .then((r) => {
        setSisetsu(r.sisetsu)
        setHeya(r.heya)
      })
      .catch(fail)
    void load()
  }, [load])

  const rooms = (sise: string) => heya.filter((h) => h.sisecd === sise)
  const hasY = y.some(Boolean)
  const hasK = k.some(Boolean)
  const canWrite = hasY && hasK

  // 現行 chk_Kisei：規制元と規制先が同じ施設・部屋なら規制先を空にする
  const checkSame = (a: { ms: string; mh: string; ks: string; kh: string }) => {
    if (a.ms !== '' && a.mh !== '' && a.ms === a.ks && a.mh === a.kh) {
      setMessages([{ title: '規制元チェック', message: '規制先施設、部屋と同じ施設、部屋は選択できません' }])
      setKs('')
      setKh('')
    }
  }

  const clear = () => {
    setSel(null)
    setMs('')
    setMh('')
    setKs('')
    setKh('')
    setY([true, true, true])
    setK([true, true, true])
  }

  const choose = (r: Kisei) => {
    setSel(r)
    setMs(r.msisecd)
    setMh(r.mheyacd)
    setKs(r.ksisecd)
    setKh(r.kheyacd)
    setY(T.map((t) => t === r.msiyouh))
    setK(T.map((t) => t === r.ksiyouh))
  }

  const notSelected = () => {
    if (ms === '' || mh === '' || ks === '' || kh === '') {
      setMessages([{ title: '規制情報', message: '選択されていない項目があります。\n施設、部屋が選択されているか確認してください。' }])
      return true
    }
    return false
  }

  const after = async (p: Promise<{ messages: Message[] }>) => {
    try {
      const r = await p
      if (r.messages.length) setMessages(r.messages)
    } catch (e) {
      fail(e)
    }
    await load()
    setSel(null)
  }

  const add = () => {
    if (notSelected()) return
    setConfirm({ title: '登録', message: 'データを登録してよろしいですか', run: () => after(apiSend('POST', API, { msisecd: ms, mheyacd: mh, ksisecd: ks, kheyacd: kh, y, k })) })
  }

  const update = () => {
    if (!sel) return
    setConfirm({
      title: '更新',
      message: 'データを更新してよろしいですか',
      run: async () => {
        if (notSelected()) return
        if (y.filter(Boolean).length !== 1 || k.filter(Boolean).length !== 1) {
          setMessages([{ title: '更新', message: '時間帯が複数選択されています。' }])
          await load()
          return
        }
        await after(
          apiSend('PUT', API, {
            msisecd: ms, mheyacd: mh, msiyouh: T[y.indexOf(true)], ksisecd: ks, kheyacd: kh, ksiyouh: T[k.indexOf(true)],
            o_msisecd: sel.msisecd, o_mheyacd: sel.mheyacd, o_msiyouh: sel.msiyouh, o_ksisecd: sel.ksisecd, o_kheyacd: sel.kheyacd, o_ksiyouh: sel.ksiyouh,
          }),
        )
      },
    })
  }

  const remove = () => {
    if (!sel) return
    setConfirm({
      title: '削除',
      message: 'データを削除してよろしいですか',
      run: () =>
        after(apiSend('DELETE', API, { msisecd: sel.msisecd, mheyacd: sel.mheyacd, msiyouh: sel.msiyouh, ksisecd: sel.ksisecd, kheyacd: sel.kheyacd, ksiyouh: sel.ksiyouh })),
    })
  }

  const place = (
    title: string,
    sise: string,
    setSise: (v: string) => void,
    room: string,
    setRoom: (v: string) => void,
    checks: boolean[],
    onCheck: (i: number, v: boolean) => void,
    other: { ms: string; mh: string; ks: string; kh: string },
    isMoto: boolean,
  ) => (
    <fieldset className="border rounded px-3 pb-2">
      <legend className="float-none w-auto px-1 fs-6 mb-0">{title}</legend>
      <div className="d-flex align-items-center gap-2 mb-1">
        <span style={{ width: 50 }}>施設</span>
        <select
          className="win-input"
          style={{ width: 240, height: 24 }}
          value={sise}
          onChange={(e) => {
            setSise(e.target.value)
            setRoom('')
          }}
          onBlur={() => checkSame(other)}
        >
          <option value="" />
          {sisetsu.map((s) => (
            <option key={s.cd} value={s.cd}>
              {s.cd} : {s.nm}
            </option>
          ))}
        </select>
      </div>
      <div className="d-flex align-items-center gap-2 mb-1">
        <span style={{ width: 50 }}>部屋</span>
        <select
          className="win-input"
          style={{ width: 300, height: 24 }}
          value={room}
          onChange={(e) => {
            setRoom(e.target.value)
            checkSame(isMoto ? { ...other, mh: e.target.value } : { ...other, kh: e.target.value })
          }}
        >
          <option value="" />
          {rooms(sise).map((h) => (
            <option key={h.heyacd} value={h.heyacd}>
              {h.heyacd} : {h.heyanm ?? ''}
            </option>
          ))}
        </select>
      </div>
      <div className="d-flex align-items-center gap-3">
        <span style={{ width: 50 }}>時間帯</span>
        {T.map((t, i) => (
          <label key={t} className="win-radio">
            <input type="checkbox" checked={checks[i]} onChange={(e) => onCheck(i, e.target.checked)} />：{TNAME[t]}
          </label>
        ))}
      </div>
    </fieldset>
  )

  const cur = { ms, mh, ks, kh }

  return (
    <div className="p-3" style={{ maxWidth: 1584, background: 'tan', minHeight: 861 }}>
      <div className="d-flex align-items-start mb-3">
        <h4 className="flex-grow-1 text-center mb-0" style={{ color: 'orangered', fontWeight: 'bold' }}>
          {TITLE}
        </h4>
        <Button className="me-2" style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }} onClick={clear}>
          クリア
        </Button>
        <Button
          style={{ width: 88, height: 47, fontSize: 12, background: '#646464', color: '#fff', border: 'none' }}
          onClick={() => setConfirm({ title: '規制', message: '規制画面を閉じてよろしいですか', run: async () => onClose() })}
        >
          閉じる
        </Button>
      </div>

      <div className="kanri-grid mb-3" style={{ height: 380, background: '#fff' }}>
        <table style={{ tableLayout: 'fixed' }}>
          <thead>
            <tr>
              {[['', 65], ['規制元施設', 175], ['規制元部屋', 250], ['規制元時間帯', 125], ['規制先施設', 175], ['規制先部屋', 250], ['規制先時間帯', 125]].map(([h, w]) => (
                <th key={String(h)} style={{ width: Number(w), cursor: 'default' }} className="text-center">
                  {h}
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {rows.map((r, i) => {
              const on = sel !== null && (['msisecd', 'mheyacd', 'msiyouh', 'ksisecd', 'kheyacd', 'ksiyouh'] as const).every((c) => sel[c] === r[c])
              return (
                <tr key={i} style={{ background: on ? 'lightgreen' : undefined }}>
                  <td className="text-center">
                    <button type="button" className="win-btn-cell" onClick={() => choose(r)}>
                      選択
                    </button>
                  </td>
                  <td className="text-center">{r.msisecd} ： {r.msisenm}</td>
                  <td className="text-center">{r.mheyacd} ： {r.mheyanm}</td>
                  <td className="text-center">{TNAME[r.msiyouh] ?? ''}</td>
                  <td className="text-center">{r.ksisecd} ： {r.ksisenm}</td>
                  <td className="text-center">{r.kheyacd} ： {r.kheyanm}</td>
                  <td className="text-center">{TNAME[r.ksiyouh] ?? ''}</td>
                </tr>
              )
            })}
          </tbody>
        </table>
      </div>

      <fieldset className="border rounded px-3 pb-2">
        <legend className="float-none w-auto px-1 fs-6 mb-0">規制情報</legend>
        <div className="d-flex flex-wrap gap-3 align-items-end">
          {place('予約する場所（規制元）', ms, setMs, mh, setMh, y, (i, v) => {
            // 現行 chkChkbox：規制元の時間帯を変えたら規制先も同じにする
            const ny = y.map((x, j) => (j === i ? v : x))
            setY(ny)
            setK(ny)
          }, cur, true)}
          {place('規制する場所（規制先）', ks, setKs, kh, setKh, k, (i, v) => setK(k.map((x, j) => (j === i ? v : x))), cur, false)}
          <div className="d-flex gap-2">
            <Button variant="light" className="border" disabled={sel !== null || !canWrite} onClick={add}>
              新規登録
            </Button>
            <Button variant="light" className="border" disabled={sel === null || !canWrite} onClick={update}>
              更新
            </Button>
            <Button style={{ background: '#646464', color: '#fff', border: 'none' }} disabled={sel === null || !canWrite} onClick={remove}>
              削除
            </Button>
          </div>
        </div>
      </fieldset>

      <div className="win-status mt-3 border">
        <span className="win-status-item">No.85</span>
        <span className="win-status-spring" />
        <span className="win-status-item">オペレーター名：{user.loginName}</span>
      </div>

      <ConfirmDialog
        title={confirm?.title ?? ''}
        message={confirm?.message ?? null}
        onClose={(yes) => {
          const run = confirm?.run
          setConfirm(null)
          if (yes && run) void run()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </div>
  )
}

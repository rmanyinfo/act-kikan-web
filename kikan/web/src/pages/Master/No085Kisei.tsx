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
import { ApiError, apiGet, apiSend, type LoginUser, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import layout from '../../layouts/no085.json'
import GridButton from '../../components/GridButton'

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

export default function No085Kisei({ onClose }: Props) {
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

  const cur = { ms, mh, ks, kh }

  // 配置・文字・色は現行 Kiseifrm.Designer.vb どおり（layouts/no085.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const siseItems = sisetsu.map((s) => ({ value: s.cd, label: `${s.cd} : ${s.nm}` }))
  const roomItems = (sise: string) => rooms(sise).map((h) => ({ value: h.heyacd, label: `${h.heyacd} : ${h.heyanm ?? ''}` }))
  const CHK: Record<string, [boolean[], number, boolean]> = {
    chbYam: [y, 0, true], chbYpm: [y, 1, true], chbYni: [y, 2, true],
    chbKam: [k, 0, false], chbKpm: [k, 1, false], chbKni: [k, 2, false],
  }
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'cmbYshise':
        return { value: ms, items: siseItems, onChange: (v) => { setMs(v); setMh('') }, onBlur: () => checkSame(cur) }
      case 'cmbYheya':
        return { value: mh, items: roomItems(ms), onChange: (v) => { setMh(v); checkSame({ ...cur, mh: v }) } }
      case 'cmbKshise':
        return { value: ks, items: siseItems, onChange: (v) => { setKs(v); setKh('') }, onBlur: () => checkSame(cur) }
      case 'cmbKheya':
        return { value: kh, items: roomItems(ks), onChange: (v) => { setKh(v); checkSame({ ...cur, kh: v }) } }
    }
    const ch = CHK[c.n]
    if (ch) {
      const [arr, i, isMoto] = ch
      return {
        checked: arr[i],
        onCheck: (v) => {
          const n = arr.map((x, j) => (j === i ? v : x))
          if (isMoto) {
            // 現行 chkChkbox：規制元の時間帯を変えたら規制先も同じにする
            setY(n)
            setK(n)
          } else {
            setK(n)
          }
        },
      }
    }
    return undefined
  }

  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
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
                  <GridButton onClick={() => choose(r)}>
                    選択
                  </GridButton>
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
  )

  return (
    <div className="p-2">
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        render={{ dgvResult: grid }}
        onButton={(n) => {
          if (n === 'btnClear') clear()
          else if (n === 'btnColse') setConfirm({ title: '規制', message: '規制画面を閉じてよろしいですか', run: async () => onClose() })
          else if (n === 'btnAdd') add()
          else if (n === 'btnUpdate') update()
          else if (n === 'btnDelete') remove()
        }}
        disabled={(n) => (n === 'btnAdd' ? sel !== null || !canWrite : n === 'btnUpdate' || n === 'btnDelete' ? sel === null || !canWrite : false)}
      />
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

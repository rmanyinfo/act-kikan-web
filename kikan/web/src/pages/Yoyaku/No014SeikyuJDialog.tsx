// No.14 請求先住所登録（現行 FormSeikyuJyusyoTourokuSub。顧客情報登録の「請求者住所：表示編集」から開く）
//
// 現行のまま再現したもの：
//   ・対象顧客（顧客CD・顧客名・登録済数）、請求先住所の一覧（編集ボタン・住所No・郵便番号・県・市区・町村番地・方書き・請求先名・カナ・電話番号）
//   ・最初は非表示の住所を出さない（チェックの文言「全表示」）。チェックすると全部出して非表示はグレー（文言「非表示除く」）
//   ・請求先登録№（1〜登録済数＋1。最初は＋1＝新規）、郵便番号（住所自動入力）・県・市区・町村番地・方書き・請求先名・カナ・電話番号・非表示
//   ・「編集」：その行を入力欄に入れる（登録/更新は押せないまま）
//   ・「登録/更新」は、郵便番号・県・市区・町村番地・請求先名・カナが全部入った状態で変えたとき、
//     または方書き・電話番号・№を変えたときに押せる（文字はピンク）
//   ・№が空「Noを選択してください。」、№1 を非表示「No1の担当は非表示登録できません。」
//   ・№が登録済数＋1 なら「請求先を新規登録してもよろしいですか？」、それ以外は「請求先を更新してもよろしいですか？」（いいえが既定）
//   ・登録したら一覧を読み直し、入力欄を空にする。この画面の登録はすぐ DB に書く（顧客の登録/更新とは別）
//   ・電話番号は数字とハイフンだけ
// 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
import { useCallback, useEffect, useState } from 'react'
import { ApiError, apiGet, apiSend, type Message } from '../../api'
import ConfirmDialog from '../../components/ConfirmDialog'
import DesignerForm, { keyOf, type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no014seikyuj.json'
import { s, todayNum } from './No014Types'

const TITLE = '請求先情報入力'

interface Row {
  seikyujno: number
  kokpst: string | null
  addr1: string | null
  addr2: string | null
  addr3: string | null
  addr4: string | null
  seikj: string | null
  seikn: string | null
  seitel: string | null
  entymd: number | null
  delflg: string | null
}

const EMPTY = { kokpst: '', addr1: '', addr2: '', addr3: '', addr4: '', seikj: '', seikn: '', seitel: '' }
type Fields = typeof EMPTY
/** この欄を変えたときは、6項目（郵便番号・県・市区・町村番地・請求先名・カナ）が全部入っていれば押せる（現行 chk_btnUpd） */
const NEED_ALL: (keyof Fields)[] = ['kokpst', 'addr1', 'addr2', 'addr3', 'seikj', 'seikn']

interface Props {
  show: boolean
  kokcd: string
  kokkj: string
  onClose: () => void
}

export default function No014SeikyuJDialog({ show, kokcd, kokkj, onClose }: Props) {
  const [rows, setRows] = useState<Row[]>([])
  const [showAll, setShowAll] = useState(false)
  const [no, setNo] = useState('')
  const [f, setF] = useState<Fields>(EMPTY)
  const [del, setDel] = useState(false)
  const [entymd, setEntymd] = useState(todayNum())
  const [canSave, setCanSave] = useState(false)
  const [confirm, setConfirm] = useState<string | null>(null)
  const [messages, setMessages] = useState<Message[]>([])

  const fail = (e: unknown) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }])

  /** 一覧を読み直して、№を「登録済数＋1」にする（現行 SetSeikyuJData） */
  const load = useCallback(async () => {
    try {
      const r = await apiGet<{ rows: Row[] }>(`/yoyaku/no014/seikyuj?kokcd=${encodeURIComponent(kokcd)}`)
      setRows(r.rows)
      setNo(String(r.rows.length + 1))
      setEntymd(todayNum())
    } catch (e) {
      fail(e)
    }
  }, [kokcd])

  useEffect(() => {
    if (!show) return
    setShowAll(false)
    setF(EMPTY)
    setDel(false)
    setCanSave(false)
    void load()
  }, [show, load])

  const count = rows.length
  const view = showAll ? rows : rows.filter((r) => s(r.delflg) !== '1')

  const change = (k: keyof Fields, v: string) => {
    // 現行 ClipDEL：改行は取る。電話番号は数字とハイフンだけ（FuncKeyPressNum）
    let val = v.replace(/[\r\n]/g, '')
    if (k === 'seitel') val = val.replace(/[^0-9-]/g, '')
    const next = { ...f, [k]: val }
    setF(next)
    if (!NEED_ALL.includes(k) || NEED_ALL.every((x) => next[x] !== '')) setCanSave(true)
  }

  const edit = (r: Row) => {
    setNo(String(r.seikyujno))
    setF({
      kokpst: s(r.kokpst), addr1: s(r.addr1), addr2: s(r.addr2), addr3: s(r.addr3), addr4: s(r.addr4),
      seikj: s(r.seikj), seikn: s(r.seikn), seitel: s(r.seitel),
    })
    setDel(s(r.delflg) === '1')
    setEntymd(Number(r.entymd ?? 0))
    setCanSave(false) // 現行：編集で入れたときは押せない（Chk_OFF）
  }

  const post = async () => {
    try {
      const r = await apiGet<{ addr1: string; addr2: string; addr3: string }>(`/yoyaku/no014/post?pst=${encodeURIComponent(f.kokpst)}`)
      const next = { ...f, addr1: s(r.addr1), addr2: s(r.addr2), addr3: s(r.addr3) }
      setF(next)
      if (NEED_ALL.every((x) => next[x] !== '')) setCanSave(true)
    } catch (e) {
      fail(e)
    }
  }

  const ask = () => {
    if (no === '') return setMessages([{ title: '警告', message: 'Noを選択してください。' }])
    if (no === '1' && del) return setMessages([{ title: '警告', message: 'No1の担当は非表示登録できません。' }])
    setConfirm(Number(no) === count + 1 ? '請求先を新規登録してもよろしいですか？' : '請求先を更新してもよろしいですか？')
  }

  const save = async () => {
    try {
      await apiSend('POST', '/yoyaku/no014/seikyuj', {
        isNew: Number(no) === count + 1, kokcd, seikyujno: Number(no), ...f, entymd, delflg: del,
      })
    } catch (e) {
      fail(e)
    }
    // 現行：成功しても失敗しても、一覧を読み直して入力欄を空にする
    setF(EMPTY)
    setDel(false)
    setCanSave(false)
    await load()
  }

  // 配置・文字・色は現行 FormSeikyuJyusyoTourokuSub.Designer.vb どおり（layouts/no014seikyuj.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const MAX: Record<string, number> = { kokpst: 10, addr1: 8, addr2: 10, addr3: 42, addr4: 40, seikj: 60, seikn: 60, seitel: 13 }
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtKokcd':
        return { value: kokcd, align: 'center' }
      case 'txtKokkj':
        return { value: kokkj }
      case 'txtCnt':
        return { value: String(count), align: 'right' }
      case 'cmbNo':
        return {
          value: no,
          items: Array.from({ length: count + 1 }, (_, i) => String(i + 1)).map((n) => ({ value: n, label: n })),
          onChange: (v) => {
            setNo(v)
            setCanSave(true)
          },
        }
      case 'chkDel':
        return { checked: del, onCheck: setDel }
      case 'chkSDisp':
        return { checked: showAll, onCheck: setShowAll }
    }
    const k = keyOf(c.n, f) as keyof Fields | undefined
    if (!k) return undefined
    return { value: f[k], maxLength: MAX[k], onChange: (v) => change(k, v) }
  }
  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            {[['', 50], ['住所No', 60], ['郵便番号', 90], ['県', 90], ['市区', 140], ['町村番地', 250], ['方書き', 200], ['請求先名', 200], ['請求先カナ', 180], ['請求先電話番号', 120]].map(([h, w]) => (
              <th key={String(h)} style={{ width: Number(w), cursor: 'default' }}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {view.map((r) => (
            <tr key={r.seikyujno} style={{ background: s(r.delflg) === '1' ? 'rgb(175,175,175)' : undefined }}>
              <td>
                <button type="button" className="win-btn-cell" onClick={() => edit(r)}>
                  編集
                </button>
              </td>
              <td className="text-center">{r.seikyujno}</td>
              <td className="text-center">{s(r.kokpst)}</td>
              <td>{s(r.addr1)}</td>
              <td>{s(r.addr2)}</td>
              <td>{s(r.addr3)}</td>
              <td>{s(r.addr4)}</td>
              <td>{s(r.seikj)}</td>
              <td>{s(r.seikn)}</td>
              <td>{s(r.seitel)}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  )

  return (
    <WinDialog show={show} layout={layout as DLayout} title="請求先住所登録" onHide={onClose}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        render={{ dgvSeikyuJ: grid }}
        // 現行：チェックなし＝非表示を出さない（文言「全表示」）、チェック＝全部出す（文言「非表示除く」）
        text={(c) => (c.n === 'chkSDisp' ? (showAll ? '非表示除く' : '全表示') : undefined)}
        buttonClass={(n) => (n === 'btnUpd' && canSave ? 'win-magenta' : undefined)}
        disabled={(n) => n === 'btnUpd' && !canSave}
        onButton={(n) => {
          if (n === 'btnUpd') ask()
          else if (n === 'btnPost') void post()
          else if (n === 'btnClr') {
            setNo(String(count + 1))
            setF(EMPTY)
            setDel(false)
            setCanSave(false)
          } else if (n === 'btnClose') onClose()
        }}
      />      <ConfirmDialog
        title="請求登録"
        message={confirm}
        defaultCancel
        okText="はい(Y)"
        cancelText="いいえ(N)"
        onClose={(yes) => {
          setConfirm(null)
          if (yes) void save()
        }}
      />
      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}

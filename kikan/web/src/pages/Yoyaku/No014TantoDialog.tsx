// No.14 連絡者情報入力（現行 FormKokyakuTourokuSub。「連絡者追加」と一覧の「編集」から開く）
//
// 現行のまま再現したもの：
//   ・対象顧客（顧客CD・顧客名・登録済数）、連絡者№（1〜登録済数。追加のときは＋1 を足し、それを選んでおく）
//   ・氏名・氏名カナ・所属名・TEL・FAX・携帯・メールアドレス1/2・非表示、請求先住所（非表示でない住所から1つ選ぶ）
//   ・メールアドレスの入力チェック（全角・形式・半角カナ・スペース）。文言は現行どおり
//   ・「登録/更新」：№が空／№1 を非表示／全部空 のチェック。更新日＝今日、登録日は追加なら今日
//   ・「クリア」：入力欄と非表示を空に戻す（№・請求先住所はそのまま）
// 作っていないもの：「WEB申込パスワード」欄（Web 予約の会員パスワードは読まない・書かない。確認事項 4）。
//   そのため、現行の「Web予約申込の登録済顧客です。連絡者№1のメールアドレス1は必ず登録してください。」のチェックもしない。
// 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
import { useEffect, useRef, useState } from 'react'
import { Button, Modal } from 'react-bootstrap'
import { ApiError, apiGet, type Message } from '../../api'
import MessageDialog from '../../components/MessageDialog'
import { s, todayNum, type Tanto } from './No014Types'

const TITLE = '連絡者情報入力'

/** 現行 Shift_JIS で2バイトになる文字（＝全角）があるか。ASCII と半角カナ以外を全角とみなす */
const hasZenkaku = (v: string) => /[^\x00-\x7F｡-ﾟ]/.test(v)

/** 現行 IsValidMailAddress（.NET の MailAddress で読めるか＋「..」の扱い＋ドメインの形）に近いチェック */
const isValidMail = (a: string): boolean => {
  const at = a.lastIndexOf('@')
  if (at <= 0 || at === a.length - 1) return false
  const local = a.substring(0, at)
  const domain = a.substring(at + 1)
  const quoted = local.length >= 2 && local.startsWith('"') && local.endsWith('"')
  if (!quoted && (local.includes('@') || /[\s(),:;<>[\]\\]/.test(local))) return false
  // 「..」は、ローカル部をダブルクォートで囲んだときだけ許す
  if (a.includes('..') && !quoted) return false
  return /^([a-zA-Z0-9-]{1,63}\.)+[a-zA-Z]{2,18}$/.test(domain)
}

/** メールアドレスのチェック（現行 txtMail1_Validating / txtMail2_Validating）。問題なければ null */
export function mailError(v: string, n: 1 | 2): string | null {
  if (v === '') return null
  if (hasZenkaku(v)) return `メールアドレス${n}に全角文字は使用できません`
  if (!isValidMail(v)) return `メールアドレス${n}が不正のため確認してください。`
  if (/[｡-ﾟ]/.test(v)) return 'メールアドレスに半角カタカナや半角句読点は使用できません。'
  if (v.includes(' ')) return 'メールアドレスにスペースは使用できません。'
  return null
}

interface SeikyuJ {
  seikyujno: number
  kokpst: string | null
  addr1: string | null
  addr2: string | null
  addr3: string | null
  addr4: string | null
  delflg: string | null
}

interface Props {
  show: boolean
  mode: 'add' | 'edit'
  row: Tanto | null
  /** 登録済数（非表示の連絡者も数える。現行 YoyakuSyosai_ReDisp_CNTchk） */
  count: number
  kokcd: string
  kokkj: string
  onClose: (result: Tanto | null) => void
}

const EMPTY = { renkj: '', renkn: '', rensyo: '', rentel: '', renfax: '', renkei: '', mail1: '', mail2: '' }
type Fields = typeof EMPTY

export default function No014TantoDialog({ show, mode, row, count, kokcd, kokkj, onClose }: Props) {
  const [no, setNo] = useState('')
  const [f, setF] = useState<Fields>(EMPTY)
  const [del, setDel] = useState(false)
  const [jlist, setJlist] = useState<SeikyuJ[]>([])
  const [jno, setJno] = useState<number | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const renkjRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    if (!show) return
    if (mode === 'add' || !row) {
      setNo(String(count + 1))
      setF(EMPTY)
      setDel(false)
    } else {
      setNo(String(row.no))
      setF({
        renkj: row.renkj, renkn: row.renkn, rensyo: row.rensyo, rentel: row.rentel,
        renfax: row.renfax, renkei: row.renkei, mail1: row.mail1, mail2: row.mail2,
      })
      setDel(row.delflg === '1')
    }
    // 請求先住所（非表示でないもの）。今の住所No を選んでおく。なければ先頭（現行の一覧は先頭の行が選ばれた状態）
    apiGet<{ rows: SeikyuJ[] }>(`/yoyaku/no014/seikyuj?kokcd=${encodeURIComponent(kokcd)}`)
      .then((r) => {
        const list = r.rows.filter((x) => s(x.delflg) === '0')
        setJlist(list)
        const cur = mode === 'edit' && row ? list.find((x) => x.seikyujno === row.seikyujno) : undefined
        setJno(cur ? cur.seikyujno : (list[0]?.seikyujno ?? null))
      })
      .catch((e) => setMessages(e instanceof ApiError ? e.messages : [{ title: TITLE, message: String(e) }]))
    setTimeout(() => renkjRef.current?.focus(), 0)
  }, [show, mode, row, count, kokcd])

  const nos = Array.from({ length: mode === 'add' ? count + 1 : count }, (_, i) => String(i + 1))
  const set = (k: keyof Fields) => (e: React.ChangeEvent<HTMLInputElement>) =>
    // 現行 ClipDEL：貼り付けた改行は取る
    setF({ ...f, [k]: e.target.value.replace(/[\r\n]/g, '') })
  const warn = (m: string) => setMessages([{ title: '警告', message: m }])
  const checkMail = (n: 1 | 2) => {
    const m = mailError(n === 1 ? f.mail1 : f.mail2, n)
    if (m) setMessages([{ title: TITLE, message: m }])
    return m === null
  }

  const ok = () => {
    if (no === '') return warn('Noを選択してください。')
    if (no === '1' && del) return warn('No1の担当は非表示登録できません。')
    if (Object.values(f).every((v) => v === '')) {
      return warn('連絡者情報未入力での登録はできません。\n非表示にしたい場合は情報がセットされた状態で、『非表示』にチェックをつけて登録してください。')
    }
    if (!checkMail(1) || !checkMail(2)) return
    if (jno === null) return setMessages([{ title: TITLE, message: '請求先住所を選択してください。' }])
    onClose({
      no: Number(no),
      ...f,
      rewymd: todayNum(),
      entymd: mode === 'edit' && row ? row.entymd : todayNum(),
      delflg: del ? '1' : '0',
      seikyujno: jno,
    })
  }

  const input = (label: string, k: keyof Fields, max: number, width = 300, onBlur?: () => void) => (
    <div className="d-flex align-items-center mb-1">
      <span className="no014-label">{label}</span>
      <input className="win-input" style={{ width, height: 24 }} maxLength={max} value={f[k]} onChange={set(k)} onBlur={onBlur} ref={k === 'renkj' ? renkjRef : undefined} />
    </div>
  )

  return (
    <Modal show={show} onHide={() => onClose(null)} centered backdrop="static" size="xl">
      <Modal.Header className="py-2">
        <Modal.Title as="h6" className="mb-0">
          {TITLE}
        </Modal.Title>
      </Modal.Header>
      <Modal.Body>
        <fieldset className="border rounded px-3 pb-2 mb-2">
          <legend className="float-none w-auto px-1 fs-6 mb-0">対象顧客</legend>
          <div className="d-flex gap-4">
            <span>顧客CD ：{kokcd}</span>
            <span>顧客名 ：{kokkj}</span>
            <span>登録済数 {count}</span>
          </div>
        </fieldset>
        <div className="d-flex align-items-center mb-1">
          <span className="no014-label">連絡者№ ：</span>
          <select className="win-input" style={{ width: 70, height: 24 }} value={no} onChange={(e) => setNo(e.target.value)}>
            <option value="" />
            {nos.map((n) => (
              <option key={n} value={n}>
                {n}
              </option>
            ))}
          </select>
          <label className="win-radio ms-4">
            <input type="checkbox" checked={del} onChange={(e) => setDel(e.target.checked)} />
            非表示
          </label>
        </div>
        {input('氏名 ：', 'renkj', 20)}
        {input('氏名カナ ：', 'renkn', 20)}
        {input('所属名 ：', 'rensyo', 40, 400)}
        {input('TEL ：', 'rentel', 13, 160)}
        {input('FAX ：', 'renfax', 13, 160)}
        {input('携帯 ：', 'renkei', 13, 160)}
        {input('メールアドレス１ ：', 'mail1', 60, 420, () => checkMail(1))}
        {input('メールアドレス２ ：', 'mail2', 60, 420, () => checkMail(2))}
        <div className="mt-2">請求先住所 ：</div>
        <div className="kanri-grid" style={{ maxHeight: 150 }}>
          <table style={{ tableLayout: 'fixed' }}>
            <thead>
              <tr>
                <th style={{ width: 60, cursor: 'default' }}>住所No</th>
                <th style={{ width: 90, cursor: 'default' }}>郵便番号</th>
                <th style={{ width: 90, cursor: 'default' }}>県</th>
                <th style={{ width: 160, cursor: 'default' }}>市区</th>
                <th style={{ width: 260, cursor: 'default' }}>町村番地</th>
                <th style={{ cursor: 'default' }}>方書き</th>
              </tr>
            </thead>
            <tbody>
              {jlist.map((j) => (
                <tr key={j.seikyujno} className={jno === j.seikyujno ? 'selected' : undefined} onClick={() => setJno(j.seikyujno)}>
                  <td className="text-center">{j.seikyujno}</td>
                  <td className="text-center">{s(j.kokpst)}</td>
                  <td>{s(j.addr1)}</td>
                  <td>{s(j.addr2)}</td>
                  <td>{s(j.addr3)}</td>
                  <td>{s(j.addr4)}</td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Modal.Body>
      <Modal.Footer className="py-1">
        <Button size="sm" variant="light" className="border" onClick={ok}>
          登録/更新
        </Button>
        <Button
          size="sm"
          variant="light"
          className="border"
          onClick={() => {
            setF(EMPTY)
            setDel(false)
          }}
        >
          クリア
        </Button>
        <Button size="sm" variant="light" className="border" onClick={() => onClose(null)}>
          閉じる
        </Button>
      </Modal.Footer>
      <MessageDialog messages={messages} onClose={setMessages} />
    </Modal>
  )
}

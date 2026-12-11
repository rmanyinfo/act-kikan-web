// No.14 連絡者情報入力（現行 FormKokyakuTourokuSub。「連絡者追加」と一覧の「編集」から開く）
//
// 現行のまま再現したもの：
//   ・対象顧客（顧客CD・顧客名・登録済数）、連絡者№（1〜登録済数。追加のときは＋1 を足し、それを選んでおく）
//   ・氏名・氏名カナ・所属名・TEL・FAX・携帯・メールアドレス1/2・非表示、請求先住所（非表示でない住所から1つ選ぶ）
//   ・メールアドレスの入力チェック（全角・形式・半角カナ・スペース）。文言は現行どおり
//   ・「登録/更新」：№が空／№1 を非表示／全部空 のチェック。更新日＝今日、登録日は追加なら今日
//   ・「クリア」：入力欄と非表示を空に戻す（№・請求先住所はそのまま）
// 「WEB申込パスワード」欄（連絡者№1 のときだけ入力できる。現行 cmbNo_TextChanged）：
//   現行は Web 予約の会員パスワードを読んでそのまま出していた。Web版は中身を出さない。設定済みなら欄に「（設定あり）」と薄く出し、
//   新しく入力したときだけ、顧客の「登録/更新」でそれに切り替える（2026-12-11 太田さん回答 確認事項 No.19 の B。電話での変更依頼にも対応）。
//   入力チェック（全角・スペース）と「Web予約申込の登録済顧客です。…」のチェックは現行どおり。
// 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
import { useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, type Message } from '../../api'
import DesignerForm, { keyOf, type DCtl, type DLayout, type FieldBind } from '../../components/DesignerForm'
import MessageDialog from '../../components/MessageDialog'
import WinDialog from '../../components/WinDialog'
import layout from '../../layouts/no014sub.json'
import { s, todayNum, type Tanto } from './No014Types'

/** WEB申込パスワードの入力チェック（現行 txtWebPass_Validating。半角カナも「?」になっていたので通さない）。問題なければ null */
export function webPassError(v: string): string | null {
  if (v === '') return null
  if (v.includes(' ')) return 'パスワードにスペースは使用できません。'
  if (!/^[\x21-\x7E]+$/.test(v)) return 'パスワードに全角文字は使用できません'
  return null
}

const TITLE = '連絡者情報入力'

/** 現行 Shift_JIS で2バイトになる文字（＝全角）があるか。ASCII と半角カナ以外を全角とみなす */
export const hasZenkaku = (v: string) => /[^\x00-\x7F｡-ﾟ]/.test(v)

/** 現行 IsValidMailAddress（.NET の MailAddress で読めるか＋「..」の扱い＋ドメインの形）に近いチェック */
export const isValidMail = (a: string): boolean => {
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
  /** WEB申込パスワードが入っているか（中身は持たない）。分からないときは null */
  webPassSet: boolean | null
  /** この画面を開く前に入力して、まだ登録していない新しいパスワード */
  webPass: string
  onClose: (result: Tanto | null, webPass?: string) => void
}

const EMPTY = { renkj: '', renkn: '', rensyo: '', rentel: '', renfax: '', renkei: '', mail1: '', mail2: '' }
type Fields = typeof EMPTY

export default function No014TantoDialog({ show, mode, row, count, kokcd, kokkj, webPassSet, webPass, onClose }: Props) {
  const [pass, setPass] = useState('')
  const [no, setNo] = useState('')
  const [f, setF] = useState<Fields>(EMPTY)
  const [del, setDel] = useState(false)
  const [jlist, setJlist] = useState<SeikyuJ[]>([])
  const [jno, setJno] = useState<number | null>(null)
  const [messages, setMessages] = useState<Message[]>([])
  const renkjRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    if (!show) return
    setPass(webPass)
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
  }, [show, mode, row, count, kokcd, webPass])

  const nos = Array.from({ length: mode === 'add' ? count + 1 : count }, (_, i) => String(i + 1))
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
    if (no === '1') {
      const pm = webPassError(pass)
      if (pm) return setMessages([{ title: TITLE, message: pm }])
      // 現行：パスワードのある顧客は、№1 のメールアドレス1 を必ず入れる
      if ((pass !== '' || webPassSet === true) && f.mail1 === '') {
        return warn('Web予約申込の登録済顧客です。\n連絡者№1のメールアドレス1は必ず登録してください。')
      }
    }
    if (jno === null) return setMessages([{ title: TITLE, message: '請求先住所を選択してください。' }])
    onClose({
      no: Number(no),
      ...f,
      rewymd: todayNum(),
      entymd: mode === 'edit' && row ? row.entymd : todayNum(),
      delflg: del ? '1' : '0',
      seikyujno: jno,
    }, no === '1' ? pass : undefined)
  }

  // 配置・文字・色は現行 FormKokyakuTourokuSub.Designer.vb どおり（layouts/no014sub.json）。2026-12-02 古屋さん依頼「他の画面も合わせて」
  const MAX: Partial<Record<keyof Fields, number>> = { renkj: 20, renkn: 20, rensyo: 40, rentel: 13, renfax: 13, renkei: 13, mail1: 60, mail2: 60 }
  const field = (c: DCtl): FieldBind | undefined => {
    switch (c.n) {
      case 'txtKokcd':
        return { value: kokcd, align: 'center' }
      case 'txtKokkj':
        return { value: kokkj }
      case 'txtCnt':
        return { value: String(count), align: 'right' }
      case 'cmbNo':
        return { value: no, onChange: setNo, items: nos.map((n) => ({ value: n, label: n })) }
      case 'chkDel':
        return { checked: del, onCheck: setDel }
      case 'txtWebPass':
        // 中身は出さない（入力した文字も伏せ字）。№1 のときだけ入力できる
        return {
          value: pass,
          type: 'password',
          maxLength: 20,
          placeholder: webPassSet ? '（設定あり）' : undefined,
          disabled: no !== '1',
          onChange: (v) => setPass(v.replace(/[\r\n]/g, '')),
          onBlur: () => {
            const pm = webPassError(pass)
            if (pm) setMessages([{ title: TITLE, message: pm }])
          },
        }
    }
    const k = keyOf(c.n, f) as keyof Fields | undefined
    if (!k) return undefined
    return {
      value: f[k],
      maxLength: MAX[k],
      // 現行 ClipDEL：貼り付けた改行は取る
      onChange: (v) => setF({ ...f, [k]: v.replace(/[\r\n]/g, '') }),
      onBlur: k === 'mail1' ? () => void checkMail(1) : k === 'mail2' ? () => void checkMail(2) : undefined,
      inputRef: k === 'renkj' ? renkjRef : undefined,
    }
  }
  const grid = (
    <div className="kanri-grid" style={{ width: '100%', height: '100%' }}>
      <table style={{ tableLayout: 'fixed' }}>
        <thead>
          <tr>
            <th style={{ width: 60, cursor: 'default' }}>住所No</th>
            <th style={{ width: 90, cursor: 'default' }}>郵便番号</th>
            <th style={{ width: 90, cursor: 'default' }}>県</th>
            <th style={{ width: 160, cursor: 'default' }}>市区</th>
            <th style={{ width: 200, cursor: 'default' }}>町村番地</th>
            <th style={{ width: 150, cursor: 'default' }}>方書き</th>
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
  )

  return (
    <WinDialog show={show} layout={layout as DLayout} title={TITLE} onHide={() => onClose(null)}>
      <DesignerForm
        layout={layout as DLayout}
        field={field}
        render={{ dgvSeikyuJ: grid }}
        onButton={(n) => {
          if (n === 'btnUpd') ok()
          else if (n === 'btnClr') {
            setF(EMPTY)
            setDel(false)
          } else if (n === 'btnClose') onClose(null)
        }}
      />      <MessageDialog messages={messages} onClose={setMessages} />
    </WinDialog>
  )
}

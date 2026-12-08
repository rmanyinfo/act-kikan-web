// No.136 MN0003 確定配信・キャンセル配信（お客様へのメールを書き、ステータスを確定・CAN にする）
// 現行：shared/modules/actions/MN0003/default.php、MN0003.tpl、manage/js/manage.js（template の change・mailSubmit）
//   ・メールの件名・本文の初めの値は API が作る（現行と同じ文面。確定配信は「1週間以内」「郵送（２週間以内）」… を選ぶと本文が入れ替わる）
//   ・メールアドレス1 は利用者の登録アドレス。チェックは確定配信なら初めから付いている。メールアドレス2 は空
//   ・「他の連番も更新」は連番 1 のときだけ押せる
//   ・送る前に確かめる（validationEngine）：アドレスの形、タイトル・問合せ内容は必須、問合せ内容は 4000 文字まで
//   ・通ったら jConfirm「ステータスを確定に更新します。／CANに更新します。」＋「メール送信されませんが…」／「お客様へメール送信されますが…」
//   ・「戻る」は処理選択へ
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { useCallback, useEffect, useRef, useState } from 'react'
import { ApiError, apiGet, apiPost } from '../../api'
import { useErrorPage } from '../../components/ErrorPage'
import { useJAlert } from '../../components/JAlert'
import { usePage } from '../../components/usePage'
import { RULES, ValidationPrompt, validate, type Rule } from '../../components/ValidationPrompt'
import { navigate } from '../../router'
import { MnFrame, MnTable, toLogin } from './No133Kanri'
import type { MnKey, MnResult, MnRow } from './No133Types'

interface InitData {
  rows: MnRow[]
  kokkj: string
  email1: string
  sub: string
  mail: string
  within2week_mail: string
  within2mon_mail: string
  outof2mon_mail: string
}

type Field = 'email1' | 'email2' | 'title' | 'message'
/** 現行の class="validate[…]" */
const FIELD_RULES: Record<Field, Rule[]> = {
  email1: [RULES.email], email2: [RULES.email], title: [RULES.required], message: [RULES.required, RULES.maxSize(4000)],
}
const ORDER: Field[] = ['email1', 'email2', 'title', 'message']

export default function Mn0003({ k, regs, onDone }: { k: MnKey; regs: boolean; onDone: (r: MnResult) => void }) {
  const ready = usePage({
    fullTitle: 'Web予約申込受付システム｜お問合せ',
    base: 'old',
    css: ['contact.css', 'manage.css', '/shared/css/validationEngine.jquery.css'],
  })
  const { jAlert, jConfirm } = useJAlert()
  const showErrorPage = useErrorPage()
  const [init, setInit] = useState<{ data: InitData | null; tkn: string } | null>(null)
  const [f, setF] = useState({ email1: '', email2: '', title: '', message: '', template: 'normal', is1: false, is2: false, all: false })
  const [errs, setErrs] = useState<Partial<Record<Field, string | null>>>({})
  const [busy, setBusy] = useState(false)
  const refs = { email1: useRef<HTMLInputElement>(null), email2: useRef<HTMLInputElement>(null), title: useRef<HTMLInputElement>(null), message: useRef<HTMLTextAreaElement>(null) }
  const q = `wentymd=${encodeURIComponent(k.wentymd)}&wenthms=${encodeURIComponent(k.wenthms)}&wno=${encodeURIComponent(k.wno)}`

  const fail = useCallback(async (e: unknown) => {
    if (e instanceof ApiError) {
      if (e.errorPage) return showErrorPage(e.errorPage)
      if (e.messages[0]?.message === 'ログインしてください。') return toLogin()
      if (e.messages.length) return jAlert(e.messages[0].message, e.messages[0].title)
    }
    window.alert('通信に失敗しました。')
  }, [jAlert, showErrorPage])

  useEffect(() => {
    let alive = true
    apiGet<{ data: InitData | null; tkn: string }>(`/no136/init?${q}${regs ? '&regs=1' : ''}`)
      .then((r) => {
        if (!alive) return
        setInit(r)
        if (r.data) {
          setF({ email1: r.data.email1, email2: '', title: r.data.sub, message: r.data.mail, template: 'normal', is1: regs, is2: false, all: false })
        }
      })
      .catch((e) => { if (alive) void fail(e) })
    return () => {
      alive = false
    }
  }, [q, regs, fail])

  const data = init?.data ?? null
  const btn = regs ? '確定配信' : 'キャンセル配信'
  // 現行 MN0003.tpl：「他の連番も更新」は {if $wno != 1}disabled（$wno は GET の値）
  const allEnabled = k.wno.trim() !== '' && Number(k.wno) === 1

  /** 現行 manage.js：定型文書を変えると本文を入れ替える */
  const changeTemplate = (v: string) => {
    if (!data) return
    const msg = v === 'normal' ? data.mail : v === 'within2week' ? data.within2week_mail : v === 'within2mon' ? data.within2mon_mail : v === 'outof2mon' ? data.outof2mon_mail : null
    setF((x) => ({ ...x, template: v, message: msg ?? x.message }))
  }

  const submit = async (e: React.FormEvent) => {
    e.preventDefault()
    if (!init || busy) return
    const next: Partial<Record<Field, string | null>> = {}
    for (const fl of ORDER) next[fl] = data ? validate(f[fl], FIELD_RULES[fl]) : null
    setErrs(next)
    const first = ORDER.find((fl) => next[fl])
    if (first) {
      const r = refs[first].current?.getBoundingClientRect()
      if (r) window.scrollTo({ top: Math.max(0, r.top + window.scrollY - 40) })
      return
    }
    // 現行 mailSubmit
    const isemail = data ? [...(f.is1 ? ['1'] : []), ...(f.is2 ? ['2'] : [])] : []
    const msg = (regs ? 'ステータスを確定に更新します。' : 'ステータスをCANに更新します。') + '\n'
      + (isemail.length <= 0 ? 'メール送信されませんがよろしいですか？' : 'お客様へメール送信されますがよろしいですか？')
    if (!(await jConfirm(msg, '確認'))) return
    const body = {
      ...k, tkn: init.tkn, btn, isemail, email1: f.email1, email2: f.email2, title: f.title, message: f.message,
      isallupdate: allEnabled && f.all ? '1' : '',
    }
    setBusy(true)
    try {
      const r = await apiPost<{ rows: MnRow[]; kokkj: string }>('/no137/haisin', body)
      onDone({ rows: r.rows, kokkj: r.kokkj, btn, isemail, email1: f.email1, email2: f.email2, title: f.title, message: f.message })
    } catch (e2) {
      await fail(e2)
    } finally {
      setBusy(false)
    }
  }

  const prompt = (fl: Field) => (
    <ValidationPrompt text={errs[fl] ?? null} forRef={refs[fl]} onClose={() => setErrs((x) => ({ ...x, [fl]: null }))} />
  )
  const blur = (fl: Field) => () => setErrs((x) => ({ ...x, [fl]: validate(f[fl], FIELD_RULES[fl]) }))

  return (
    <MnFrame ready={ready && init !== null}>
      <h2 className="style2">{btn}</h2>
      <form name="fm1" onSubmit={submit}>
        <div className="btn-con">
          <dl>
            <dd><a href="#" onClick={(e) => { e.preventDefault(); navigate(`/manage/?act=MN0002_select&${q}`) }}>戻る</a></dd>
          </dl>
        </div>
        {data && (
          <>
            <h2>{data.kokkj} 様</h2>
            <MnTable rows={data.rows} />
            <table className="con-list">
              <tbody>
                <tr>
                  <th>メールアドレス1</th>
                  <td>
                    {prompt('email1')}
                    <input ref={refs.email1} className="text-input han" type="text" size={40} name="email1" maxLength={100}
                      value={f.email1} onChange={(e) => setF({ ...f, email1: e.target.value })} onBlur={blur('email1')} />
                    {' '}<input type="checkbox" name="isemail[]" value="1" checked={f.is1} onChange={(e) => setF({ ...f, is1: e.target.checked })} />
                    {' ' + ' '.repeat(16)}
                    {regs && (
                      <select name="template" value={f.template} onChange={(e) => changeTemplate(e.target.value)}>
                        <option value="normal">1週間以内</option>
                        <option value="within2week">郵送（２週間以内）</option>
                        <option value="within2mon">郵送（２ヶ月以内）</option>
                        <option value="outof2mon">郵送（２ヶ月以上）</option>
                      </select>
                    )}
                  </td>
                </tr>
                <tr>
                  <th>メールアドレス2</th>
                  <td>
                    {prompt('email2')}
                    <input ref={refs.email2} className="text-input han" type="text" size={40} name="email2" maxLength={100}
                      value={f.email2} onChange={(e) => setF({ ...f, email2: e.target.value })} onBlur={blur('email2')} />
                    {' '}<input type="checkbox" name="isemail[]" value="2" checked={f.is2} onChange={(e) => setF({ ...f, is2: e.target.checked })} />
                  </td>
                </tr>
                <tr>
                  <th>タイトル</th>
                  <td>
                    {prompt('title')}
                    <input ref={refs.title} className="text-input han" type="text" name="title" size={50} maxLength={25}
                      value={f.title} onChange={(e) => setF({ ...f, title: e.target.value })} onBlur={blur('title')} />
                  </td>
                </tr>
                <tr>
                  <th>問合せ内容</th>
                  <td>
                    {prompt('message')}
                    <textarea ref={refs.message} className="contactsize" rows={20} name="message" id="message" maxLength={4000}
                      value={f.message} onChange={(e) => setF({ ...f, message: e.target.value })} onBlur={blur('message')} />
                  </td>
                </tr>
                <tr>
                  <th>他の連番も更新</th>
                  <td>
                    <input type="checkbox" name="isallupdate" value="1" disabled={!allEnabled} checked={f.all}
                      onChange={(e) => setF({ ...f, all: e.target.checked })} />
                  </td>
                </tr>
              </tbody>
            </table>
          </>
        )}
        <div className="btn-area">
          <input name={regs ? 'regist-btn' : 'cancel-btn'} id={regs ? 'regist-btn' : 'cancel-btn'} type="submit" className="next-btn" value={btn} disabled={busy} />
        </div>
      </form>
      <div className="space50px" />
    </MnFrame>
  )
}

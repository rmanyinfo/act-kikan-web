// No.112 RV0003 ご利用内容詳細設定（区分ごとの時刻・催事名称・備品、打合せ・ご利用目的・条例・追加メール）
// 現行：shared/modules/actions/RV0003/default.php、RV0003.tpl、reservation/js/reservation_confirm.js
//   ・同じ日・部屋で続けて選んだ区分は、先頭の枠で通しの時刻を選べる（選択肢の種類 Z・AP・PN … は API が決める）
//   ・「この内容で申込む」の確かめ（compSubmit）は親（No110Moushikomi）で行う
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
import { APN_JP, WEEK, bk, isSet, type Box, type ByBox, type F3, type Items, type R3 } from './No110Types'
import { url } from '../../base'


/** 現行 reservation_confirm.js の isEmail（RFC822 の形か） */
export function isEmail(s: string): boolean {
  const sQtext = '[^\\x0d\\x22\\x5c\\x80-\\xff]'
  const sDtext = '[^\\x0d\\x5b-\\x5d\\x80-\\xff]'
  const sAtom = '[^\\x00-\\x20\\x22\\x28\\x29\\x2c\\x2e\\x3a-\\x3c\\x3e\\x40\\x5b-\\x5d\\x7f-\\xff]+'
  const sQuotedPair = '\\x5c[\\x00-\\x7f]'
  const sDomainLiteral = '\\x5b(' + sDtext + '|' + sQuotedPair + ')*\\x5d'
  const sQuotedString = '\\x22(' + sQtext + '|' + sQuotedPair + ')*\\x22'
  const sSubDomain = '(' + sAtom + '|' + sDomainLiteral + ')'
  const sWord = '(' + sAtom + '|' + sQuotedString + ')'
  const sDomain = sSubDomain + '(\\x2e' + sSubDomain + ')*'
  const sLocalPart = sWord + '(\\x2e' + sWord + ')*'
  return new RegExp('^' + sLocalPart + '\\x40' + sDomain + '$').test(s)
}

/** 時刻の入力（区分ごと）。直前割引（pages/discount/）でも使う */
export interface TimeF {
  start: ByBox<string>
  end: ByBox<string>
  leave: ByBox<string>
  leaveDis: ByBox<boolean>
}

/**
 * 現行 reservation_confirm.js・discount_confirm.js（2 つは同じ）の動きのまま
 *   本番・利用（開始）：終了の選択肢のうち開始以前のものを選べなくし、終了が開始以前なら、開始より後の最初の時刻にして「終了の変更」をする
 *   本番・利用（終了）：区分 Z・AP は 12:30、PN は 17:00 を過ぎると、同じ枠の退館時間を空にして選べなくする（以下なら選べるようにする）
 *   来館時間の変更では何も起きない（現行の JS が探す要素が無く、何もしていない）
 */
function endChanged<T extends TimeF>(next: T, k: string, kind: string, end: string): T {
  const lim = kind === 'Z' || kind === 'AP' ? 1230 : kind === 'PN' ? 1700 : null
  if (lim === null) return next
  if (Number(end) <= lim) return { ...next, leaveDis: { ...next.leaveDis, [k]: false } }
  return { ...next, leave: { ...next.leave, [k]: '' }, leaveDis: { ...next.leaveDis, [k]: true } }
}
export function timeStart<T extends TimeF>(f: T, k: string, kind: string, endOpts: [number, string][], v: string): T {
  const next: T = { ...f, start: { ...f.start, [k]: v } }
  if (Number(f.end[k]) > Number(v)) return next
  const first = endOpts.find((o) => o[0] > Number(v))
  if (!first) return next
  return endChanged({ ...next, end: { ...next.end, [k]: String(first[0]) } }, k, kind, String(first[0]))
}
export function timeEnd<T extends TimeF>(f: T, k: string, kind: string, v: string): T {
  return endChanged({ ...f, end: { ...f.end, [k]: v } }, k, kind, v)
}

export default function Rv0003(props: {
  r: R3
  f: F3
  setF: (f: F3) => void
  items: Items
  busy: boolean
  onItem: (taiymd: string, cd: string) => void
  onBack: () => void
  onSubmit: () => void
}) {
  const { r, f } = props
  const set = (patch: Partial<F3>) => props.setF({ ...f, ...patch })
  const setBox = <K extends keyof F3>(key: K, k: string, v: F3[K] extends ByBox<infer T> ? T : never) =>
    props.setF({ ...f, [key]: { ...(f[key] as object), [k]: v } })

  const changeStart = (b: Box, v: string) => props.setF(timeStart(f, bk(b), b.kind, r.options[b.opt].end, v))
  const changeEnd = (b: Box, v: string) => props.setF(timeEnd(f, bk(b), b.kind, v))

  return (
    <div id="contents">
      <h2><img src={url('/images/admin/discount/img_header_detail.jpg')} alt="確認画面" /></h2>
      <div className="inner">
        <h3 className="st_basic">ご利用内容詳細設定</h3>
        <p className="txt_intro">
          ご利用内容の詳細をお知らせください。<br />
          ・当日スケジュールをお選びください<span>（＊入力必須です）</span><br />
          ・催事名称をご入力いただきますと各階の電子掲示板「本日の催事一覧」に催事名称を掲示します。<br />
          ・「本日の催事一覧」に利用時間の掲示を希望される場合は利用時間欄の「□掲示する」にチェックしてください。<br />
          （催事名称と合わせて掲示します。）<br />
          ・部屋前看板に催事名称の掲示を希望される場合は催事名称欄の「□部屋前看板掲示する」にチェックしてください。<br />
          ・必須情報をご確認のうえご入力ください<span>（＊入力必須です）</span>。 <br />
          ・詳細設定の設定ボタンを押して、時間帯ごとにご利用内容およびご利用備品をご入力ください<span>（＊入力必須です）</span>。<br />
          全ての項目をご確認いただけましたら「この内容で申込む」ボタンを押してください。
        </p>
        <form name="fm1" onSubmit={(e) => e.preventDefault()}>
          <div className="con_form">
            {r.boxes.map((b, i) => {
              const k = bk(b)
              const o = r.options[b.opt]
              const color = b.holyday || b.w === 0 ? 'red' : b.w === 6 ? 'blue' : ''
              const done = isSet(props.items, b.taiymd, b.cd)
              return (
                <div className="box_detail" key={k}>
                  <div className="box_date">
                    <p className="txt_num">{i + 1}</p>
                    <p className={`txt_date ${color}`}>{`${b.taiymd.slice(0, 4)}年${b.taiymd.slice(4, 6)}月${b.taiymd.slice(6, 8)}日`}</p>
                    <p className={`txt_day ${color}`}>{WEEK[b.w]}（{APN_JP[b.apn]}）</p>
                  </div>
                  <p className="txt_name">施設名：{b.name}</p>
                  <div className="box_inner">
                    <dl>
                      <dt>来館時間<span>＊</span></dt>
                      <dd>
                        <select className="comming" value={f.comming[k]} onChange={(e) => setBox('comming', k, e.target.value)}>
                          {o.comming.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                      </dd>
                    </dl>
                    <dl>
                      <dt>本番時間<span>＊</span></dt>
                      <dd>
                        <select className="start" value={f.start[k]} onChange={(e) => changeStart(b, e.target.value)}>
                          {o.start.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>～
                        <select className="end" value={f.end[k]} onChange={(e) => changeEnd(b, e.target.value)}>
                          {o.end.map(([v, l]) => <option key={v} value={v} disabled={v <= Number(f.start[k])}>{l}</option>)}
                        </select>
                        <label>
                          <input className="isdsp" type="checkbox" checked={!!f.isdsp[k]} onChange={(e) => setBox('isdsp', k, e.target.checked)} />掲示する
                        </label>
                      </dd>
                    </dl>
                    <dl>
                      <dt>退館時間<span>＊</span></dt>
                      <dd>
                        <select className="leave" value={f.leave[k]} disabled={!!f.leaveDis[k]} onChange={(e) => setBox('leave', k, e.target.value)}>
                          {o.end.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>
                      </dd>
                    </dl>
                    <dl>
                      <dt>催事名称</dt>
                      <dd>
                        <input className="ename" type="text" size={9} maxLength={60} value={f.ename[k] ?? ''} onChange={(e) => setBox('ename', k, e.target.value)} />
                        <label>
                          <input className="isenamedsp" type="checkbox" checked={!!f.isenamedsp[k]} onChange={(e) => setBox('isenamedsp', k, e.target.checked)} />部屋前看板掲示する
                        </label>
                      </dd>
                    </dl>
                    <dl>
                      <dt>詳細設定<span>＊</span></dt>
                      <dd>
                        <input name="set" type="button" className={`item-btn item-btn-row${b.rowspan ?? ''}${done ? ' complete' : ''}`}
                          value={done ? '設定済' : '設定'} onClick={() => props.onItem(b.taiymd, b.cd)} />
                      </dd>
                    </dl>
                  </div>
                </div>
              )
            })}

            <div className="box_option">
              <dl className="meeting">
                <dt>直前の打ち合わせ<span className="shouldInput">＊</span></dt>
                <dd>
                  <ul>
                    <li><label><input type="radio" name="do_not_need" value="1" checked={f.do_not_need === '1'} onChange={() => set({ do_not_need: '1' })} />必要</label></li>
                    <li><label><input type="radio" name="do_not_need" value="2" checked={f.do_not_need === '2'} onChange={() => set({ do_not_need: '2' })} />不要</label></li>
                  </ul>
                  <span>＊不要の場合でもこちらからご連絡させていただく場合があります。</span>
                </dd>
              </dl>
              <dl className="purpose">
                <dt>ご利用目的<span className="shouldInput">＊</span></dt>
                <dd>
                  <select className="action_name" name="action_name" value={f.action_name} onChange={(e) => set({ action_name: e.target.value })}>
                    <option value=""></option>
                    {r.actions.map((a) => <option key={a.name} value={a.name} disabled={!a.enabled}>{a.name}</option>)}
                  </select>
                </dd>
              </dl>
            </div>

            <div className="box_chk">
              <label>
                <span>＊</span><input name="do_follow" type="checkbox" checked={f.do_follow} onChange={(e) => set({ do_follow: e.target.checked })} />浜松市暴力団排除条例を遵守します。
              </label>
              <p><a href="//www1.g-reiki.net/hamamatsu/reiki/pdf/24.12genzai/81jyourei.pdf" target="_blank" rel="noopener">条例内容についてはこちら</a></p>
            </div>
          </div>

          <div className="con_form">
            <table className="clientele">
              <tbody>
                <tr><th>ID</th><td>{r.client.uid}</td></tr>
                <tr><th>お名前（カナ）</th><td>{r.client.name}</td></tr>
                <tr><th>ご登録メールアドレス</th><td>{r.client.email}</td></tr>
                <tr>
                  <th>追加メールアドレス</th>
                  <td>
                    <input type="text" name="email2" size={40} value={f.email2} onChange={(e) => set({ email2: e.target.value })} /><br />
                    <span>＊お申込み内容の確認メールをご登録のメールアドレスに送信します。<br />
                      ご登録のメールアドレス以外でも受信されたい場合は、入力してください。</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <p className="txt_send">＊ すべての手続き完了後、ご予約確定メールを送信します。<br />ご予約の取消・変更は、各期限までにお申し出ください。<br />ご予約お申込み時点で既に期限を過ぎている場合の取消・変更にはキャンセル料がかかりますのでご注意ください。 </p>
          <p className="txt_send">＊次の画面に進むまでに数秒お時間がかかります。 </p>
          <div id="btn_send">
            <ul>
              <li><input type="button" className="back-btn" value="前画面に戻る" onClick={props.onBack} /></li>
              <li><input id="regist" type="button" className="next-btn" value="この内容で申込む" disabled={props.busy} onClick={props.onSubmit} /></li>
            </ul>
          </div>
        </form>
      </div>
    </div>
  )
}

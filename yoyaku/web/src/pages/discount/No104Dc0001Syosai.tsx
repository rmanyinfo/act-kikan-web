// No.104 DC0001_detail ご利用内容詳細設定（区分ごとの来館・利用・退館の時刻、催事名称、ピアノ、詳細設定（備品）、ご利用目的、追加メール）
// 現行：shared/modules/actions/DC0001/detail.php、DC0001_detail.tpl、discount/js/discount_confirm.js
//   ・同じ日に続けて選んだ区分は、先頭の枠で通しの時刻を選べる（選択肢の種類 Z・AP・PN … は API が決める。研修交流センターと同じ）
//   ・時刻の連動は研修交流センターと同じ（discount_confirm.js と reservation_confirm.js は同じ動き）：No112Rv0003Syosai の timeStart・timeEnd
//   ・詳細設定のボタンは全部の区分で 1 つ（備品入力の画面に全部の区分が並ぶ）
//   ・「この内容で申込む」の確かめ（compSubmit）は親（No103Waribiki）で行う
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { timeEnd, timeStart } from '../reservation/No112Rv0003Syosai'
import { APN_JP, WEEK, bk, dayColor, ymdJp, type Box, type F4, type R4 } from './No103Types'
import { url } from '../../base'

export default function Dc0001Detail(props: {
  r: R4
  f: F4
  setF: (f: F4) => void
  done: boolean
  busy: boolean
  onItem: () => void
  onBack: () => void
  onSubmit: () => void
}) {
  const { r, f } = props
  const set = (patch: Partial<F4>) => props.setF({ ...f, ...patch })
  const setBox = <K extends 'comming' | 'leave' | 'ename' | 'isdsp' | 'isenamedsp' | 'piano'>(key: K, k: string, v: F4[K][string]) =>
    props.setF({ ...f, [key]: { ...f[key], [k]: v } })
  const changeStart = (b: Box, v: string) => props.setF(timeStart(f, bk(b), b.kind, r.options[b.opt].end, v))
  const changeEnd = (b: Box, v: string) => props.setF(timeEnd(f, bk(b), b.kind, v))

  return (
    <div id="contents">
      <h2><img src={url('/images/admin/discount/img_header_detail.jpg')} alt="確認画面" /></h2>
      <div className="inner">
        <h3 className="st_basic">ご利用内容詳細設定</h3>
        <p className="txt_intro">
          ご利用内容の詳細をお知らせください。<br />
          ・当日スケジュールをお選びください<span>（＊入力必須です）</span>。<br />
          ・催事名称をご入力いただきますと各階の電子掲示板「本日の催事一覧」に催事名称を掲示します。<br />
          ・「本日の催事一覧」に利用時間の掲示を希望される場合は利用時間欄の「□掲示する」にチェックしてください。<br />
          　（催事名称と合わせて掲示します。）<br />
          ・部屋前看板に催事名称の掲示を希望される場合は催事名称欄の「□部屋前看板掲示する」にチェックしてください。<br />
          ・ピアノをご利用になる場合は「□あり」にチェックしてください(有料)。<br />
          ・詳細設定の設定ボタンを押して、時間帯ごとにご利用内容およびご利用備品をご入力ください<span>（＊入力必須です）</span>。<br />
          全ての項目をご確認いただけましたら「この内容で申込む」ボタンを押してください。<br />
        </p>

        <form name="fm1" onSubmit={(e) => e.preventDefault()}>
          <div className="con_form">
            {r.boxes.length === 0 && <p>室数の予約はございません。</p>}
            {r.boxes.map((b, i) => {
              const k = bk(b)
              const o = r.options[b.opt]
              const color = dayColor(b.holyday, b.w)
              return (
                <div className="box_detail" key={k}>
                  <div className="box_date">
                    <p className="txt_num">{i + 1}</p>
                    <p className={`txt_date ${color}`}>{ymdJp(b.taiymd)}</p>
                    <p className={`txt_day ${color}`}>{WEEK[b.w]}（{APN_JP[b.apn]}）</p>
                  </div>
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
                      <dt>利用時間<span>＊</span></dt>
                      <dd>
                        <select className="start" value={f.start[k]} onChange={(e) => changeStart(b, e.target.value)}>
                          {o.start.map(([v, l]) => <option key={v} value={v}>{l}</option>)}
                        </select>～
                        <select className="end" value={f.end[k]} onChange={(e) => changeEnd(b, e.target.value)}>
                          {o.end.map(([v, l]) => <option key={v} value={v} disabled={v <= Number(f.start[k])}>{l}</option>)}
                        </select>
                        <label>
                          <input className="isdsp" type="checkbox" checked={!!f.isdsp[k]} onChange={(e) => setBox('isdsp', k, e.target.checked)} />　掲示する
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
                      <dt>ピアノ使用</dt>
                      <dd>
                        <label><input type="checkbox" checked={!!f.piano[k]} onChange={(e) => setBox('piano', k, e.target.checked)} />あり</label>
                      </dd>
                    </dl>
                  </div>
                </div>
              )
            })}

            <div className="box_option">
              <dl className="item">
                <dt>詳細設定<span style={{ color: 'red' }}>＊</span></dt>
                <dd>
                  <input type="button" className={`item-btn${props.done ? ' complete' : ''}`} value={props.done ? '設定済' : '設定'} onClick={props.onItem} />
                </dd>
              </dl>
              <dl className="purpose">
                <dt>ご利用目的</dt>
                <dd>
                  <select className="action_name" name="action_name" value={f.action_name} onChange={(e) => set({ action_name: e.target.value })}>
                    {r.actions.map((a) => <option key={a.key} value={a.key} disabled={!a.enabled}>{a.name}</option>)}
                  </select>
                </dd>
              </dl>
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
                    <span>※お申込み内容の確認メールをご登録のメールアドレスに送信します。<br />
                      ご登録のメールアドレス以外でも受信されたい場合は、入力してください。</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <p className="txt_send">※ すべての手続き完了後、ご予約確定メールを送信します。<br />メール送信後のご予約の取消・変更にはキャンセル料がかかりますのでご注意ください。</p>
          <p className="txt_send">※次の画面に進むまでに数秒お時間がかかります。 </p>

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

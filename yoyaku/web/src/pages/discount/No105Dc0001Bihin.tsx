// No.105 DC0001_item 備品入力（選んだ全部の区分の入場対象・人数・入場料・レイアウト・事前荷物と備品）
// 現行：shared/modules/actions/DC0001/item.php、DC0001_item.tpl、discount/js/discount_item.js
//   ・「利用備品全区分共通」にチェックがあると、1 つの区分で変えた値を全部の区分に写す
//   ・譜面台・チェロいす・バスいすは、チェックがあるときだけ数の選択を出す。その他ご要望は、チェックがあるときだけ書ける
//   ・入場対象の見出しの後ろに、前に登録した値（1・2 の番号）がそのまま出る（現行のまま）
//   ・「詳細の登録を終了する」の確かめ（itemSubmit）はこの画面で行い、通ったら親に値を渡す
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（直前割引予約・予約状況）」
import { useState } from 'react'
import { useJAlert } from '../../components/JAlert'
import { NowText, type NowInfo } from '../../components/NowDate'
import { APN_JP, WEEK, bk, emptyItem, type Box, type Item } from './No103Types'
import { url } from '../../base'

const TARGET: [string, string][] = [['0', ''], ['1', '一般公開'], ['2', '関係者のみ']]
const IS_THERE: [string, string][] = [['0', ''], ['1', 'あり'], ['2', 'なし']]
const BAGGAGE = ['0', '1', '2', '3']
const range = (from: number, to: number) => Array.from({ length: to - from + 1 }, (_, i) => String(from + i))

/** 現行 discount_item.js の isNumeric（数字でなければ true） */
const notNumeric = (v: string) => Number.isNaN(parseInt(v, 10)) || Number.isNaN(Number(v))

/** 現行 date_format:'%Y年%m月%d日(%a)'|regex_replace:'/0([0-9])月/':' $1月'（日曜赤・土曜青。祝日の色は付けない） */
function Head({ b }: { b: Box }) {
  const ymd = `${b.taiymd.slice(0, 4)}年${b.taiymd.slice(4, 6)}月${b.taiymd.slice(6, 8)}日`.replace(/0([0-9])月/, ' $1月')
  const w = WEEK[b.w]
  return <>{ymd}({b.w === 0 ? <span style={{ color: '#ff0000' }}>{w}</span> : b.w === 6 ? <span style={{ color: '#0000ff' }}>{w}</span> : w})　{APN_JP[b.apn]}</>
}

export default function Dc0001Item(props: {
  boxes: Box[]
  saved: Record<string, Item> | null
  now: NowInfo
  onDone: (v: Record<string, Item>) => void
}) {
  const { jAlert } = useJAlert()
  const [common, setCommon] = useState(false)
  const [v, setV] = useState<Record<string, Item>>(() => {
    const o: Record<string, Item> = {}
    for (const b of props.boxes) o[bk(b)] = props.saved?.[bk(b)] ?? emptyItem()
    return o
  })
  /** 1 つの項目を変える（共通のときは全部の区分に写す） */
  const put = <K extends keyof Item>(k: string, name: K, val: Item[K]) =>
    setV((x) => {
      const next = { ...x }
      for (const key of common ? Object.keys(x) : [k]) next[key] = { ...x[key], [name]: val }
      return next
    })

  const submit = () => {
    const keys = props.boxes.map(bk)
    // 現行：項目ごとに全部の区分を上から見て、最初に見つかった 1 つだけを出す
    let msg = ''
    for (const k of keys) if (!msg && v[k].target === '0') msg = '入場対象を選択してください。'
    for (const k of keys) {
      if (!msg && v[k].attend === '') msg = '利用人数を入力してください。'
      if (!msg && notNumeric(v[k].attend)) msg = '利用人数を半角数字で入力してください。'
    }
    for (const k of keys) {
      if (!msg && v[k].fee === '') msg = '入場料を入力してください。'
      if (!msg && notNumeric(v[k].fee)) msg = '入場料を半角数字で入力してください。'
    }
    for (const k of keys) if (!msg && v[k].layout === '0') msg = 'レイアウト変更の有無を選択してください。'
    for (const k of keys) if (!msg && v[k].memochk && v[k].memo === '') msg = '「その他ご要望」をご入力ください。'
    if (msg) return void jAlert(msg, 'エラー')
    // 現行：チェックの無い「その他ご要望」は書けない（送られない）ので空にする
    const out: Record<string, Item> = {}
    for (const k of keys) out[k] = v[k].memochk ? v[k] : { ...v[k], memo: '' }
    props.onDone(out)
  }

  return (
    <div id="contents">
      <h2><img src={url('/images/admin/discount/img_header_item.jpg')} alt="確認画面" /></h2>
      <div className="inner">
        <h3 className="st_basic">ご利用内容詳細設定</h3>
        <p className="txt_intro">
          ご利用予定の備品をお選びいただき、数量をご入力してください。<br />
          ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。<br />
          利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。
        </p>

        <p className="chk_kubun">
          <NowText now={props.now} zeroDay />
          <span><label><input type="checkbox" name="common" checked={common} onChange={(e) => setCommon(e.target.checked)} /> 利用備品全区分共通</label></span>
        </p>

        <form name="fm1" onSubmit={(e) => { e.preventDefault(); submit() }}>
          {props.boxes.length === 0 && (
            <table className="detail-item"><tbody><tr><td colSpan={3}>室数の予約はございません。</td></tr></tbody></table>
          )}
          {props.boxes.map((b) => {
            const k = bk(b)
            const x = v[k]
            return (
              <table className="detail-item" key={k}>
                <tbody>
                  <tr><th colSpan={3}><Head b={b} /></th></tr>
                  <tr className="top"><td><h4 className="red">＊必須項目</h4></td></tr>
                  <tr>
                    <td>
                      入場対象{props.saved?.[k]?.target ?? ''}
                      <select className="target" value={x.target} onChange={(e) => put(k, 'target', e.target.value)}>
                        {TARGET.map(([val, l]) => <option key={val} value={val}>{l}</option>)}
                      </select>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      利用人数
                      <input type="text" className="attend" size={7} maxLength={7} value={x.attend} onChange={(e) => put(k, 'attend', e.target.value)} />名
                    </td>
                  </tr>
                  <tr>
                    <td>
                      入場料
                      <input type="text" className="fee" size={7} maxLength={7} value={x.fee} onChange={(e) => put(k, 'fee', e.target.value)} />円
                    </td>
                  </tr>
                  <tr>
                    <td>
                      レイアウト変更
                      <select className="layout" value={x.layout} onChange={(e) => put(k, 'layout', e.target.value)}>
                        {IS_THERE.map(([val, l]) => <option key={val} value={val}>{l}</option>)}
                      </select>
                      <span>(貸出時間内に原状復帰まで主催者様にお願いしております)</span>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      飲食
                      <select className="food" value="2" disabled>
                        <option value="2">なし</option>
                      </select>
                      <span>(ゴミのお持ち帰りにご協力ください。)</span>
                    </td>
                  </tr>
                  <tr>
                    <td>
                      事前荷物
                      <select className="baggage" value={x.baggage} onChange={(e) => put(k, 'baggage', e.target.value)}>
                        {BAGGAGE.map((val) => <option key={val} value={val}>{val}</option>)}
                      </select>個
                      <span>(大型荷物の場合は事前にご相談ください。)</span>
                    </td>
                  </tr>

                  <tr className="top"><td><h4>備品選択</h4></td></tr>
                  <tr>
                    <td>
                      <label>
                        <input type="checkbox" className="isfcnt" checked={x.isfcnt} onChange={(e) => put(k, 'isfcnt', e.target.checked)} /> 譜面台（100円）　　
                        <select className="fcnt" style={x.isfcnt ? undefined : { display: 'none' }} value={x.fcnt} onChange={(e) => put(k, 'fcnt', e.target.value)}>
                          {range(0, 10).map((n) => <option key={n} value={n}>{n}</option>)}
                        </select>
                      </label>
                    </td>
                    <td>
                      <label>
                        <input type="checkbox" className="syn" checked={x.syn} onChange={(e) => put(k, 'syn', e.target.checked)} /> シンセサイザー（アンプ付）（1,560円）
                      </label>
                    </td>
                    <td>
                      <label>
                        <input type="checkbox" className="cellochair" checked={x.cellochair} onChange={(e) => put(k, 'cellochair', e.target.checked)} /> チェロいす（100円）　　
                        <select className="cellochaircnt" style={x.cellochair ? undefined : { display: 'none' }} value={x.cellochaircnt} onChange={(e) => put(k, 'cellochaircnt', e.target.value)}>
                          {range(1, 11).map((n) => <option key={n} value={n}>{n}脚</option>)}
                        </select>
                      </label>
                    </td>
                    <td>
                      <label>
                        <input type="checkbox" className="basschair" checked={x.basschair} onChange={(e) => put(k, 'basschair', e.target.checked)} /> バスいす（100円）　　
                        <select className="basschaircnt" style={x.basschair ? undefined : { display: 'none' }} value={x.basschaircnt} onChange={(e) => put(k, 'basschaircnt', e.target.value)}>
                          {range(1, 4).map((n) => <option key={n} value={n}>{n}脚</option>)}
                        </select>
                      </label>
                    </td>
                    <td>
                      <input type="checkbox" className="memochk" checked={x.memochk} onChange={(e) => put(k, 'memochk', e.target.checked)} /> その他ご要望
                      <p className="memo_box">
                        <textarea className="memo" rows={3} maxLength={4000} style={{ width: '100%' }} disabled={!x.memochk}
                          placeholder="音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。"
                          value={x.memo} onChange={(e) => put(k, 'memo', e.target.value)} />
                      </p>
                    </td>
                  </tr>
                </tbody>
              </table>
            )
          })}

          <p className="txt_notice">※共通備品のため貸出できない場合もあります。</p>

          <div id="btn_send">
            <ul>
              <li><input id="regist" type="button" className="next-btn" value="詳細の登録を終了する" onClick={submit} /></li>
            </ul>
          </div>
        </form>
      </div>
    </div>
  )
}

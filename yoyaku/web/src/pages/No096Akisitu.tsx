// No.96 TP0001 空き室情報（トップ。ログイン不要）
// 現行：index.php → shared/modules/actions/TP0001/default.php、TP0001.tpl（古い作りの css：style.css・top.css）
//   ・31～35音楽セミナー室（直前割引の部屋）の空き数（web_akisuu）を、先頭 8 日ぶん
//   ・当日は全部 ×、翌日は 21 時を過ぎたら全部 ×、空き数 0 も ×（決めるのは API。サーバーの時刻で見る）
//   ・日曜と祝日は赤、土曜は青（祝日は曜日だけ赤）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
import { useEffect, useState } from 'react'
import { apiGet } from '../api'
import { OldPage } from '../components/ErrorPage'
import { usePage } from '../components/usePage'
import { linkProps } from '../router'

interface Row {
  y: number
  m: number
  d: number
  w: number
  holyday: boolean
  cells: (number | null)[]
}

const WEEK = ['日', '月', '火', '水', '木', '金', '土']

/** 現行の date_format '%Y年%m月%e日 (%a)' と同じ（月の頭の 0 は空白、日は空白で 2 桁） */
function DateLabel({ r }: { r: Row }) {
  const color = r.holyday || r.w === 0 ? '#ff0000' : r.w === 6 ? '#0000ff' : undefined
  const md = `${r.y}年${String(r.m).padStart(2, ' ')}月${String(r.d).padStart(2, ' ')}日 (`
  return (
    <>
      {md}
      {color ? <span style={{ color }}>{WEEK[r.w]}</span> : WEEK[r.w]})
    </>
  )
}

export default function No096Akisitu() {
  const [rows, setRows] = useState<Row[] | null>(null)
  const css = usePage({ base: 'old', css: ['top.css'] })

  useEffect(() => {
    apiGet<{ rows: Row[] }>('/no096/init')
      .then((r) => setRows(r.rows))
      .catch(() => setRows([]))
  }, [])

  return (
    <OldPage ready={css && rows !== null} nav={false}>
      <div className="title-box">
        <h2 className="style1">３１～３５音楽セミナー室</h2>
      </div>
      <p className="notes">
        ※直前割引対象となる部屋（研修交流センター 31～35音楽セミナー室）の空き数を表示しています。<br />
        ※Web申込はご利用前日の２１時まで受付可能です。<br />
        ※ご利用当日の空き状況につきましては、お電話（053-451-1111）にてお問い合わせください。
      </p>
      <table className="schedule">
        <tbody>
          <tr>
            <th>施設利用日</th>
            <th>午前9:00 - 12:30</th>
            <th>午後13:00 - 17:00</th>
            <th>夜間18:00 - 22:00</th>
          </tr>
          {rows !== null && rows.length === 0 && (
            <tr>
              <td colSpan={4}>只今、情報がありません</td>
            </tr>
          )}
          {(rows ?? []).map((r) => (
            <tr key={`${r.y}${r.m}${r.d}`}>
              <td className="col1">
                <DateLabel r={r} />
              </td>
              {r.cells.map((c, i) => (
                <td key={i}>{c === null ? <span>×</span> : c}</td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
      <div className="link-area">
        <a {...linkProps('/login/')}>部屋を予約したい方はこちら</a>
      </div>
      <div className="space50px"></div>
    </OldPage>
  )
}

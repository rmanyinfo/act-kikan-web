// 現行 SE0002.tpl・CA0001.tpl の「今の日時」（p.date）
//   $smarty.now|date_format:'%Y年%m月%e日 (%a)　%H:%M'|regex_replace:'/0([0-9])月/':' $1月'（日曜は赤、土曜は青）
// 時刻は API（サーバー）のもの
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」

export interface NowInfo {
  y: number
  m: number
  d: number
  h: string
  i: string
  w: number
}

const WEEK = ['日', '月', '火', '水', '木', '金', '土']

export function NowDate({ now }: { now: NowInfo }) {
  const w = WEEK[now.w]
  return (
    <p className="date">
      {`${now.y}年${String(now.m).padStart(2, ' ')}月${String(now.d).padStart(2, ' ')}日 (`}
      {now.w === 0 ? <span style={{ color: '#ff0000' }}>{w}</span> : now.w === 6 ? <span style={{ color: '#0000ff' }}>{w}</span> : w}
      {`)　${now.h}:${now.i}`}
    </p>
  )
}

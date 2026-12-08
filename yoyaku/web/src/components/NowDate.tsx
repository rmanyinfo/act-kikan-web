// 現行 SE0002.tpl・CA0001.tpl・DC0001.tpl などの「今の日時」（p.date）
//   $smarty.now|date_format:'%Y年%m月%e日 (%a)　%H:%M'|regex_replace:'/0([0-9])月/':' $1月'（日曜は赤、土曜は青）
//   DC0001・DC0001_item は日が %d（1 桁の日は前が 0）。zeroDay で切り替える
// 時刻は API（サーバー）のもの
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」「（直前割引予約・予約状況）」

export interface NowInfo {
  y: number
  m: number
  d: number
  h: string
  i: string
  w: number
}

const WEEK = ['日', '月', '火', '水', '木', '金', '土']

/** 日時の文字だけ（p などの中に置く） */
export function NowText({ now, zeroDay = false }: { now: NowInfo; zeroDay?: boolean }) {
  const w = WEEK[now.w]
  return (
    <>
      {`${now.y}年${String(now.m).padStart(2, ' ')}月${String(now.d).padStart(2, zeroDay ? '0' : ' ')}日 (`}
      {now.w === 0 ? <span style={{ color: '#ff0000' }}>{w}</span> : now.w === 6 ? <span style={{ color: '#0000ff' }}>{w}</span> : w}
      {`)　${now.h}:${now.i}`}
    </>
  )
}

export function NowDate({ now, zeroDay = false }: { now: NowInfo; zeroDay?: boolean }) {
  return (
    <p className="date">
      <NowText now={now} zeroDay={zeroDay} />
    </p>
  )
}

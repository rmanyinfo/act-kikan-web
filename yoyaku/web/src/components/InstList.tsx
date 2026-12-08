// 施設のチェックボックスの一覧（現行 SE0001.tpl・FA0001.tpl の con_select の中。2 つの画面で同じ並び・同じ文言）
//   ・施設名は WordPress の説明ページ（/wp/…）へのリンク（新しい窓）
//   ・休館のお知らせ（赤字）も現行の文言のまま
//   ・kind：期限の種類（現行の class。outDateForCenter＝センター（今日から 7 か月）、outDateForMusicHole＝音楽工房ホール（13 か月））
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（空き室・検索）」
import type { ReactNode } from 'react'

export interface Inst {
  cd: string
  label: string
  url: string
}

const i = (cd: string, label: string, url: string): Inst => ({ cd, label, url: `/wp/${url}` })

const CONG: Inst[] = [
  i('03-2001', '21会議室', 'cong21'), i('03-2002', '22会議室', 'cong22'), i('03-2003', '23会議室', 'cong23'),
  i('03-2002/03-2003', '22+23会議室', 'cong22-23'), i('03-3001', '31会議室', 'cong31'), i('03-3002', '32会議室', 'cong32'),
  i('03-4001', '41会議室', 'cong41'), i('03-4002', '43会議室', 'cong43'), i('03-4003', '44会議室', 'cong44'),
  i('03-4005', '45会議室', 'cong45'), i('03-4002/03-4003', '43+44会議室', 'cong43-44'), i('03-5001', '51会議室', 'cong51'),
  i('03-5002', '52会議室', 'cong52'), i('03-5003', '53会議室', 'cong53'), i('03-5004', '54会議室', 'cong54'),
  i('03-5002/03-5003', '52+53会議室', 'cong52-53'), i('03-5003/03-5004', '53+54会議室', 'cong53-54'),
  i('03-5002/03-5003/03-5004', '52+53+54会議室', 'cong52-54'),
]
const MUSIC_HOLE: Inst[] = [i('21-2001', '音楽工房ホール', 'd_hall')]
const MUSIC_ROOM: Inst[] = [
  // 21-2003 → 23音楽セミナー室（room_23）… 21-3008 → 38音楽セミナー室（room_38）
  ...['2003', '2004', '2005', '2006', '2007', '3001', '3002', '3003', '3004', '3005', '3006', '3007', '3008'].map((h) =>
    i(`21-${h}`, `${h[0]}${h[3]}音楽セミナー室`, `room_${h[0]}${h[3]}`),
  ),
]
const KAIGI: Inst[] = [
  i('21-4001', '401会議室', 'room_401'), i('21-4002', '402会議室', 'room_402'), i('21-4003', '403会議室', 'room_403'),
  i('21-4004', '404会議室', 'room_404'), i('21-4005', '405会議室', 'room_405'), i('21-5001', '501会議室', 'room_501'),
  i('21-5002', '51研修交流室', 'room_51'), i('21-5003', '52研修交流室', 'room_52'), i('21-6001', '61研修交流室', 'room_61'),
  i('21-6002', '62研修交流室', 'room_62'),
]
const HALL: Inst[] = [i('02-0004', '大ホール', 'b_hall'), i('01-0001', '中ホール', 'c_hall')]
const BLOCK: Inst[] = [
  i('11-1002', '第1ブロック', 'tenji1'), i('11-1003', '第2ブロック', 'tenji2'), i('11-1004', '第3ブロック', 'tenji3'),
  i('11-1002/11-1003/11-1004', '全ブロック', 'tenji_all'),
]

/** 期限の種類（現行の class） */
export function instKind(cd: string): 'music' | 'center' | 'none' {
  if (cd === '21-2001') return 'music'
  const s = cd.split('-')[0]
  return s === '03' || s === '21' ? 'center' : 'none'
}

function Notice({ children }: { children?: ReactNode }) {
  return (
    <div id="con_conf3">
      <p className="text">
        {children && (
          <>
            <span style={{ color: '#FF4000' }}><b>{children}</b></span>
            <br />
          </>
        )}
      </p>
    </div>
  )
}

export function InstList(props: {
  checked: (cd: string) => boolean
  disabled: (cd: string) => boolean
  onChange: (cd: string, on: boolean) => void
}) {
  const list = (items: Inst[]) => (
    <ul>
      {items.map((it) => (
        <li key={it.cd}>
          <input
            type="checkbox"
            value={it.cd}
            checked={props.checked(it.cd)}
            disabled={props.disabled(it.cd)}
            onChange={(e) => props.onChange(it.cd, e.target.checked)}
          />{' '}
          <a href={it.url} target="_blank" rel="noopener">{it.label}</a>
        </li>
      ))}
    </ul>
  )
  return (
    <>
      <h3>コングレスセンター</h3>
      <Notice>コングレスセンターは施設改修工事のため、2027年12月1日～2029年9月30日は休館となります。</Notice>
      {list(CONG)}
      <h3>研修交流センター</h3>
      <Notice />
      <h4>■音楽工房ホール</h4>
      {list(MUSIC_HOLE)}
      <h4>■音楽セミナー室</h4>
      {list(MUSIC_ROOM)}
      <h4>■会議室・研修交流室</h4>
      {list(KAIGI)}
      <h3>ホール</h3>
      <Notice>大ホール・中ホールは施設改修工事のため、2027年12月1日～2029年9月30日は休館となります。</Notice>
      {list(HALL)}
      <h3>展示イベントホール</h3>
      <Notice>
        展示イベントホールは施設改修工事のため下記の期間は休館となります。
        <br />
        第1､第2ブロック：2027年4月1日から2027年11月30日 <br />
        第3ブロック：2027年4月1日から2028年2月29日
      </Notice>
      {list(BLOCK)}
    </>
  )
}

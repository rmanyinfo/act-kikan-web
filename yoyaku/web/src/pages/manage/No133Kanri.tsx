// No.133〜137 Web管理（職員用）。URL は現行と同じ /manage/、画面は ?act= で切り替える
// 現行：manage/index.php → shared/modules/actions/MN0001〜MN0004、manage/js/login.js・manage.js、css/manage.css・login.css・contact.css
//   No.133 MN0001        ログイン（/manage/）
//   No.134 MN0002        予約一覧・受付休止（?act=MN0002）
//   No.135 MN0002_select 処理選択（?act=MN0002_select&wentymd=…&wenthms=…&wno=…）
//   No.136 MN0003        確定配信（&regs=1）・キャンセル配信（?act=MN0003&…）。キャン中停止（MN0003_stopcan）は処理選択から
//   No.137 MN0004        配信完了（?act=MN0004）
// このファイルは「流れ」（どの画面を出すか・配信の結果を持つ）と、Web管理の画面に共通の外枠・表だけを持つ。
// 現行は MN0004 を POST で出していたので、読み直すと「当画面のリロードは許可されていません。」になる。Web版も同じにする。
// 2026-12-08 ふるやさん依頼「止めてた対応やって」（Web管理 MN0001〜MN0004 を移す）
import { useEffect, useState, type ReactNode } from 'react'
import { useErrorPage } from '../../components/ErrorPage'
import { navigate, useLocation, url } from '../../router'
import type { MnKey, MnResult, MnRow } from './No133Types'
import Mn0001 from './No133Mn0001Login'
import Mn0002 from './No134Mn0002Ichiran'
import Mn0002Select from './No135Mn0002Select'
import Mn0003 from './No136Mn0003Haisin'
import Mn0004 from './No137Mn0004Kanryo'

export default function No133Kanri() {
  const { query } = useLocation()
  const act = query.get('act') ?? ''
  const showErrorPage = useErrorPage()
  const [result, setResult] = useState<MnResult | null>(null)
  const key: MnKey = { wentymd: query.get('wentymd') ?? '', wenthms: query.get('wenthms') ?? '', wno: query.get('wno') ?? '' }

  // MN0004 を読み直した（配信の結果が無い）→ 現行の chkToken の失敗と同じエラー画面
  useEffect(() => {
    if (act === 'MN0004' && !result) showErrorPage('当画面のリロードは許可されていません。')
  }, [act, result, showErrorPage])

  switch (act) {
    case 'MN0002':
      return <Mn0002 />
    case 'MN0002_select':
      return <Mn0002Select k={key} />
    case 'MN0003':
      return (
        <Mn0003 k={key} regs={(query.get('regs') ?? '') !== ''}
          onDone={(r) => {
            setResult(r)
            navigate('/manage/?act=MN0004')
          }} />
      )
    case 'MN0004':
      return result ? <Mn0004 r={result} /> : null
    default:
      return <Mn0001 />
  }
}

/** ログインしていない（API が 401）→ 現行 redirectPage("../manage/") */
export function toLogin(): void {
  navigate('/manage/', true)
}

/**
 * Web管理の画面の外枠（現行の tpl の #header・#container・#footer）
 *   wide：MN0001・MN0002 の作り（container-m・main-m・indent-m、フッターに著作権の画像）。それ以外は container・main・indent
 */
export function MnFrame({ ready, wide, logoClass, children }: { ready: boolean; wide?: boolean; logoClass?: string; children: ReactNode }) {
  const s = wide ? '-m' : ''
  return (
    <div style={{ visibility: ready ? 'visible' : 'hidden' }}>
      <div id="header">
        <h1 className={logoClass}><img width={194} height={52} alt="アクトシティ浜松" src={url('/images/common/img_logo.gif')} /></h1>
      </div>
      <div id={`container${s}`}>
        <div id={`main${s}`}>
          <div className={`indent${s}`}>{children}</div>
        </div>
      </div>
      <div id="footer">
        <div id="footer-info">
          {wide && (
            <div className="copyright">
              <img width={239} height={5} alt="Copyright(C) ACTCITY Hamamatsu. All Rights Reserved" src={url('/images/common/img_footer_copy.gif')} />
            </div>
          )}
        </div>
      </div>
    </div>
  )
}

/** 処理選択・配信・配信完了の表（現行 table.schedule-m。1 件ごとに見出しを付ける） */
export function MnTable({ rows }: { rows: MnRow[] }) {
  return (
    <table id="myTBL" width={740} className="schedule-m">
      <thead>
        <tr>
          <th className="colth3">顧客CD</th>
          <th className="colth4">ステータス</th>
          <th className="colth5">開催日</th>
          <th className="colth6">曜日</th>
          <th className="colth7">時間帯</th>
          <th className="colth8">施設</th>
          <th className="colth9">部屋</th>
        </tr>
      </thead>
      <tbody>
        {rows.map((r) => (
          <tr key={`${r.wentymd}-${r.wenthms}-${r.wno}`}>
            <td className="col3">{r.kokcd}</td>
            <td className="col4" style={r.waribiki ? { color: '#0000ff' } : undefined}>{r.statusName}</td>
            <td className="col5">{r.date}</td>
            <td className="col6">{r.week}</td>
            <td className="col7">{r.apn}</td>
            <td className="col8">{r.part}</td>
            <td className="col9">{r.room}</td>
          </tr>
        ))}
      </tbody>
    </table>
  )
}

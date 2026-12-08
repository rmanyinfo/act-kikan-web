// まだ作っていない画面（空き室情報・検索・申込・予約状況など）の仮の画面
// 移す順は docs/web予約/画面/README.md。作ったら App.tsx の振り分けをその画面に差し替える。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import { Page } from '../components/Layout'
import { usePage } from '../components/usePage'
import { linkProps } from '../router'

const NAMES: Record<string, string> = {
  '/': 'TP0001 空き室情報',
  '/search/': 'SE0001 施設名から検索',
  '/calendar/': 'CA0001 カレンダーから検索',
  '/facility/': 'FA0001 施設名から空き状況検索',
  '/reservation/': 'RV0001 研修交流センターのお申込み',
  '/discount/': 'DC0001 直前割引予約のお申込み',
  '/status/': 'ST0001 予約状況確認／キャンセル',
  '/manage/': 'MN0001 Web管理',
}

export default function Junbi({ path }: { path: string }) {
  const ready = usePage({ title: '準備中' })
  return (
    <Page ready={ready}>
      <div id="contents">
        <div className="inner">
          <h3 className="st_basic">準備中</h3>
          <p>「{NAMES[path] ?? path}」は、Web版ではまだ作っていません。</p>
          <p>
            <a {...linkProps('/login/')}>ログイン</a>　
            <a {...linkProps('/admin/')}>メニュー（ログイン後）</a>　
            <a {...linkProps('/menu/')}>施設予約状況確認のメニュー</a>
          </p>
        </div>
      </div>
    </Page>
  )
}

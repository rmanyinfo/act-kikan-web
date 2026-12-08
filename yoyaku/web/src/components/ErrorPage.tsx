// 現行の dispErrorPage（error_wm.tpl）にあたる画面
// 現行の error_wm.tpl は古い作りの css（common_rwd.css 以前のもの）を前提にしていて、いまの画面とは見た目が違っていた。
// Web版は共通のヘッダー・フッターの中に「エラー」と文言を出す（文言は同じ）。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
import { Page } from './Layout'
import { usePage } from './usePage'

export default function ErrorPage({ message }: { message: string }) {
  const ready = usePage({ title: 'エラー' })
  return (
    <Page ready={ready}>
      <div id="contents">
        <div className="inner">
          <h3 className="st_basic">エラー</h3>
          <p className="notes">{message}</p>
        </div>
      </div>
    </Page>
  )
}

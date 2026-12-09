// 画面を置く場所（先頭のパス）に合わせて、画面の中の住所（リンク・画像・css）を直す。
//   開発（vite の開発サーバー）は「/」、社内テストサーバー NASB は「/yoyaku/」（http://192.168.12.12:8081/yoyaku/。基幹と同じ 8081 の中。2026-12-09 に IP が .31 から変わった）。
//   ビルドのときに YOYAKU_BASE で決める（vite.config.ts の base。import.meta.env.BASE_URL に入る）。
//   画面の中では今までどおり「/login/」「/images/…」の形で書き、ここを通して置き場所の先頭を付ける。
//   API（/api/webyoyaku）は基幹と同じ Laravel の /api なので、置き場所に関係なく「/api」のまま（ここは通さない）。
// 2026-12-09 NASB（テストサーバー）に Web予約を載せる準備（ふるやさん：本番には上げない、NASB はテストサーバー）

/** 置き場所の先頭（末尾の / なし）。開発は ''、NASB は '/yoyaku' */
export const BASE = import.meta.env.BASE_URL.replace(/\/+$/, '')

/** 画面の中の住所（/ で始まるもの）に置き場所の先頭を付ける。//（別のサイト）や http: などはそのまま */
export function url(to: string): string {
  if (!to.startsWith('/') || to.startsWith('//')) return to
  return BASE + to
}

/** ブラウザの住所（pathname）から置き場所の先頭を外して、画面の中の住所（/login/ など）にする */
export function appPath(pathname: string): string {
  if (BASE === '') return pathname
  if (pathname === BASE) return '/'
  return pathname.startsWith(`${BASE}/`) ? pathname.substring(BASE.length) : pathname
}

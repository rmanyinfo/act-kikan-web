import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

// Web予約（利用者向け）の画面。現行 PHP＋Smarty の画面を React で作り直したもの。
// API は基幹と同じ Laravel（kikan/api）の /api/webyoyaku を使う。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
export default defineConfig({
  plugins: [react()],
  // 画面を置く場所の先頭。開発は「/」、社内テストサーバー NASB は「/yoyaku/」（リリース作成で YOYAKU_BASE=/yoyaku/ を渡す）。
  // 画面の中の住所は src/base.ts の url() で先頭を付ける。2026-12-09 NASB（テストサーバー）に Web予約を載せる準備
  base: process.env.YOYAKU_BASE ?? '/',
  define: {
    // ビルドした日時（古い画面が残っていないかを見分けるため。基幹と同じ）
    __BUILD_AT__: JSON.stringify(
      new Date().toLocaleString('ja-JP', { timeZone: 'Asia/Tokyo', hour12: false }),
    ),
  },
  server: {
    host: '127.0.0.1',
    // 基幹の画面（5173）・ほかの作業（5174・5191）とぶつからない番号
    port: 5180,
    strictPort: true,
    proxy: {
      // 画面から /api を呼ぶと Laravel へ中継する（同じオリジン扱いになり、ログインの Cookie がそのまま使える）。
      // 中継先は環境変数 YOYAKU_API で変えられる（既定は基幹と同じ http://127.0.0.1:8000）
      '/api': {
        target: process.env.YOYAKU_API ?? 'http://127.0.0.1:8000',
        changeOrigin: false,
      },
    },
  },
})

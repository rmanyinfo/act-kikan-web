import { defineConfig } from 'vite'
import react from '@vitejs/plugin-react'

export default defineConfig({
  plugins: [react()],
  // ビルドした日時を画面の右下に出す（古い画面が残っているのかをすぐ見分けるため。台帳プロトタイプと同じ）
  define: {
    __BUILD_AT__: JSON.stringify(
      new Date().toLocaleString('ja-JP', { timeZone: 'Asia/Tokyo', hour12: false }),
    ),
  },
  server: {
    host: '127.0.0.1',
    port: 5173,
    // 画面から /api を呼ぶと、Laravel（http://127.0.0.1:8000）へ中継する。
    // 同じオリジン扱いになるので、ログインの Cookie（セッション）がそのまま使える。
    // 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
    proxy: {
      '/api': {
        // 中継先は環境変数 KIKAN_API で変えられる。Apache（8081）で API を動かしているときは
        //   set KIKAN_API=http://127.0.0.1:8081 してから 2_画面を起動.bat（2026-12-03 古屋さん依頼「Apache で動かす形に」）
        target: process.env.KIKAN_API ?? 'http://127.0.0.1:8000',
        changeOrigin: false,
      },
    },
  },
})

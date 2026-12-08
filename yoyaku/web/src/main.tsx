import React from 'react'
import ReactDOM from 'react-dom/client'
import App from './App'

// 見た目は現行の css（index.html で読む common_rwd.css と、画面ごとの *_rwd.css）だけで作る。
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（土台）」
ReactDOM.createRoot(document.getElementById('root')!).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>,
)

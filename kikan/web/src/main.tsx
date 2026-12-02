import React from 'react'
import ReactDOM from 'react-dom/client'
import 'bootstrap/dist/css/bootstrap.min.css'
import './styles/win.css'
// 現行風テーマ（Bootstrap の見た目を現行に寄せる。2026-12-02 古屋さん依頼）
import './styles/win-theme.css'
import App from './App'

ReactDOM.createRoot(document.getElementById('root')!).render(
  <React.StrictMode>
    <App />
  </React.StrictMode>,
)

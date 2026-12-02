// 見た目の比較用：API を架空データで答えてから画面を開く（本物のデータは入れない）
// ?page=menu | no078 | no078sel
// 2026-12-02 古屋さん依頼「グリッドやボタンの見た目を現行に合わせる」

const page = new URLSearchParams(location.search).get('page') || 'menu'

const codes = Array.from({ length: 12 }, (_, i) => ({
  cd: String(i + 1).padStart(2, '0'),
  cdsynm: 'テスト種別',
  nihong: `テスト名称${i + 1}`,
  eisukn: `ﾃｽﾄ${i + 1}`,
  suuji: i % 3 === 0 ? i * 10 : null,
  has_pass: false,
  entymd: 20260401,
  rewymd: 20261201,
}))

const fx = {
  '/auth/me': { loggedIn: true, loginId: '00001', loginName: 'テスト担当' },
  '/master/no078/cdsyu': { rows: [{ cdsyu: 'TEST01', cdsynm: 'テスト種別' }, { cdsyu: 'TEST02', cdsynm: 'テスト種別２' }] },
  '/master/no078/codes': { rows: codes },
}

window.fetch = async (url) => {
  const u = new URL(url, location.origin)
  const p = u.pathname.replace(/^\/api/, '')
  const body = fx[p]
  return new Response(JSON.stringify(body ?? { messages: [{ title: '見本', message: '架空データがありません' }] }), {
    status: body ? 200 : 404,
    headers: { 'Content-Type': 'application/json' },
  })
}

const hash = { menu: '', no078: '#/master/no078', no078sel: '#/master/no078' }[page] ?? ''
history.replaceState(null, '', location.pathname + location.search + hash)
await import('../src/main.tsx')

const wait = (ms) => new Promise((r) => setTimeout(r, ms))
const setSelect = (el, v) => {
  Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype, 'value').set.call(el, v)
  el.dispatchEvent(new Event('change', { bubbles: true }))
}

if (page.startsWith('no078')) {
  await wait(500)
  const s = document.querySelector('#cmbCdsyu')
  if (s) setSelect(s, 'TEST01：テスト種別')
  if (page === 'no078sel') {
    await wait(500)
    const tr = document.querySelectorAll('.kanri-grid tbody tr')[2]
    tr?.dispatchEvent(new MouseEvent('click', { bubbles: true }))
    tr?.dispatchEvent(new MouseEvent('dblclick', { bubbles: true }))
  }
}

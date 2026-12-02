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
  '/master/no079/list': { rows: [{ sisecd: '01', sisenm: 'テスト施設', post: '000-0000', addr1: 'テスト住所', tel: '000-000-0000' }] },
  '/master/no080/combos': { sisetsu: [{ cd: '01', nm: 'テスト施設' }], heyakb: [], timkbn: [], reikbn: [], keicd: [], bihin: [] },
  '/master/no083/combos': {
    syosyb: [{ cd: '1', nm: 'テスト所有' }], daibun: [{ cd: '01', nm: 'テスト大分類', kn: '' }], daichu: [], bihsyb: [],
    bihkbn: [{ cd: '1', nm: 'テスト区分' }, { cd: '9', nm: '' }], tani: [{ cd: '1', nm: '個' }], shisetu: [{ cd: '01', nm: 'テスト施設' }],
  },
  '/master/no084/combos': { daibun: [{ cd: '10', nm: 'テスト大分類', kn: '' }], tani: [{ cd: '1', nm: '個' }], tkigyo: [{ cd: '001', nm: 'テスト企業', fax: '' }] },
  '/yoyaku/no015/combos': { ryu: [{ 留意区分: '01', 留意内容: 'テスト留意' }], tanto: [{ 担当者コード: '00001', 担当者名: 'テスト担当' }] },
  '/yoyaku/no014/combos': { gyo: [], tanto: [], ryu: [], genm: [], jiko: [] },
  '/seikyu/no023/lock': { editName: '' },
  '/seikyu/no023/combos': {
    seisyu: [{ cd: '3', nihong: '３割' }, { cd: '7', nihong: '７割' }, { cd: 'S', nihong: '精算' }],
    nyukoz: [{ cd: '1', nihong: 'テスト口座' }], toriyu: [{ cd: '1', nihong: '未設定' }], azukbn: [], seikbn: ['通常', '還付'],
  },
  '/seikyu/no023/search': {
    kind: 'yoyano', yoyano: '2500018', kokcd: '000001',
    rows: [
      { seisyu: '3', seisyunm: '３割', seikbn: 0, bunkbn: 0, seino: '2500018-01', seikj: 'テスト請求者', gokeis: 50283, seikyb: 20250406, nouki: 20250506, gokein: 50283, nyuymd: 20250422, nyuho: 1, nyusta: 3, syorib: 20250422 },
      { seisyu: '7', seisyunm: '７割', seikbn: 0, bunkbn: 0, seino: '2500018-02', seikj: 'テスト請求者', gokeis: 184637, seikyb: 20260612, nouki: 20260712, gokein: 0, nyuymd: 0, nyuho: 0, nyusta: 0, syorib: 0 },
    ],
    gokei: { seizai: 234920, nouzai: 50283, minyu: 184637 }, mino: true, rirekiAri: false, azukinAri: false,
    yoyaku: { yoyano: '2500018', kokcd: '000001', kokkj: 'テスト顧客', moyonm: 'テスト催物', kounou: '', genm: '', genmri: '', tekiflg: 0, saiji: 2, dankainm: 'イベント済', staymd: 20261001, endymd: 20261001, jikai: 'S', jikainm: '精算', seisaku: true, seikyubiko: 'テスト備考', kakflg: 0, sftng: 0, uchi: { skijyr: 234920, gokeir: 582170, kftng: 582170, sftng: 0 } },
  },
  '/seikyu/no023/detail': {
    yoyano: '2500018', kyotuHash: 'h1', rirekiAri: false,
    yoyaku: { yoyano: '2500018', kokcd: '000001', kokkj: 'テスト顧客', moyonm: 'テスト催物', kounou: '', genm: '', genmri: '', tekiflg: 0, saiji: 2, dankainm: 'イベント済', staymd: 20261001, endymd: 20261001, jikai: 'S', jikainm: '精算', seisaku: true, seikyubiko: 'テスト備考', kakflg: 0, sftng: 0, uchi: { skijyr: 234920, gokeir: 582170, kftng: 582170, sftng: 0 } },
    seikyu: { seisyu: '7', seisyunm: '７割', seikbn: 0, bunkbn: 0, gokeis: 184637, gokein: 0, kanpu: 0, seizan: 184637, seikj: 'テスト請求者', seikn: 'ﾃｽﾄ', seitel: '000-0000', seipst: '000-0000', addr1: 'テスト県', addr2: 'テスト市', addr3: 'テスト町', addr4: '', hakosu: 1, seino: '2500018-02', seikyb: 20260612, nouki: 20260712, gokeir: 234920, seigaku: 50283, kabusk: 0, kongos: 0, azuzan: 0, sftngSei: 0, konkas: 184637, konkak: 0, uchi: { kijuns: 184637, seigaku: 50283, gokeis: 184637 } },
    nyukin: null,
  },
  '/master/no087': {
    rows: [
      { saisyu: 'NYUNO', siyouy: 2026, newno: 3464 },
      { saisyu: 'RYONO', siyouy: 2026, newno: 120 },
      { saisyu: 'YOYANO', siyouy: 2026, newno: 2903 },
      { saisyu: 'SIRENO', siyouy: 2026, newno: 15 },
    ],
    newSiyouy: 2027,
    newNewno: 0,
  },
  '/master/no086/list': { rows: [{ yoybn: 2600001, loginid: 1, loginname: 'テスト担当', entymd: 20261202, enttim: 93015 }] },
  '/master/no085/list': {
    rows: [{ msisecd: '01', msisenm: 'テスト施設', mheyacd: '0101', mheyanm: 'テスト部屋A', msiyouh: 'A', ksisecd: '01', ksisenm: 'テスト施設', kheyacd: '0102', kheyanm: 'テスト部屋B', ksiyouh: 'A' }],
  },
  '/master/no085/combos': {
    sisetsu: [{ cd: '01', nm: 'テスト施設' }],
    heya: [
      { sisecd: '01', heyacd: '0101', heyanm: 'テスト部屋A' },
      { sisecd: '01', heyacd: '0102', heyanm: 'テスト部屋B' },
    ],
  },
  '/master/no076': {
    row: {
      recno: 1, dayymd: 20261202, sichkj: 'テスト市長', sichkn: 'ﾃｽﾄｼﾁｮｳ', zaikj: 'テスト管理者', zaikn: 'ﾃｽﾄｶﾝﾘｼｬ', rijikj: 'テスト代表', rijikn: 'ﾃｽﾄﾀﾞｲﾋｮｳ',
      renkj: 'テスト連絡', renkn: 'ﾃｽﾄﾚﾝﾗｸ', zapost: '000-0000', zaaddr: 'テスト住所', zaitel: '000-000-0000', zaifax: '000-000-0001',
      kinnm1: 'テスト銀行', sitenm1: 'テスト支店', kouzsy1: 0, kouzno1: '0000000', kouzkj1: 'テスト名義', kouzkn1: 'ﾃｽﾄﾒｲｷﾞ',
      saiji1: 1, stanen1: 1, statuk1: 0, saiji2: 2, stanen2: 0, statuk2: 6, keicd1: 1, asta1: 900, aend1: 1200, psta1: 1300, pend1: 1700, nsta1: 1800, nend1: 2100,
      hukugo1: 50, hukugo2: 30, syhzei: 10, zei1: 5, zei2: 8, zei3: 10, zei4: 10, tekib1: 19970401, tekib2: 20140401, tekib3: 20191001, tekib4: 0,
      biko: 'テスト備考', entymd: 20200401, syorib: 20261201, rewymd: 20261201,
    },
  },
}

window.fetch = async (url) => {
  const u = new URL(url, location.origin)
  const p = u.pathname.replace(/^\/api/, '')
  // 架空データの無い読込は空の一覧で答える（画面の形だけ見る）
  const body = fx[p] ?? { rows: [], row: null }
  return new Response(JSON.stringify(body ?? { messages: [{ title: '見本', message: '架空データがありません' }] }), {
    status: 200,
    headers: { 'Content-Type': 'application/json' },
  })
}

const hash = { menu: '', no078: '#/master/no078', no078sel: '#/master/no078', no014: '#/yoyaku/no014', no015: '#/yoyaku/no015', no023: '#/seikyu/no023?yoyano=2500018&seino=2500018-02', sample: '#/sample/codes' }[page] ?? (/^no0\d\d$/.test(page) ? '#/master/' + page : '')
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

// 画面の切り替え：ログインしていなければログイン画面、していれば統合メニュー
// 現行も「ログイン → 統合メニュー」の順で、メニューの「終了」で終わる。
// 2026-12-01 古屋さん依頼『先にWeb版の土台（React＋Laravel、ログイン・メニュー）を作ってください』
import { useEffect, useState } from 'react'
import { ApiError, fetchMe, type LoginUser, type Message } from './api'
import LoginForm from './components/LoginForm'
import MenuForm from './components/MenuForm'
import MessageDialog from './components/MessageDialog'
import SampleCodeList from './pages/Common/SampleCodeList'
import No078CodeMst from './pages/Master/No078CodeMst'
import No075KanriMenu from './pages/Master/No075KanriMenu'
import No076Unyo from './pages/Master/No076Unyo'
import No077Calendar from './pages/Master/No077Calendar'
import No079Shisetu from './pages/Master/No079Shisetu'
import No080Heya from './pages/Master/No080Heya'
import No081Bunkatu from './pages/Master/No081Bunkatu'
import No082Siyoryo from './pages/Master/No082Siyoryo'
import No083Bihin from './pages/Master/No083Bihin'
import No084ZaSS from './pages/Master/No084ZaSS'
import No085Kisei from './pages/Master/No085Kisei'
import No086Dispchk from './pages/Master/No086Dispchk'
import No087SaibanNendo from './pages/Master/No087SaibanNendo'
import No095JyokyoSakusei from './pages/Master/No095JyokyoSakusei'
import No015KokyakuSyokai from './pages/Yoyaku/No015KokyakuSyokai'
import No012YoyakuSyokai from './pages/Yoyaku/No012YoyakuSyokai'
import No013YoyakuHenkoRireki from './pages/Yoyaku/No013YoyakuHenkoRireki'
import No007MemoSyokai from './pages/Yoyaku/No007MemoSyokai'
import No018MitumoriSyokai from './pages/Yoyaku/No018MitumoriSyokai'
import No037SsHacchu from './pages/Yoyaku/No037SsHacchu'
import No019CancelMatiNyuryoku from './pages/Yoyaku/No019CancelMatiNyuryoku'
import No020CancelMatiSyokai from './pages/Yoyaku/No020CancelMatiSyokai'
import No014KokyakuTouroku from './pages/Yoyaku/No014KokyakuTouroku'
import No023SeikyuJoho from './pages/Seikyu/No023SeikyuJoho'
import No005YoyakuDaicyo from './pages/Yoyaku/No005YoyakuDaicyo'
import No008ShisetuYoyaku from './pages/Yoyaku/No008ShisetuYoyaku'
import No016MitumoriSakusei from './pages/Yoyaku/No016MitumoriSakusei'
import No009SSInput from './pages/Yoyaku/No009SSInput'
import No024Sonota from './pages/Kingaku/No024Sonota'
import No029NyukinKakutei from './pages/Kingaku/No029NyukinKakutei'
import No030ShunyuKakutei from './pages/Kingaku/No030ShunyuKakutei'
import No027NyukinIchiran from './pages/Kingaku/No027NyukinIchiran'
import No028MiNyukinIchiran from './pages/Kingaku/No028MiNyukinIchiran'
import No045NyukinzumigakuMisyori from './pages/Kingaku/No045NyukinzumigakuMisyori'
import No046KanpuIchiran from './pages/Kingaku/No046KanpuIchiran'
import No047MiKanpuIchiran from './pages/Kingaku/No047MiKanpuIchiran'
import No048NyukinNikkeiCheck from './pages/Kingaku/No048NyukinNikkeiCheck'
import No049ShunyuNikkeiCheck from './pages/Kingaku/No049ShunyuNikkeiCheck'
import No050ZandakaCheck from './pages/Kingaku/No050ZandakaCheck'
import No051NyukinKakuteiJoho from './pages/Kingaku/No051NyukinKakuteiJoho'
import No052SyunyuKakuteiJoho from './pages/Kingaku/No052SyunyuKakuteiJoho'
import No031IventIchiran from './pages/Ichiran/No031IventIchiran'
import No032YoyakuJokyoIchiran from './pages/Ichiran/No032YoyakuJokyoIchiran'
import No033ShisetuYoyakuJoho from './pages/Ichiran/No033ShisetuYoyakuJoho'
import No035YoyakuAtenaJoho from './pages/Ichiran/No035YoyakuAtenaJoho'
import No053SiyoryoShukei from './pages/Ichiran/No053SiyoryoShukei'
import No061MoyoshiYotei from './pages/Ichiran/No061MoyoshiYotei'
import No059LayoutShiji from './pages/Ichiran/No059LayoutShiji'
import No034Reidanbo from './pages/Ichiran/No034Reidanbo'
import No062CsvData from './pages/Ichiran/No062CsvData'
import No054KadorituSyukeiJoho from './pages/Ichiran/No054KadorituSyukeiJoho'
import No055ShisetuKadoritu from './pages/Ichiran/No055ShisetuKadoritu'
import No056GenmenSochiIchiran from './pages/Ichiran/No056GenmenSochiIchiran'
import No057BihinbetuShiyoZisseki from './pages/Ichiran/No057BihinbetuShiyoZisseki'
import No058RyokinHosyo from './pages/Ichiran/No058RyokinHosyo'
import No044SsNendo from './pages/Ichiran/No044SsNendo'
import No042SsMon from './pages/Ichiran/No042SsMon'
import No041SsDay from './pages/Ichiran/No041SsDay'
import No043SsSum from './pages/Ichiran/No043SsSum'
import No039SsKensaku from './pages/Ichiran/No039SsKensaku'
import No040SsSyunyu from './pages/Ichiran/No040SsSyunyu'
import No060GekkanRiyoYoyaku from './pages/Ichiran/No060GekkanRiyoYoyaku'
import No025SeikyuKensaku from './pages/Seikyu/No025SeikyuKensaku'
import No026SeikyuTaisho from './pages/Seikyu/No026SeikyuTaisho'

/**
 * アドレスの # の部分（画面の切り替えに使う）。「#/yoyaku/no014?kokcd=000123」のように ? の後ろで値も渡せる
 * 2026-12-01 古屋さん依頼「共通部品②」、2026-12-02 「顧客（登録・照会）を作る」で ? の値に対応
 */
function useHash(): [string, URLSearchParams, (h: string) => void] {
  const [hash, setHash] = useState(window.location.hash)
  useEffect(() => {
    const on = () => setHash(window.location.hash)
    window.addEventListener('hashchange', on)
    return () => window.removeEventListener('hashchange', on)
  }, [])
  const [path, query = ''] = hash.split('?')
  return [path, new URLSearchParams(query), (h: string) => { window.location.hash = h }]
}

export default function App() {
  // undefined = 確認中、null = ログインしていない
  const [user, setUser] = useState<LoginUser | null | undefined>(undefined)
  const [messages, setMessages] = useState<Message[]>([])
  const [path, params, setHash] = useHash()

  useEffect(() => {
    fetchMe()
      .then(setUser)
      .catch((e) => {
        setUser(null)
        if (e instanceof ApiError) setMessages(e.messages)
      })
  }, [])

  if (user === undefined) {
    return <div className="p-3 text-muted">読み込み中…</div>
  }

  return (
    <>
      {!user ? (
        <LoginForm onLogin={setUser} />
      ) : path === '#/sample/codes' ? (
        <SampleCodeList user={user} onClose={() => setHash('')} />
      ) : path === '#/master/no078' ? (
        // 見本画面：No.78 コードマスタ メンテナンス（現行はマスタメンテの別メニューから開く。2026-12-01 古屋さん依頼「見本画面」）
        // 「閉じる」でシステム管理メニュー（#/kanri）に戻る（2026-12-01 古屋さん決定）
        <No078CodeMst user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no076' ? (
        // No.76 運用条件マスタ（2026-12-02）。閉じるとシステム管理メニューへ
        <No076Unyo user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no077' ? (
        // No.77 カレンダマスタ（2026-12-02）。閉じるとシステム管理メニューへ
        <No077Calendar user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no079' ? (
        // No.79 施設マスタ（2026-12-02）。閉じるとシステム管理メニューへ
        <No079Shisetu user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no080' ? (
        // No.80 部屋マスタ（2026-12-02）。閉じるとシステム管理メニューへ
        <No080Heya user={user} onNavigate={setHash} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no081' ? (
        // No.81 分割部屋マスタ（2026-12-02）。部屋マスタの「分割部屋設定」から ?sisecd=&heyacd= で開き、閉じると部屋マスタへ
        <No081Bunkatu
          key={(params.get('sisecd') ?? '') + (params.get('heyacd') ?? '')}
          user={user}
          sisecd={params.get('sisecd') ?? ''}
          heyacd={params.get('heyacd') ?? ''}
          onClose={() => setHash(params.get('from') === 'no080' ? '#/master/no080' : '#/kanri')}
        />
      ) : path === '#/master/no082' ? (
        // No.82 使用料金マスタ（2026-12-02）。閉じるとシステム管理メニューへ
        <No082Siyoryo user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no083' ? (
        // No.83 備品マスタ（2026-12-02）。閉じるとシステム管理メニューへ
        <No083Bihin user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no084' ? (
        // No.84 サポートサービス・雑収入（2026-12-02）。閉じるとシステム管理メニューへ
        <No084ZaSS user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no085' ? (
        // No.85「音注意」規制設定（2026-12-02）。閉じるとシステム管理メニューへ
        <No085Kisei user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no086' ? (
        // No.86 編集中メンテナンス（2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」）。閉じるとシステム管理メニューへ
        <No086Dispchk user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no087' ? (
        // No.87 システム採番年度更新（2026-12-02）。閉じるとシステム管理メニューへ
        <No087SaibanNendo user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/master/no095' ? (
        // No.95 予約状況作成処理（現行は管理用の単独のプログラム。メニューには無い）。閉じるとシステム管理メニューへ 2026-12-04
        <No095JyokyoSakusei user={user} onClose={() => setHash('#/kanri')} />
      ) : path === '#/kanri' ? (
        // No.75 システム管理メニュー（統合メニューとは別の画面。2026-12-01 古屋さん決定）
        <No075KanriMenu user={user} onNavigate={setHash} onClose={() => setHash('')} />
      ) : path === '#/yoyaku/no012' ? (
        // No.12 予約照会（2026-12-03 古屋さん依頼「予約の残り No.12 予約照会」）。?kokcd= で顧客コードを渡すと開いたときに読む
        <No012YoyakuSyokai key={params.get('kokcd') ?? ''} user={user} kokcd={params.get('kokcd') ?? ''} onClose={() => setHash('')} />
      ) : path === '#/yoyaku/no013' ? (
        // No.13 予約変更履歴（2026-12-03）。?yoyano= で開ける。No.8 から新しいタブで開いたときは、終了でそのタブを閉じる
        <No013YoyakuHenkoRireki
          key={params.get('yoyano') ?? ''}
          user={user}
          yoyano={params.get('yoyano') ?? ''}
          onClose={() => (window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/yoyaku/no007' ? (
        // No.7 台帳メモ照会（2026-12-03 古屋さん依頼「予約の残り No.6・7 台帳メモ」）。台帳メモ作成（No.6）は「修正」からダイアログで開く
        <No007MemoSyokai user={user} onClose={() => setHash('')} />
      ) : path === '#/yoyaku/no018' ? (
        // No.18 見積照会（2026-12-03 古屋さん依頼「見積 No.18 見積照会」）。?yoybn= か ?mitubn= で開くとすぐ読む。
        // No.12 から新しいタブで開いたときは、閉じるとそのタブを閉じる
        <No018MitumoriSyokai
          key={(params.get('yoybn') ?? '') + (params.get('mitubn') ?? '')}
          user={user}
          yoybn={params.get('yoybn') ?? ''}
          mitubn={params.get('mitubn') ?? ''}
          onClose={() => (window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/yoyaku/no037' ? (
        // No.37 サポートサービス発注（2026-12-04 古屋さん依頼「サポート：No.37 サポートサービス発注」）。?yoyano= で予約を読む。
        // No.39 サポートサービス検索から新しいタブで開いたときは、閉じるとそのタブを閉じる
        <No037SsHacchu
          key={params.get('yoyano') ?? ''}
          user={user}
          yoyano={params.get('yoyano') ?? ''}
          onClose={() => (window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/yoyaku/no038' ? (
        // No.38 サポートサービス見積照会（2026-12-04 古屋さん依頼「サポート：No.38 サポートサービス見積照会」）。
        // 現行はサポートサービス発注（No.37）から予約番号・見積番号を渡して開く。No.18 見積照会の画面を ss で使う
        <No018MitumoriSyokai
          key={'ss' + (params.get('yoybn') ?? '') + (params.get('mitubn') ?? '')}
          user={user}
          ss
          yoybn={params.get('yoybn') ?? ''}
          mitubn={params.get('mitubn') ?? ''}
          onClose={() => (window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/yoyaku/no019' ? (
        // No.19 キャンセル待ち入力（2026-12-03 古屋さん依頼「予約の残り No.19・20 キャンセル待ち」）。?kokcd= で顧客を読む。
        // 顧客照会から開いたときは閉じると顧客照会へ、No.8・No.11 から新しいタブで開いたときはそのタブを閉じる
        <No019CancelMatiNyuryoku
          key={params.get('kokcd') ?? ''}
          user={user}
          kokcd={params.get('kokcd') ?? ''}
          onClose={() => (params.get('from') === 'no015' ? setHash('#/yoyaku/no015') : window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/yoyaku/no020' ? (
        // No.20 キャンセル待ち照会（2026-12-03）。?yoyano= を渡すとすぐ検索する。No.8・No.11 から新しいタブで開いたときは、閉じるとそのタブを閉じる
        <No020CancelMatiSyokai
          key={params.get('yoyano') ?? ''}
          user={user}
          yoyano={params.get('yoyano') ?? ''}
          onClose={() => (window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/yoyaku/no015' ? (
        // No.15 顧客照会（2026-12-02 古屋さん依頼「顧客（登録・照会）を作る」）
        <No015KokyakuSyokai user={user} onNavigate={setHash} onClose={() => setHash('')} />
      ) : path === '#/yoyaku/no014' ? (
        // No.14 顧客登録（詳細表示まで）。顧客照会からは ?kokcd= で顧客CDを受け取り、閉じると顧客照会に戻る
        <No014KokyakuTouroku
          key={params.get('kokcd') ?? ''}
          user={user}
          kokcd={params.get('kokcd') ?? ''}
          onNavigate={setHash}
          onClose={() => setHash(params.get('from') === 'no015' ? '#/yoyaku/no015' : '')}
        />
      ) : path === '#/yoyaku/no005' ? (
        // No.5 予約台帳。メニューから ?kbn=区分（1〜5）&date=yyyy/MM/dd で開く（現行 CallDaicyo）。2026-12-04 古屋さん依頼「台帳も作って」
        <No005YoyakuDaicyo
          key={(params.get('kbn') ?? '') + (params.get('date') ?? '')}
          user={user}
          kbn={params.get('kbn') ?? '1'}
          date={params.get('date') ?? ''}
          onClose={() => setHash('')}
        />
      ) : path === '#/yoyaku/no008' ? (
        // No.8 施設予約。区切り1（表示）。?yoyano= か ?kokcd= で開ける（2026-12-03 古屋さん依頼）
        <No008ShisetuYoyaku
          key={(params.get('yoyano') ?? '') + (params.get('kokcd') ?? '')}
          user={user}
          yoyano={params.get('yoyano') ?? ''}
          kokcd={params.get('kokcd') ?? ''}
          // 顧客照会（No.15）の「施設予約」から開いたときは顧客照会に戻る（現行 gfrmSyokai）2026-12-04
          // 2026-12-04：別の画面から新しいタブで開いたとき（現行 Process.Start）は、閉じるとそのタブを閉じる
          onClose={() => (params.get('from') === 'no015' ? setHash('#/yoyaku/no015') : window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/yoyaku/no009' ? (
        // No.9 サポートサービス入力。?yoyano= で開ける（現行は Act.SS.Input.FormSSInputStart.exe でも単独で開ける）
        // 2026-12-03 古屋さん依頼「予約の残り No.9 サポートサービス入力」
        <No009SSInput key={params.get('yoyano') ?? ''} yoyano={params.get('yoyano') ?? ''} onClose={() => (window.opener ? window.close() : setHash(''))} />
      ) : path === '#/yoyaku/no016' ? (
        // No.16 見積のみ登録。?yoyano= か ?kokcd= で開ける（2026-12-03 古屋さん依頼「見積：No.8「見積作成」・No.16 見積のみ登録（予約の残り）」）
        <No016MitumoriSakusei
          key={(params.get('yoyano') ?? '') + (params.get('kokcd') ?? '')}
          user={user}
          yoyano={params.get('yoyano') ?? ''}
          kokcd={params.get('kokcd') ?? ''}
          // 2026-12-04：別の画面から新しいタブで開いたとき（現行 Process.Start）は、閉じるとそのタブを閉じる
          onClose={() => (window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/seikyu/no023' ? (
        // No.23 請求情報（料金情報）。区切り1（表示）。?yoyano= か ?seino=1234567-01 で開ける。顧客登録から開いたときは閉じると顧客登録に戻る
        // 2026-12-02 古屋さん依頼「No.23 請求情報 区切り1（表示）」
        <No023SeikyuJoho
          key={(params.get('yoyano') ?? '') + (params.get('seino') ?? '')}
          user={user}
          yoyano={params.get('yoyano') ?? ''}
          seino={params.get('seino') ?? ''}
          onClose={() =>
            // No.25・26 から新しいタブで開いたときは、閉じるとそのタブを閉じる（2026-12-04）
            (['no025', 'no026'].includes(params.get('from') ?? '') && window.opener
              ? window.close()
              : // 2026-12-04：顧客登録から新しいタブで開いたとき（現行 Process.Start）は、閉じるとそのタブを閉じる
                params.get('from') === 'no014' && window.opener
                ? window.close()
                : setHash(params.get('from') === 'no014' ? `#/yoyaku/no014?kokcd=${params.get('kokcd') ?? ''}&from=no015` : ''))
          }
        />
      ) : path === '#/seikyu/no025' ? (
        // No.25 請求データ検索・No.26 請求対象検索（2026-12-04 古屋さん依頼「お金：No.25・26 検索」）
        <No025SeikyuKensaku onClose={() => setHash('')} />
      ) : path === '#/seikyu/no026' ? (
        <No026SeikyuTaisho onClose={() => setHash('')} />
      ) : path === '#/kingaku/no024' ? (
        // No.24 その他使用料（2026-12-03 古屋さん依頼「お金：No.24 その他使用料」）
        <No024Sonota onClose={() => setHash('')} />
      ) : path === '#/kingaku/no029' ? (
        // No.29 入金確定（2026-12-04 古屋さん依頼「お金：No.29 入金確定」）
        <No029NyukinKakutei
          nyuymd={params.get('nyuymd') ?? undefined}
          nyukak={params.get('nyukak') ?? undefined}
          onClose={() => (window.opener ? window.close() : setHash(''))}
        />
      ) : path === '#/kingaku/no030' ? (
        // No.30 収入確定（2026-12-04 古屋さん依頼「お金：No.30 収入確定」）
        <No030ShunyuKakutei shori={params.get('shori') ?? undefined} onClose={() => (window.opener ? window.close() : setHash(''))} />
      ) : path === '#/kingaku/no027' ? (
        // No.27 入金一覧表（2026-12-04 古屋さん依頼「お金：No.27 入金一覧表」）
        <No027NyukinIchiran user={user} onClose={() => setHash('')} />
      ) : path === '#/kingaku/no028' ? (
        // No.28 未入金一覧表（2026-12-04 古屋さん依頼「お金：No.28 未入金一覧表」）
        <No028MiNyukinIchiran user={user} onClose={() => setHash('')} />
      ) : path === '#/kingaku/no045' ? (
        // No.45 入金済額未処理一覧（2026-12-04 古屋さん依頼「お金：No.45 入金済額未処理一覧」）
        <No045NyukinzumigakuMisyori user={user} onClose={() => setHash('')} />
      ) : path === '#/kingaku/no046' ? (
        // No.46 還付一覧表（2026-12-04 古屋さん依頼「お金：No.46 還付一覧表」）
        <No046KanpuIchiran user={user} onClose={() => setHash('')} />
      ) : path === '#/kingaku/no047' ? (
        // No.47 未還付一覧表（2026-12-04 古屋さん依頼「お金：No.47 未還付一覧表」）
        <No047MiKanpuIchiran user={user} onClose={() => setHash('')} />
      ) : path === '#/kingaku/no048' ? (
        // No.48 入金日計表チェック（2026-12-04 古屋さん依頼「お金：No.48 入金日計表チェック」）
        <No048NyukinNikkeiCheck onClose={() => setHash('')} />
      ) : path === '#/kingaku/no049' ? (
        // No.49 収入日計表チェック（2026-12-04 古屋さん依頼「お金：No.49 収入日計表チェック」）
        <No049ShunyuNikkeiCheck onClose={() => setHash('')} />
      ) : path === '#/kingaku/no050' ? (
        // No.50 残高チェック表（2026-12-04 古屋さん依頼「お金：No.50 残高チェック表」）
        <No050ZandakaCheck onClose={() => setHash('')} />
      ) : path === '#/kingaku/no051' ? (
        // No.51 入金確定情報（2026-12-04 古屋さん依頼「お金：No.51 入金確定情報」）
        <No051NyukinKakuteiJoho user={user} onClose={() => setHash('')} />
      ) : path === '#/kingaku/no052' ? (
        // No.52 収入確定情報（2026-12-04 古屋さん依頼「お金：No.52 収入確定情報」）
        <No052SyunyuKakuteiJoho user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no031' ? (
        // No.31 イベント一覧表（2026-12-04 古屋さん依頼「一覧：No.31 イベント一覧表」）
        <No031IventIchiran user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no032' ? (
        // No.32 予約状況一覧表（2026-12-04 古屋さん依頼「一覧：No.32 予約状況一覧表」）
        <No032YoyakuJokyoIchiran user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no033' ? (
        // No.33 施設予約情報（2026-12-04 古屋さん依頼「一覧：No.33 施設予約情報」）
        <No033ShisetuYoyakuJoho user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no035' ? (
        // No.35 予約宛名情報（2026-12-04 古屋さん依頼「一覧：No.35 予約宛名情報」）
        <No035YoyakuAtenaJoho user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no053' ? (
        // No.53 施設使用料集計表（2026-12-04 古屋さん依頼「集計：No.53 施設使用料集計表」）
        <No053SiyoryoShukei user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no061' ? (
        // No.61 催物予定表（技術用）（2026-12-04 古屋さん依頼「集計：No.61 催物予定表（技術用）」）
        <No061MoyoshiYotei user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no059' ? (
        // No.59 レイアウト指示書（2026-12-04 古屋さん依頼「集計：No.59 レイアウト指示書」）
        <No059LayoutShiji user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no034' ? (
        // No.34 Aゾーン冷暖房指示書（2026-12-04 古屋さん依頼「集計：No.34 Aゾーン冷暖房指示書」）
        <No034Reidanbo user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no062' ? (
        // No.62 データ抽出（CSV出力）（2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」）
        <No062CsvData user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no054' ? (
        // No.54 施設別稼働率集計情報（2026-12-04 古屋さん依頼「集計：No.54 施設別稼働率集計情報」）
        <No054KadorituSyukeiJoho user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no055' ? (
        // No.55 部屋別稼働率集計情報（2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」）
        <No055ShisetuKadoritu user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no056' ? (
        // No.56 減免措置一覧表（2026-12-04 古屋さん依頼「集計：No.56 減免措置一覧表」）
        <No056GenmenSochiIchiran user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no057' ? (
        // No.57 備品別使用実績一覧表（2026-12-04 古屋さん依頼「集計：No.57 備品別使用実績一覧表」）
        <No057BihinbetuShiyoZisseki user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no058' ? (
        // No.58 補償金請求明細（2026-12-04 古屋さん依頼「一覧：No.58 補償金請求明細」）
        <No058RyokinHosyo user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no042' ? (
        // No.42 提携企業別月間集計（2026-12-04 古屋さん依頼「サポート：No.42 提携企業別月間集計」）
        <No042SsMon user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no041' ? (
        // No.41 日別サービス提供一覧（2026-12-04 古屋さん依頼「サポート：No.41 日別サービス提供一覧」）
        <No041SsDay user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no039' ? (
        // No.39 サポートサービス検索（2026-12-04 古屋さん依頼「サポート：No.39 サポートサービス検索」）
        <No039SsKensaku user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no040' ? (
        // No.40 サポートサービス収入確定・支払（2026-12-04 古屋さん依頼「サポート：No.40 サポートサービス収入確定・支払」）
        <No040SsSyunyu onClose={() => setHash('')} />
      ) : path === '#/ichiran/no043' ? (
        // No.43 サポートサービス実績集計（2026-12-04 古屋さん依頼「サポート：No.43 サポートサービス実績集計」）
        <No043SsSum user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no044' ? (
        // No.44 年度別実績一覧（2026-12-04 古屋さん依頼「サポート：No.44 年度別実績一覧」）
        <No044SsNendo user={user} onClose={() => setHash('')} />
      ) : path === '#/ichiran/no060' ? (
        // No.60 月間利用予定表（2026-12-04 古屋さん依頼「一覧：No.60 月間利用予定表」）
        <No060GekkanRiyoYoyaku user={user} onClose={() => setHash('')} />
      ) : (
        <MenuForm user={user} onLogout={() => setUser(null)} onNavigate={setHash} />
      )}
      <MessageDialog messages={messages} onClose={setMessages} />
    </>
  )
}

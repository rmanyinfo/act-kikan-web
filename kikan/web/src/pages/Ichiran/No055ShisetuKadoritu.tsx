// No.55 部屋別稼働率集計情報（現行 Act.Zuizi.ShisetuKadoritu の FormShisetuKadoritu「部屋別施設稼働率」。管理帳票 FormKanri）
//
// 現行のまま再現したもの：
//   ・開いたときは 0 件。年度のコンボは m_calendar の年度。起動時の年度は「月の略称 <= "3"」なら去年（1〜3月と10〜12月は去年。No.54 と同じ。確認事項 72）
//   ・「本予約、イベント済み」／「全て」、「通常(平日、土日祝)」／「平日」／「土日祝」／「土」／「日」／「祝」を選んで「表示」
//   ・集計の間は「集計処理中...」。0 件は「該当データがありません」。区分の 2 列（利用可能数・利用実数）は「#,0」。見出しのクリックで並べ替えない
//   ・帳票テンプレートの選択は見えない（現行 cmbExcel.Visible = False）。出力は 印刷・Excel書出・PDF書出・CSV書出
//   ・帳票はいつも「部屋別施設稼働率.xlsx」（現行 OutPutButtons）。部屋ごとに 12 か月を横に並べる（日→区分の順に 4 ページ）
// 2026-12-04 古屋さん依頼「集計：No.55 部屋別稼働率集計情報」
import type { LoginUser } from '../../api'
import No054_055Kadoritu from './No054_055Kadoritu'

/** 「#,0」にする列（関数の外に置き、描くたびに新しい配列にしない） */
const COMMA = ['利用可能数（区分）', '利用実数（区分）']

export default function No055ShisetuKadoritu({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  return (
    <No054_055Kadoritu
      title="部屋別施設稼働率"
      api="/ichiran/no055"
      program="Act.Zuizi.ShisetuKadoritu"
      comma={COMMA}
      fixedName="部屋別施設稼働率"
      user={user}
      onClose={onClose}
    />
  )
}

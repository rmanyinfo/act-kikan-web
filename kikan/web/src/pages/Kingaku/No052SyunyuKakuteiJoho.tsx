// No.52 収入確定情報（現行 Act.Zuizi.SyunyuKakuteiJoho の FormSyunyuKakuteiJoho）
//   上：収入確定期間（使用終了日・確定済）、下：チェック期間（使用終了日）。チェック出力はチェック期間の日ごと（f_seikyu_readnikkei）
// 2026-12-04 古屋さん依頼「お金：No.52 収入確定情報」
import type { LoginUser } from '../../api'
import KakuteiJoho from './No051_052KakuteiJoho'

export default function No052SyunyuKakuteiJoho({ user, onClose }: { user?: LoginUser; onClose: () => void }) {
  return (
    <KakuteiJoho
      user={user}
      onClose={onClose}
      title="収入確定情報"
      outTitle="収入情報"
      api="/kingaku/no052"
      program="Act.Zuizi.SyunyuKakuteiJoho"
      label1="収入確定期間："
      label2="チェック期間："
      checkKind={2}
    />
  )
}

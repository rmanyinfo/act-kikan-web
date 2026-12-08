import json, sys
d = json.load(open('items.json', encoding='utf-8'))
out = sys.argv[1]
head = '''// 備品入力（No.114〜122）の 9 種の表。現行 shared/modules/Smarty/templates/RV0003_item_*.tpl の
// <table class="detail-item"> の中（見出しの行を除く）を、そのまま木（[タグ, 属性, ...子]）に写したもの。
// 手で直さず、作り直すときは tools/webyoyaku_bihin の mkitems.py → mkts.py で現行のテンプレートから作る。
//   name：項目名（現行の name="項目[日][部屋][区分]" の「項目」）
//   data-ck：戻ってきたときにチェックを付ける元の項目（現行の {if $smarty.post.reg_○○}checked）。dset は damp を見ている（現行のまま）
//   data-hide：現行の {if not reg_○○}style="display:none;"、data-hide2：wmic==必要・wlmic>=1・supply==あり
//   data-dis：現行の {if not reg_○○}disabled（その他ご要望）
//   option の data-tbl：現行の $TBL_TARGET などの選択肢、data-range・data-unit：{section} の 1〜n と単位
//   HTML のコメントで消してあった行（映像設備セットD など）は入れていない（画面に出ていなかったため）
// 2026-12-08 ふるやさん了承「Web予約を React+TS で作り直す（研修交流センター申込）」
/* eslint-disable */
export type Node = string | [string, Record<string, string>, ...Node[]]

export interface ItemForm {
  rows: Node[]
  notice: string[]
  intro: string[]
}

export const ITEM_FORMS: Record<string, ItemForm> = '''
open(out, 'w', encoding='utf-8', newline='\n').write(head + json.dumps(d, ensure_ascii=False, indent=1) + '\n')

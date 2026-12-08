# 備品入力の表（No114BihinForms.ts）を作り直す道具

現行の `htdocs_responsive/shared/modules/Smarty/templates/RV0003_item_*.tpl`（9 種）から、
画面 `yoyaku/web/src/pages/reservation/No114BihinForms.ts` を作る。手で直した所が消えるので、表を直すときは現行のテンプレートを直してから作り直す。

```
python mkitems.py items.json
python mkts.py ../../yoyaku/web/src/pages/reservation/No114BihinForms.ts
```

- mkitems.py：テンプレートの `<table class="detail-item">` の中を木（[タグ, 属性, ...子]）にして items.json に書く。
  Smarty の `{if reg_○○}checked` は `data-ck`、`style="display:none"` の条件は `data-hide`・`data-hide2` に置き換える。
  HTML のコメントで消してある行は入れない（画面に出ていなかったため）。
- mkts.py：items.json を TypeScript にする。
- テンプレートの場所（SRC）は mkitems.py の先頭に書いてある。

2026-12-08 研修交流センター申込（No.110〜124）の作り直しで作った。items.json は作業用（コミットしない）。

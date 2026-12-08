// 備品入力（No.114〜122）の 9 種の表。現行 shared/modules/Smarty/templates/RV0003_item_*.tpl の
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

export const ITEM_FORMS: Record<string, ItemForm> = {
 "23_27": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "input",
      {
       "name": "food",
       "type": "hidden",
       "value": "なし"
      }
     ],
     " ",
     [
      "select",
      {
       "class": "food",
       "disabled": "disabled"
      },
      [
       "option",
       {
        "value": "なし"
       },
       "なし"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isfcnt",
       "name": "isfcnt",
       "data-ck": "isfcnt"
      }
     ],
     "譜面台…100円 ",
     [
      "select",
      {
       "class": "fcnt",
       "name": "fcnt",
       "data-hide": "isfcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "syn",
        "name": "syn",
        "data-ck": "syn"
       }
      ],
      "シンセサイザー（アンプ付）…1,560円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mixer",
        "name": "mixer",
        "data-ck": "mixer"
       }
      ],
      "ミキサー…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ismcnt",
        "name": "ismcnt",
        "data-ck": "ismcnt"
       }
      ],
      "マイクロホン…1,040円 ※音声出力には移動アンプが必要になります。 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mamp",
       "name": "mamp",
       "data-ck": "mamp"
      }
     ],
     " 移動アンプ…520円 ",
     [
      "select",
      {
       "class": "mampcnt",
       "name": "mampcnt",
       "data-hide": "mampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "dset",
        "name": "dset",
        "data-ck": "damp"
       }
      ],
      " ドラムセット…1,040円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "gamp",
       "name": "gamp",
       "data-ck": "gamp"
      }
     ],
     " ギターアンプ…520円 ",
     [
      "select",
      {
       "class": "gampcnt",
       "name": "gampcnt",
       "data-hide": "gampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "bamp",
       "name": "bamp",
       "data-ck": "bamp"
      }
     ],
     " ベースアンプ…520円 ",
     [
      "select",
      {
       "class": "bampcnt",
       "name": "bampcnt",
       "data-hide": "bampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "cellochair",
       "name": "cellochair",
       "data-ck": "cellochair"
      }
     ],
     " チェロいす…100円 ",
     [
      "select",
      {
       "class": "cellochaircnt",
       "name": "cellochaircnt",
       "data-hide": "cellochair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-11",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mdcdplayer",
       "name": "mdcdplayer",
       "data-ck": "mdcdplayer"
      }
     ],
     " ＭＤＣＤプレーヤー…0円 ",
     [
      "select",
      {
       "class": "mdcdplayercnt",
       "name": "mdcdplayercnt",
       "data-hide": "mdcdplayer"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 壁掛ホワイトボード1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※飲食不可（楽器の状態維持のためご協力をお願いいたします。）",
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "24_25": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "input",
      {
       "name": "food",
       "type": "hidden",
       "value": "なし"
      }
     ],
     " ",
     [
      "select",
      {
       "class": "food",
       "disabled": "disabled"
      },
      [
       "option",
       {
        "value": "なし"
       },
       "なし"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isfcnt",
       "name": "isfcnt",
       "data-ck": "isfcnt"
      }
     ],
     "譜面台…100円 ",
     [
      "select",
      {
       "class": "fcnt",
       "name": "fcnt",
       "data-hide": "isfcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "syn",
        "name": "syn",
        "data-ck": "syn"
       }
      ],
      " シンセサイザー（アンプ付）…1,560円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mixer",
        "name": "mixer",
        "data-ck": "mixer"
       }
      ],
      " ミキサー…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ismcnt",
        "name": "ismcnt",
        "data-ck": "ismcnt"
       }
      ],
      " マイクロホン…1,040円 ※音声出力には移動アンプが必要になります。 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mamp",
       "name": "mamp",
       "data-ck": "mamp"
      }
     ],
     " 移動アンプ…520円 ",
     [
      "select",
      {
       "class": "mampcnt",
       "name": "mampcnt",
       "data-hide": "mampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "uppiano",
        "name": "uppiano",
        "data-ck": "uppiano"
       }
      ],
      "アップライトピアノ…1,040円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "cellochair",
       "name": "cellochair",
       "data-ck": "cellochair"
      }
     ],
     " チェロいす…100円 ",
     [
      "select",
      {
       "class": "cellochaircnt",
       "name": "cellochaircnt",
       "data-hide": "cellochair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-11",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mdcdplayer",
       "name": "mdcdplayer",
       "data-ck": "mdcdplayer"
      }
     ],
     " ＭＤＣＤプレーヤー…0円 ",
     [
      "select",
      {
       "class": "mdcdplayercnt",
       "name": "mdcdplayercnt",
       "data-hide": "mdcdplayer"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 壁掛ホワイトボード1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※飲食不可（楽器の状態維持のためご協力をお願いいたします。）",
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "26": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "select",
      {
       "class": "food",
       "name": "food"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(ゴミのお持ち帰りにご協力ください。)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isfcnt",
       "name": "isfcnt",
       "data-ck": "isfcnt"
      }
     ],
     "譜面台…100円 ",
     [
      "select",
      {
       "class": "fcnt",
       "name": "fcnt",
       "data-hide": "isfcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "syn",
        "name": "syn",
        "data-ck": "syn"
       }
      ],
      "シンセサイザー（アンプ付）…1,560円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mixer",
        "name": "mixer",
        "data-ck": "mixer"
       }
      ],
      "ミキサー…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ismcnt",
        "name": "ismcnt",
        "data-ck": "ismcnt"
       }
      ],
      "マイクロホン…1,040円 ※音声出力には移動アンプが必要になります。 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mamp",
       "name": "mamp",
       "data-ck": "mamp"
      }
     ],
     " 移動アンプ…520円 ",
     [
      "select",
      {
       "class": "mampcnt",
       "name": "mampcnt",
       "data-hide": "mampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "cellochair",
       "name": "cellochair",
       "data-ck": "cellochair"
      }
     ],
     " チェロいす…100円 ",
     [
      "select",
      {
       "class": "cellochaircnt",
       "name": "cellochaircnt",
       "data-hide": "cellochair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-11",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mdcdplayer",
       "name": "mdcdplayer",
       "data-ck": "mdcdplayer"
      }
     ],
     " ＭＤＣＤプレーヤー…0円 ",
     [
      "select",
      {
       "class": "mdcdplayercnt",
       "name": "mdcdplayercnt",
       "data-hide": "mdcdplayer"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 壁掛ホワイトボード1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "31-35": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "input",
      {
       "name": "food",
       "type": "hidden",
       "value": "なし"
      }
     ],
     " ",
     [
      "select",
      {
       "class": "food",
       "disabled": "disabled"
      },
      [
       "option",
       {
        "value": "なし"
       },
       "なし"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isfcnt",
       "name": "isfcnt",
       "data-ck": "isfcnt"
      }
     ],
     "譜面台…100円 ",
     [
      "select",
      {
       "class": "fcnt",
       "name": "fcnt",
       "data-hide": "isfcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "syn",
        "name": "syn",
        "data-ck": "syn"
       }
      ],
      "シンセサイザー（アンプ付）…1,560円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mixer",
        "name": "mixer",
        "data-ck": "mixer"
       }
      ],
      "ミキサー…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ismcnt",
        "name": "ismcnt",
        "data-ck": "ismcnt"
       }
      ],
      " マイクロホン…1,040円 ※音声出力には移動アンプが必要になります。 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mamp",
       "name": "mamp",
       "data-ck": "mamp"
      }
     ],
     " 移動アンプ…520円 ",
     [
      "select",
      {
       "class": "mampcnt",
       "name": "mampcnt",
       "data-hide": "mampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "gdpiano",
        "name": "gdpiano",
        "data-ck": "gdpiano"
       }
      ],
      "グランドピアノ…4,240円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "cellochair",
       "name": "cellochair",
       "data-ck": "cellochair"
      }
     ],
     " チェロいす…100円 ",
     [
      "select",
      {
       "class": "cellochaircnt",
       "name": "cellochaircnt",
       "data-hide": "cellochair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-11",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mdcdplayer",
       "name": "mdcdplayer",
       "data-ck": "mdcdplayer"
      }
     ],
     " ＭＤＣＤプレーヤー…0円 ",
     [
      "select",
      {
       "class": "mdcdplayercnt",
       "name": "mdcdplayercnt",
       "data-hide": "mdcdplayer"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 移動用ホワイトボード1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※ 飲食不可（楽器の状態維持のためご協力をお願いいたします。）",
   "※ 共有備品のため貸出しできない場合がございます。",
   "※ 備品の料金は１区分あたりの単価です。",
   "※ 延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "36_37": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "select",
      {
       "class": "food",
       "name": "food"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(ゴミのお持ち帰りにご協力ください。)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isfcnt",
       "name": "isfcnt",
       "data-ck": "isfcnt"
      }
     ],
     "譜面台…100円 ",
     [
      "select",
      {
       "class": "fcnt",
       "name": "fcnt",
       "data-hide": "isfcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "syn",
        "name": "syn",
        "data-ck": "syn"
       }
      ],
      "シンセサイザー（アンプ付）…1,560円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mixer",
        "name": "mixer",
        "data-ck": "mixer"
       }
      ],
      "ミキサー…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ismcnt",
        "name": "ismcnt",
        "data-ck": "ismcnt"
       }
      ],
      "マイクロホン…1,040円 音声出力には移動アンプが必要になります。 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mamp",
       "name": "mamp",
       "data-ck": "mamp"
      }
     ],
     " 移動アンプ…520円 ",
     [
      "select",
      {
       "class": "mampcnt",
       "name": "mampcnt",
       "data-hide": "mampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isetc_sp",
       "name": "isetc",
       "data-ck": "isetc"
      }
     ],
     "映像設備セットC（小型プロジェクター、移動用スクリーン）…4,240円 ",
     [
      "div",
      {
       "data-hide": "isetc"
      },
      [
       "p",
       {
        "style": "margin: 10px;"
       },
       " DVDプレーヤー ",
       [
        "select",
        {
         "class": "dvd",
         "name": "dvd"
        },
        [
         "option",
         {
          "data-tbl": "tbl_need"
         }
        ]
       ],
       "…0円 "
      ],
      " ",
      [
       "span",
       {},
       "ケーブルはHDMIまたはD-subのご用意になります。",
       [
        "br",
        {}
       ],
       "その他のケーブルが必要な場合はお持ち込みください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mscreen",
        "name": "mscreen",
        "data-ck": "mscreen"
       }
      ],
      "移動用スクリーン…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "ispanel",
       "name": "ispanel",
       "data-ck": "ispanel"
      }
     ],
     "展示パネル…200円 ",
     [
      "select",
      {
       "class": "panel",
       "name": "panel",
       "data-hide": "ispanel"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-15",
        "data-unit": "枚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ispointer",
        "name": "ispointer",
        "data-ck": "ispointer"
       }
      ],
      "レーザーポインター(赤)…310円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "cellochair",
       "name": "cellochair",
       "data-ck": "cellochair"
      }
     ],
     " チェロいす…100円 ",
     [
      "select",
      {
       "class": "cellochaircnt",
       "name": "cellochaircnt",
       "data-hide": "cellochair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-11",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mdcdplayer",
       "name": "mdcdplayer",
       "data-ck": "mdcdplayer"
      }
     ],
     " ＭＤＣＤプレーヤー…0円 ",
     [
      "select",
      {
       "class": "mdcdplayercnt",
       "name": "mdcdplayercnt",
       "data-hide": "mdcdplayer"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 移動用ホワイトボード1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "お持込機材"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp",
        "name": "comp",
        "data-ck": "comp"
       }
      ],
      "パソコン（音声出力あり） "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp_nosp",
        "name": "comp_no",
        "data-ck": "comp_no"
       }
      ],
      " パソコン（音声出力なし） "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "project",
        "name": "project",
        "data-ck": "project"
       }
      ],
      "プロジェクター ",
      [
       "span",
       {
        "class": "blue",
        "data-hide": "project"
       },
       "映像再生装置と接続するケーブルもご用意ください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "screen",
        "name": "screen",
        "data-ck": "screen"
       }
      ],
      "スクリーン "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "38": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "select",
      {
       "class": "food",
       "name": "food"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(ゴミのお持ち帰りにご協力ください。)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isfcnt",
       "name": "isfcnt",
       "data-ck": "isfcnt"
      }
     ],
     "譜面台…100円 ",
     [
      "select",
      {
       "class": "fcnt",
       "name": "fcnt",
       "data-hide": "isfcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "syn",
        "name": "syn",
        "data-ck": "syn"
       }
      ],
      "シンセサイザー（アンプ付）…1,560円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mixer",
        "name": "mixer",
        "data-ck": "mixer"
       }
      ],
      "ミキサー…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ismcnt",
        "name": "ismcnt",
        "data-ck": "ismcnt"
       }
      ],
      "マイクロホン…1,040円 ※音声出力には移動アンプが必要になります。 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mamp",
       "name": "mamp",
       "data-ck": "mamp"
      }
     ],
     " 移動アンプ…520円 ",
     [
      "select",
      {
       "class": "mampcnt",
       "name": "mampcnt",
       "data-hide": "mampcnt"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "cellochair",
       "name": "cellochair",
       "data-ck": "cellochair"
      }
     ],
     " チェロいす…100円 ",
     [
      "select",
      {
       "class": "cellochaircnt",
       "name": "cellochaircnt",
       "data-hide": "cellochair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-11",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mdcdplayer",
       "name": "mdcdplayer",
       "data-ck": "mdcdplayer"
      }
     ],
     " ＭＤＣＤプレーヤー…0円 ",
     [
      "select",
      {
       "class": "mdcdplayercnt",
       "name": "mdcdplayercnt",
       "data-hide": "mdcdplayer"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 移動用ホワイトボード1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "41_42_51_52": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "input",
      {
       "name": "food",
       "type": "hidden",
       "value": "なし"
      }
     ],
     " ",
     [
      "select",
      {
       "class": "food",
       "name": "food"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(ゴミのお持ち帰りにご協力ください。)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isstc",
       "name": "isstc",
       "data-ck": "isstc"
      }
     ],
     "音響設備セットＣ（スピーカー、ＣＤ、ＭＤ、有線マイク１本）…1,570円 ",
     [
      "div",
      {
       "class": "box_inner",
       "data-hide": "isstc"
      },
      [
       "div",
       {
        "class": "box_in"
       },
       " 有線マイク ",
       [
        "select",
        {
         "class": "wmic",
         "name": "wmic"
        },
        [
         "option",
         {
          "data-tbl": "tbl_need"
         }
        ]
       ],
       " ",
       [
        "span",
        {
         "class": "mikecable",
         "data-hide2": "wmic==必要"
        },
        " マイクケーブル ",
        [
         "select",
         {
          "class": "cable",
          "name": "cable"
         },
         [
          "option",
          {
           "data-tbl": "tbl_cable"
          }
         ]
        ]
       ]
      ],
      " ",
      [
       "div",
       {
        "class": "box_in"
       },
       [
        "input",
        {
         "type": "checkbox",
         "style": "position: static;",
         "class": "iswlmic",
         "name": "iswlmic",
         "data-ck": "iswlmic"
        }
       ],
       "ワイヤレスマイク…2,090円 ",
       [
        "div",
        {
         "class": "box_mikestand",
         "data-hide": "iswlmic"
        },
        [
         "select",
         {
          "class": "wlmic",
          "name": "wlmic"
         },
         [
          "option",
          {
           "value": ""
          }
         ],
         " ",
         [
          "option",
          {
           "data-range": "1-2",
           "data-unit": "本"
          }
         ]
        ],
        " ",
        [
         "div",
         {
          "class": "innerchk"
         },
         [
          "p",
          {
           "class": "stm1",
           "data-hide2": "wlmic>=1"
          },
          [
           "span",
           {},
           " マイクスタンド(1本目)",
           [
            "select",
            {
             "class": "stmic1",
             "name": "stmic1"
            },
            [
             "option",
             {
              "data-tbl": "tbl_table"
             }
            ]
           ]
          ]
         ],
         " ",
         [
          "p",
          {
           "class": "stm2",
           "data-hide2": "wlmic>=2"
          },
          [
           "span",
           {},
           " マイクスタンド(2本目)",
           [
            "select",
            {
             "class": "stmic2",
             "name": "stmic2"
            },
            [
             "option",
             {
              "data-tbl": "tbl_table"
             }
            ]
           ]
          ]
         ]
        ]
       ]
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isetc_sp",
       "name": "isetc",
       "data-ck": "isetc"
      }
     ],
     " 映像設備セットC（小型プロジェクター、移動用スクリーン）…4,240円 ",
     [
      "div",
      {
       "data-hide": "isetc"
      },
      [
       "p",
       {
        "style": "margin: 10px;"
       },
       " DVDプレーヤー ",
       [
        "select",
        {
         "class": "dvd",
         "name": "dvd"
        },
        [
         "option",
         {
          "data-tbl": "tbl_need"
         }
        ]
       ],
       "…0円 "
      ],
      " ",
      [
       "span",
       {},
       "ケーブルはHDMIまたはD-subのご用意になります。",
       [
        "br",
        {}
       ],
       "その他のケーブルが必要な場合はお持ち込みください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "bscreen",
        "name": "bscreen",
        "data-ck": "bscreen"
       }
      ],
      "スクリーン…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "ispanel",
       "name": "ispanel",
       "data-ck": "ispanel"
      }
     ],
     "展示パネル…200円 ",
     [
      "select",
      {
       "class": "panel",
       "name": "panel",
       "data-hide": "ispanel"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-15",
        "data-unit": "枚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ispointer",
        "name": "ispointer",
        "data-ck": "ispointer"
       }
      ],
      "レーザーポインター(赤)…310円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 壁掛ホワイトボード + 移動用ホワイトボード各1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "お持込機材"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp_sp",
        "name": "comp",
        "data-ck": "comp"
       }
      ],
      " パソコン（音声出力あり） "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp_nosp",
        "name": "comp_no",
        "data-ck": "comp_no"
       }
      ],
      " パソコン（音声出力なし） "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "project",
        "name": "project",
        "data-ck": "project"
       }
      ],
      "プロジェクター ",
      [
       "span",
       {
        "class": "blue",
        "data-hide": "project"
       },
       "映像再生装置と接続するケーブルもご用意ください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "screen",
        "name": "screen",
        "data-ck": "screen"
       }
      ],
      "スクリーン "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "43_44_45_51_61": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "select",
      {
       "class": "food",
       "name": "food"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(ゴミのお持ち帰りにご協力ください。)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 事前荷物 ",
     [
      "select",
      {
       "class": "baggage",
       "name": "baggage"
      },
      [
       "option",
       {
        "data-tbl": "tbl_baggage"
       }
      ]
     ],
     "個 ",
     [
      "span",
      {},
      "(大型荷物の場合は事前にご相談ください。)"
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isetc_sp",
       "name": "isetc",
       "data-ck": "isetc"
      }
     ],
     "映像設備セットC（小型プロジェクター、移動用スクリーン）…4,240円 ",
     [
      "div",
      {
       "data-hide": "isetc"
      },
      [
       "p",
       {
        "style": "margin: 10px;"
       },
       " DVDプレーヤー ",
       [
        "select",
        {
         "class": "dvd",
         "name": "dvd"
        },
        [
         "option",
         {
          "data-tbl": "tbl_need"
         }
        ]
       ],
       "…0円 "
      ],
      " ",
      [
       "span",
       {},
       "ケーブルはHDMIまたはD-subのご用意になります。",
       [
        "br",
        {}
       ],
       "その他のケーブルが必要な場合はお持ち込みください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mscreen",
        "name": "mscreen",
        "data-ck": "mscreen"
       }
      ],
      "移動用スクリーン…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "ispanel",
       "name": "ispanel",
       "data-ck": "ispanel"
      }
     ],
     "展示パネル…200円 ",
     [
      "select",
      {
       "class": "panel",
       "name": "panel",
       "data-hide": "ispanel"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-15",
        "data-unit": "枚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ispointer",
        "name": "ispointer",
        "data-ck": "ispointer"
       }
      ],
      "レーザーポインター(赤)…310円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 壁掛ホワイトボード1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "mdcdplayer",
       "name": "mdcdplayer",
       "data-ck": "mdcdplayer"
      }
     ],
     " ＭＤＣＤプレーヤー…0円 ",
     [
      "select",
      {
       "class": "mdcdplayercnt",
       "name": "mdcdplayercnt",
       "data-hide": "mdcdplayer"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-2",
        "data-unit": "台"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "お持込機材"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp",
        "name": "comp",
        "data-ck": "comp"
       }
      ],
      "パソコン（音声出力あり） "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp_nosp",
        "name": "comp_no",
        "data-ck": "comp_no"
       }
      ],
      " パソコン（音声出力なし） "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "project",
        "name": "project",
        "data-ck": "project"
       }
      ],
      "プロジェクター ",
      [
       "span",
       {
        "class": "blue",
        "data-hide": "project"
       },
       "映像再生装置と接続するケーブルもご用意ください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "screen",
        "name": "screen",
        "data-ck": "screen"
       }
      ],
      "スクリーン "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 },
 "62": {
  "rows": [
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {
       "class": "red"
      },
      "＊必須項目"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場対象 ",
     [
      "select",
      {
       "class": "target",
       "name": "target"
      },
      [
       "option",
       {
        "data-tbl": "tbl_target"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 利用人数 ",
     [
      "input",
      {
       "type": "text",
       "class": "attend",
       "name": "attend",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "名 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 入場料 ",
     [
      "input",
      {
       "type": "text",
       "class": "fee",
       "name": "fee",
       "size": "7",
       "maxlength": "7",
       "value": ""
      }
     ],
     "円 "
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " レイアウト変更 ",
     [
      "select",
      {
       "class": "layout",
       "name": "layout"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(貸出時間内に原状復帰まで主催者様にお願いしております)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 飲食 ",
     [
      "select",
      {
       "class": "food",
       "name": "food"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "span",
      {},
      "(ゴミのお持ち帰りにご協力ください。)"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     " 業者発注 ",
     [
      "select",
      {
       "class": "supply",
       "name": "supply"
      },
      [
       "option",
       {
        "data-tbl": "tbl_is_there"
       }
      ]
     ],
     " ",
     [
      "div",
      {
       "class": "box_inner innerchk",
       "data-hide2": "supply==あり"
      },
      [
       "div",
       {
        "class": "box_in"
       },
       [
        "input",
        {
         "type": "checkbox",
         "class": "isflower",
         "name": "isflower",
         "data-ck": "isflower"
        }
       ],
       "花 ",
       [
        "ul",
        {
         "data-hide": "isflower"
        },
        [
         "li",
         {},
         [
          "span",
          {},
          "業者名"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "fsupply",
           "name": "fsupply",
           "value": "",
           "maxlength": "30"
          }
         ]
        ],
        " ",
        [
         "li",
         {},
         [
          "span",
          {},
          "搬入時間"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "fsupplyintime",
           "name": "fsupplyintime",
           "value": "",
           "maxlength": "7"
          }
         ]
        ],
        " ",
        [
         "li",
         {},
         [
          "span",
          {},
          "搬出時間"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "fsupplyouttime",
           "name": "fsupplyouttime",
           "value": "",
           "maxlength": "7"
          }
         ]
        ]
       ]
      ],
      " ",
      [
       "div",
       {
        "class": "box_in"
       },
       [
        "input",
        {
         "type": "checkbox",
         "class": "iseat",
         "name": "iseat",
         "data-ck": "iseat"
        }
       ],
       "飲食 ",
       [
        "ul",
        {
         "data-hide": "iseat"
        },
        [
         "li",
         {},
         [
          "span",
          {},
          "業者名"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "esupply",
           "name": "esupply",
           "value": "",
           "maxlength": "30"
          }
         ]
        ],
        " ",
        [
         "li",
         {},
         [
          "span",
          {},
          "搬入時間"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "esupplyintime",
           "name": "esupplyintime",
           "value": "",
           "maxlength": "7"
          }
         ]
        ],
        " ",
        [
         "li",
         {},
         [
          "span",
          {},
          "搬出時間"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "esupplyouttime",
           "name": "esupplyouttime",
           "value": "",
           "maxlength": "7"
          }
         ]
        ]
       ]
      ],
      " ",
      [
       "div",
       {
        "class": "box_in"
       },
       [
        "input",
        {
         "type": "checkbox",
         "class": "issign",
         "name": "issign",
         "data-ck": "issign"
        }
       ],
       "看板 ",
       [
        "ul",
        {
         "data-hide": "issign"
        },
        [
         "li",
         {},
         [
          "span",
          {},
          "業者名"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "ssupply",
           "name": "ssupply",
           "value": "",
           "maxlength": "30"
          }
         ]
        ],
        " ",
        [
         "li",
         {},
         [
          "span",
          {},
          "搬入時間"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "ssupplyintime",
           "name": "ssupplyintime",
           "value": "",
           "maxlength": "7"
          }
         ]
        ],
        " ",
        [
         "li",
         {},
         [
          "span",
          {},
          "搬出時間"
         ],
         [
          "input",
          {
           "type": "text",
           "class": "ssupplyouttime",
           "name": "ssupplyouttime",
           "value": "",
           "maxlength": "7"
          }
         ]
        ]
       ]
      ]
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "備品選択"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "isstb",
       "name": "isstb",
       "data-ck": "isstb"
      }
     ],
     "音響設備セットＢ（音響調整卓、スピーカー、ＣＤ、有線マイク１本）…3,190円 ",
     [
      "div",
      {
       "class": "box_inner",
       "data-hide": "isstb"
      },
      [
       "input",
       {
        "type": "checkbox",
        "style": "position: static;",
        "class": "isstbwmic",
        "name": "isstbwmic",
        "data-ck": "isstbwmic"
       }
      ],
      " 追加有線マイク…1,040円 ",
      [
       "select",
       {
        "class": "stbwmic",
        "name": "stbwmic",
        "data-hide": "isstbwmic"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-3",
         "data-unit": "本"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " ",
      [
       "input",
       {
        "type": "checkbox",
        "style": "position: static;",
        "class": "isstbwlmic",
        "name": "isstbwlmic",
        "data-ck": "isstbwlmic"
       }
      ],
      " ワイヤレスマイク（ハンド型）…2,090円 ",
      [
       "select",
       {
        "class": "stbwlmic",
        "name": "stbwlmic",
        "data-hide": "isstbwlmic"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-2",
         "data-unit": "本"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " ",
      [
       "input",
       {
        "type": "checkbox",
        "class": "sta isstbwlmic2",
        "name": "isstbwlmic2",
        "data-ck": "isstbwlmic2"
       }
      ],
      " ワイヤレスマイク（タイピン型）…2,090円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "isetb",
        "name": "isetb",
        "data-ck": "isetb"
       }
      ],
      "映像設備セットＢ（大型プロジェクター、１００インチスクリーン、ＤＶＤプレーヤー ）…6,390円 ",
      [
       "span",
       {
        "data-hide": "isetb"
       },
       "音声出力には音響設備セットBのご利用をお勧めします。",
       [
        "br",
        {}
       ],
       [
        "br",
        {}
       ],
       " ケーブルはHDMIまたはD-subのご用意になります。",
       [
        "br",
        {}
       ],
       "その他のケーブルが必要な場合はお持ち込みください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "bigscreen",
        "name": "bigscreen",
        "data-ck": "bigscreen"
       }
      ],
      "１００インチスクリーン…1,040円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mscreen",
        "name": "mscreen",
        "data-ck": "mscreen"
       }
      ],
      "移動用スクリーン…520円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "ispanel",
       "name": "ispanel",
       "data-ck": "ispanel"
      }
     ],
     " 展示パネル…200円 ",
     [
      "select",
      {
       "class": "panel",
       "name": "panel",
       "data-hide": "ispanel"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-15",
        "data-unit": "枚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ispointer",
        "name": "ispointer",
        "data-ck": "ispointer"
       }
      ],
      " レーザーポインター(赤)…310円 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "basschair",
       "name": "basschair",
       "data-ck": "basschair"
      }
     ],
     " バスいす…100円 ",
     [
      "select",
      {
       "class": "basschaircnt",
       "name": "basschaircnt",
       "data-hide": "basschair"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-4",
        "data-unit": "脚"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "whiteboard",
       "name": "whiteboard",
       "data-ck": "whiteboard"
      }
     ],
     " 追加ホワイトボード…0円 ",
     [
      "span",
      {
       "class": "inline",
       "data-hide": "whiteboard"
      },
      [
       "select",
       {
        "class": "whiteboardcnt",
        "name": "whiteboardcnt"
       },
       [
        "option",
        {
         "value": ""
        }
       ],
       " ",
       [
        "option",
        {
         "data-range": "1-9",
         "data-unit": "台"
        }
       ]
      ],
      [
       "br",
       {}
      ],
      " 壁掛ホワイトボード + 移動用ホワイトボード各1枚常設あり "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_a3",
       "name": "signstand_a3",
       "data-ck": "signstand_a3"
      }
     ],
     " サインスタンド（Ａ３）…0円 ",
     [
      "select",
      {
       "class": "signstand_a3cnt",
       "name": "signstand_a3cnt",
       "data-hide": "signstand_a3"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-6",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_b4",
       "name": "signstand_b4",
       "data-ck": "signstand_b4"
      }
     ],
     " サインスタンド（Ｂ４）…0円 ",
     [
      "select",
      {
       "class": "signstand_b4cnt",
       "name": "signstand_b4cnt",
       "data-hide": "signstand_b4"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-5",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "signstand_l",
       "name": "signstand_l",
       "data-ck": "signstand_l"
      }
     ],
     " サインスタンド（L字）…0円 ",
     [
      "select",
      {
       "class": "signstand_lcnt",
       "name": "signstand_lcnt",
       "data-hide": "signstand_l"
      },
      [
       "option",
       {
        "value": ""
       }
      ],
      " ",
      [
       "option",
       {
        "data-range": "1-10",
        "data-unit": "本"
       }
      ]
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "無料備品"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ptable",
        "name": "ptable",
        "data-ck": "ptable"
       }
      ],
      "演台 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "htable",
        "name": "htable",
        "data-ck": "htable"
       }
      ],
      "司会者台 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "ftable",
        "name": "ftable",
        "data-ck": "ftable"
       }
      ],
      "花台 "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {},
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "mwhitebord",
        "name": "mwhitebord",
        "data-ck": "mwhitebord"
       }
      ],
      "移動用ホワイトボード(追加) "
     ]
    ]
   ],
   [
    "tr",
    {
     "class": "top"
    },
    [
     "td",
     {},
     [
      "h4",
      {},
      "お持込機材"
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp_sp",
        "name": "comp",
        "data-ck": "comp"
       }
      ],
      "パソコン（音声出力あり） ",
      [
       "span",
       {
        "class": "blue",
        "data-hide": "comp"
       },
       "音声出力には音響設備セットBのご利用をお勧めします。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "comp_nosp",
        "name": "comp_no",
        "data-ck": "comp_no"
       }
      ],
      " パソコン（音声出力なし） "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "project",
        "name": "project",
        "data-ck": "project"
       }
      ],
      "プロジェクター ",
      [
       "span",
       {
        "class": "blue",
        "data-hide": "project"
       },
       "映像再生装置と接続するケーブルもご用意ください。"
      ]
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "label",
      {},
      [
       "input",
       {
        "type": "checkbox",
        "class": "screen",
        "name": "screen",
        "data-ck": "screen"
       }
      ],
      "スクリーン "
     ]
    ]
   ],
   [
    "tr",
    {},
    [
     "td",
     {
      "class": "chk"
     },
     [
      "input",
      {
       "type": "checkbox",
       "class": "memochk",
       "name": "memochk",
       "data-ck": "memochk"
      }
     ],
     " その他ご要望 ",
     [
      "p",
      {
       "class": "memo_box"
      },
      [
       "textarea",
       {
        "class": "memo",
        "rows": "3",
        "name": "memo",
        "maxlength": "4000",
        "style": "width: 100%;",
        "placeholder": "音楽活動・各種練習をお選びの方はジャンルまたはお持ち込み楽器をご入力ください。",
        "data-dis": "memochk"
       }
      ]
     ]
    ]
   ]
  ],
  "notice": [
   "※共有備品のため貸出しできない場合がございます。",
   "※備品の料金は１区分あたりの単価です。",
   "※延長コードが必要な場合はお持ち込みください。 別途有料サービスもございます。"
  ],
  "intro": [
   "ご利用予定の備品をお選びいただき、数量をご入力してください。",
   "ご利用区分すべてに共通する場合は「□利用備品全区分共通」にチェックしてから入力ください。",
   "利用備品をご入力いただけましたら「詳細の登録を終了する」を押してください。"
  ]
 }
}

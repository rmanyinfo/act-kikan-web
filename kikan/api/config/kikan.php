<?php

return [

    // DB への書き込み（登録・更新・削除）を許すか。既定は false（読み取りのみ）。
    // 本物の DB を使っている間は false のままにする。書き込みを確かめるときは、
    // 確認用に復元した DB に向けたうえで .env に KIKAN_ALLOW_WRITE=true を書く。
    // 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」：本物DBは読み取りのみ
    'allow_write' => (bool) env('KIKAN_ALLOW_WRITE', false),

    // No.87 システム採番年度更新の「管理パスワード」。現行はプログラムの中に直接書いてあった（Web版はソースに書かない）。
    // 現行と同じパスワードを .env の KIKAN_NENDO_PASSWORD に書く。空なら年度更新はできない。
    // 2026-12-02 古屋さん依頼「マスタメンテの残りを No.78 を見本に作る」
    'nendo_password' => (string) env('KIKAN_NENDO_PASSWORD', ''),

];

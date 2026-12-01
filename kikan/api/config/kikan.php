<?php

return [

    // DB への書き込み（登録・更新・削除）を許すか。既定は false（読み取りのみ）。
    // 本物の DB を使っている間は false のままにする。書き込みを確かめるときは、
    // 確認用に復元した DB に向けたうえで .env に KIKAN_ALLOW_WRITE=true を書く。
    // 2026-12-01 古屋さん依頼「見本画面（マスタメンテ1画面）」：本物DBは読み取りのみ
    'allow_write' => (bool) env('KIKAN_ALLOW_WRITE', false),

];

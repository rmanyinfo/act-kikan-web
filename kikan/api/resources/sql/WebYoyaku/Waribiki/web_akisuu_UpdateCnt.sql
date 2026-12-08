-- 現行 DC0003：申し込んだ区分の空き室数を 1 ずつ減らす（現行は選んだ区分の列だけ「acnt = acnt - 1」を並べていた。0 を引くのは同じ結果）
UPDATE web_akisuu
   SET acnt = acnt - :a,
       pcnt = pcnt - :p,
       ncnt = ncnt - :n
 WHERE taiymd = :taiymd

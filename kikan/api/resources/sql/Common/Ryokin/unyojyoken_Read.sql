-- 運用条件 recno 1 の料金計算に使う列だけ（現行 m_unyojyokenDAO.ReadUnyojyoken）
-- 2026-12-02 古屋さん依頼「料金計算の共通部分」
SELECT keicd1, asta1, aend1, psta1, pend1, nsta1, nend1, keicd2, asta2, aend2, psta2, pend2, nsta2, nend2,
  keicd3, asta3, aend3, psta3, pend3, nsta3, nend3, hukugo1, hukugo2, tekib1, tekib2, tekib3, tekib4, zei1, zei2, zei3, zei4
FROM m_unyojyoken WHERE recno = 1

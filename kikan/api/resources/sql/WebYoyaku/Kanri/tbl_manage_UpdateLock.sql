-- No.134 MN0002 受付休止・受付休止解除：休止のスイッチと休止時の案内の URL を変える（現行は WHERE なしで全部の行）
UPDATE tbl_manage
   SET islocklogin = CAST(:islock AS boolean),
       guidelink = :guidelink

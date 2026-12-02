-- 採番管理の読込（採番ボタン）。現行 Act.DBAccess m_saibankanri_Read.sql と同じ
-- 2026-12-02 古屋さん依頼「No.14 顧客登録の残りを作る」
SELECT saisyu, newno, maxno FROM m_saibankanri WHERE saisyu = :saisyu

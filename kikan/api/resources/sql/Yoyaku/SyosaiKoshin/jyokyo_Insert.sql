-- 現行 Act.DBAccess の Resources\f_yoyakujyokyoSQL\f_yoyakujyokyo_Insert.sql をそのまま写したもの（@名前 → :名前）
-- 2026-12-03 古屋さん依頼「No.11 予約詳細 区切り3（登録・取消）」
INSERT INTO f_yoyakujyokyo(
            taiymd, sisecd, heyacd, yoyflg1, yoyano1, yoyeda1, yoyflg2, yoyano2, 
            yoyeda2, yoyflg3, yoyano3, yoyeda3, rewymd, entymd,			
            men1, aen1, men2, aen2, men3, aen3, c_yoyano1, c_yoyeda1, c_yoyano2, c_yoyeda2, c_yoyano3, c_yoyeda3,
            memo1kbn, memo2kbn, memo3kbn, canc1, canc2, canc3, kisei1, kisei2, kisei3, kbiko1, kbiko2, kbiko3, jkisei1, jkisei2, jkisei3,
            o_c_yoyano1, o_c_yoyeda1, o_jkisei1, o_kisei1, o_kbiko1, o_c_yoyano2, o_c_yoyeda2, o_jkisei2, o_kisei2, o_kbiko2, o_c_yoyano3, o_c_yoyeda3, o_jkisei3, o_kisei3, o_kbiko3 ) 
    VALUES (:taiymd, :sisecd, :heyacd, :yoyflg1, :yoyano1, :yoyeda1, :yoyflg2, :yoyano2, 
            :yoyeda2, :yoyflg3, :yoyano3, :yoyeda3, :rewymd, :entymd,			
            :men1, :aen1, :men2, :aen2, :men3, :aen3, :c_yoyano1, :c_yoyeda1, :c_yoyano2, :c_yoyeda2, :c_yoyano3, :c_yoyeda3,
            :memo1kbn, :memo2kbn, :memo3kbn, :canc1, :canc2, :canc3, :kisei1, :kisei2, :kisei3, :kbiko1, :kbiko2, :kbiko3, :jkisei1, :jkisei2, :jkisei3,
            :o_c_yoyano1, :o_c_yoyeda1, :o_jkisei1, :o_kisei1, :o_kbiko1, :o_c_yoyano2, :o_c_yoyeda2, :o_jkisei2, :o_kisei2, :o_kbiko2, :o_c_yoyano3, :o_c_yoyeda3, :o_jkisei3, :o_kisei3, :o_kbiko3 ) ;

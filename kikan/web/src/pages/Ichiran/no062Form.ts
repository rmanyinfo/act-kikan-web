// No.62 データ抽出（CSV出力）の画面の連動（現行 Act.CsvData の ActCsvData）
//
// tools/vb2ts/no062_vb2ts.php で Act.CsvData.vb・Act.CsvData.Designer.vb から機械的に作ったもの。手で直さない。
// 現行の WinForms と同じく、チェックを変えたときだけ CheckedChanged が動き、続けて別のチェックが変わると、またその CheckedChanged が動く。
// 2026-12-04 古屋さん依頼「CSV：No.62 データ抽出（CSV出力）」
/* eslint-disable */

export const TYPES: Record<string, string> = {"chkSyoBihin15":"CheckBox","chkSyoBihin":"CheckBox","radSyoBihin3":"RadioButton","radSyoBihin2":"RadioButton","radSyoBihin1":"RadioButton","chkSyoBihin23":"CheckBox","chkSyoBihin22":"CheckBox","chkSyoBihin21":"CheckBox","chkSyoBihin19":"CheckBox","chkSyoBihin18":"CheckBox","chkSyoBihin17":"CheckBox","chkSyoBihin16":"CheckBox","chkSyoBihin14":"CheckBox","chkSyoBihin13":"CheckBox","chkSyoBihin12":"CheckBox","chkSyoBihin11":"CheckBox","chkSyoBihin10":"CheckBox","chkSyoBihin07":"CheckBox","chkSyoBihin06":"CheckBox","chkSyoBihin05":"CheckBox","chkSyoBihin02":"CheckBox","chkSyoBihin01":"CheckBox","chkSyoBihin04":"CheckBox","chkSyoBihin03":"CheckBox","chkSyoBihin08":"CheckBox","chkSyoBihin09":"CheckBox","chkSyoBihin20":"CheckBox","chkSei27":"CheckBox","chkSei01":"CheckBox","chkSei10":"CheckBox","radSei3":"RadioButton","chkSei09":"CheckBox","chkSei08":"CheckBox","radSei2":"RadioButton","chkSei07":"CheckBox","radSei1":"RadioButton","chkSei06":"CheckBox","chkSei":"CheckBox","chkSei18":"CheckBox","chkSei17":"CheckBox","chkSei16":"CheckBox","chkSei15":"CheckBox","chkSei14":"CheckBox","chkSei13":"CheckBox","chkSei25":"CheckBox","chkSei26":"CheckBox","chkSei24":"CheckBox","chkSei23":"CheckBox","chkSei22":"CheckBox","chkSei21":"CheckBox","chkSei20":"CheckBox","chkSei19":"CheckBox","chkSei12":"CheckBox","chkSei11":"CheckBox","chkSei05":"CheckBox","chkSei04":"CheckBox","chkSei03":"CheckBox","chkSei02":"CheckBox","SeiMeigrp":"GroupBox","chkSeiMei":"CheckBox","chkSeiMei16":"CheckBox","chkSeiMei15":"CheckBox","chkSeiMei14":"CheckBox","chkSeiMei03":"CheckBox","chkSeiMei13":"CheckBox","chkSeiMei12":"CheckBox","chkSeiMei11":"CheckBox","chkSeiMei10":"CheckBox","chkSeiMei08":"CheckBox","chkSeiMei07":"CheckBox","chkSeiMei06":"CheckBox","chkSeiMei05":"CheckBox","chkSeiMei04":"CheckBox","chkSeiMei09":"CheckBox","chkSeiMei02":"CheckBox","chkSeiMei01":"CheckBox","chkSyoSyoS":"CheckBox","chkSyoSyoS05":"CheckBox","chkSyoSyoS04":"CheckBox","chkSyoSyoS03":"CheckBox","chkSyoSyoS02":"CheckBox","chkSyoSyoS01":"CheckBox","chkKokTan":"CheckBox","chkKokTan09":"CheckBox","chkKokTan08":"CheckBox","chkKokTan07":"CheckBox","chkKokTan06":"CheckBox","chkKokTan05":"CheckBox","chkKokTan04":"CheckBox","chkKokTan03":"CheckBox","chkKokTan02":"CheckBox","chkKokTan01":"CheckBox","chkSyoSiyoR":"CheckBox","chkSyoSiyoR19":"CheckBox","chkSyoSiyoR18":"CheckBox","chkSyoSiyoR17":"CheckBox","chkSyoSiyoR16":"CheckBox","chkSyoSiyoR15":"CheckBox","chkSyoSiyoR14":"CheckBox","chkSyoSiyoR13":"CheckBox","chkSyoSiyoR12":"CheckBox","SyoSyoSiyoRgrp":"GroupBox","chkSyoSiyoR11":"CheckBox","chkSyoSiyoR10":"CheckBox","chkSyoSiyoR07":"CheckBox","chkSyoSiyoR09":"CheckBox","chkSyoSiyoR05":"CheckBox","chkSyoSiyoR06":"CheckBox","chkSyoSiyoR08":"CheckBox","chkSyoSiyoR03":"CheckBox","chkSyoSiyoR04":"CheckBox","chkSyoSiyoR02":"CheckBox","chkSyoSiyoR01":"CheckBox","chkSyoSyoSiyoR":"CheckBox","chkSyoSyoSiyoR05":"CheckBox","chkSyoSyoSiyoR04":"CheckBox","chkSyoSyoSiyoR03":"CheckBox","chkSyoSyoSiyoR02":"CheckBox","chkSyoSyoSiyoR01":"CheckBox","chkSyoSyoSiyoR07":"CheckBox","chkSyoSyoSiyoR06":"CheckBox","chkSyoSyoSiyoR08":"CheckBox","chkSyoTimeH1":"CheckBox","chkSyoTimeH111":"CheckBox","chkSyoTimeH110":"CheckBox","chkSyoTimeH109":"CheckBox","chkSyoTimeH108":"CheckBox","chkSyoTimeH107":"CheckBox","chkSyoTimeH106":"CheckBox","chkSyoTimeH104":"CheckBox","chkSyoTimeH103":"CheckBox","chkSyoTimeH102":"CheckBox","chkSyoTimeH101":"CheckBox","chkSyoTimeH105":"CheckBox","radMemo2":"RadioButton","radMemo1":"RadioButton","chkMemo":"CheckBox","Label5":"Label","dtpTaisyobiEnd":"DateTimePicker","dtpTaisyobiStart":"DateTimePicker","chkMemo20":"CheckBox","chkMemo19":"CheckBox","chkMemo18":"CheckBox","chkMemo17":"CheckBox","chkMemo16":"CheckBox","chkMemo15":"CheckBox","chkMemo14":"CheckBox","chkMemo13":"CheckBox","chkMemo12":"CheckBox","chkMemo11":"CheckBox","chkMemo10":"CheckBox","chkMemo08":"CheckBox","chkMemo06":"CheckBox","chkMemo07":"CheckBox","chkMemo05":"CheckBox","chkMemo04":"CheckBox","chkMemo02":"CheckBox","chkMemo01対象日付":"CheckBox","chkMemo03":"CheckBox","chkMemo09":"CheckBox","chkSono12":"CheckBox","chkSono08":"CheckBox","chkSono07":"CheckBox","chkSono06":"CheckBox","Label7":"Label","chkSono":"CheckBox","dtpSiyoubEnd":"DateTimePicker","chkSono04":"CheckBox","dtpSiyoubStart":"DateTimePicker","chkSono11":"CheckBox","chkSono10":"CheckBox","chkSono05":"CheckBox","chkSono09":"CheckBox","chkSono03":"CheckBox","chkSono01使用日":"CheckBox","chkSono02":"CheckBox","chkNyu16":"CheckBox","chkNyu":"CheckBox","chkNyu15":"CheckBox","chkNyu14":"CheckBox","chkNyu13":"CheckBox","chkNyu12":"CheckBox","chkNyu11":"CheckBox","chkNyu10":"CheckBox","chkNyu09":"CheckBox","chkNyu08":"CheckBox","chkNyu07":"CheckBox","chkNyu05":"CheckBox","chkNyu04":"CheckBox","chkNyu02":"CheckBox","chkNyu01":"CheckBox","chkNyu03":"CheckBox","chkNyu06":"CheckBox","chkKok":"CheckBox","chkKok26":"CheckBox","chkKok25":"CheckBox","chkKok24":"CheckBox","chkKok23":"CheckBox","chkKok22":"CheckBox","chkKok21":"CheckBox","chkKok20":"CheckBox","chkKok19":"CheckBox","chkKok18":"CheckBox","chkKok17":"CheckBox","chkKok16":"CheckBox","chkKok15":"CheckBox","chkKok14":"CheckBox","chkKok13":"CheckBox","chkKok12":"CheckBox","chkKok11":"CheckBox","chkKok10":"CheckBox","chkKok09":"CheckBox","chkKok08":"CheckBox","chkKok07":"CheckBox","chkKok06":"CheckBox","chkKok05":"CheckBox","chkKok04":"CheckBox","chkKok03":"CheckBox","chkKok02":"CheckBox","KokTangrp":"GroupBox","chkKok01":"CheckBox","chkYKok21":"CheckBox","chkYKok07":"CheckBox","chkYKok06":"CheckBox","chkYKok05":"CheckBox","chkYKok14":"CheckBox","chkYKok04":"CheckBox","chkYKok":"CheckBox","chkYKok20":"CheckBox","chkYKok19":"CheckBox","chkYKok18":"CheckBox","chkYKok17":"CheckBox","chkYKok16":"CheckBox","chkYKok15":"CheckBox","chkYKok13":"CheckBox","chkYKok12":"CheckBox","chkYKok11":"CheckBox","chkYKok10":"CheckBox","chkYKok09":"CheckBox","chkYKok08":"CheckBox","chkYKok03":"CheckBox","chkYKok02":"CheckBox","chkYKok01":"CheckBox","chkSyoTimeH2":"CheckBox","chkSyoTimeH211":"CheckBox","chkSyoTimeH210":"CheckBox","chkSyoTimeH209":"CheckBox","chkSyoTimeH208":"CheckBox","chkSyoTimeH207":"CheckBox","chkSyoTimeH206":"CheckBox","chkSyoTimeH204":"CheckBox","chkSyoTimeH203":"CheckBox","chkSyoTimeH202":"CheckBox","chkSyoTimeH201":"CheckBox","chkSyoTimeH205":"CheckBox","chkSup17":"CheckBox","chkSup":"CheckBox","chkSup39":"CheckBox","chkSup38":"CheckBox","chkSup37":"CheckBox","chkSup36":"CheckBox","chkSup35":"CheckBox","chkSup33":"CheckBox","chkSup34":"CheckBox","chkSup32":"CheckBox","chkSup31":"CheckBox","chkSup30":"CheckBox","chkSup29":"CheckBox","chkSup28":"CheckBox","chkSup27":"CheckBox","chkSup26":"CheckBox","chkSup25":"CheckBox","chkSup24":"CheckBox","chkSup23":"CheckBox","chkSup22":"CheckBox","chkSup20":"CheckBox","chkSup19":"CheckBox","chkSup18":"CheckBox","chkSup16":"CheckBox","chkSup15":"CheckBox","chkSup12":"CheckBox","chkSup14":"CheckBox","chkSup11":"CheckBox","chkSup10":"CheckBox","chkSup09":"CheckBox","chkSup21":"CheckBox","chkSup08":"CheckBox","chkSup13":"CheckBox","chkSup07":"CheckBox","chkSup06":"CheckBox","chkSup05":"CheckBox","chkSup04":"CheckBox","chkSup03":"CheckBox","chkSup02":"CheckBox","chkSup01":"CheckBox","chkYRyo":"CheckBox","chkYRyo06":"CheckBox","chkYRyo07":"CheckBox","chkYRyo01":"CheckBox","chkYRyo05":"CheckBox","chkYRyo02":"CheckBox","chkYRyo03":"CheckBox","chkYRyo04":"CheckBox","chkYSono":"CheckBox","chkYSono01":"CheckBox","chkYSono02":"CheckBox","chkYSono03":"CheckBox","YSonogrp":"GroupBox","YRyogrp":"GroupBox","YSiyogrp":"GroupBox","YSyogrp":"GroupBox","YKyogrp":"GroupBox","YKokgrp":"GroupBox","chkYSiyo":"CheckBox","chkYSiyo14":"CheckBox","chkYSiyo17":"CheckBox","chkYSiyo16":"CheckBox","chkYSiyo15":"CheckBox","chkYSiyo13":"CheckBox","chkYSiyo12":"CheckBox","chkYSiyo11":"CheckBox","chkYSiyo10":"CheckBox","chkYSiyo09":"CheckBox","chkYSiyo08":"CheckBox","chkYSiyo07":"CheckBox","chkYSiyo06":"CheckBox","chkYSiyo05":"CheckBox","chkYSiyo04":"CheckBox","chkYSiyo03":"CheckBox","chkYSiyo02":"CheckBox","chkYSiyo01":"CheckBox","chkYSyo15":"CheckBox","chkYSyo":"CheckBox","chkYSyo12":"CheckBox","chkYSyo11":"CheckBox","chkYSyo08":"CheckBox","chkYSyo06":"CheckBox","chkYSyo05":"CheckBox","chkYSyo09":"CheckBox","chkYSyo01":"CheckBox","chkYSyo02":"CheckBox","chkYSyo03":"CheckBox","chkYSyo14":"CheckBox","chkYSyo04":"CheckBox","chkYSyo07":"CheckBox","chkYSyo10":"CheckBox","chkYSyo13":"CheckBox","chkYKyo04":"CheckBox","chkYKyo12":"CheckBox","chkYKyo":"CheckBox","chkYKyo07":"CheckBox","chkYKyo15":"CheckBox","chkYKyo14":"CheckBox","chkYKyo13":"CheckBox","chkYKyo01":"CheckBox","chkYKyo06":"CheckBox","chkYKyo02終了日":"CheckBox","chkYKyo03":"CheckBox","chkYKyo08":"CheckBox","chkYKyo05":"CheckBox","chkYKyo11":"CheckBox","chkYKyo09":"CheckBox","chkYKyo10":"CheckBox","chkCyu取消除く":"CheckBox","cmbShisetu":"ComboBox","Label4":"Label","cmbDankai":"ComboBox","Label2":"Label","cmbGyosyu":"ComboBox","Label28":"Label","Cyu01grp":"GroupBox","chkCyu01使用日":"CheckBox","chkCyu01利用終了日":"CheckBox","dtpKikansiteiEnd":"DateTimePicker","dtpKikansiteiStrt":"DateTimePicker","Label6":"Label","chkSyoKihon10":"CheckBox","chkSyoKihon":"CheckBox","chkSyoKihon09":"CheckBox","chkSyoKihon02":"CheckBox","chkSyoKihon01":"CheckBox","chkSyoKihon08":"CheckBox","chkSyoKihon07":"CheckBox","chkSyoKihon06":"CheckBox","chkSyoKihon05":"CheckBox","chkSyoKihon03":"CheckBox","chkSyoKihon04":"CheckBox","chkSyoRyo07":"CheckBox","chkSyoRyo06":"CheckBox","chkSyoRyo":"CheckBox","chkSyoRyo05":"CheckBox","chkSyoRyo09":"CheckBox","chkSyoRyo03":"CheckBox","chkSyoRyo08":"CheckBox","chkSyoRyo01":"CheckBox","chkSyoRyo02":"CheckBox","chkSyoRyo04":"CheckBox","chkSyoTime11":"CheckBox","chkSyoTime":"CheckBox","chkSyoTime18":"CheckBox","chkSyoTime17":"CheckBox","chkSyoTime16":"CheckBox","chkSyoTime15":"CheckBox","chkSyoTime14":"CheckBox","chkSyoTime13":"CheckBox","chkSyoTime12":"CheckBox","SyoTimeH3grp":"GroupBox","SyoTimeH2grp":"GroupBox","chkSyoTime10":"CheckBox","SyoTimeH1grp":"GroupBox","chkSyoTime09":"CheckBox","chkSyoTime08":"CheckBox","chkSyoTime06":"CheckBox","chkSyoTime05":"CheckBox","chkSyoTime04":"CheckBox","chkSyoTime03":"CheckBox","chkSyoTime02":"CheckBox","chkSyoTime01":"CheckBox","chkSyoTime07":"CheckBox","chkSyoTimeH3":"CheckBox","chkSyoTimeH311":"CheckBox","chkSyoTimeH310":"CheckBox","chkSyoTimeH309":"CheckBox","chkSyoTimeH308":"CheckBox","chkSyoTimeH307":"CheckBox","chkSyoTimeH306":"CheckBox","chkSyoTimeH304":"CheckBox","chkSyoTimeH303":"CheckBox","chkSyoTimeH302":"CheckBox","chkSyoTimeH301":"CheckBox","chkSyoTimeH305":"CheckBox","chkMitu":"CheckBox","chkMitu12":"CheckBox","chkMitu11":"CheckBox","chkMitu09":"CheckBox","chkMitu08":"CheckBox","chkMitu07":"CheckBox","chkMitu06":"CheckBox","chkMitu05":"CheckBox","chkMitu04":"CheckBox","chkMitu03":"CheckBox","chkMitu10":"CheckBox","chkMitu02":"CheckBox","chkMitu01":"CheckBox","MituMeigrp":"GroupBox","chkMituMei":"CheckBox","chkMituMei12":"CheckBox","chkMituMei11":"CheckBox","chkMituMei10":"CheckBox","chkMituMei09":"CheckBox","chkMituMei07":"CheckBox","chkMituMei06":"CheckBox","chkMituMei05":"CheckBox","chkMituMei04":"CheckBox","chkMituMei03":"CheckBox","chkMituMei08":"CheckBox","chkMituMei02":"CheckBox","chkMituMei01":"CheckBox","chkSyoUchi14":"CheckBox","chkSyoUchi":"CheckBox","chkSyoUchi24":"CheckBox","chkSyoUchi23":"CheckBox","chkSyoUchi22":"CheckBox","chkSyoUchi21":"CheckBox","chkSyoUchi20":"CheckBox","chkSyoUchi19":"CheckBox","chkSyoUchi18":"CheckBox","chkSyoUchi17":"CheckBox","chkSyoUchi16":"CheckBox","chkSyoUchi15":"CheckBox","chkSyoUchi13":"CheckBox","chkSyoUchi12":"CheckBox","chkSyoUchi11":"CheckBox","chkSyoUchi10":"CheckBox","chkSyoUchi09":"CheckBox","chkSyoUchi08":"CheckBox","chkSyoUchi07":"CheckBox","chkSyoUchi06":"CheckBox","chkSyoUchi05":"CheckBox","chkSyoUchi04":"CheckBox","chkSyoUchi03":"CheckBox","chkSyoUchi02":"CheckBox","chkSyoUchi01":"CheckBox","SyoUchigrp":"GroupBox","SyoRyogrp":"GroupBox","SyoKihongrp":"GroupBox","SyoTimegrp":"GroupBox","SyoSiyoRgrp":"GroupBox","SyoSyoSgrp":"GroupBox","SyoBihingrp":"GroupBox"}

/** 現行 Designer の Controls.Add の順（For Each item In X.Controls の順） */
export const KIDS: Record<string, string[]> = {"SyoBihingrp":["chkSyoBihin15","chkSyoBihin","radSyoBihin3","radSyoBihin2","radSyoBihin1","chkSyoBihin23","chkSyoBihin22","chkSyoBihin21","chkSyoBihin19","chkSyoBihin18","chkSyoBihin17","chkSyoBihin16","chkSyoBihin14","chkSyoBihin13","chkSyoBihin12","chkSyoBihin11","chkSyoBihin10","chkSyoBihin07","chkSyoBihin06","chkSyoBihin05","chkSyoBihin02","chkSyoBihin01","chkSyoBihin04","chkSyoBihin03","chkSyoBihin08","chkSyoBihin09","chkSyoBihin20"],"SeiGRP":["chkSei27","chkSei01","chkSei10","radSei3","chkSei09","chkSei08","radSei2","chkSei07","radSei1","chkSei06","chkSei","chkSei18","chkSei17","chkSei16","chkSei15","chkSei14","chkSei13","chkSei25","chkSei26","chkSei24","chkSei23","chkSei22","chkSei21","chkSei20","chkSei19","chkSei12","chkSei11","chkSei05","chkSei04","chkSei03","chkSei02","SeiMeigrp"],"SeiMeigrp":["chkSeiMei","chkSeiMei16","chkSeiMei15","chkSeiMei14","chkSeiMei03","chkSeiMei13","chkSeiMei12","chkSeiMei11","chkSeiMei10","chkSeiMei08","chkSeiMei07","chkSeiMei06","chkSeiMei05","chkSeiMei04","chkSeiMei09","chkSeiMei02","chkSeiMei01"],"SyoSyoSgrp":["chkSyoSyoS","chkSyoSyoS05","chkSyoSyoS04","chkSyoSyoS03","chkSyoSyoS02","chkSyoSyoS01"],"KokTangrp":["chkKokTan","chkKokTan09","chkKokTan08","chkKokTan07","chkKokTan06","chkKokTan05","chkKokTan04","chkKokTan03","chkKokTan02","chkKokTan01"],"SyoSiyoRgrp":["chkSyoSiyoR","chkSyoSiyoR19","chkSyoSiyoR18","chkSyoSiyoR17","chkSyoSiyoR16","chkSyoSiyoR15","chkSyoSiyoR14","chkSyoSiyoR13","chkSyoSiyoR12","SyoSyoSiyoRgrp","chkSyoSiyoR11","chkSyoSiyoR10","chkSyoSiyoR07","chkSyoSiyoR09","chkSyoSiyoR05","chkSyoSiyoR06","chkSyoSiyoR08","chkSyoSiyoR03","chkSyoSiyoR04","chkSyoSiyoR02","chkSyoSiyoR01"],"SyoSyoSiyoRgrp":["chkSyoSyoSiyoR","chkSyoSyoSiyoR05","chkSyoSyoSiyoR04","chkSyoSyoSiyoR03","chkSyoSyoSiyoR02","chkSyoSyoSiyoR01","chkSyoSyoSiyoR07","chkSyoSyoSiyoR06","chkSyoSyoSiyoR08"],"SyoTimeH1grp":["chkSyoTimeH1","chkSyoTimeH111","chkSyoTimeH110","chkSyoTimeH109","chkSyoTimeH108","chkSyoTimeH107","chkSyoTimeH106","chkSyoTimeH104","chkSyoTimeH103","chkSyoTimeH102","chkSyoTimeH101","chkSyoTimeH105"],"MemoGRP":["radMemo2","radMemo1","chkMemo","Label5","dtpTaisyobiEnd","dtpTaisyobiStart","chkMemo20","chkMemo19","chkMemo18","chkMemo17","chkMemo16","chkMemo15","chkMemo14","chkMemo13","chkMemo12","chkMemo11","chkMemo10","chkMemo08","chkMemo06","chkMemo07","chkMemo05","chkMemo04","chkMemo02","chkMemo01対象日付","chkMemo03","chkMemo09"],"SonoGRP":["chkSono12","chkSono08","chkSono07","chkSono06","Label7","chkSono","dtpSiyoubEnd","chkSono04","dtpSiyoubStart","chkSono11","chkSono10","chkSono05","chkSono09","chkSono03","chkSono01使用日","chkSono02"],"NyuGRP":["chkNyu16","chkNyu","chkNyu15","chkNyu14","chkNyu13","chkNyu12","chkNyu11","chkNyu10","chkNyu09","chkNyu08","chkNyu07","chkNyu05","chkNyu04","chkNyu02","chkNyu01","chkNyu03","chkNyu06"],"KokGRP":["chkKok","chkKok26","chkKok25","chkKok24","chkKok23","chkKok22","chkKok21","chkKok20","chkKok19","chkKok18","chkKok17","chkKok16","chkKok15","chkKok14","chkKok13","chkKok12","chkKok11","chkKok10","chkKok09","chkKok08","chkKok07","chkKok06","chkKok05","chkKok04","chkKok03","chkKok02","KokTangrp","chkKok01"],"YKokgrp":["chkYKok21","chkYKok07","chkYKok06","chkYKok05","chkYKok14","chkYKok04","chkYKok","chkYKok20","chkYKok19","chkYKok18","chkYKok17","chkYKok16","chkYKok15","chkYKok13","chkYKok12","chkYKok11","chkYKok10","chkYKok09","chkYKok08","chkYKok03","chkYKok02","chkYKok01"],"SyoTimeH2grp":["chkSyoTimeH2","chkSyoTimeH211","chkSyoTimeH210","chkSyoTimeH209","chkSyoTimeH208","chkSyoTimeH207","chkSyoTimeH206","chkSyoTimeH204","chkSyoTimeH203","chkSyoTimeH202","chkSyoTimeH201","chkSyoTimeH205"],"SupGRP":["chkSup17","chkSup","chkSup39","chkSup38","chkSup37","chkSup36","chkSup35","chkSup33","chkSup34","chkSup32","chkSup31","chkSup30","chkSup29","chkSup28","chkSup27","chkSup26","chkSup25","chkSup24","chkSup23","chkSup22","chkSup20","chkSup19","chkSup18","chkSup16","chkSup15","chkSup12","chkSup14","chkSup11","chkSup10","chkSup09","chkSup21","chkSup08","chkSup13","chkSup07","chkSup06","chkSup05","chkSup04","chkSup03","chkSup02","chkSup01"],"YRyogrp":["chkYRyo","chkYRyo06","chkYRyo07","chkYRyo01","chkYRyo05","chkYRyo02","chkYRyo03","chkYRyo04"],"YSonogrp":["chkYSono","chkYSono01","chkYSono02","chkYSono03"],"YoyakuGRP":["YSonogrp","YRyogrp","YSiyogrp","YSyogrp","YKyogrp","YKokgrp"],"YSiyogrp":["chkYSiyo","chkYSiyo14","chkYSiyo17","chkYSiyo16","chkYSiyo15","chkYSiyo13","chkYSiyo12","chkYSiyo11","chkYSiyo10","chkYSiyo09","chkYSiyo08","chkYSiyo07","chkYSiyo06","chkYSiyo05","chkYSiyo04","chkYSiyo03","chkYSiyo02","chkYSiyo01"],"YSyogrp":["chkYSyo15","chkYSyo","chkYSyo12","chkYSyo11","chkYSyo08","chkYSyo06","chkYSyo05","chkYSyo09","chkYSyo01","chkYSyo02","chkYSyo03","chkYSyo14","chkYSyo04","chkYSyo07","chkYSyo10","chkYSyo13"],"YKyogrp":["chkYKyo04","chkYKyo12","chkYKyo","chkYKyo07","chkYKyo15","chkYKyo14","chkYKyo13","chkYKyo01","chkYKyo06","chkYKyo02終了日","chkYKyo03","chkYKyo08","chkYKyo05","chkYKyo11","chkYKyo09","chkYKyo10"],"CyuGRP":["chkCyu取消除く","cmbShisetu","Label4","cmbDankai","Label2","cmbGyosyu","Label28","Cyu01grp"],"Cyu01grp":["chkCyu01使用日","chkCyu01利用終了日","dtpKikansiteiEnd","dtpKikansiteiStrt","Label6"],"SyoKihongrp":["chkSyoKihon10","chkSyoKihon","chkSyoKihon09","chkSyoKihon02","chkSyoKihon01","chkSyoKihon08","chkSyoKihon07","chkSyoKihon06","chkSyoKihon05","chkSyoKihon03","chkSyoKihon04"],"SyoRyogrp":["chkSyoRyo07","chkSyoRyo06","chkSyoRyo","chkSyoRyo05","chkSyoRyo09","chkSyoRyo03","chkSyoRyo08","chkSyoRyo01","chkSyoRyo02","chkSyoRyo04"],"SyoTimegrp":["chkSyoTime11","chkSyoTime","chkSyoTime18","chkSyoTime17","chkSyoTime16","chkSyoTime15","chkSyoTime14","chkSyoTime13","chkSyoTime12","SyoTimeH3grp","SyoTimeH2grp","chkSyoTime10","SyoTimeH1grp","chkSyoTime09","chkSyoTime08","chkSyoTime06","chkSyoTime05","chkSyoTime04","chkSyoTime03","chkSyoTime02","chkSyoTime01","chkSyoTime07"],"SyoTimeH3grp":["chkSyoTimeH3","chkSyoTimeH311","chkSyoTimeH310","chkSyoTimeH309","chkSyoTimeH308","chkSyoTimeH307","chkSyoTimeH306","chkSyoTimeH304","chkSyoTimeH303","chkSyoTimeH302","chkSyoTimeH301","chkSyoTimeH305"],"MituGRP":["chkMitu","chkMitu12","chkMitu11","chkMitu09","chkMitu08","chkMitu07","chkMitu06","chkMitu05","chkMitu04","chkMitu03","chkMitu10","chkMitu02","chkMitu01","MituMeigrp"],"MituMeigrp":["chkMituMei","chkMituMei12","chkMituMei11","chkMituMei10","chkMituMei09","chkMituMei07","chkMituMei06","chkMituMei05","chkMituMei04","chkMituMei03","chkMituMei08","chkMituMei02","chkMituMei01"],"SyoUchigrp":["chkSyoUchi14","chkSyoUchi","chkSyoUchi24","chkSyoUchi23","chkSyoUchi22","chkSyoUchi21","chkSyoUchi20","chkSyoUchi19","chkSyoUchi18","chkSyoUchi17","chkSyoUchi16","chkSyoUchi15","chkSyoUchi13","chkSyoUchi12","chkSyoUchi11","chkSyoUchi10","chkSyoUchi09","chkSyoUchi08","chkSyoUchi07","chkSyoUchi06","chkSyoUchi05","chkSyoUchi04","chkSyoUchi03","chkSyoUchi02","chkSyoUchi01"],"SyoGRP":["SyoUchigrp","SyoRyogrp","SyoKihongrp","SyoTimegrp","SyoSiyoRgrp","SyoSyoSgrp","SyoBihingrp"]}

export const CHECKED0: string[] = ["radSyoBihin1","radSei1","radMemo1"]
export const DISABLED0: string[] = ["chkSono02","chkMemo","dtpTaisyobiEnd","dtpTaisyobiStart","chkMemo20","chkMemo19","chkMemo18","chkMemo17","chkMemo16","chkMemo15","chkMemo14","chkMemo13","chkMemo12","chkMemo11","chkMemo10","chkMemo08","chkMemo06","chkMemo07","chkMemo05","chkMemo04","chkMemo02","chkMemo03","chkMemo09","chkSono","dtpSiyoubEnd","chkSono04","dtpSiyoubStart","chkSono11","chkSono10","chkSono05","chkSono09","chkSono03","chkSono08","chkSono07","chkSono06","dtpKikansiteiEnd","dtpKikansiteiStrt","chkSono12"]

export interface FormState {
  /** Checked（CheckBox・RadioButton） */
  c: Record<string, boolean>
  /** Enabled（無い名前は使える） */
  e: Record<string, boolean>
  /** ComboBox の Text */
  t: Record<string, string>
  /** DefSet で今日にした DateTimePicker */
  today: string[]
  /** Visible（lblAlert） */
  v: Record<string, boolean>
}

export function initialState(): FormState {
  const c: Record<string, boolean> = {}
  for (const n of CHECKED0) c[n] = true
  const e: Record<string, boolean> = {}
  for (const n of DISABLED0) e[n] = false
  return { c, e, t: {}, today: [], v: {} }
}

const EVENTS: Record<string, string[]> = {"chkYKyo":["h1_Yoyaku01chk_CheckedChanged"],"chkYKok":["h2_Yoyaku02chk_CheckedChanged"],"chkYSyo":["h3_Yoyaku03chk_CheckedChanged"],"chkYRyo":["h4_Yoyaku04chk_CheckedChanged"],"chkYSiyo":["h5_Yoyaku05chk_CheckedChanged"],"chkYSono":["h6_Yoyaku06chk_CheckedChanged"],"chkSyoKihon":["h7_chkSyosai01_CheckedChanged"],"chkSyoTime":["h8_chkSyosai02_CheckedChanged"],"chkSyoTimeH1":["h9_chkSyosai0201_CheckedChanged"],"chkSyoTimeH2":["h10_chkSyosai0202_CheckedChanged"],"chkSyoTimeH3":["h11_chkSyosai0203_CheckedChanged"],"chkSyoRyo":["h12_chkSyosai03_CheckedChanged"],"chkSyoSiyoR":["h13_chkSyosai04_CheckedChanged"],"chkSyoSyoSiyoR":["h14_chkSyosai0401_CheckedChanged"],"chkSyoSyoS":["h15_chkSyosai05_CheckedChanged"],"chkSyoBihin":["h16_chkSyosai06_CheckedChanged"],"chkSyoUchi":["h17_chkSyosai07_CheckedChanged"],"chkSup":["h18_chkSup_CheckedChanged"],"chkMitu":["h19_chkMitu_CheckedChanged"],"chkMituMei":["h20_chkMituMei_CheckedChanged"],"chkSei":["h21_chkSei_CheckedChanged"],"chkSeiMei":["h22_chkSeiMei_CheckedChanged"],"chkNyu":["h23_chkNyu_CheckedChanged"],"chkSono":["h24_chkSono_CheckedChanged"],"chkMemo":["h25_chkMemo_CheckedChanged"],"chkKok":["h26_chkKok_CheckedChanged"],"chkKokTan":["h27_chkKokTan_CheckedChanged"],"chkCyu01利用終了日":["h28_chkCyu01利用終了日_CheckedChanged"],"chkYKyo02終了日":["h29_chkYoyaku01終了日_CheckedChanged"],"chkCyu01使用日":["h30_chkCyu01使用日_CheckedChanged"],"chkSyoKihon03":["h31_chkSyosai01使用日_CheckedChanged","h40_chkSyoKihon03_CheckedChanged"],"cmbGyosyu":["h32_cmbGyosyu_TextChanged"],"cmbShisetu":["h33_cmbShisetu_TextChanged"],"cmbDankai":["h34_cmbDankai_TextChanged"],"chkCyu取消除く":["h35_chkCyu取消除く_CheckedChanged"],"chkSono01使用日":["h36_chkSono使用日_CheckedChanged"],"chkMemo01対象日付":["h37_chkMemo対象日付_CheckedChanged"],"chkSyoKihon01":["h38_chkSyoKihon01_CheckedChanged"],"chkSyoKihon02":["h39_chkSyoKihon02_CheckedChanged"],"chkSyoKihon04":["h41_chkSyoKihon04_CheckedChanged"],"chkSyoKihon05":["h42_chkSyoKihon05_CheckedChanged"],"chkSyoKihon06":["h43_chkSyoKihon06_CheckedChanged"],"chkSyoKihon07":["h44_chkSyoKihon07_CheckedChanged"],"chkSyoKihon08":["h45_chkSyoKihon08_CheckedChanged"],"chkSyoKihon09":["h46_chkSyoKihon09_CheckedChanged"],"chkSyoKihon10":["h47_chkSyoKihon10_CheckedChanged"],"chkSyoTime01":["h48_chkSyoTime01_CheckedChanged"],"chkSyoTime02":["h49_chkSyoTime02_CheckedChanged"],"chkSyoTime03":["h50_chkSyoTime03_CheckedChanged"],"chkSyoTime04":["h51_chkSyoTime04_CheckedChanged"],"chkSyoTime05":["h52_chkSyoTime05_CheckedChanged"],"chkSyoTime06":["h53_chkSyoTime06_CheckedChanged"],"chkSyoTime07":["h54_chkSyoTime07_CheckedChanged"],"chkSyoTime08":["h55_chkSyoTime08_CheckedChanged"],"chkSyoTime09":["h56_chkSyoTime09_CheckedChanged"],"chkSyoTime10":["h57_chkSyoTime10_CheckedChanged"],"chkSyoTime11":["h58_chkSyoTime11_CheckedChanged"],"chkSyoTime12":["h59_chkSyoTime12_CheckedChanged"],"chkSyoTime13":["h60_chkSyoTime13_CheckedChanged"],"chkSyoTime14":["h61_chkSyoTime14_CheckedChanged"],"chkSyoTime15":["h62_chkSyoTime15_CheckedChanged"],"chkSyoTime16":["h63_chkSyoTime16_CheckedChanged"],"chkSyoTime17":["h64_chkSyoTime17_CheckedChanged"],"chkSyoTime18":["h65_chkSyoTime18_CheckedChanged"],"chkSyoTimeH101":["h66_chkSyoTimeH101_CheckedChanged"],"chkSyoTimeH102":["h67_chkSyoTimeH102_CheckedChanged"],"chkSyoTimeH103":["h68_chkSyoTimeH103_CheckedChanged"],"chkSyoTimeH104":["h69_chkSyoTimeH104_CheckedChanged"],"chkSyoTimeH105":["h70_chkSyoTimeH105_CheckedChanged"],"chkSyoTimeH106":["h71_chkSyoTimeH106_CheckedChanged"],"chkSyoTimeH107":["h72_chkSyoTimeH107_CheckedChanged"],"chkSyoTimeH108":["h73_chkSyoTimeH108_CheckedChanged"],"chkSyoTimeH109":["h74_chkSyoTimeH109_CheckedChanged"],"chkSyoTimeH110":["h75_chkSyoTimeH110_CheckedChanged"],"chkSyoTimeH111":["h76_chkSyoTimeH111_CheckedChanged"],"chkSyoTimeH201":["h77_chkSyoTimeH201_CheckedChanged"],"chkSyoTimeH202":["h78_chkSyoTimeH202_CheckedChanged"],"chkSyoTimeH203":["h79_chkSyoTimeH203_CheckedChanged"],"chkSyoTimeH204":["h80_chkSyoTimeH204_CheckedChanged"],"chkSyoTimeH205":["h81_chkSyoTimeH205_CheckedChanged"],"chkSyoTimeH206":["h82_chkSyoTimeH206_CheckedChanged"],"chkSyoTimeH207":["h83_chkSyoTimeH207_CheckedChanged"],"chkSyoTimeH208":["h84_chkSyoTimeH208_CheckedChanged"],"chkSyoTimeH209":["h85_chkSyoTimeH209_CheckedChanged"],"chkSyoTimeH210":["h86_chkSyoTimeH210_CheckedChanged"],"chkSyoTimeH211":["h87_chkSyoTimeH211_CheckedChanged"],"chkSyoTimeH301":["h88_chkSyoTimeH301_CheckedChanged"],"chkSyoTimeH302":["h89_chkSyoTimeH302_CheckedChanged"],"chkSyoTimeH303":["h90_chkSyoTimeH303_CheckedChanged"],"chkSyoTimeH304":["h91_chkSyoTimeH304_CheckedChanged"],"chkSyoTimeH305":["h92_chkSyoTimeH305_CheckedChanged"],"chkSyoTimeH306":["h93_chkSyoTimeH306_CheckedChanged"],"chkSyoTimeH307":["h94_chkSyoTimeH307_CheckedChanged"],"chkSyoTimeH308":["h95_chkSyoTimeH308_CheckedChanged"],"chkSyoTimeH309":["h96_chkSyoTimeH309CheckedChanged"],"chkSyoTimeH310":["h97_chkSyoTimeH310_CheckedChanged"],"chkSyoTimeH311":["h98_chkSyoTimeH311_CheckedChanged"],"chkSyoRyo01":["h99_chkSyoRyo01_CheckedChanged"],"chkSyoRyo02":["h100_chkSyoRyo02_CheckedChanged"],"chkSyoRyo03":["h101_chkSyoRyo03_CheckedChanged"],"chkSyoRyo04":["h102_chkSyoRyo04_CheckedChanged"],"chkSyoRyo05":["h103_chkSyoRyo05_CheckedChanged"],"chkSyoRyo06":["h104_chkSyoRyo06_CheckedChanged"],"chkSyoRyo07":["h105_chkSyoRyo07_CheckedChanged"],"chkSyoRyo08":["h106_chkSyoRyo08_CheckedChanged"],"chkSyoRyo09":["h107_chkSyoRyo09_CheckedChanged"],"chkSyoSiyoR01":["h108_chkSyoSiyoR01_CheckedChanged"],"chkSyoSiyoR02":["h109_chkSyoSiyoR02_CheckedChanged"],"chkSyoSiyoR03":["h110_chkSyoSiyoR03_CheckedChanged"],"chkSyoSiyoR04":["h111_chkSyoSiyoR04_CheckedChanged"],"chkSyoSiyoR05":["h112_chkSyoSiyoR05_CheckedChanged"],"chkSyoSiyoR06":["h113_chkSyoSiyoR06_CheckedChanged"],"chkSyoSiyoR07":["h114_chkSyoSiyoR07_CheckedChanged"],"chkSyoSiyoR08":["h115_chkSyoSiyoR08_CheckedChanged"],"chkSyoSiyoR09":["h116_chkSyoSiyoR09_CheckedChanged"],"chkSyoSiyoR10":["h117_chkSyoSiyoR10_CheckedChanged"],"chkSyoSiyoR11":["h118_chkSyoSiyoR11_CheckedChanged"],"chkSyoSiyoR12":["h119_chkSyoSiyoR12_CheckedChanged"],"chkSyoSiyoR13":["h120_chkSyoSiyoR13_CheckedChanged"],"chkSyoSiyoR14":["h121_chkSyoSiyoR14_CheckedChanged"],"chkSyoSiyoR15":["h122_chkSyoSiyoR15_CheckedChanged"],"chkSyoSiyoR16":["h123_chkSyoSiyoR16_CheckedChanged"],"chkSyoSiyoR17":["h124_chkSyoSiyoR17_CheckedChanged"],"chkSyoSiyoR18":["h125_chkSyoSiyoR18_CheckedChanged"],"chkSyoSiyoR19":["h126_chkSyoSiyoR19_CheckedChanged"],"chkSyoSyoSiyoR01":["h127_chkSyoSyoSiyoR01_CheckedChanged"],"chkSyoSyoSiyoR02":["h128_chkSyoSyoSiyoR02_CheckedChanged"],"chkSyoSyoSiyoR03":["h129_chkSyoSyoSiyoR03_CheckedChanged"],"chkSyoSyoSiyoR04":["h130_chkSyoSyoSiyoR04_CheckedChanged"],"chkSyoSyoSiyoR05":["h131_chkSyoSyoSiyoR05_CheckedChanged"],"chkSyoSyoSiyoR06":["h132_chkSyoSyoSiyoR06_CheckedChanged"],"chkSyoSyoSiyoR07":["h133_chkSyoSyoSiyoR07_CheckedChanged"],"chkSyoSyoSiyoR08":["h134_chkSyoSyoSiyoR08_CheckedChanged"],"chkSyoSyoS01":["h135_chkSyoSyoS01_CheckedChanged"],"chkSyoSyoS02":["h136_chkSyoSyoS02_CheckedChanged"],"chkSyoSyoS03":["h137_chkSyoSyoS03_CheckedChanged"],"chkSyoSyoS04":["h138_chkSyoSyoS04_CheckedChanged"],"chkSyoSyoS05":["h139_chkSyoSyoS05_CheckedChanged"],"chkSyoBihin01":["h140_chkSyoBihin01_CheckedChanged"],"chkSyoBihin02":["h141_chkSyoBihin02_CheckedChanged"],"chkSyoBihin03":["h142_chkSyoBihin03_CheckedChanged"],"chkSyoBihin04":["h143_chkSyoBihin04_CheckedChanged"],"chkSyoBihin05":["h144_chkSyoBihin05_CheckedChanged"],"chkSyoBihin06":["h145_chkSyoBihin06_CheckedChanged"],"chkSyoBihin07":["h146_chkSyoBihin07_CheckedChanged"],"chkSyoBihin08":["h147_chkSyoBihin08_CheckedChanged"],"chkSyoBihin09":["h148_chkSyoBihin09_CheckedChanged"],"chkSyoBihin10":["h149_chkSyoBihin10_CheckedChanged"],"chkSyoBihin11":["h150_chkSyoBihin11_CheckedChanged"],"chkSyoBihin12":["h151_chkSyoBihin12_CheckedChanged"],"chkSyoBihin13":["h152_chkSyoBihin13_CheckedChanged"],"chkSyoBihin14":["h153_chkSyoBihin14_CheckedChanged"],"chkSyoBihin16":["h154_chkSyoBihin15_CheckedChanged"],"chkSyoBihin17":["h155_chkSyoBihin16_CheckedChanged"],"chkSyoBihin18":["h156_chkSyoBihin17_CheckedChanged"],"chkSyoBihin19":["h157_chkSyoBihin18_CheckedChanged"],"chkSyoBihin20":["h158_chkSyoBihin19_CheckedChanged"],"chkSyoBihin21":["h159_chkSyoBihin20_CheckedChanged"],"chkSyoBihin22":["h160_chkSyoBihin21_CheckedChanged"],"chkSyoBihin23":["h161_chkSyoBihin22_CheckedChanged"],"chkSyoUchi01":["h162_chkSyoUchi01_CheckedChanged"],"chkSyoUchi02":["h163_chkSyoUchi02_CheckedChanged"],"chkSyoUchi03":["h164_chkSyoUchi03_CheckedChanged"],"chkSyoUchi04":["h165_chkSyoUchi04_CheckedChanged"],"chkSyoUchi05":["h166_chkSyoUchi05_CheckedChanged"],"chkSyoUchi06":["h167_chkSyoUchi06_CheckedChanged"],"chkSyoUchi07":["h168_chkSyoUchi07_CheckedChanged"],"chkSyoUchi08":["h169_chkSyoUchi08_CheckedChanged"],"chkSyoUchi09":["h170_chkSyoUchi09_CheckedChanged"],"chkSyoUchi10":["h171_chkSyoUchi10_CheckedChanged"],"chkSyoUchi11":["h172_chkSyoUchi11_CheckedChanged"],"chkSyoUchi12":["h173_chkSyoUchi12_CheckedChanged"],"chkSyoUchi13":["h174_chkSyoUchi13_CheckedChanged"],"chkSyoUchi15":["h175_chkSyoUchi14_CheckedChanged"],"chkSyoUchi16":["h176_chkSyoUchi15_CheckedChanged"],"chkSyoUchi17":["h177_chkSyoUchi16_CheckedChanged"],"chkSyoUchi18":["h178_chkSyoUchi17_CheckedChanged"],"chkSyoUchi19":["h179_chkSyoUchi18_CheckedChanged"],"chkSyoUchi20":["h180_chkSyoUchi19_CheckedChanged"],"chkSyoUchi21":["h181_chkSyoUchi20_CheckedChanged"],"chkSyoUchi22":["h182_chkSyoUchi21_CheckedChanged"],"chkSyoUchi23":["h183_chkSyoUchi22_CheckedChanged"],"chkSyoUchi24":["h184_chkSyoUchi23_CheckedChanged"],"chkSup01":["h185_chkSup01_CheckedChanged"],"chkSup02":["h186_chkSup02_CheckedChanged"],"chkSup03":["h187_chkSup03_CheckedChanged"],"chkSup04":["h188_chkSup04_CheckedChanged"],"chkSup05":["h189_chkSup05_CheckedChanged"],"chkSup06":["h190_chkSup06_CheckedChanged"],"chkSup07":["h191_chkSup07_CheckedChanged"],"chkSup08":["h192_chkSup08_CheckedChanged"],"chkSup09":["h193_chkSup09_CheckedChanged"],"chkSup10":["h194_chkSup10_CheckedChanged"],"chkSup11":["h195_chkSup11_CheckedChanged"],"chkSup12":["h196_chkSup12_CheckedChanged"],"chkSup13":["h197_chkSup13_CheckedChanged"],"chkSup14":["h198_chkSup14_CheckedChanged"],"chkSup15":["h199_chkSup15_CheckedChanged"],"chkSup16":["h200_chkSup16_CheckedChanged"],"chkSup17":["h201_chkSup17_CheckedChanged"],"chkSup18":["h202_chkSup18_CheckedChanged"],"chkSup19":["h203_chkSup19_CheckedChanged"],"chkSup20":["h204_chkSup20_CheckedChanged"],"chkSup21":["h205_chkSup21_CheckedChanged"],"chkSup22":["h206_chkSup22_CheckedChanged"],"chkSup23":["h207_chkSup23_CheckedChanged"],"chkSup24":["h208_chkSup24_CheckedChanged"],"chkSup25":["h209_chkSup25_CheckedChanged"],"chkSup26":["h210_chkSup26_CheckedChanged"],"chkSup27":["h211_chkSup27_CheckedChanged"],"chkSup28":["h212_chkSup28_CheckedChanged"],"chkSup29":["h213_chkSup29_CheckedChanged"],"chkSup30":["h214_chkSup30_CheckedChanged"],"chkSup31":["h215_chkSup31_CheckedChanged"],"chkSup32":["h216_chkSup32_CheckedChanged"],"chkSup33":["h217_chkSup33_CheckedChanged"],"chkSup34":["h218_chkSup34_CheckedChanged"],"chkSup35":["h219_chkSup35_CheckedChanged"],"chkSup36":["h220_chkSup36_CheckedChanged"],"chkSup37":["h221_chkSup37_CheckedChanged"],"chkSup38":["h222_chkSup38_CheckedChanged"],"chkSup39":["h223_chkSup39_CheckedChanged"],"chkMitu01":["h224_chkMitu01_CheckedChanged"],"chkMitu02":["h225_chkMitu02_CheckedChanged"],"chkMitu03":["h226_chkMitu03_CheckedChanged"],"chkMitu04":["h227_chkMitu04_CheckedChanged"],"chkMitu05":["h228_chkMitu05_CheckedChanged"],"chkMitu06":["h229_chkMitu06_CheckedChanged"],"chkMitu07":["h230_chkMitu07_CheckedChanged"],"chkMitu08":["h231_chkMitu08_CheckedChanged"],"chkMitu09":["h232_chkMitu09_CheckedChanged"],"chkMitu10":["h233_chkMitu10_CheckedChanged"],"chkMitu11":["h234_chkMitu11_CheckedChanged"],"chkMitu12":["h235_chkMitu12_CheckedChanged"],"chkMituMei01":["h236_chkMituMei01_CheckedChanged"],"chkMituMei02":["h237_chkMituMei02_CheckedChanged"],"chkMituMei03":["h238_chkMituMei03_CheckedChanged"],"chkMituMei04":["h239_chkMituMei04_CheckedChanged"],"chkMituMei05":["h240_chkMituMei05_CheckedChanged"],"chkMituMei06":["h241_chkMituMei06_CheckedChanged"],"chkMituMei07":["h242_chkMituMei07_CheckedChanged"],"chkMituMei08":["h243_chkMituMei08_CheckedChanged"],"chkMituMei09":["h244_chkMituMei09_CheckedChanged"],"chkMituMei10":["h245_chkMituMei10_CheckedChanged"],"chkMituMei11":["h246_chkMituMei11_CheckedChanged"],"chkMituMei12":["h247_chkMituMei12_CheckedChanged"],"chkSei01":["h248_chkSei01_CheckedChanged"],"chkSei02":["h249_chkSei02_CheckedChanged"],"chkSei03":["h250_chkSei03_CheckedChanged"],"chkSei04":["h251_chkSei04_CheckedChanged"],"chkSei05":["h252_chkSei05_CheckedChanged"],"chkSei06":["h253_chkSei06_CheckedChanged"],"chkSei07":["h254_chkSei07_CheckedChanged"],"chkSei08":["h255_chkSei08_CheckedChanged"],"chkSei09":["h256_chkSei09_CheckedChanged"],"chkSei10":["h257_chkSei10_CheckedChanged"],"chkSei11":["h258_chkSei11_CheckedChanged"],"chkSei12":["h259_chkSei12_CheckedChanged"],"chkSei13":["h260_chkSei13_CheckedChanged"],"chkSei14":["h261_chkSei14_CheckedChanged"],"chkSei15":["h262_chkSei15_CheckedChanged"],"chkSei16":["h263_chkSei16_CheckedChanged"],"chkSei17":["h264_chkSei17_CheckedChanged"],"chkSei18":["h265_chkSei18_CheckedChanged"],"chkSei19":["h266_chkSei19_CheckedChanged"],"chkSei20":["h267_chkSei20_CheckedChanged"],"chkSei21":["h268_chkSei21_CheckedChanged"],"chkSei22":["h269_chkSei22_CheckedChanged"],"chkSei23":["h270_chkSei23_CheckedChanged"],"chkSei24":["h271_chkSei24_CheckedChanged"],"chkSei25":["h272_chkSei25_CheckedChanged"],"chkSei26":["h273_chkSei26_CheckedChanged"],"chkSei27":["h274_chkSei27_CheckedChanged"],"chkSeiMei01":["h275_chkSeiMei01_CheckedChanged"],"chkSeiMei02":["h276_chkSeiMei02_CheckedChanged"],"chkSeiMei03":["h277_chkSeiMei03_CheckedChanged"],"chkSeiMei04":["h278_chkSeiMei04_CheckedChanged"],"chkSeiMei05":["h279_chkSeiMei05_CheckedChanged"],"chkSeiMei06":["h280_chkSeiMei06_CheckedChanged"],"chkSeiMei07":["h281_chkSeiMei07_CheckedChanged"],"chkSeiMei08":["h282_chkSeiMei08_CheckedChanged"],"chkSeiMei09":["h283_chkSeiMei09_CheckedChanged"],"chkSeiMei10":["h284_chkSeiMei10_CheckedChanged"],"chkSeiMei11":["h285_chkSeiMei11_CheckedChanged"],"chkSeiMei12":["h286_chkSeiMei12_CheckedChanged"],"chkSeiMei13":["h287_chkSeiMei13_CheckedChanged"],"chkSeiMei14":["h288_chkSeiMei14_CheckedChanged"],"chkSeiMei15":["h289_chkSeiMei15_CheckedChanged"],"chkSeiMei16":["h290_chkSeiMei16_CheckedChanged"],"chkNyu01":["h291_chkNyu01_CheckedChanged"],"chkNyu02":["h292_chkNyu02_CheckedChanged"],"chkNyu03":["h293_chkNyu03_CheckedChanged"],"chkNyu04":["h294_chkNyu04_CheckedChanged"],"chkNyu05":["h295_chkNyu05_CheckedChanged"],"chkNyu06":["h296_chkNyu06_CheckedChanged"],"chkNyu07":["h297_chkNyu07_CheckedChanged"],"chkNyu08":["h298_chkNyu08_CheckedChanged"],"chkNyu09":["h299_chkNyu09_CheckedChanged"],"chkNyu10":["h300_chkNyu10_CheckedChanged"],"chkNyu11":["h301_chkNyu11_CheckedChanged"],"chkNyu12":["h302_chkNyu12_CheckedChanged"],"chkNyu13":["h303_chkNyu13_CheckedChanged"],"chkNyu14":["h304_chkNyu14_CheckedChanged"],"chkNyu15":["h305_chkNyu15_CheckedChanged"],"chkNyu16":["h306_chkNyu16_CheckedChanged"],"chkKok01":["h307_chkKok01_CheckedChanged"],"chkKok02":["h308_chkKok02_CheckedChanged"],"chkKok03":["h309_chkKok03_CheckedChanged"],"chkKok04":["h310_chkKok04_CheckedChanged"],"chkKok05":["h311_chkKok05_CheckedChanged"],"chkKok06":["h312_chkKok06_CheckedChanged"],"chkKok07":["h313_chkKok07_CheckedChanged"],"chkKok08":["h314_chkKok08_CheckedChanged"],"chkKok09":["h315_chkKok09_CheckedChanged"],"chkKok10":["h316_chkKok10_CheckedChanged"],"chkKok11":["h317_chkKok11_CheckedChanged"],"chkKok12":["h318_chkKok12_CheckedChanged"],"chkKok13":["h319_chkKok13_CheckedChanged"],"chkKok14":["h320_chkKok14_CheckedChanged"],"chkKok15":["h321_chkKok15_CheckedChanged"],"chkKok16":["h322_chkKok16_CheckedChanged"],"chkKok17":["h323_chkKok17_CheckedChanged"],"chkKok18":["h324_chkKok18_CheckedChanged"],"chkKok19":["h325_chkKok19_CheckedChanged"],"chkKok20":["h326_chkKok20_CheckedChanged"],"chkKok21":["h327_chkKok21_CheckedChanged"],"chkKok22":["h328_chkKok22_CheckedChanged"],"chkKok23":["h329_chkKok23_CheckedChanged"],"chkKok24":["h330_chkKok24_CheckedChanged"],"chkKok25":["h331_chkKok25_CheckedChanged"],"chkKok26":["h332_chkKok26_CheckedChanged"],"chkKokTan01":["h333_chkKokTan01_CheckedChanged"],"chkKokTan02":["h334_chkKokTan02_CheckedChanged"],"chkKokTan03":["h335_chkKokTan03_CheckedChanged"],"chkKokTan04":["h336_chkKokTan04_CheckedChanged"],"chkKokTan05":["h337_chkKokTan05_CheckedChanged"],"chkKokTan06":["h338_chkKokTan06_CheckedChanged"],"chkKokTan07":["h339_chkKokTan07_CheckedChanged"],"chkKokTan08":["h340_chkKokTan08_CheckedChanged"],"chkKokTan09":["h341_chkKokTan09_CheckedChanged"]}

export class Form062 {
  s: FormState

  constructor(s: FormState) {
    this.s = { c: { ...s.c }, e: { ...s.e }, t: { ...s.t }, today: [], v: { ...s.v } }
  }

  kids(p: string): string[] {
    return KIDS[p] ?? []
  }

  is(n: string, t: string): boolean {
    return TYPES[n] === t
  }

  chk(n: string): boolean {
    return this.s.c[n] === true
  }

  en(n: string): boolean {
    return this.s.e[n] !== false
  }

  text(n: string): string {
    return this.s.t[n] ?? ''
  }

  private fire(n: string) {
    for (const h of EVENTS[n] ?? []) (this as unknown as Record<string, () => void>)[h]()
  }

  /** Checked を変える（変わったときだけ CheckedChanged。RadioButton は同じ枠のほかを外す） */
  setChecked(n: string, v: boolean) {
    if (this.chk(n) === v) return
    this.s.c[n] = v
    if (v && TYPES[n] === 'RadioButton') {
      for (const p of Object.keys(KIDS)) {
        if (!KIDS[p].includes(n)) continue
        for (const o of KIDS[p]) if (o !== n && TYPES[o] === 'RadioButton') this.setChecked(o, false)
      }
    }
    this.fire(n)
  }

  setEnabled(n: string, v: boolean) {
    this.s.e[n] = v
  }

  setVisible(n: string, v: boolean) {
    this.s.v[n] = v
  }

  /** ComboBox の Text を変える（変わったときだけ TextChanged） */
  setText(n: string, v: string) {
    if (this.text(n) === v) return
    this.s.t[n] = v
    this.fire(n)
  }

  setToday(n: string) {
    this.s.today.push(n)
  }

  /** 現行 AllClear */
  AllClear() {
    this.CyusyutuSet(true)
    this.setEnabled('dtpKikansiteiStrt', false)
    this.setEnabled('dtpKikansiteiEnd', false)
    this.ShisetuSet(false)
    this.YoyakuSyosaiSet(false)
    this.SupportSet(false)
    this.MitumoriSet(false)
    this.SeikyuSet(false)
    this.NyukinSet(false)
    this.SonotaSet(true)
    this.MemojohoSet(true)
    for (const item of this.kids('MemoGRP')) {
      if (this.is(item, 'RadioButton')) {
        this.setEnabled(item, false)
      }
    }
    this.KokyakujohoSet(true)
  }

  /** 現行 DefSet */
  DefSet() {
    this.setToday('dtpKikansiteiStrt')
    this.setToday('dtpKikansiteiEnd')
    this.setToday('dtpSiyoubStart')
    this.setToday('dtpSiyoubEnd')
    this.setToday('dtpTaisyobiStart')
    this.setToday('dtpTaisyobiEnd')
    this.setText('cmbGyosyu', '')
    this.setText('cmbShisetu', '')
    // 現行 cmbDankai.SelectedValue = -1（DataSource が無いので何も変わらない）
    this.setChecked('radSyoBihin3', true)
    this.setChecked('radSei3', true)
    this.setChecked('radMemo1', true)
  }

  /** 現行 AllChkOFF */
  AllChkOFF() {
    for (const item of this.kids('CyuGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('Cyu01grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('YKyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('YKokgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('YSyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('YRyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('YSiyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('YSonogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoKihongrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoTimegrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoTimeH1grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoTimeH2grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoTimeH3grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoRyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoSiyoRgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoSyoSiyoRgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoSyoSgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoBihingrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SyoUchigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SupGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('MituGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('MituMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SeiGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SeiMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('NyuGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('SonoGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('MemoGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('KokGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
    for (const item of this.kids('KokTangrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, false)
      }
    }
  }

  /** 現行 Yoyaku01chk_CheckedChanged（Handles chkYKyo.CheckedChanged） */
  h1_Yoyaku01chk_CheckedChanged() {
    for (const item of this.kids('YKyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkYKyo'))
      }
    }
  }

  /** 現行 Yoyaku02chk_CheckedChanged（Handles chkYKok.CheckedChanged） */
  h2_Yoyaku02chk_CheckedChanged() {
    for (const item of this.kids('YKokgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkYKok'))
      }
    }
  }

  /** 現行 Yoyaku03chk_CheckedChanged（Handles chkYSyo.CheckedChanged） */
  h3_Yoyaku03chk_CheckedChanged() {
    for (const item of this.kids('YSyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkYSyo'))
      }
    }
  }

  /** 現行 Yoyaku04chk_CheckedChanged（Handles chkYRyo.CheckedChanged） */
  h4_Yoyaku04chk_CheckedChanged() {
    for (const item of this.kids('YRyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkYRyo'))
      }
    }
  }

  /** 現行 Yoyaku05chk_CheckedChanged（Handles chkYSiyo.CheckedChanged） */
  h5_Yoyaku05chk_CheckedChanged() {
    for (const item of this.kids('YSiyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkYSiyo'))
      }
    }
  }

  /** 現行 Yoyaku06chk_CheckedChanged（Handles chkYSono.CheckedChanged） */
  h6_Yoyaku06chk_CheckedChanged() {
    for (const item of this.kids('YSonogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkYSono'))
      }
    }
  }

  /** 現行 chkSyosai01_CheckedChanged（Handles chkSyoKihon.CheckedChanged） */
  h7_chkSyosai01_CheckedChanged() {
    for (const item of this.kids('SyoKihongrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoKihon'))
      }
    }
  }

  /** 現行 chkSyosai02_CheckedChanged（Handles chkSyoTime.CheckedChanged） */
  h8_chkSyosai02_CheckedChanged() {
    for (const item of this.kids('SyoTimegrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoTime'))
      }
    }
    for (const item of this.kids('SyoTimeH1grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoTime'))
      }
    }
    for (const item of this.kids('SyoTimeH2grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoTime'))
      }
    }
    for (const item of this.kids('SyoTimeH3grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoTime'))
      }
    }
  }

  /** 現行 chkSyosai0201_CheckedChanged（Handles chkSyoTimeH1.CheckedChanged） */
  h9_chkSyosai0201_CheckedChanged() {
    for (const item of this.kids('SyoTimeH1grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoTimeH1'))
      }
    }
  }

  /** 現行 chkSyosai0202_CheckedChanged（Handles chkSyoTimeH2.CheckedChanged） */
  h10_chkSyosai0202_CheckedChanged() {
    for (const item of this.kids('SyoTimeH2grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoTimeH2'))
      }
    }
  }

  /** 現行 chkSyosai0203_CheckedChanged（Handles chkSyoTimeH3.CheckedChanged） */
  h11_chkSyosai0203_CheckedChanged() {
    for (const item of this.kids('SyoTimeH3grp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoTimeH3'))
      }
    }
  }

  /** 現行 chkSyosai03_CheckedChanged（Handles chkSyoRyo.CheckedChanged） */
  h12_chkSyosai03_CheckedChanged() {
    for (const item of this.kids('SyoRyogrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoRyo'))
      }
    }
  }

  /** 現行 chkSyosai04_CheckedChanged（Handles chkSyoSiyoR.CheckedChanged） */
  h13_chkSyosai04_CheckedChanged() {
    for (const item of this.kids('SyoSiyoRgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoSiyoR'))
      }
    }
    for (const item of this.kids('SyoSyoSiyoRgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoSiyoR'))
      }
    }
  }

  /** 現行 chkSyosai0401_CheckedChanged（Handles chkSyoSyoSiyoR.CheckedChanged） */
  h14_chkSyosai0401_CheckedChanged() {
    for (const item of this.kids('SyoSyoSiyoRgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoSyoSiyoR'))
      }
    }
  }

  /** 現行 chkSyosai05_CheckedChanged（Handles chkSyoSyoS.CheckedChanged） */
  h15_chkSyosai05_CheckedChanged() {
    for (const item of this.kids('SyoSyoSgrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoSyoS'))
      }
    }
  }

  /** 現行 chkSyosai06_CheckedChanged（Handles chkSyoBihin.CheckedChanged） */
  h16_chkSyosai06_CheckedChanged() {
    for (const item of this.kids('SyoBihingrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoBihin'))
      }
    }
  }

  /** 現行 chkSyosai07_CheckedChanged（Handles chkSyoUchi.CheckedChanged） */
  h17_chkSyosai07_CheckedChanged() {
    for (const item of this.kids('SyoUchigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSyoUchi'))
      }
    }
  }

  /** 現行 chkSup_CheckedChanged（Handles chkSup.CheckedChanged） */
  h18_chkSup_CheckedChanged() {
    for (const item of this.kids('SupGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSup'))
      }
    }
  }

  /** 現行 chkMitu_CheckedChanged（Handles chkMitu.CheckedChanged） */
  h19_chkMitu_CheckedChanged() {
    for (const item of this.kids('MituGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkMitu'))
      }
    }
    for (const item of this.kids('MituMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkMitu'))
      }
    }
  }

  /** 現行 chkMituMei_CheckedChanged（Handles chkMituMei.CheckedChanged） */
  h20_chkMituMei_CheckedChanged() {
    for (const item of this.kids('MituMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkMituMei'))
      }
    }
  }

  /** 現行 chkSei_CheckedChanged（Handles chkSei.CheckedChanged） */
  h21_chkSei_CheckedChanged() {
    for (const item of this.kids('SeiGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSei'))
      }
    }
    for (const item of this.kids('SeiMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSei'))
      }
    }
  }

  /** 現行 chkSeiMei_CheckedChanged（Handles chkSeiMei.CheckedChanged） */
  h22_chkSeiMei_CheckedChanged() {
    for (const item of this.kids('SeiMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSeiMei'))
      }
    }
  }

  /** 現行 chkNyu_CheckedChanged（Handles chkNyu.CheckedChanged） */
  h23_chkNyu_CheckedChanged() {
    for (const item of this.kids('NyuGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkNyu'))
      }
    }
  }

  /** 現行 chkSono_CheckedChanged（Handles chkSono.CheckedChanged） */
  h24_chkSono_CheckedChanged() {
    for (const item of this.kids('SonoGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkSono'))
      }
    }
  }

  /** 現行 chkMemo_CheckedChanged（Handles chkMemo.CheckedChanged） */
  h25_chkMemo_CheckedChanged() {
    for (const item of this.kids('MemoGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkMemo'))
      }
    }
  }

  /** 現行 chkKok_CheckedChanged（Handles chkKok.CheckedChanged） */
  h26_chkKok_CheckedChanged() {
    for (const item of this.kids('KokGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkKok'))
      }
    }
    for (const item of this.kids('KokTangrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkKok'))
      }
    }
  }

  /** 現行 chkKokTan_CheckedChanged（Handles chkKokTan.CheckedChanged） */
  h27_chkKokTan_CheckedChanged() {
    for (const item of this.kids('KokTangrp')) {
      if (this.is(item, 'CheckBox')) {
        this.setChecked(item, this.chk('chkKokTan'))
      }
    }
  }

  /** 現行 chkCyu01利用終了日_CheckedChanged（Handles chkCyu01利用終了日.CheckedChanged） */
  h28_chkCyu01利用終了日_CheckedChanged() {
    if (this.chk('chkCyu01利用終了日')) {
      this.setEnabled('dtpKikansiteiStrt', this.chk('chkCyu01利用終了日'))
      this.setEnabled('dtpKikansiteiEnd', this.chk('chkCyu01利用終了日'))
      this.setChecked('chkCyu01使用日', false)
      this.setEnabled('chkCyu01使用日', false)
      this.setEnabled('chkSono01使用日', false)
      this.setEnabled('chkMemo01対象日付', false)
      this.ShisetuSet(true)
      this.YoyakuSyosaiSet(true)
      this.SupportSet(true)
      this.MitumoriSet(true)
      this.SeikyuSet(true)
      this.NyukinSet(true)
      this.SonotaSet(false)
      this.MemojohoSet(false)
      this.setChecked('chkYKyo02終了日', true)
    } else {
      this.setChecked('chkYKyo02終了日', false)
      this.AllClear()
      this.setEnabled('chkCyu01利用終了日', true)
      this.setEnabled('chkCyu01使用日', true)
      this.LastCHK()
    }
    if (this.text('cmbDankai') !== '') {
      this.setChecked('chkYKyo05', true)
    } else {
      this.setChecked('chkYKyo05', false)
    }
  }

  /** 現行 chkYoyaku01終了日_CheckedChanged（Handles chkYKyo02終了日.CheckedChanged） */
  h29_chkYoyaku01終了日_CheckedChanged() {
    if (this.chk('chkCyu01利用終了日')) {
      this.setChecked('chkYKyo02終了日', true)
    }
  }

  /** 現行 chkCyu01使用日_CheckedChanged（Handles chkCyu01使用日.CheckedChanged） */
  h30_chkCyu01使用日_CheckedChanged() {
    if (this.chk('chkCyu01使用日')) {
      this.setEnabled('dtpKikansiteiStrt', this.chk('chkCyu01使用日'))
      this.setEnabled('dtpKikansiteiEnd', this.chk('chkCyu01使用日'))
      this.setChecked('chkCyu01利用終了日', false)
      this.setEnabled('chkCyu01利用終了日', false)
      this.setEnabled('chkSono01使用日', false)
      this.setEnabled('chkMemo01対象日付', false)
      this.ShisetuSet(true)
      this.YoyakuSyosaiSet(true)
      this.SupportSet(false)
      this.MitumoriSet(false)
      this.SeikyuSet(false)
      this.NyukinSet(false)
      this.SonotaSet(false)
      this.MemojohoSet(false)
      this.setChecked('chkSyoKihon03', true)
    } else {
      this.setChecked('chkSyoKihon03', false)
      this.AllClear()
      this.setEnabled('chkCyu01利用終了日', true)
      this.setEnabled('chkCyu01使用日', true)
      this.LastCHK()
    }
    if (this.text('cmbDankai') !== '') {
      this.setChecked('chkYKyo05', true)
    } else {
      this.setChecked('chkYKyo05', false)
    }
  }

  /** 現行 chkSyosai01使用日_CheckedChanged（Handles chkSyoKihon03.CheckedChanged） */
  h31_chkSyosai01使用日_CheckedChanged() {
    if (this.chk('chkCyu01使用日')) {
      this.setChecked('chkSyoKihon03', true)
    }
  }

  /** 現行 cmbGyosyu_TextChanged（Handles cmbGyosyu.TextChanged） */
  h32_cmbGyosyu_TextChanged() {
    if (this.chk('chkCyu01利用終了日') === false && this.chk('chkCyu01使用日') === false) {
      this.LastCHK()
    }
  }

  /** 現行 cmbShisetu_TextChanged（Handles cmbShisetu.TextChanged） */
  h33_cmbShisetu_TextChanged() {
    if (this.chk('chkCyu01利用終了日') === false && this.chk('chkCyu01使用日') === false) {
      this.LastCHK()
    }
  }

  /** 現行 cmbDankai_TextChanged（Handles cmbDankai.TextChanged） */
  h34_cmbDankai_TextChanged() {
    if (this.chk('chkCyu01利用終了日') === false && this.chk('chkCyu01使用日') === false) {
      this.LastCHK()
    }
    if (this.text('cmbDankai') !== '') {
      this.setChecked('chkYKyo05', true)
    } else {
      this.setChecked('chkYKyo05', false)
    }
  }

  /** 現行 chkCyu取消除く_CheckedChanged（Handles chkCyu取消除く.CheckedChanged） */
  h35_chkCyu取消除く_CheckedChanged() {
    if (this.chk('chkCyu01利用終了日') === false && this.chk('chkCyu01使用日') === false) {
      this.LastCHK()
    }
  }

  /** 現行 LastCHK */
  LastCHK() {
    if (this.text('cmbGyosyu') === '' && this.text('cmbShisetu') === '' && this.text('cmbDankai') === '' && !this.chk('chkCyu取消除く')) {
      this.setEnabled('chkSono01使用日', true)
      this.setEnabled('chkMemo01対象日付', true)
    } else if (this.text('cmbGyosyu') === '' && this.text('cmbShisetu') !== '' && this.text('cmbDankai') === '' && !this.chk('chkCyu取消除く')) {
      this.setEnabled('chkSono01使用日', false)
      this.setEnabled('chkMemo01対象日付', true)
    } else {
      this.setEnabled('chkSono01使用日', false)
      this.setEnabled('chkMemo01対象日付', false)
    }
  }

  /** 現行 chkSono使用日_CheckedChanged（Handles chkSono01使用日.CheckedChanged） */
  h36_chkSono使用日_CheckedChanged() {
    this.setEnabled('dtpSiyoubStart', this.chk('chkSono01使用日'))
    this.setEnabled('dtpSiyoubEnd', this.chk('chkSono01使用日'))
    for (const item of this.kids('SonoGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setEnabled(item, this.chk('chkSono01使用日'))
      }
    }
    if (this.chk('chkSono01使用日')) {
      this.CyusyutuSet(false)
      this.ShisetuSet(false)
      this.YoyakuSyosaiSet(false)
      this.SupportSet(false)
      this.MitumoriSet(false)
      this.SeikyuSet(false)
      this.NyukinSet(false)
      this.MemojohoSet(false)
      this.KokyakujohoSet(false)
    } else {
      this.AllClear()
      this.setEnabled('chkSono01使用日', true)
    }
  }

  /** 現行 chkMemo対象日付_CheckedChanged（Handles chkMemo01対象日付.CheckedChanged） */
  h37_chkMemo対象日付_CheckedChanged() {
    this.setEnabled('dtpTaisyobiStart', this.chk('chkMemo01対象日付'))
    this.setEnabled('dtpTaisyobiEnd', this.chk('chkMemo01対象日付'))
    for (const item of this.kids('MemoGRP')) {
      if (this.is(item, 'CheckBox')) {
        this.setEnabled(item, this.chk('chkMemo01対象日付'))
      }
      if (this.is(item, 'RadioButton')) {
        this.setEnabled(item, this.chk('chkMemo01対象日付'))
      }
    }
    if (this.chk('chkMemo01対象日付')) {
      this.CyuGRPSet(true)
      this.Cyu01Set(false)
      this.ShisetuSet(false)
      this.YoyakuSyosaiSet(false)
      this.SupportSet(false)
      this.MitumoriSet(false)
      this.SeikyuSet(false)
      this.NyukinSet(false)
      this.SonotaSet(false)
      this.KokyakujohoSet(false)
      this.setEnabled('cmbGyosyu', false)
      this.setEnabled('cmbDankai', false)
      this.setEnabled('chkCyu取消除く', false)
    } else {
      this.AllClear()
      this.setEnabled('chkMemo01対象日付', true)
      this.setEnabled('cmbGyosyu', true)
      this.setEnabled('cmbDankai', true)
      this.setEnabled('chkCyu取消除く', true)
    }
  }

  /** 現行 ChckBoxSet */
  ChckBoxSet(item: string, Disp: boolean) {
    if (this.is(item, 'CheckBox')) {
      this.setEnabled(item, Disp)
      if (Disp) {
      } else {
        this.setChecked(item, Disp)
      }
    }
  }

  /** 現行 CyusyutuSet */
  CyusyutuSet(Disp: boolean) {
    this.CyuGRPSet(Disp)
    this.Cyu01Set(Disp)
  }

  /** 現行 CyuGRPSet */
  CyuGRPSet(Disp: boolean) {
    for (const item of this.kids('CyuGRP')) {
      this.ChckBoxSet(item, Disp)
      if (this.is(item, 'ComboBox')) {
        this.setEnabled(item, Disp)
      }
    }
  }

  /** 現行 Cyu01Set */
  Cyu01Set(Disp: boolean) {
    for (const item of this.kids('Cyu01grp')) {
      this.ChckBoxSet(item, Disp)
      if (this.is(item, 'DateTimePicker')) {
        this.setEnabled(item, Disp)
      }
    }
  }

  /** 現行 ShisetuSet */
  ShisetuSet(Disp: boolean) {
    for (const item of this.kids('YKyogrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('YKokgrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('YSyogrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('YRyogrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('YSiyogrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('YSonogrp')) {
      this.ChckBoxSet(item, Disp)
    }
  }

  /** 現行 YoyakuSyosaiSet */
  YoyakuSyosaiSet(Disp: boolean) {
    for (const item of this.kids('SyoKihongrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoTimegrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoTimeH1grp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoTimeH2grp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoTimeH3grp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoRyogrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoSiyoRgrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoSyoSiyoRgrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoSyoSgrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoBihingrp')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SyoBihingrp')) {
      if (this.is(item, 'RadioButton')) {
        this.setEnabled(item, Disp)
      }
    }
    for (const item of this.kids('SyoUchigrp')) {
      this.ChckBoxSet(item, Disp)
    }
  }

  /** 現行 SupportSet */
  SupportSet(Disp: boolean) {
    for (const item of this.kids('SupGRP')) {
      this.ChckBoxSet(item, Disp)
    }
  }

  /** 現行 MitumoriSet */
  MitumoriSet(Disp: boolean) {
    for (const item of this.kids('MituGRP')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('MituMeigrp')) {
      this.ChckBoxSet(item, Disp)
    }
  }

  /** 現行 SeikyuSet */
  SeikyuSet(Disp: boolean) {
    for (const item of this.kids('SeiGRP')) {
      if (this.is(item, 'RadioButton')) {
        this.setEnabled(item, Disp)
      }
    }
    for (const item of this.kids('SeiGRP')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('SeiMeigrp')) {
      this.ChckBoxSet(item, Disp)
    }
  }

  /** 現行 NyukinSet */
  NyukinSet(Disp: boolean) {
    for (const item of this.kids('NyuGRP')) {
      this.ChckBoxSet(item, Disp)
    }
  }

  /** 現行 SonotaSet */
  SonotaSet(Disp: boolean) {
    if (Disp) {
      this.setEnabled('chkSono01使用日', true)
    } else {
      for (const item of this.kids('SonoGRP')) {
        this.ChckBoxSet(item, Disp)
      }
    }
  }

  /** 現行 MemojohoSet */
  MemojohoSet(Disp: boolean) {
    if (Disp) {
      this.setEnabled('chkMemo01対象日付', true)
    } else {
      for (const item of this.kids('MemoGRP')) {
        if (this.is(item, 'RadioButton')) {
          this.setEnabled(item, Disp)
        }
        this.ChckBoxSet(item, Disp)
      }
    }
  }

  /** 現行 KokyakujohoSet */
  KokyakujohoSet(Disp: boolean) {
    for (const item of this.kids('KokGRP')) {
      this.ChckBoxSet(item, Disp)
    }
    for (const item of this.kids('KokTangrp')) {
      this.ChckBoxSet(item, Disp)
    }
  }

  /** 現行 chkSyoKihon01_CheckedChanged（Handles chkSyoKihon01.CheckedChanged） */
  h38_chkSyoKihon01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon02_CheckedChanged（Handles chkSyoKihon02.CheckedChanged） */
  h39_chkSyoKihon02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon03_CheckedChanged（Handles chkSyoKihon03.CheckedChanged） */
  h40_chkSyoKihon03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon04_CheckedChanged（Handles chkSyoKihon04.CheckedChanged） */
  h41_chkSyoKihon04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon05_CheckedChanged（Handles chkSyoKihon05.CheckedChanged） */
  h42_chkSyoKihon05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon06_CheckedChanged（Handles chkSyoKihon06.CheckedChanged） */
  h43_chkSyoKihon06_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon07_CheckedChanged（Handles chkSyoKihon07.CheckedChanged） */
  h44_chkSyoKihon07_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon08_CheckedChanged（Handles chkSyoKihon08.CheckedChanged） */
  h45_chkSyoKihon08_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon09_CheckedChanged（Handles chkSyoKihon09.CheckedChanged） */
  h46_chkSyoKihon09_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoKihon10_CheckedChanged（Handles chkSyoKihon10.CheckedChanged） */
  h47_chkSyoKihon10_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime01_CheckedChanged（Handles chkSyoTime01.CheckedChanged） */
  h48_chkSyoTime01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime02_CheckedChanged（Handles chkSyoTime02.CheckedChanged） */
  h49_chkSyoTime02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime03_CheckedChanged（Handles chkSyoTime03.CheckedChanged） */
  h50_chkSyoTime03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime04_CheckedChanged（Handles chkSyoTime04.CheckedChanged） */
  h51_chkSyoTime04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime05_CheckedChanged（Handles chkSyoTime05.CheckedChanged） */
  h52_chkSyoTime05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime06_CheckedChanged（Handles chkSyoTime06.CheckedChanged） */
  h53_chkSyoTime06_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime07_CheckedChanged（Handles chkSyoTime07.CheckedChanged） */
  h54_chkSyoTime07_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime08_CheckedChanged（Handles chkSyoTime08.CheckedChanged） */
  h55_chkSyoTime08_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime09_CheckedChanged（Handles chkSyoTime09.CheckedChanged） */
  h56_chkSyoTime09_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime10_CheckedChanged（Handles chkSyoTime10.CheckedChanged） */
  h57_chkSyoTime10_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime11_CheckedChanged（Handles chkSyoTime11.CheckedChanged） */
  h58_chkSyoTime11_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime12_CheckedChanged（Handles chkSyoTime12.CheckedChanged） */
  h59_chkSyoTime12_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime13_CheckedChanged（Handles chkSyoTime13.CheckedChanged） */
  h60_chkSyoTime13_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime14_CheckedChanged（Handles chkSyoTime14.CheckedChanged） */
  h61_chkSyoTime14_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime15_CheckedChanged（Handles chkSyoTime15.CheckedChanged） */
  h62_chkSyoTime15_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime16_CheckedChanged（Handles chkSyoTime16.CheckedChanged） */
  h63_chkSyoTime16_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime17_CheckedChanged（Handles chkSyoTime17.CheckedChanged） */
  h64_chkSyoTime17_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTime18_CheckedChanged（Handles chkSyoTime18.CheckedChanged） */
  h65_chkSyoTime18_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH101_CheckedChanged（Handles chkSyoTimeH101.CheckedChanged） */
  h66_chkSyoTimeH101_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH102_CheckedChanged（Handles chkSyoTimeH102.CheckedChanged） */
  h67_chkSyoTimeH102_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH103_CheckedChanged（Handles chkSyoTimeH103.CheckedChanged） */
  h68_chkSyoTimeH103_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH104_CheckedChanged（Handles chkSyoTimeH104.CheckedChanged） */
  h69_chkSyoTimeH104_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH105_CheckedChanged（Handles chkSyoTimeH105.CheckedChanged） */
  h70_chkSyoTimeH105_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH106_CheckedChanged（Handles chkSyoTimeH106.CheckedChanged） */
  h71_chkSyoTimeH106_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH107_CheckedChanged（Handles chkSyoTimeH107.CheckedChanged） */
  h72_chkSyoTimeH107_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH108_CheckedChanged（Handles chkSyoTimeH108.CheckedChanged） */
  h73_chkSyoTimeH108_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH109_CheckedChanged（Handles chkSyoTimeH109.CheckedChanged） */
  h74_chkSyoTimeH109_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH110_CheckedChanged（Handles chkSyoTimeH110.CheckedChanged） */
  h75_chkSyoTimeH110_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH111_CheckedChanged（Handles chkSyoTimeH111.CheckedChanged） */
  h76_chkSyoTimeH111_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH201_CheckedChanged（Handles chkSyoTimeH201.CheckedChanged） */
  h77_chkSyoTimeH201_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH202_CheckedChanged（Handles chkSyoTimeH202.CheckedChanged） */
  h78_chkSyoTimeH202_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH203_CheckedChanged（Handles chkSyoTimeH203.CheckedChanged） */
  h79_chkSyoTimeH203_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH204_CheckedChanged（Handles chkSyoTimeH204.CheckedChanged） */
  h80_chkSyoTimeH204_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH205_CheckedChanged（Handles chkSyoTimeH205.CheckedChanged） */
  h81_chkSyoTimeH205_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH206_CheckedChanged（Handles chkSyoTimeH206.CheckedChanged） */
  h82_chkSyoTimeH206_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH207_CheckedChanged（Handles chkSyoTimeH207.CheckedChanged） */
  h83_chkSyoTimeH207_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH208_CheckedChanged（Handles chkSyoTimeH208.CheckedChanged） */
  h84_chkSyoTimeH208_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH209_CheckedChanged（Handles chkSyoTimeH209.CheckedChanged） */
  h85_chkSyoTimeH209_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH210_CheckedChanged（Handles chkSyoTimeH210.CheckedChanged） */
  h86_chkSyoTimeH210_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH211_CheckedChanged（Handles chkSyoTimeH211.CheckedChanged） */
  h87_chkSyoTimeH211_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH301_CheckedChanged（Handles chkSyoTimeH301.CheckedChanged） */
  h88_chkSyoTimeH301_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH302_CheckedChanged（Handles chkSyoTimeH302.CheckedChanged） */
  h89_chkSyoTimeH302_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH303_CheckedChanged（Handles chkSyoTimeH303.CheckedChanged） */
  h90_chkSyoTimeH303_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH304_CheckedChanged（Handles chkSyoTimeH304.CheckedChanged） */
  h91_chkSyoTimeH304_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH305_CheckedChanged（Handles chkSyoTimeH305.CheckedChanged） */
  h92_chkSyoTimeH305_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH306_CheckedChanged（Handles chkSyoTimeH306.CheckedChanged） */
  h93_chkSyoTimeH306_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH307_CheckedChanged（Handles chkSyoTimeH307.CheckedChanged） */
  h94_chkSyoTimeH307_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH308_CheckedChanged（Handles chkSyoTimeH308.CheckedChanged） */
  h95_chkSyoTimeH308_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH309CheckedChanged（Handles chkSyoTimeH309.CheckedChanged） */
  h96_chkSyoTimeH309CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH310_CheckedChanged（Handles chkSyoTimeH310.CheckedChanged） */
  h97_chkSyoTimeH310_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoTimeH311_CheckedChanged（Handles chkSyoTimeH311.CheckedChanged） */
  h98_chkSyoTimeH311_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo01_CheckedChanged（Handles chkSyoRyo01.CheckedChanged） */
  h99_chkSyoRyo01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo02_CheckedChanged（Handles chkSyoRyo02.CheckedChanged） */
  h100_chkSyoRyo02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo03_CheckedChanged（Handles chkSyoRyo03.CheckedChanged） */
  h101_chkSyoRyo03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo04_CheckedChanged（Handles chkSyoRyo04.CheckedChanged） */
  h102_chkSyoRyo04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo05_CheckedChanged（Handles chkSyoRyo05.CheckedChanged） */
  h103_chkSyoRyo05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo06_CheckedChanged（Handles chkSyoRyo06.CheckedChanged） */
  h104_chkSyoRyo06_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo07_CheckedChanged（Handles chkSyoRyo07.CheckedChanged） */
  h105_chkSyoRyo07_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo08_CheckedChanged（Handles chkSyoRyo08.CheckedChanged） */
  h106_chkSyoRyo08_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoRyo09_CheckedChanged（Handles chkSyoRyo09.CheckedChanged） */
  h107_chkSyoRyo09_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR01_CheckedChanged（Handles chkSyoSiyoR01.CheckedChanged） */
  h108_chkSyoSiyoR01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR02_CheckedChanged（Handles chkSyoSiyoR02.CheckedChanged） */
  h109_chkSyoSiyoR02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR03_CheckedChanged（Handles chkSyoSiyoR03.CheckedChanged） */
  h110_chkSyoSiyoR03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR04_CheckedChanged（Handles chkSyoSiyoR04.CheckedChanged） */
  h111_chkSyoSiyoR04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR05_CheckedChanged（Handles chkSyoSiyoR05.CheckedChanged） */
  h112_chkSyoSiyoR05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR06_CheckedChanged（Handles chkSyoSiyoR06.CheckedChanged） */
  h113_chkSyoSiyoR06_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR07_CheckedChanged（Handles chkSyoSiyoR07.CheckedChanged） */
  h114_chkSyoSiyoR07_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR08_CheckedChanged（Handles chkSyoSiyoR08.CheckedChanged） */
  h115_chkSyoSiyoR08_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR09_CheckedChanged（Handles chkSyoSiyoR09.CheckedChanged） */
  h116_chkSyoSiyoR09_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR10_CheckedChanged（Handles chkSyoSiyoR10.CheckedChanged） */
  h117_chkSyoSiyoR10_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR11_CheckedChanged（Handles chkSyoSiyoR11.CheckedChanged） */
  h118_chkSyoSiyoR11_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR12_CheckedChanged（Handles chkSyoSiyoR12.CheckedChanged） */
  h119_chkSyoSiyoR12_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR13_CheckedChanged（Handles chkSyoSiyoR13.CheckedChanged） */
  h120_chkSyoSiyoR13_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR14_CheckedChanged（Handles chkSyoSiyoR14.CheckedChanged） */
  h121_chkSyoSiyoR14_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR15_CheckedChanged（Handles chkSyoSiyoR15.CheckedChanged） */
  h122_chkSyoSiyoR15_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR16_CheckedChanged（Handles chkSyoSiyoR16.CheckedChanged） */
  h123_chkSyoSiyoR16_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR17_CheckedChanged（Handles chkSyoSiyoR17.CheckedChanged） */
  h124_chkSyoSiyoR17_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR18_CheckedChanged（Handles chkSyoSiyoR18.CheckedChanged） */
  h125_chkSyoSiyoR18_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSiyoR19_CheckedChanged（Handles chkSyoSiyoR19.CheckedChanged） */
  h126_chkSyoSiyoR19_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR01_CheckedChanged（Handles chkSyoSyoSiyoR01.CheckedChanged） */
  h127_chkSyoSyoSiyoR01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR02_CheckedChanged（Handles chkSyoSyoSiyoR02.CheckedChanged） */
  h128_chkSyoSyoSiyoR02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR03_CheckedChanged（Handles chkSyoSyoSiyoR03.CheckedChanged） */
  h129_chkSyoSyoSiyoR03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR04_CheckedChanged（Handles chkSyoSyoSiyoR04.CheckedChanged） */
  h130_chkSyoSyoSiyoR04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR05_CheckedChanged（Handles chkSyoSyoSiyoR05.CheckedChanged） */
  h131_chkSyoSyoSiyoR05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR06_CheckedChanged（Handles chkSyoSyoSiyoR06.CheckedChanged） */
  h132_chkSyoSyoSiyoR06_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR07_CheckedChanged（Handles chkSyoSyoSiyoR07.CheckedChanged） */
  h133_chkSyoSyoSiyoR07_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoSiyoR08_CheckedChanged（Handles chkSyoSyoSiyoR08.CheckedChanged） */
  h134_chkSyoSyoSiyoR08_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoS01_CheckedChanged（Handles chkSyoSyoS01.CheckedChanged） */
  h135_chkSyoSyoS01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoS02_CheckedChanged（Handles chkSyoSyoS02.CheckedChanged） */
  h136_chkSyoSyoS02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoS03_CheckedChanged（Handles chkSyoSyoS03.CheckedChanged） */
  h137_chkSyoSyoS03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoS04_CheckedChanged（Handles chkSyoSyoS04.CheckedChanged） */
  h138_chkSyoSyoS04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoSyoS05_CheckedChanged（Handles chkSyoSyoS05.CheckedChanged） */
  h139_chkSyoSyoS05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin01_CheckedChanged（Handles chkSyoBihin01.CheckedChanged） */
  h140_chkSyoBihin01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin02_CheckedChanged（Handles chkSyoBihin02.CheckedChanged） */
  h141_chkSyoBihin02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin03_CheckedChanged（Handles chkSyoBihin03.CheckedChanged） */
  h142_chkSyoBihin03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin04_CheckedChanged（Handles chkSyoBihin04.CheckedChanged） */
  h143_chkSyoBihin04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin05_CheckedChanged（Handles chkSyoBihin05.CheckedChanged） */
  h144_chkSyoBihin05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin06_CheckedChanged（Handles chkSyoBihin06.CheckedChanged） */
  h145_chkSyoBihin06_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin07_CheckedChanged（Handles chkSyoBihin07.CheckedChanged） */
  h146_chkSyoBihin07_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin08_CheckedChanged（Handles chkSyoBihin08.CheckedChanged） */
  h147_chkSyoBihin08_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin09_CheckedChanged（Handles chkSyoBihin09.CheckedChanged） */
  h148_chkSyoBihin09_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin10_CheckedChanged（Handles chkSyoBihin10.CheckedChanged） */
  h149_chkSyoBihin10_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin11_CheckedChanged（Handles chkSyoBihin11.CheckedChanged） */
  h150_chkSyoBihin11_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin12_CheckedChanged（Handles chkSyoBihin12.CheckedChanged） */
  h151_chkSyoBihin12_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin13_CheckedChanged（Handles chkSyoBihin13.CheckedChanged） */
  h152_chkSyoBihin13_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin14_CheckedChanged（Handles chkSyoBihin14.CheckedChanged） */
  h153_chkSyoBihin14_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin15_CheckedChanged（Handles chkSyoBihin16.CheckedChanged） */
  h154_chkSyoBihin15_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin16_CheckedChanged（Handles chkSyoBihin17.CheckedChanged） */
  h155_chkSyoBihin16_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin17_CheckedChanged（Handles chkSyoBihin18.CheckedChanged） */
  h156_chkSyoBihin17_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin18_CheckedChanged（Handles chkSyoBihin19.CheckedChanged） */
  h157_chkSyoBihin18_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin19_CheckedChanged（Handles chkSyoBihin20.CheckedChanged） */
  h158_chkSyoBihin19_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin20_CheckedChanged（Handles chkSyoBihin21.CheckedChanged） */
  h159_chkSyoBihin20_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin21_CheckedChanged（Handles chkSyoBihin22.CheckedChanged） */
  h160_chkSyoBihin21_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoBihin22_CheckedChanged（Handles chkSyoBihin23.CheckedChanged） */
  h161_chkSyoBihin22_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi01_CheckedChanged（Handles chkSyoUchi01.CheckedChanged） */
  h162_chkSyoUchi01_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi02_CheckedChanged（Handles chkSyoUchi02.CheckedChanged） */
  h163_chkSyoUchi02_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi03_CheckedChanged（Handles chkSyoUchi03.CheckedChanged） */
  h164_chkSyoUchi03_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi04_CheckedChanged（Handles chkSyoUchi04.CheckedChanged） */
  h165_chkSyoUchi04_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi05_CheckedChanged（Handles chkSyoUchi05.CheckedChanged） */
  h166_chkSyoUchi05_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi06_CheckedChanged（Handles chkSyoUchi06.CheckedChanged） */
  h167_chkSyoUchi06_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi07_CheckedChanged（Handles chkSyoUchi07.CheckedChanged） */
  h168_chkSyoUchi07_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi08_CheckedChanged（Handles chkSyoUchi08.CheckedChanged） */
  h169_chkSyoUchi08_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi09_CheckedChanged（Handles chkSyoUchi09.CheckedChanged） */
  h170_chkSyoUchi09_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi10_CheckedChanged（Handles chkSyoUchi10.CheckedChanged） */
  h171_chkSyoUchi10_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi11_CheckedChanged（Handles chkSyoUchi11.CheckedChanged） */
  h172_chkSyoUchi11_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi12_CheckedChanged（Handles chkSyoUchi12.CheckedChanged） */
  h173_chkSyoUchi12_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi13_CheckedChanged（Handles chkSyoUchi13.CheckedChanged） */
  h174_chkSyoUchi13_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi14_CheckedChanged（Handles chkSyoUchi15.CheckedChanged） */
  h175_chkSyoUchi14_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi15_CheckedChanged（Handles chkSyoUchi16.CheckedChanged） */
  h176_chkSyoUchi15_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi16_CheckedChanged（Handles chkSyoUchi17.CheckedChanged） */
  h177_chkSyoUchi16_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi17_CheckedChanged（Handles chkSyoUchi18.CheckedChanged） */
  h178_chkSyoUchi17_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi18_CheckedChanged（Handles chkSyoUchi19.CheckedChanged） */
  h179_chkSyoUchi18_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi19_CheckedChanged（Handles chkSyoUchi20.CheckedChanged） */
  h180_chkSyoUchi19_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi20_CheckedChanged（Handles chkSyoUchi21.CheckedChanged） */
  h181_chkSyoUchi20_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi21_CheckedChanged（Handles chkSyoUchi22.CheckedChanged） */
  h182_chkSyoUchi21_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi22_CheckedChanged（Handles chkSyoUchi23.CheckedChanged） */
  h183_chkSyoUchi22_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 chkSyoUchi23_CheckedChanged（Handles chkSyoUchi24.CheckedChanged） */
  h184_chkSyoUchi23_CheckedChanged() {
    this.AllChk_SYO()
  }

  /** 現行 AllChk_SYO */
  AllChk_SYO() {
    let ChkAll = false
    for (const item of this.kids('SyoKihongrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoTimegrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoTimeH1grp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoTimeH2grp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoTimeH3grp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoRyogrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoSiyoRgrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoSyoSiyoRgrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoSyoSgrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoBihingrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SyoUchigrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    if (ChkAll) {
      this.SupportSet(false)
      this.MitumoriSet(false)
      this.SeikyuSet(false)
      this.NyukinSet(false)
    } else {
      this.SupportSet(true)
      this.MitumoriSet(true)
      this.SeikyuSet(true)
      this.NyukinSet(true)
    }
  }

  /** 現行 chkSup01_CheckedChanged（Handles chkSup01.CheckedChanged） */
  h185_chkSup01_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup02_CheckedChanged（Handles chkSup02.CheckedChanged） */
  h186_chkSup02_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup03_CheckedChanged（Handles chkSup03.CheckedChanged） */
  h187_chkSup03_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup04_CheckedChanged（Handles chkSup04.CheckedChanged） */
  h188_chkSup04_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup05_CheckedChanged（Handles chkSup05.CheckedChanged） */
  h189_chkSup05_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup06_CheckedChanged（Handles chkSup06.CheckedChanged） */
  h190_chkSup06_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup07_CheckedChanged（Handles chkSup07.CheckedChanged） */
  h191_chkSup07_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup08_CheckedChanged（Handles chkSup08.CheckedChanged） */
  h192_chkSup08_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup09_CheckedChanged（Handles chkSup09.CheckedChanged） */
  h193_chkSup09_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup10_CheckedChanged（Handles chkSup10.CheckedChanged） */
  h194_chkSup10_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup11_CheckedChanged（Handles chkSup11.CheckedChanged） */
  h195_chkSup11_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup12_CheckedChanged（Handles chkSup12.CheckedChanged） */
  h196_chkSup12_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup13_CheckedChanged（Handles chkSup13.CheckedChanged） */
  h197_chkSup13_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup14_CheckedChanged（Handles chkSup14.CheckedChanged） */
  h198_chkSup14_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup15_CheckedChanged（Handles chkSup15.CheckedChanged） */
  h199_chkSup15_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup16_CheckedChanged（Handles chkSup16.CheckedChanged） */
  h200_chkSup16_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup17_CheckedChanged（Handles chkSup17.CheckedChanged） */
  h201_chkSup17_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup18_CheckedChanged（Handles chkSup18.CheckedChanged） */
  h202_chkSup18_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup19_CheckedChanged（Handles chkSup19.CheckedChanged） */
  h203_chkSup19_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup20_CheckedChanged（Handles chkSup20.CheckedChanged） */
  h204_chkSup20_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup21_CheckedChanged（Handles chkSup21.CheckedChanged） */
  h205_chkSup21_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup22_CheckedChanged（Handles chkSup22.CheckedChanged） */
  h206_chkSup22_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup23_CheckedChanged（Handles chkSup23.CheckedChanged） */
  h207_chkSup23_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup24_CheckedChanged（Handles chkSup24.CheckedChanged） */
  h208_chkSup24_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup25_CheckedChanged（Handles chkSup25.CheckedChanged） */
  h209_chkSup25_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup26_CheckedChanged（Handles chkSup26.CheckedChanged） */
  h210_chkSup26_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup27_CheckedChanged（Handles chkSup27.CheckedChanged） */
  h211_chkSup27_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup28_CheckedChanged（Handles chkSup28.CheckedChanged） */
  h212_chkSup28_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup29_CheckedChanged（Handles chkSup29.CheckedChanged） */
  h213_chkSup29_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup30_CheckedChanged（Handles chkSup30.CheckedChanged） */
  h214_chkSup30_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup31_CheckedChanged（Handles chkSup31.CheckedChanged） */
  h215_chkSup31_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup32_CheckedChanged（Handles chkSup32.CheckedChanged） */
  h216_chkSup32_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup33_CheckedChanged（Handles chkSup33.CheckedChanged） */
  h217_chkSup33_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup34_CheckedChanged（Handles chkSup34.CheckedChanged） */
  h218_chkSup34_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup35_CheckedChanged（Handles chkSup35.CheckedChanged） */
  h219_chkSup35_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup36_CheckedChanged（Handles chkSup36.CheckedChanged） */
  h220_chkSup36_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup37_CheckedChanged（Handles chkSup37.CheckedChanged） */
  h221_chkSup37_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup38_CheckedChanged（Handles chkSup38.CheckedChanged） */
  h222_chkSup38_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSup39_CheckedChanged（Handles chkSup39.CheckedChanged） */
  h223_chkSup39_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu01_CheckedChanged（Handles chkMitu01.CheckedChanged） */
  h224_chkMitu01_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu02_CheckedChanged（Handles chkMitu02.CheckedChanged） */
  h225_chkMitu02_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu03_CheckedChanged（Handles chkMitu03.CheckedChanged） */
  h226_chkMitu03_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu04_CheckedChanged（Handles chkMitu04.CheckedChanged） */
  h227_chkMitu04_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu05_CheckedChanged（Handles chkMitu05.CheckedChanged） */
  h228_chkMitu05_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu06_CheckedChanged（Handles chkMitu06.CheckedChanged） */
  h229_chkMitu06_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu07_CheckedChanged（Handles chkMitu07.CheckedChanged） */
  h230_chkMitu07_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu08_CheckedChanged（Handles chkMitu08.CheckedChanged） */
  h231_chkMitu08_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu09_CheckedChanged（Handles chkMitu09.CheckedChanged） */
  h232_chkMitu09_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu10_CheckedChanged（Handles chkMitu10.CheckedChanged） */
  h233_chkMitu10_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu11_CheckedChanged（Handles chkMitu11.CheckedChanged） */
  h234_chkMitu11_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMitu12_CheckedChanged（Handles chkMitu12.CheckedChanged） */
  h235_chkMitu12_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei01_CheckedChanged（Handles chkMituMei01.CheckedChanged） */
  h236_chkMituMei01_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei02_CheckedChanged（Handles chkMituMei02.CheckedChanged） */
  h237_chkMituMei02_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei03_CheckedChanged（Handles chkMituMei03.CheckedChanged） */
  h238_chkMituMei03_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei04_CheckedChanged（Handles chkMituMei04.CheckedChanged） */
  h239_chkMituMei04_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei05_CheckedChanged（Handles chkMituMei05.CheckedChanged） */
  h240_chkMituMei05_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei06_CheckedChanged（Handles chkMituMei06.CheckedChanged） */
  h241_chkMituMei06_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei07_CheckedChanged（Handles chkMituMei07.CheckedChanged） */
  h242_chkMituMei07_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei08_CheckedChanged（Handles chkMituMei08.CheckedChanged） */
  h243_chkMituMei08_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei09_CheckedChanged（Handles chkMituMei09.CheckedChanged） */
  h244_chkMituMei09_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei10_CheckedChanged（Handles chkMituMei10.CheckedChanged） */
  h245_chkMituMei10_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei11_CheckedChanged（Handles chkMituMei11.CheckedChanged） */
  h246_chkMituMei11_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkMituMei12_CheckedChanged（Handles chkMituMei12.CheckedChanged） */
  h247_chkMituMei12_CheckedChanged() {
    this.AllChk_SM()
  }

  /** 現行 chkSei01_CheckedChanged（Handles chkSei01.CheckedChanged） */
  h248_chkSei01_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei02_CheckedChanged（Handles chkSei02.CheckedChanged） */
  h249_chkSei02_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei03_CheckedChanged（Handles chkSei03.CheckedChanged） */
  h250_chkSei03_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei04_CheckedChanged（Handles chkSei04.CheckedChanged） */
  h251_chkSei04_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei05_CheckedChanged（Handles chkSei05.CheckedChanged） */
  h252_chkSei05_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei06_CheckedChanged（Handles chkSei06.CheckedChanged） */
  h253_chkSei06_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei07_CheckedChanged（Handles chkSei07.CheckedChanged） */
  h254_chkSei07_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei08_CheckedChanged（Handles chkSei08.CheckedChanged） */
  h255_chkSei08_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei09_CheckedChanged（Handles chkSei09.CheckedChanged） */
  h256_chkSei09_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei10_CheckedChanged（Handles chkSei10.CheckedChanged） */
  h257_chkSei10_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei11_CheckedChanged（Handles chkSei11.CheckedChanged） */
  h258_chkSei11_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei12_CheckedChanged（Handles chkSei12.CheckedChanged） */
  h259_chkSei12_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei13_CheckedChanged（Handles chkSei13.CheckedChanged） */
  h260_chkSei13_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei14_CheckedChanged（Handles chkSei14.CheckedChanged） */
  h261_chkSei14_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei15_CheckedChanged（Handles chkSei15.CheckedChanged） */
  h262_chkSei15_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei16_CheckedChanged（Handles chkSei16.CheckedChanged） */
  h263_chkSei16_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei17_CheckedChanged（Handles chkSei17.CheckedChanged） */
  h264_chkSei17_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei18_CheckedChanged（Handles chkSei18.CheckedChanged） */
  h265_chkSei18_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei19_CheckedChanged（Handles chkSei19.CheckedChanged） */
  h266_chkSei19_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei20_CheckedChanged（Handles chkSei20.CheckedChanged） */
  h267_chkSei20_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei21_CheckedChanged（Handles chkSei21.CheckedChanged） */
  h268_chkSei21_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei22_CheckedChanged（Handles chkSei22.CheckedChanged） */
  h269_chkSei22_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei23_CheckedChanged（Handles chkSei23.CheckedChanged） */
  h270_chkSei23_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei24_CheckedChanged（Handles chkSei24.CheckedChanged） */
  h271_chkSei24_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei25_CheckedChanged（Handles chkSei25.CheckedChanged） */
  h272_chkSei25_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei26_CheckedChanged（Handles chkSei26.CheckedChanged） */
  h273_chkSei26_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSei27_CheckedChanged（Handles chkSei27.CheckedChanged） */
  h274_chkSei27_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei01_CheckedChanged（Handles chkSeiMei01.CheckedChanged） */
  h275_chkSeiMei01_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei02_CheckedChanged（Handles chkSeiMei02.CheckedChanged） */
  h276_chkSeiMei02_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei03_CheckedChanged（Handles chkSeiMei03.CheckedChanged） */
  h277_chkSeiMei03_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei04_CheckedChanged（Handles chkSeiMei04.CheckedChanged） */
  h278_chkSeiMei04_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei05_CheckedChanged（Handles chkSeiMei05.CheckedChanged） */
  h279_chkSeiMei05_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei06_CheckedChanged（Handles chkSeiMei06.CheckedChanged） */
  h280_chkSeiMei06_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei07_CheckedChanged（Handles chkSeiMei07.CheckedChanged） */
  h281_chkSeiMei07_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei08_CheckedChanged（Handles chkSeiMei08.CheckedChanged） */
  h282_chkSeiMei08_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei09_CheckedChanged（Handles chkSeiMei09.CheckedChanged） */
  h283_chkSeiMei09_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei10_CheckedChanged（Handles chkSeiMei10.CheckedChanged） */
  h284_chkSeiMei10_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei11_CheckedChanged（Handles chkSeiMei11.CheckedChanged） */
  h285_chkSeiMei11_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei12_CheckedChanged（Handles chkSeiMei12.CheckedChanged） */
  h286_chkSeiMei12_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei13_CheckedChanged（Handles chkSeiMei13.CheckedChanged） */
  h287_chkSeiMei13_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei14_CheckedChanged（Handles chkSeiMei14.CheckedChanged） */
  h288_chkSeiMei14_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei15_CheckedChanged（Handles chkSeiMei15.CheckedChanged） */
  h289_chkSeiMei15_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkSeiMei16_CheckedChanged（Handles chkSeiMei16.CheckedChanged） */
  h290_chkSeiMei16_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu01_CheckedChanged（Handles chkNyu01.CheckedChanged） */
  h291_chkNyu01_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu02_CheckedChanged（Handles chkNyu02.CheckedChanged） */
  h292_chkNyu02_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu03_CheckedChanged（Handles chkNyu03.CheckedChanged） */
  h293_chkNyu03_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu04_CheckedChanged（Handles chkNyu04.CheckedChanged） */
  h294_chkNyu04_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu05_CheckedChanged（Handles chkNyu05.CheckedChanged） */
  h295_chkNyu05_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu06_CheckedChanged（Handles chkNyu06.CheckedChanged） */
  h296_chkNyu06_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu07_CheckedChanged（Handles chkNyu07.CheckedChanged） */
  h297_chkNyu07_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu08_CheckedChanged（Handles chkNyu08.CheckedChanged） */
  h298_chkNyu08_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu09_CheckedChanged（Handles chkNyu09.CheckedChanged） */
  h299_chkNyu09_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu10_CheckedChanged（Handles chkNyu10.CheckedChanged） */
  h300_chkNyu10_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu11_CheckedChanged（Handles chkNyu11.CheckedChanged） */
  h301_chkNyu11_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu12_CheckedChanged（Handles chkNyu12.CheckedChanged） */
  h302_chkNyu12_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu13_CheckedChanged（Handles chkNyu13.CheckedChanged） */
  h303_chkNyu13_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu14_CheckedChanged（Handles chkNyu14.CheckedChanged） */
  h304_chkNyu14_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu15_CheckedChanged（Handles chkNyu15.CheckedChanged） */
  h305_chkNyu15_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 chkNyu16_CheckedChanged（Handles chkNyu16.CheckedChanged） */
  h306_chkNyu16_CheckedChanged() {
    this.AllChk_SN()
  }

  /** 現行 AllChk_SM */
  AllChk_SM() {
    let ChkAll = false
    for (const item of this.kids('SupGRP')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('MituGRP')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('MituMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    if (ChkAll) {
      this.YoyakuSyosaiSet(false)
      this.SeikyuSet(false)
      this.NyukinSet(false)
    } else {
      if (this.chk('chkCyu01利用終了日')) {
        this.YoyakuSyosaiSet(true)
        this.SeikyuSet(true)
        this.NyukinSet(true)
      } else {
        this.YoyakuSyosaiSet(false)
        this.SeikyuSet(false)
        this.NyukinSet(false)
      }
    }
  }

  /** 現行 AllChk_SN */
  AllChk_SN() {
    let ChkAll = false
    for (const item of this.kids('SeiGRP')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('SeiMeigrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('NyuGRP')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    if (ChkAll) {
      this.YoyakuSyosaiSet(false)
      this.SupportSet(false)
      this.MitumoriSet(false)
    } else {
      if (this.chk('chkCyu01利用終了日')) {
        this.YoyakuSyosaiSet(true)
        this.SupportSet(true)
        this.MitumoriSet(true)
      } else {
        this.YoyakuSyosaiSet(false)
        this.SupportSet(false)
        this.MitumoriSet(false)
      }
    }
  }

  /** 現行 chkKok01_CheckedChanged（Handles chkKok01.CheckedChanged） */
  h307_chkKok01_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok02_CheckedChanged（Handles chkKok02.CheckedChanged） */
  h308_chkKok02_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok03_CheckedChanged（Handles chkKok03.CheckedChanged） */
  h309_chkKok03_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok04_CheckedChanged（Handles chkKok04.CheckedChanged） */
  h310_chkKok04_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok05_CheckedChanged（Handles chkKok05.CheckedChanged） */
  h311_chkKok05_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok06_CheckedChanged（Handles chkKok06.CheckedChanged） */
  h312_chkKok06_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok07_CheckedChanged（Handles chkKok07.CheckedChanged） */
  h313_chkKok07_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok08_CheckedChanged（Handles chkKok08.CheckedChanged） */
  h314_chkKok08_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok09_CheckedChanged（Handles chkKok09.CheckedChanged） */
  h315_chkKok09_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok10_CheckedChanged（Handles chkKok10.CheckedChanged） */
  h316_chkKok10_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok11_CheckedChanged（Handles chkKok11.CheckedChanged） */
  h317_chkKok11_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok12_CheckedChanged（Handles chkKok12.CheckedChanged） */
  h318_chkKok12_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok13_CheckedChanged（Handles chkKok13.CheckedChanged） */
  h319_chkKok13_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok14_CheckedChanged（Handles chkKok14.CheckedChanged） */
  h320_chkKok14_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok15_CheckedChanged（Handles chkKok15.CheckedChanged） */
  h321_chkKok15_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok16_CheckedChanged（Handles chkKok16.CheckedChanged） */
  h322_chkKok16_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok17_CheckedChanged（Handles chkKok17.CheckedChanged） */
  h323_chkKok17_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok18_CheckedChanged（Handles chkKok18.CheckedChanged） */
  h324_chkKok18_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok19_CheckedChanged（Handles chkKok19.CheckedChanged） */
  h325_chkKok19_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok20_CheckedChanged（Handles chkKok20.CheckedChanged） */
  h326_chkKok20_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok21_CheckedChanged（Handles chkKok21.CheckedChanged） */
  h327_chkKok21_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok22_CheckedChanged（Handles chkKok22.CheckedChanged） */
  h328_chkKok22_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok23_CheckedChanged（Handles chkKok23.CheckedChanged） */
  h329_chkKok23_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok24_CheckedChanged（Handles chkKok24.CheckedChanged） */
  h330_chkKok24_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok25_CheckedChanged（Handles chkKok25.CheckedChanged） */
  h331_chkKok25_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKok26_CheckedChanged（Handles chkKok26.CheckedChanged） */
  h332_chkKok26_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan01_CheckedChanged（Handles chkKokTan01.CheckedChanged） */
  h333_chkKokTan01_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan02_CheckedChanged（Handles chkKokTan02.CheckedChanged） */
  h334_chkKokTan02_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan03_CheckedChanged（Handles chkKokTan03.CheckedChanged） */
  h335_chkKokTan03_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan04_CheckedChanged（Handles chkKokTan04.CheckedChanged） */
  h336_chkKokTan04_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan05_CheckedChanged（Handles chkKokTan05.CheckedChanged） */
  h337_chkKokTan05_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan06_CheckedChanged（Handles chkKokTan06.CheckedChanged） */
  h338_chkKokTan06_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan07_CheckedChanged（Handles chkKokTan07.CheckedChanged） */
  h339_chkKokTan07_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan08_CheckedChanged（Handles chkKokTan08.CheckedChanged） */
  h340_chkKokTan08_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 chkKokTan09_CheckedChanged（Handles chkKokTan09.CheckedChanged） */
  h341_chkKokTan09_CheckedChanged() {
    this.AllChk_KO()
  }

  /** 現行 AllChk_KO */
  AllChk_KO() {
    let ChkAll = false
    for (const item of this.kids('KokGRP')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    for (const item of this.kids('KokTangrp')) {
      if (this.is(item, 'CheckBox')) {
        if (this.chk(item)) {
          ChkAll = true
        }
      }
    }
    if (ChkAll) {
      this.setEnabled('chkSono01使用日', false)
      this.setEnabled('chkMemo01対象日付', false)
    } else {
      this.LastCHK()
    }
  }

}

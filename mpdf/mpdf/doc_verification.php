<?php 
	include ("../connection/conn.php");
	include("mpdf.php");
	$application_no=base64_decode($_REQUEST['app_no']);
	 $qry = "SELECT b.*, a.*, d.d_name_guj AS communicationdistrict, d1.d_name AS proposedunitdistrict, t.name_g AS communicationtaluka, 
	 t1.name_e AS proposedunittaluka, e1.name AS educational_qualification_name FROM TRANSACTION.shree_vajpayee b 
	 INNER JOIN TRANSACTION.sch_trans_master a ON a.application_no = b.application_no 
	 LEFT JOIN master.district d ON a.communication_district = d.dcode 
	 LEFT JOIN master.district d1 ON a.proposed_unit_district = d1.dcode 
	 LEFT JOIN master.taluka t ON a.communication_taluka = t.tcode
	 LEFT JOIN master.taluka t1 ON a.proposed_unit_taluka = t1.tcode 
	 LEFT JOIN master.qualification e1 ON a.educational_qualification = e1.mdds_id where a.application_no='$application_no'"; 
	$sch = pg_query($link,$qry);
	$sch_nm = pg_fetch_assoc($sch);
	//echo "<pre>"; print_r($sch_nm); die;
	$dt = date('y');
	// $mpdf=new mPDF();
	$html = '<div style="font-family:ind_gu_1_001;"><p style="text-align: right;">ક્રમાંક:જીઉકે/<b>'.$sch_nm['application_no'].'</b>/ /'.$dt.'<br />જીલ્લા ઉદ્યોગ કેન્દ્ર, '.$sch_nm['proposedunitdistrict'].'<br />તા: _ _/_ _/_ _ </p>
	<p>પ્રતિ,<br />શ્રી'.$sch_nm['firstname'].$sch_nm['middlename'].$sch_nm['lastname'].'<br />મુ. પો. '.$sch_nm['communication_address'].'<br />તા.  '.$sch_nm['communicationtaluka'].'    જી. '.$sch_nm['communicationdistrict'].'</p>
	<p style="text-align: center;">વિષયઃ શ્રી વાજપાઇ બેંકેબલ યોજના લોન અરજી બાબતે દસ્તાવેજ<br /><u>ચકાસવા માટે અસલ પુરાવા સાથે હાજર રહેવા અંગે.</u></p>
	<p style="text-align: left;">મહાશય,</p>
	<p style="text-align: left;">&nbsp; &nbsp; &nbsp; &nbsp;<P align="justify">જયભારત સાથે જણાવવાનું કે આપણા તરફથી રજુ કરેલ<br /><strong>'.$sch_nm['application_no'].'</strong> ઉધોગ/ સેવા/ વેપાર શ્રી વાજપાઇ બેંકેબલ યોજના લોન<br />અરજીના સંદર્ભમાં નીચે જણાવેલ ટીક કરેલ ખૂટતા પુરાવાની વિગતોની સાથે આ<br />કચેરીમાં તા. _ _/_ _/૨૦_ _ ના રોજ............ કલાક થી ......... કલાક અથવા<br />.......... કલાક થી .......... કલાક દરમ્યાન અસલ પુરાવા સાથે નીચે સહી કરનારનો<br />સંપર્ક સાધવા વિનંતી છે<p><br />૧. ધંધાની જાણકારીનો અનુભવનો દાખલો/લાયકાત અંગેનો<br />૨.ધંધાના/ઉધોગ સ્થળનો આધાર (ભાડા ચિઠ્ઠી, ભાડા કરાર,મકાન વેરાની પહોંચ વિ.)<br />૩.ખરીદવાના મશીનરી, સાધનઓજાર, ફર્નિચરના ભાવપત્રક ( GST નંબર ધરાવતા<br />વેપારી/માન્ય વિક્રેતા)<br />૪. ઉંમરનો પુરાવો/જન્&zwj;મનુંપ્રમાણપત્ર/ શાળા છોડયાનું પ્રમાણપત્રની નકલ<br />૫. અસલ આધાર કાર્ડ<br />૬. જાતિ અંગેનો સક્ષમ અધિકારીનો દાખલો (અનુ.જાતિ/અનુ.જન જાતિ માટે)<br>૭.દિવ્યાંગ લાભાર્થીના કિસ્&zwj;સામાં અપંગતા/અંધત્&zwj;વની ટકાવારીનું સિવિલ સર્જનનું<br />પ્રમાણપત્ર.<br />૮. તાજેતરમાં પડાવેલ પાસપોર્ટ સાઈઝનો ફોટા.<br>૯. અરજદારની અરજીપત્રકમાં સહી છે / નથી </p>
	<p style="text-align: right;">ચકાસણી  અધિકારી / ફિલ્ડ ઓફિસર <br />જીલ્લા ઉધોગ કેન્દ્ર ,<br />'.$sch_nm['proposedunitdistrict'].'</p></div>';
	
	// $mpdf->writeHTML($html);
	//$mpdf->AddPage("P");
	// $mpdf->Output();
	require_once __DIR__ . '/vendor/autoload.php';
	$mpdf = new \Mpdf\Mpdf();

	$mpdf->setFooter('{PAGENO}');
	$mpdf->SetAuthor('Bankable Yojana');
	$mpdf->SetCreator('NIC Gujarat');
	$mpdf->SetSubject('Doc Verification');
	$mpdf->SetKeywords('Doc Verification');
	$stylesheet = file_get_contents('dist/css/form.css');
	$mpdf->autoScriptToLang = true;
	$mpdf->autoLangToFont = true;
	$mpdf->SetTitle('શ્રી વાજપાઇ બેંકેબલ યોજના લોન અરજી બાબતે દસ્તાવેજ');
	$mpdf->WriteHTML($html);
	$mpdf->Output($file_name.'.pdf','I');
?>
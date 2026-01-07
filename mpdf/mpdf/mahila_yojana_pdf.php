<?php
include ("../connection/conn.php");
include("mpdf.php");

if($_SESSION['s_level']==''){
	   echo '<script>alert("Sorry you are not allow to access this site"); window.location = "logout.php";</script>';
   }
if(($_SESSION['s_level']!=10 && $_SESSION['s_level']!=20) && $_SESSION['s_deptid']!=27){
	   echo '<script>alert("Sorry you are not allow to access this page"); window.location = "../dashboard_common.php";</script>';
	   exit;    
}

$application_no=base64_decode($_REQUEST['app_no']);

$qry="select a.*, a.application_no as ap_no, 
case when a.social_category=1 then 'General' 
when a.social_category=3 then 'SEBC / OBC' 
when a.social_category=4 then 'SC' 
when a.social_category=5 then 'ST' end as cat_name, t.name_e, d.d_name, g.*, e1.name as qname, d1.d_name AS communicationdistrict, t1.name_e AS communicationtaluka, bnk.bank_name as bankname, brn.branch_name as brnname, busns_dtl.amount_e FROM TRANSACTION.sch_trans_master a  
LEFT join master.taluka t on a.proposed_unit_taluka=t.tcode 
LEFT join master.district d on a.proposed_unit_district=t.dcode 
LEFT join transaction.gh_divda g on a.application_no=g.application_no 
LEFT JOIN master.qualification e1 ON a.educational_qualification = e1.mdds_id 
LEFT JOIN master.district d1 ON a.communication_district = d1.dcode 
LEFT JOIN master.taluka t1 ON a.communication_taluka = t1.tcode 
LEFT JOIN master.bank_master bnk ON bnk.bankid= g.bank_name::integer 
LEFT JOIN master.branch_master brn ON brn.branch_id = g.bank_ifcs_code::integer and brn.bankid = bnk.bankid 
LEFT JOIN master.business_detail busns_dtl ON g.business_name = busns_dtl.id 
where scheme_id=4 and a.application_no ='$application_no'";
$sch = pg_query($link,$qry);
$sch_nm = pg_fetch_assoc($sch);

//$total = $sch_nm['finance_working_capital']+$sch_nm['capital_exp']+$sch_nm['furniture']; 
$total = $sch_nm['amount_e'];
 $date = date("d-m-Y",strtotime($sch_nm['dob']));
?>

<?php 

$html .=<<<EOF

<style>
	.fontclass,p,h2,h3 {
		font-family:ind_gu_1_001;
	}
</style>
EOF;

$html .= '<div class="fontclass"> <body>
<p style="text-align:left">સ.મ.મુ.ગાં. (વાય-૧૧૫૦) - ૨૦૦-પેજ-૫૦-બુક-૩-૧૯(સીસ-૧૦)<br>
		જિલ્લો '.$sch_nm['communicationdistrict'].'<br>
	              નંબર '.$sch_nm['application_no'].'
</p>	
	<p align="left">વિના મુલ્યે<br>
<h2 style="text-align: center;"><strong>ગુજારાત મહિલા આર્થિક વિકાસ નિગમ લિમિટેડ</strong></h2>
<h3 style="text-align: center;">બ્લોક નં. ૮, નવમો માળ, ઉધોગ ભવન, ગાંધીનગર.</h3>
<h2 style="text-align: center;"><strong>"મહિલા સ્વાવલંબન યોજના" <br>અરજીપત્રક</strong></h2>
<p>(૧) નામ : '.$sch_nm['applicant_name'].' સંપર્ક નં : '. $sch_nm['mobile_number'].'<br />(૨) સરનામું :'. $sch_nm['communication_address'].'<br />(૩) ગામ  તાલુકો : '. $sch_nm['communicationtaluka'].'  જિલ્લો : '.$sch_nm['communicationdistrict'].'<br />(૪) જન્મતારીખ :  '.$date.' (૨૧ થી ૫૦ વષૅ)<br />(૫) અભ્યાસ : '.$sch_nm['qname'].'<br>
(૬) કુટુંબની વાષિૅક આવક રૂ।  :'. $sch_nm['annual_house_income'].' (મહતમ આવક મર્યાદા (ગ્રામ્ય (૭) વિસ્તારમાં રૂ।. ૧,૨૦,૦૦૦/-)તથા (શહેરી વિસ્તારમાં રૂ।. ૧,૫૦,૦૦૦/-)<br>
(૮) ધંધાનું નામ :'.$sch_nm['proposed_unit_businessname'].' <br>
(૯) ધંધાના સ્થળની વિગત : '.$sch_nm['proposed_unit_address'].' <br>
(૧૦) વિકલાંગ હોય તો પ્રમાણપત્ર મુજબ ટકાવારી..................<br>
(૧૧) અનુભવ / તાલીમ / આવડતની વિગત. : '.$sch_nm['experience_training'].'<br />(૧૨) પ્રમાણપત્ર આપનાર સંસ્થાનું નામ : '.$sch_nm['organisation'].'<br>
(૧૩) જાતિ : '.$sch_nm['cat_name'].'</p>
<hr />
<p>(૧૨)કુલ લોન રકમ રૂ। : '.$total;'.</p>';
$html .= '<p> (૧) યંત્રસામગ્રી તથા ઓજારો : '.$sch_nm['finance_working_capital'].'<br /> (૨) કાર્યકારી મૂડી : '.$sch_nm['capital_exp'].'<br /> (૩) ફર્નિચર : '.$sch_nm['furniture'].'</p>
<p>(૧૩)રૂ। ૧૦,૦૦૦/- થી વધુ ધિરાણ મેળવવા માટે સ્થાયી મિલ્કત / આવકવાળા જામીનની વિગત (જામીનોએ મિલકતના પુરાવા બેંકમાં રજુ કરવાના રહેશે.)</p>
<br><br>
<p><br />જામીનનુ નામ  '.$sch_nm['guarantor_name'].' 
 &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;સરનામું  '.$sch_nm['guarantor_address'].'</p>
<p>(૧૪)બેંકનું નામ અને શાખા તથા બેંકનું પુરું સરનામું. '.$sch_nm['bankname'].','.$sch_nm['brnname'].','.$sch_nm['bank_address'].'</p><p align="center" ><strong>-:કબુલાતનામું:-</strong></p>
<p>આથી હું નીચે સહી કરનાર            ખાત્રી પુર્વક કબુલાત કરૂં છું કે ઉપર દર્શાવેલ તમામ વિગતો સંપૂર્ણ સાચી રજુ કરી છે. તેમજ સદર લોન રકમ હું બેંકમાં નિષ્ઠાપુર્વક પુન:ભરપાઇ કરી આપવાની જવાબદારી સ્વીકારૂં છું. આ અગાઉ મેં અથવા મારા કુટુંબના અન્ય કોઇ સભ્યોએ કોઇપન યોજના દ્વારા લોન કે સબસીદીનો લાભ લીધો નથી જેની ખાત્રી આપુ છું.એક કરતા વધારે સરકારી એજન્સીઓમાંથી સહાય લેવી એ ગેરકાયદેસર છે જેની મને સમજ છે.</p>
<p align="right">અરજદારની સહી</p><br><hr />
<p><strong>નોંધ</strong>&nbsp;:અરજદારે લોન અરજી બે નકલમાં નીચે મુજબના આધારો સાથે કરવાની રહેશે.<br>
૧)ઉંમરનો પુરાવો (શાળા છોડ્યાનું પ્રમાણપત્ર,ચુંટણી કાર્ડ, મેડીકલ સર્ટીફીકેતટ પૈકી એક)<br />
૨)આધાર કાર્ડ રજુ કરવું<br />
૩)તાલીમનું / અનુભવનું / આવડતનું પ્રમાણપત્ર<br />
૪)મશીનરી / ફર્નિચર / કાચા માલનું / પાકા ભાવપત્રક. (અસલ તથા ઝેરોક્ષ સ્વ પ્રમાણિત કરીને રજુ કરવા)<br />
૫) રેશનકાર્ડની ઝેરોક્ષ નકલ<br />
૬) કાયમી રહેઠાણ અંગેનો પુરાવો.<br />
૭) વાર્ષિક આવકનો દખલો (મામલતદાર / તાલુકા વિકાસ અધિકારી / નાયબ તાલુકા વિકાસ અધિકારી / વિસ્તરણ અધિકારી(પંચાયત) નો રજુ કરવાનો રહેશે. અન્ય પ્રમાણપત્ર માન્ય રાખવામાં આવશે નહીં<br />
૮) જાતી અંગેનો સક્ષમ અધિકારી નો દાખલો (મામલતદાર, તાલુકા વિકાસ અધિકારી, સમાજ કલ્યાણ અધિકારી)<br />
૯) વિકલાંગ હોય તો વિકલાંગ અંગેનું પ્રમાણપત્ર અથવા સમાજ સુરક્ષાનું વિકલાંગ ઓળખ કાર્ડ<br />
૧૦) તમામ દસ્તાવેજો બે નકલમાં સ્વપ્રમાણીત કરી રજૂ કરવાના રહેશે</p> <hr />
<p style="text-align: center;"><strong>જિલ્લા ક્ષેત્રિય અધિકારીનો અભિપ્રાય</strong></p>
<p style="text-align: left;">શ્રીમતિ / કુમારી.'.$sch_nm['applicant_name'].' રહે. '.$sch_nm['communication_address'].' તાલુકો '.$sch_nm['communicationtaluka'].' ની '.$sch_nm['proposed_unit_businessname'].' ધંધા માટેની લોન દરખાસ્ત સર્વગ્રાહી વિગતો ચકાસતા બરાબર જણાય છે.તો સદર મહિલા લાભાર્થીને રૂ।. '.$total.' અંકે રૂપિયા ની લોન મંજુર થવા ભલામણ છે.&nbsp;</p><br><br>

<p style="text-align:right">સ્થળ.................................................&nbsp; &nbsp;&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; 
		<span style="float:right">ક્ષેત્રિય અધિકારીની સહી </span><br>
		<span style="float:right"></span><br>
	<span style="float:right">જિલ્લો '.$sch_nm['communicationdistrict'].'</span>
		
	</p>	
	<p align="left">તારીખ.................................................... </p>
</body></div>';
?>

<?php 

require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('MSY');
$mpdf->SetKeywords('MSY');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle('ગુજારાત મહિલા આર્થિક વિકાસ નિગમ લિમિટેડ');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.'અરજીપત્રક. (અરજી નંબર- '.$sch_nm['application_no'].').pdf','I');
?>
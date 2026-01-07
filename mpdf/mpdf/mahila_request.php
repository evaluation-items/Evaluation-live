<?php
include ("../connection/conn.php");
include("mpdf.php");

if($_SESSION['s_level']==''){
	   echo '<script>alert("Sorry you are not allow to access this site"); window.location = "logout.php";</script>';
   }
if($_SESSION['s_level']!=10 && $_SESSION['s_deptid']!=27){
	   echo '<script>alert("Sorry you are not allow to access this page"); window.location = "../dashboard_common.php";</script>';
	   exit;    
}

$application_no=base64_decode($_REQUEST['app_no']);

$qry="select a.*,a.application_no as ap_no,cat.cat_name,t.name_e, d.d_name,g.*,e1.name as qname,d1.d_name AS communicationdistrict,t1.name_e AS communicationtaluka,bnk.bank_name as bankname,brn.branch_name as brnname,bd.amount_e,bt.b_name,bfd.requested_amt FROM TRANSACTION.sch_trans_master a 
LEFT join master.category cat on cat.id=a.social_category 
LEFT join master.taluka t on a.proposed_unit_taluka=t.tcode 
LEFT join master.district d on a.proposed_unit_district=t.dcode 
LEFT join transaction.gh_divda g on a.application_no=g.application_no 
LEFT JOIN master.qualification e1 ON a.educational_qualification = e1.mdds_id 
LEFT JOIN master.district d1 ON a.communication_district = d1.dcode 
LEFT JOIN master.taluka t1 ON a.communication_taluka = t1.tcode 
LEFT JOIN master.bank_master bnk ON bnk.bankid= g.bank_name::integer 
LEFT JOIN master.branch_master brn ON brn.branch_id = g.bank_ifcs_code::integer and brn.bankid = bnk.bankid 
left join master.business_detail bd  ON g.business_name = bd.id 
left join master.business_type bt ON g.business_type = bt.b_id 
left join transaction.bank_forward_detail bfd  ON g.application_no = bfd.application_no 
where scheme_id=4 and a.application_no ='$application_no'";
$sch = pg_query($link,$qry);
$sch_nm = pg_fetch_assoc($sch);

$total = $sch_nm['finance_working_capital']+$sch_nm['capital_exp']+$sch_nm['furniture']; 
 $date = date("d-m-Y",strtotime($sch_nm['dob']));
?>

<?php 

$html .=<<<EOF

<style>
	.fontclass,p,h2,h3 {
		font-family:ind_gu_1_001;
	}
	.htag{
		padding : 0;
		margin : 0;
		line-height : 20px
	}
	.border{
		border-collapse: collapse;
		border: 1px solid black;
	}
</style>
EOF;

$html .= '<div class="fontclass"> <p><strong>જા.નં.યજન/'.$sch_nm['application_no'].'/મ.સ્વા./</p>

<div class="htag"><h2 style="text-align: center;"><strong>ગુજારાત મહિલા આર્થિક વિકાસ નિગમ લિમિટેડ</strong></h2>
<h3 style="text-align: center;">બ્લોક નં. ૮, નવમો માળ, ઉધોગ ભવન, ગાંધીનગર.</h3>
<h2 style="text-align: center;"><strong>"મહિલા સ્વાવલંબન યોજના" <br>અરજીપત્રક</strong></h2> </div>
<p><strong>પ્રતિ</strong></p>
<p><strong>મેનેજરશ્રી,</strong></p>
<p><span style="font-weight: 400;">'.$sch_nm['brnname'].'</span></p>
<p align="center"><strong>વિષય:મધ્યમવર્ગીય બહેનોને વ્યવસાય શરૂ કરવા લોન મંજુર કરવા બાબત&nbsp;</strong></p>
<p><span style="font-weight: 400;">જય ભારત સાથે જણાવવાનું </span><span style="font-weight: 400;">કે,આ સાથે આપના બેંક વિસ્તારની બહેનની લોન અરજી સામેલ છે.જેની યોગ્ય ચકાસણી કરી બેંકના નિયમોનુસાર લોન મંજુર કરવા ભલામણ કરવામાં આવે છે.</span></p>
<p><span style="font-weight: 400;">લોન મંજુર થયેથી સબસીડી મેળવવાનું માંગણીપત્રક આ સાથે સામેલ છે.સબસીડીની માંગણી જે તે વર્ષમાં જ કરવાની રહેશે.</span></p>
<table class="border" border="1" align = "center">
<tbody>
<tr>
<td>
<p><strong>અ.નં.</strong></p>
</td>
<td>
<p><strong>નામ-સરનામું</strong></p>
</td>
<td>
<p><strong>જાતિ</strong></p>
</td>
<td>
<p><strong>લોનનો હેતુ&nbsp;&nbsp;&nbsp;&nbsp;</strong></p>
</td>
<td>
<p><strong>ભલામણ&nbsp;</strong></p>
</td>
</tr>
<tr>
<td>1</td>
<td>'.$sch_nm['applicant_name'].'<br>'.$sch_nm['communication_address'].'</td>
<td>'.$sch_nm['cat_name'].'</td>
<td>'.$sch_nm['b_name'].' <br> '.$sch_nm['proposed_unit_businessname'].'</td>
<td>'.$sch_nm['requested_amt'].'</td>
</tr>
</tbody>
</table>
<p>&nbsp;</p>
<p><span style="font-weight: 400;">આ સાથે મોકલાવેલ બહેનની અરજી યોગ્ય ચકાસણી કર્યા બાદ યોગ્ય બહેનને લોન ચુકવ્યા બાદ નિગમની કચેરી ઉપર સબસીડી માંગણીપત્રક સામેલ નમુના અનુસાર તૈયાર કરી મોકલી આપેથી યોગ્ય ચકાસણી કર્યા બાદ નિગમના નિયમોનુસાર સબસીડી મંજુર કરવામાં આવશે.સબસીડી ચેક સાથે લાભાર્થીઓનું લીસ્ટ મોકલવામાં આવશે તે મુજબ જે તે બહેનની લોન ખાતામાં સબસીડી જમા કરવાની રહેશે.</span></p>
<p><span style="font-weight: 400;">સરકારશ્રીના મહિલા માટેની સ્વરોજગાર યોજનામાં સાથ અને સહકાર આપી મહિલાઓના આર્થિક ઉત્થાનમાં સહભાગી બનશો તેવી આશા સાથે.</span></p>
<b><p><strong>બિડાણ:ઉક્ત મુજબ (૧) લોન અરજી&nbsp;</strong><br>
<strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૨) સબસીડી પત્રક</strong></p></b>
<p><span style="font-weight: 400;">'.$_SESSION['s_desigeng'].'</span><br>
<span style="font-weight: 400;">ગુજરાત મહિલા આર્થિક વિકાસ નિગમ લી</span></p>
<p><span style="font-weight: 400;">ગાંધીનગર</span></p></div> </body></div>';
 
require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('MSY');
$mpdf->SetKeywords('MSY');
$stylesheet = file_get_contents('dist/css/form.css');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle('ગુજારાત મહિલા આર્થિક વિકાસ નિગમ લિમિટેડ');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.'મધ્યમવર્ગીય બહેનોને વ્યવસાય શરૂ કરવા લોન મંજુર કરવા બાબત. (અરજી નંબર- '.$sch_nm['application_no'].').pdf','I');
exit;
?>
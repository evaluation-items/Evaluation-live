<?php

include_once ("../connection/conn.php");
include_once ("mpdf.php");
// echo '<pre>';
// print_r($_SESSION);
// echo die;
$dcode = $_SESSION['s_districtcode'];

$application_no=base64_decode($_REQUEST['app_no']);
$qry = "SELECT b.*, a.*, d.d_name_guj AS communicationdistrict, d1.d_name AS proposedunitdistrict, t.name_g AS communicationtaluka, 
t1.name_e AS proposedunittaluka, e1.name AS educational_qualification_name, ms.urban, ms.rural, ms.gender as mg , da.address 
FROM TRANSACTION.shree_vajpayee b 
		INNER JOIN TRANSACTION.sch_trans_master a ON a.application_no = b.application_no 
		LEFT JOIN master.district d ON a.communication_district = d.dcode 
		LEFT JOIN master.district d1 ON a.proposed_unit_district = d1.dcode 
		LEFT JOIN master.taluka t ON a.communication_taluka = t.tcode 
		LEFT JOIN master.taluka t1 ON a.proposed_unit_taluka = t1.tcode 
		LEFT JOIN master.qualification e1 ON a.educational_qualification = e1.mdds_id  
		left join master.subsidy_mapping ms on a.social_category =ms.category::integer and a.gender=upper(ms.gender) 
		left join transaction.district_address da on a.proposed_unit_district =da.dcode 
		where a.application_no='$application_no'"; 
$sch = pg_query($link,$qry);
$sch_nm = pg_fetch_assoc($sch);
$scheme_id=$sch_nm['scheme_id'];
// echo "<pre>"; print_r($sch_nm); die;
$dis = "select d_name_guj AS dic_guj from master.district where dcode = $dcode";
$dis1 = pg_query($link,$dis);
$sch_nm1 = pg_fetch_assoc($dis1);

if($sch_nm['proposed_unit_area'] == 'R'){
	if($sch_nm['is_physically_challenged'] == 'Y' || $sch_nm['is_exserviceman'] == 'Y'){
		$val=40;
	}else{
		$val=$sch_nm['rural'];
	}
}
if($sch_nm['proposed_unit_area'] == 'U'){
	if($sch_nm['is_physically_challenged'] == 'Y' || $sch_nm['is_exserviceman'] == 'Y' ){
		$val=30;
	}else{
		$val=$sch_nm['urban'];
	}
}

  $qry2="select * ,d.designation_name from transaction.bank_forward_detail bf 
		left join master.branch_master bm  on bf.branch_id=bm.branch_id 
		left join master.bank_master b  on bf.bankid=b.bankid  
		left join master.designation d  on bf.designation_level=d.level  
		where application_no='$application_no' and bank_status in ('A','P') 
		--order by bf.id DESC limit 1
		";
$bankdtl = pg_query($link,$qry2);
$bank_details = pg_fetch_assoc($bankdtl);
// echo "<pre>"; print_r($bank_details); die;

$t = "select count(*) from transaction.bank_forward_detail where application_no='$application_no'";
$t1 = pg_query($link,$t);
$c = pg_fetch_assoc($t1);

$activity_id = $sch_nm['activity_type'];
$active = "SELECT  * FROM master.activity_type WHERE id=$activity_id";
$q = pg_query($link,$active);
$ac = pg_fetch_assoc($q);
//echo "<pre>"; print_r($ac); die;

$cno = $sch_nm['social_category'];
$m_category="select * from master.category where id = $cno ";
$m_category1 = pg_query($link,$m_category);
$m_category1 = pg_fetch_assoc($m_category1);
// echo "<pre>"; print_r($m_category1); die;

$total = $sch_nm['finance_capex']+$sch_nm['finance_working_capital'];
$rtotal = $sch_nm['investment_capital']+$sch_nm['investment_working'];
$req_total = $bank_details['requested_amt'] + $bank_details['requested_amt_w'];

// echo $req_total;die;

if($sch_nm['is_physically_challenged'] == ''  && $sch_nm['is_exserviceman'] == ''){
if($m_category1['cat_name'] == 'GENERAL' || $m_category1['cat_name'] == 'SEBC / OBC'){
	
	if($sch_nm['gender']=='M'){
	$sub =  '10';
	}else{
		$sub =  '5';
	}
$fund = ($req_total*$sub)/100;
$bank_t = $req_total - $fund;
$t = $bank_t + $fund;
}else{
$sub =  '5';
$fund = ($req_total*$sub)/100;
$bank_t = $req_total - $fund;
$t = $bank_t + $fund;
}
}else{
$sub =  '5';
$fund = ($req_total*$sub)/100;
$bank_t = $req_total - $fund;
$t = $bank_t + $fund;
}

	$request_amt_w=$bank_details['requested_amt_w'];   
	$request_amt=$bank_details['requested_amt'];  
	
	$app_sub = "select * from transaction.application_status_log where application_no ='$application_no' and s_id = 30 ORDER BY id Desc limit 1";
	$sub_date = pg_query($link,$app_sub);
	$app_sub_date = pg_fetch_assoc($sub_date);	

		if (!empty($app_sub_date) && isset($app_sub_date['created_date']) && $app_sub_date['created_date']) {
			$app_s_date = date('Y-m-d', strtotime($app_sub_date['created_date']));
			}
		
			if($app_s_date > $cutoff_date ){ 
				
				$query = pg_prepare($link,"select_query","select * from transaction.select_subsidy_new($1,$2,$3)");
				$data =array($request_amt_w,$request_amt,$application_no);
				$res = pg_execute($link,"select_query",$data);
				$sub_sidy = pg_fetch_assoc($res);
			}else{
			
				$query = pg_prepare($link,"select_query","select * from transaction.select_subsidy($1,$2,$3)");
				$data =array($request_amt_w,$request_amt,$application_no);
				$res = pg_execute($link,"select_query",$data);
				$sub_sidy = pg_fetch_assoc($res);
			}



	

	
	$totalamt = $sch_nm['finance_capex']+$sch_nm['finance_working_capital'];
if($sch_nm['gender'] == 'M'){
	$g = "Male";
}else{
	$g = "Female";
}
if($sch_nm['is_physically_challenged'] == 'Y'){
	$is_physically_challenged = "Yes";
}else{
	$is_physically_challenged = "No";
}

// $mpdf=new mPDF();
$html .=<<<EOF
<style>
	td,tr,th,.font {
		font-family:ind_gu_1_001;
	}
	.right {
		text-align:right;
	}
</style>
EOF;
$html .='<div class="font"><h2 style="text-align: center;"><strong><u>શ્રી વાજપાઇ બેંકેબલ યોજના</u></strong></h2>
<p style="text-align: right;">&nbsp;ક્રમાંક.જીઉકે: '.$sch_nm['application_no'].'  /બેંકેબલ/</p>
<p style="text-align: right;">જિલ્લા ઉધોગ કેન્દ્ર, '.$sch_nm['address'].'</p>

<table style="width: 205px;" border="1">
<tbody>
<tr>
<td style="width: 91px;">અરજી નંબર</td>
<td style="width: 112px;">'.$sch_nm['application_no'].'</td>
</tr>
<tr>
<td style="width: 91px;">ભલામણ નંબર</td>
<td style="width: 112px;">'.$c['count'].'</td>
</tr>
<tr>
<td style="width: 91px;">ભલામણ તારીખ</td>
<td style="width: 112px;">'.date("d/m/Y",strtotime($bank_details['created_date'])).'</td>
</tr>
</tbody>
</table>
<p>&nbsp;</p>
<p>(૧) <strong>બ્રાંચ મેનેજરશ્રી,</strong></p>
<p style="text-align: left;">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <u>'.$bank_details['bank_name'].'</u><strong><u> બેંક</u></strong><strong><u> -</u></strong><strong><u> '.$bank_details['branch'].'</u></strong><strong><u> શાખા</u></strong></p>
<p style="text-align: left;"><strong>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp;</strong><strong><u>મુ તા </u></strong><strong><u>'.$bank_details['branch_name'].'</u></strong></p>
<p style="text-align: left;"><strong>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp;</strong><strong>તાલુકો </strong><strong><u>'.$sch_nm['proposedunittaluka'].'</u></strong>, IFSC Code <strong><u>'.$bank_details['ifscode'].'</u></strong></p>

<p style="text-align: center;"><strong><u>વિષય :- શ્રી વાજપાઇ બેંકેબલ યોજના હેઠળ લોન મંજુર કરવા બાબત (અરજી નંબર- '.$sch_nm['application_no'].'<u>)</u></strong></p>
<p>સવિનય ઉપરોક્ત વિષય અન્વયે લોન દરખાસ્ત  સામેલ રાખી મોકલવામાં આવે છે. જે ધ્યાને લઇ લોન મંજુર કરવા ભલામણ કરવામાં આવે છે.</p>
<p>(૧) અરજદારનું નામ&nbsp; :- <u>'.$sch_nm['firstname'] . $sch_nm['middlename']. $sch_nm['lastname'].'</u></p>
<p style="text-align: left;">(૨) રહેઠાણનું સરનામું&nbsp; : - <u>'.$sch_nm['communication_address'].'</u></p>
<p>(૩) ધંધાનું નામ :- <u>'.$sch_nm['proposed_unit_businessname'].'</u>&nbsp; &nbsp; &nbsp;
	ધંધાનો પ્રકાર :- <u>'.$ac['activiy_name'].'</u>&nbsp;&nbsp;</p>
<p>(૪) ધંધાનું સ્થળ :-<u>'.$sch_nm['proposed_unit_address'].'</u><u> મુ તા </u><u>'.$sch_nm['proposedunittaluka'].'</u><u> જિ </u><u>'.$sch_nm['proposedunitdistrict'].'</u></p>
<p>(૫) અરજદારની જાતિ :- '.$m_category1['cat_name'].' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (૭) દિવ્યાંગ :- <u>'.$is_physically_challenged.'</u></p>
<p>(૬) પુરૂષ/ સ્ત્રી :- <u>'.$g.'</u> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
<p>(૭) અરજદારનો આધારકાર્ડ નંબર :- '.substr_replace($sch_nm['aadhar_no'], str_repeat("*",8), 0, 8).'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
<p>(૮) અરજદાર દ્વારા માંગવામાં આવેલ લોન :- &nbsp;&nbsp;&nbsp;&nbsp; રુ. '.$totalamt.'&nbsp;&nbsp;&nbsp;&nbsp;</p>
<p>(૯) અરજદારનો મોબાઇલ નંબર:- &nbsp;&nbsp;&nbsp;&nbsp; '.$sch_nm['mobile_number'].'&nbsp;&nbsp;&nbsp;&nbsp;</p><br><br>
<table border="1">
<tbody>
<tr>
<td colspan="2" width="660">
<p><strong>(૧૦) લોન&nbsp; ભલામણ કરવામાં આવેલ રકમ </strong></p>
</td>
</tr>
<tr>
<td width="546">
<p>&nbsp;&nbsp;&nbsp; (અ)&nbsp; સાધન /ઓજાર/પ્લાન્ટ મશીનરી</p>
</td>
<td width="114">
<p>રુ.'.$bank_details['requested_amt'].'</p>
</td>
</tr>
<tr>
<td width="546">
<p>&nbsp;&nbsp;&nbsp; (બ)&nbsp; કાર્યકારી મુડી&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
</td>
<td width="114">
<p>રુ.'.$bank_details['requested_amt_w'].'</p>
</td>
</tr>
<tr>
<td width="546">
<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; કુલ ( અંકે રુ <strong>'.$req_total.'</strong> પુરા)</p>
</td>
<td width="114">
<p>રુ.'.$req_total.'</p>
</td>
</tr>
<tr>
<td colspan="2" width="660">
<p><strong>(૧૧).ભલામણ કરેલ રકમ પૈકી બેંક ધિરાણની વિગત</strong></p>
</td>
</tr>
<tr>
<td width="546">
<p>&nbsp;&nbsp;&nbsp;&nbsp; (અ) બેંક ધિરાણ&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
</td>
<td width="114">
<p>રુ.'.$bank_t.'</p>
</td>
</tr>
<tr>
<td width="546">
<p>&nbsp;&nbsp;&nbsp;&nbsp; (બ) લાભાર્થીનો ફાળો</p>
</td>
<td width="114">
<p>રુ.'.$fund.'</p>
</td>
</tr>
<tr>
<td width="546">
<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; કુલ</p>
</td>
<td width="114">
<p>રુ.'.$t.'</p>
</td>
</tr>
</tbody>
</table>
<p>&nbsp;</p>
<p><strong>શરતો :-&nbsp;<br> (૧). જનરલ કેટેગરી માટે ઓછામાં ઓછા ૧૦% તેમજ અનામત કેટેગરી (એસ.સી/એસ.ટી/માજી સૈનીક/મહિલાઓ/ ૪૦% કે તેથી વધુ દિવ્યાંગ) માટે ઓછમાં ઓછા ૫% મુજબ લાભાર્થીનો ફાળો રહેશે. </p>
<p><strong>(૨) &nbsp;કુલ ધિરાણના <strong>'.$val.' </strong>%  લેખે મહત્તમ રૂ. '.$sub_sidy['subsidy'].' /-ની સબસીડી મળવાપાત્ર છે. મળવાપાત્ર સબસીડી ધિરાણ આધારીત અને યોજના ધંધાના પ્રકારની મહત્તમ મર્યાદામાં સબસીડી મળવાપાત્ર થશે. </p>
 <p><strong>(૩) ફક્ત કાર્યકારી મુડી તેમજ કાચામાલ ઉપર ધિરાણ કરવામાં આવશે તો સબસીડી મળવાપાત્ર નથી. </strong></p>
<p><strong>(૪)&nbsp;  <u>લોન મંજુર થયેથી અરજદારની લોન&nbsp; આધારકાર્ડ સાથે લિંક કરવાની રહેશે.&nbsp; </u> </strong> </p></strong>
<!--<p><strong>(૫)&nbsp; જિલ્લા ઉદ્યોગ કેન્દ્ર ,<strong>'.$sch_nm['address'].' </strong>દ્વારા આપાતી સબસીડીની રકમ ફિક્સ ડીપોઝીટ તરીકે ત્રણ વર્ષ સુધી બેંકે રાખવાની રહેશે.અને જો લાભાર્થી દ્વારા  ૩ વર્ષ પહેલા ધંધો/રોજગાર બંધ કરશે તો  સબસીડીની રકમ સરકારશ્રીમાં પરત જમા કરાવાની રહેશે.&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; </strong></p>
<p><strong>(૬)&nbsp; ભાવપત્રકમાં કોઇ ફેરફાર કરવાનો જણાય તો જિલ્લા ઉધોગ કેન્દ્ર,</strong><strong>'.$sch_nm['address'].' </strong><strong>&nbsp;ની મંજૂરી મેળવ્યા બાદ કરવાનો રહેશે.</strong></p>-->

<p class="right"><strong>&nbsp;'.$bank_details['designation_name'].'</strong></p>
<p class="right"><strong>જિલ્લા ઉધોગ કેન્દ્ર ,&nbsp;&nbsp;&nbsp;&nbsp;<br>'.$sch_nm1['dic_guj'].' </strong></p>

<p>&nbsp;</p>
<p>&nbsp;</p>
<p><strong><u>નકલ રવાના-પ્રતિશ્રી</u> - <br><br>'.$sch_nm['firstname'].$sch_nm['middlename'].$sch_nm['lastname'].',<br><br>'.$sch_nm['communication_address'].'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
 </strong></p>
 </div>';

	// $mpdf->writeHTML($html);
	//$mpdf->AddPage("P");
	// $mpdf->Output();
require_once __DIR__ . '/vendor/autoload.php';
//$mpdf = new \Mpdf\Mpdf();

$mpdf = new \Mpdf\Mpdf([
  'tempDir' => sys_get_temp_dir(), // Temporary directory for mPDF
     'autoScriptToLang' => true, 
    'autoLangToFont' => true, 
]);

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('VBY');
$mpdf->SetKeywords('VBY');
$stylesheet = file_get_contents('dist/css/form.css');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle('શ્રી વાજપાઇ બેંકેબલ યોજના');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.' શ્રી વાજપાઇ બેંકેબલ યોજના હેઠળ લોન મંજુર કરવા બાબત (અરજી નંબર- '.$sch_nm['application_no'].').pdf','I');
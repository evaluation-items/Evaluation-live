<?php 
	include_once ("../connection/conn.php");
	require_once('../couchdb.php');
	include ("mpdf.php");
	
	if($_SESSION['s_level']==''){
	   echo '<script>alert("Sorry you are not allow to access this site"); window.location = "logout.php";</script>';
	   exit;
	}
	if($_SESSION['s_level']!=10 && $_SESSION['s_level']!=20 && $_SESSION['s_level'] != 30 && $_SESSION['s_deptid']!=24){
		echo '<script>alert("Sorry you are not allow to access this site"); window.location = "../dashboard_common.php";</script>';
		exit;    
	}
	
	$extended = new CouchDBclass(URL_COUCHDB,USERNAME,PASSWORD);
	$extended->InitConnection();
	$extended->isRunning();
	
	$app_no=base64_decode($_REQUEST['app_no']);
$qry="SELECT b.*, 
       a.*, 
       d.d_name          AS communicationdistrict, 
       d1.d_name         AS proposedunitdistrict, 
       t.name_e          AS communicationtaluka, 
       t1.name_e         AS proposedunittaluka, 
       e1.NAME           AS educational_qualification_name,
       stm.status_name,
	   cat.category_name,
	   scat.subcategory_name as cname,
	   bm.bank_name as nearbank,
	   bm1.bank_name as aplicant_bank,
	   br.branch_name as nearbranch,
	   br1.branch_name as aplicant_branch,
	   br1.ifscode as ifsc_applicant
FROM   TRANSACTION.developing_caste b 
       INNER JOIN TRANSACTION.sch_trans_master a 
               ON a.application_no = b.application_no 
       LEFT JOIN master.district d 
              ON a.communication_district = d.dcode 
       LEFT JOIN master.district d1 
              ON a.proposed_unit_district = d1.dcode 
       LEFT JOIN master.taluka t 
              ON a.communication_taluka = t.tcode 
       LEFT JOIN master.taluka t1 
              ON a.proposed_unit_taluka = t1.tcode 
       LEFT JOIN master.qualification e1 
              ON a.educational_qualification = e1.mdds_id 
       LEFT JOIN master.status_master stm 
              ON stm.s_id = b.app_status
	   LEFT JOIN master.dcwd_subcategory scat 
			  ON scat.id=b.sub_category 
	  LEFT JOIN master.dcwd_category cat 
			  ON cat.id=a.social_category
	  LEFT JOIN master.bank_master bm 
			  ON bm.bankid=b.bank_id
	  LEFT JOIN master.bank_master bm1
			  ON bm1.bankid=b.bank_id_applicant
	  LEFT JOIN master.branch_master br
			  ON br.branch_id=b.branch_id
	  LEFT JOIN master.branch_master br1
			  ON br1.branch_id=b.branch_id_applicant 
			  
WHERE  a.application_no ='$app_no' ";
$sch = pg_query($link,$qry);
$sch_nm = pg_fetch_assoc($sch);

$start_date= strtotime($sch_nm['dob']); 
$end_date=strtotime(date('Y-m-d'));
$diff = abs($end_date - $start_date); 
$years = floor($diff / (365*60*60*24));  
$months = floor(($diff - $years * 365*60*60*24) / (30*60*60*24));

$hereditary = $sch_nm['hereditary'];

if($hereditary == 'Y')
{
	$yes='હા';
}
else{
	$yes='ના';
}
if($sch_nm['education_subject']!='' && $sch_nm['education_duration']!='' && $sch_nm['education_address']!=''){
	$trn = 'હા';
	$trn_details = $sch_nm['education_subject'];
	$trn_details.= $sch_nm['education_duration'];
	$trn_details.= $sch_nm['education_address'];
}else {
	$trn='ના';
	$trn_details="";
}
if($sch_nm['experience_subject']!='' && $sch_nm['experience_duration']!='' && $sch_nm['experience_address']!=''){
	$exp = 'હા';
	$exp_details = $sch_nm['experience_subject'];
	$exp_details .= $sch_nm['experience_duration'];
	$exp_details .= $sch_nm['experience_address'];
}else{
	$exp='ના';
	$exp_details="";
}
$b_type = $sch_nm['business_type'];
if($b_type == 1)
{
	$new= "ના";
}else{
	$new = "હા";
}
$inst = $sch_nm['installment_term'];
if($inst == 1){
	$tems = 'Monthaly';
}else if($inst == 2){
	$tems = 'Quarterly';
}else if($inst == 3){
	$tems = 'Six Month';
}else if($inst == 4){
	$tems = 'Depend On Bank';
}

$dcode = $_SESSION['s_districtcode'];
$dis = pg_query($link,"SELECT d_name_guj as districtname FROM master.district WHERE dcode=$dcode");
$dist = pg_fetch_assoc($dis);

$scheme_id=$sch_nm['scheme_id'];
$qry1="select s.doc_id,s.doc_name as doc_name,f.valid_status as valid_status,f.file_name,f.result,f.rev_id ,f.application_no from transaction.file_list f 
		LEFT JOIN master.document_master s ON s.doc_id = f.doc_id and s.scheme_id=f.scheme_id
		where application_no = '$app_no' and f.scheme_id = '$scheme_id' and f.doc_id='25' ";
$sch1 = pg_query($link,$qry1);
$countdocument = pg_num_rows($sch1);
$documentlist= pg_fetch_all($sch1);


foreach($documentlist as $d){
	if($d['doc_id']==25){
		$response = $extended->getDocument(DATABASE,$d['file_name']);
		$array = json_decode($response, True);
        $data = $array['_attachments'];
		 foreach($data as $key => $value)
        {
            $cont  = file_get_contents(URL_COUCHDB."/".DATABASE."/".$d['file_name']."/".$key."");
			
        }
		
	}
}
// $mpdf=new mPDF();
	$html .=<<<EOF
	<style>
		table {
				align:center;
			}
			.title{
				text-align:center;
				vertical-align: bottom;
			}
			.border{
				border-collapse: collapse;
				border: 1px solid black;
			}
			.td{
				border: 1px solid black;
			}
			.break {
				page-break-after:always
			}
	</style>
EOF;
$url = URL;
	$html .= '
	<h6 align="left"> ફોમર્ન નં. : '.$sch_nm['application_no'].'</h6>
	<h6>વિના મૂલ્યે</h6>
	<img src="../images/logo_main.png" class="logo" style=" display: block; margin-left: 320px; margin-right: 30px; width: 10%;" align="center">
	<img src="'.$url.'/download.php?application_id='.base64_encode($array['_id']).'" class="logo" class="logo" style=" display: block; float:right; width: 15%;">
	<table width="100%" class="title">
		<tbody>
			<tr>
				<td>
					<p><strong>જિલ્લા નાયબ નિયામકશ્રી </strong><strong>/ </strong><strong>જિલ્લા સમાજ કલ્યાણ અધિકારીશ્રી (વિકસતી જાતિ) જિ '.$dist['districtname'].' ની કચેરી</strong></p>
				</td>
			</tr>
		</tbody>
	</table>
	<hr>
	<table width="100%" class="border title" >
		<tbody>
			<tr>
				<td>
					<p>સામાજિક અને શૈક્ષણિક રીતે પછાતવર્ગના લાભાર્થીઓને બેક મારફત નવા ઉદ્યોગ-વ્યવસાય કરવાના હેતું માટે ધિરાણ મેળવવાનું અરજી પત્રક</p>
				</td>
			</tr>
		</tbody>
	</table>
	<hr>
	<p>૧. લાભાર્થીનું પુરેપુરુ નામ : '.$sch_nm['firstname'].' '.$sch_nm['middlename'].' '.$sch_nm['lastname'].'<br>
	        ૨. સરનામુ : '.$sch_nm['communication_address'].'<br>
			&nbsp;&nbsp;&nbsp;ગામ/શહેર ............................ તાલુકો : '.$sch_nm['communicationtaluka'].'  જિલ્લો : '.$sch_nm['communicationdistrict'].' <br>&nbsp;&nbsp;&nbsp;પીન કોડ નં.  : '.$sch_nm['communication_pin'].' મોબા./ફોન નં.   : '.$sch_nm['mobile_number'].' <br>&nbsp;&nbsp;&nbsp;ઇ-મેઇલ આઇ.ડી. : '.$sch_nm['email'].' <br>
	       ૩. ઉમર વર્ષ : '.$years.' વર્ષ  '.$months.' મહિના<br>
	      ૪. કુટુંબના સભ્યોની સંખ્યા : '.$sch_nm['family_no'].'જે પૈકી કમાતા સભ્યોની સંખ્યા : '.$sch_nm['earn_member'].'<br>
	      ૫. લાભાર્થી સામાજિક અને શૈક્ષણિક રીતે પછાતવર્ગ પૈકી કઇ જાતિ/પેટા જાતિના છે ?<br>
		&nbsp;&nbsp;&nbsp; તે જાતિ પેટા જાતિનું નામ :  '.$sch_nm['cname'].' <br>
	     ૬. આધાર કાર્ડ નંબર : '.substr_replace($sch_nm['aadhar_no'], str_repeat("*",8), 0, 8).' <br>
	૬.૨&nbsp;બેન્ક ખાતા નંબર  : '.$sch_nm['bank_account_no'].' &nbsp;&nbsp; IFSC કોડ : '.$sch_nm['ifsc_applicant'].' <br>
		&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;બેન્કનું નામ : '.$sch_nm['aplicant_bank'].' &nbsp;&nbsp;&nbsp;શાખા: '.$sch_nm['aplicant_branch'].' <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
		સરનામુ  : '.$sch_nm['bank_address_applicant'].' <br>
	૨. લાભાર્થી જે ઉદ્યોગ-વ્યવસાય માટે લોન લેવા માંગતા હોય તેનું નામ  : '.$sch_nm['proposed_unit_businessname'].'  તેને લગતી વિગત નીચે દર્શાવ્યા મુજબ આપવી.<br>
	(૧) ઉદ્યોગ-વ્યવસાય વારસાગત છે  : '.$yes.' <br>
	(૨) તમોએ આ ઉદ્યોગ-વ્યવસાય માટે તાલીમ કે કોઇ અનુભવ મેળવેલ છે ? :  તાલીમ '.$trn.' && અનુભવ  '.$exp.'<br>
	જો હા હોય તો વિગત આપવી. તાલીમ : '.$trn_details.' અનુભવ '.$exp_details.' &nbsp;<br>
	(૩) આ ઉદ્યોગ-વ્યવસાય અત્યારે ચાલુ છે ?   : '.$new.' <br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; જો હા હોય તો વિગત આપવી. : '.$sch_nm['current_business_address'].' <br>';
	// &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;ઉદ્યોગ-વ્યવસાયમાં કરેલ નાંણાકીય રોકાણ છે. .....................................................................<br>
$html .=	'(૪) ઉદ્યોગ-વ્યવસાય નવો શરૂ કરવાનો હોય તો તેનું સંભવિત સ્થળ  : '.$sch_nm['proposedunittaluka'].'<br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; સરનામુ : '.$sch_nm['proposed_unit_address'].'<br>
	(૫) જરૂરી લોનની રકમ રૂ. : '.$sch_nm['loan_amount'].'<br><p class="break"></p>
	(૬) અરજદાર જે ઉદ્યોગ-વ્યવસાય શરૂ કરવા માગતા હોય તેની ટુંકી વિગત (ટૂકમાં જણાવવી)  : '.$sch_nm['business_details'].'<br>
	૩. લાભાર્થીની સ્થાવર તથા જંગમ મિલકત તથા તેના અંદાજી બજાર કિંમત  : '.$sch_nm['immovable_val'].' <br>
	૪. લાભાર્થીની એકંદરે વાર્ષિક આવક રૂ.   : '.$sch_nm['annual_income'].' <br>
	૫. લાભાર્થી આ અગાઉ કોઇ રાષ્ટ્રીયકૃત બેંક કે નાણાંકીય સંસ્થાઓની લોન મેળવેલ છે ? જો મેળવેલ હોય તો<br>
		<table class="border" border="1">
			  <thead>
				<tr>
				  <th style="text-align:center">જે સંસ્થા માંથી ધિરાણ લીધુ હોયતો તેનું નામ.</th>
				  <th style="text-align:center">હેતુ</th>
				  <th style="text-align:center">લોન લીધાની રકમ</th>
				  <th style="text-align:center">લોન <br>વર્ષ</th>
				  <th style="text-align:center">અરજીની તારીખે બાકી રકમ</th>
				</tr>
			  </thead>
			  <tbody>
				<tr>
				  <td align="center">સહકારી મંડળી </td>
				  <td align="center">'.$sch_nm['co_operative_purpose'].'</td>
				  <td align="center">'.$sch_nm['co_operative_loan_amount'].'</td>
				  <td align="center">'.$sch_nm['co_operative_loan_year'].'</td>
				  <td align="center">'.$sch_nm['co_operative_remaining_balance'].'</td>
				</tr>
				<tr>
				  <td align="center">જિલ્લા ગ્રામ વિકાસ એજન્સી </td>
				  <td align="center">'.$sch_nm['dvda_purpose'].'</td>
				  <td align="center">'.$sch_nm['dvda_loan_amount'].'</td>
				  <td align="center">'.$sch_nm['dvda_loan_year'].'</td>
				  <td align="center">'.$sch_nm['dvda_remaining_balance'].'</td>
				</tr>
				<tr>
				  <td align="center">જિલ્લા ઉદ્યોગ કેન્દ્ર </td>
				  <td align="center">'.$sch_nm['dic_purpose'].'</td>
				  <td align="center">'.$sch_nm['dic_loan_amount'].'</td>
				  <td align="center">'.$sch_nm['dic_loan_year'].'</td>
				  <td align="center">'.$sch_nm['dic_remaining_balance'].'</td>
				</tr>
				<tr>
				  <td align="center">બેંક </td>
				  <td align="center">'.$sch_nm['bank_purpose'].'</td>
				  <td align="center">'.$sch_nm['bank_loan_amount'].'</td>
				  <td align="center">'.$sch_nm['bank_loan_year'].'</td>
				  <td align="center">'.$sch_nm['bank_remaining_balance'].'</td>
				</tr>
				<tr>
				  <td align="center">અન્ય </td>
				  <td align="center">'.$sch_nm['scdc_purpose'].'</td>
				  <td align="center">'.$sch_nm['scdc_loan_amount'].'</td>
				  <td align="center">'.$sch_nm['scdc_loan_year'].'</td>
				  <td align="center">'.$sch_nm['scdc_remaining_balance'].'</td>
				</tr>
				</tbody>
		</table>
૬.તમારા રહેણાંક/ગામના વિસ્તારી બેક શાખાનું નામ/સરનામુ/ફોન નંબર&nbsp;<br>
'.$sch_nm['nearbank'].','.$sch_nm['nearbranch'].','.$sch_nm['bank_address'].'<br>
૭. લોનની રકમ ભરપાઇ કરવાના આયોજનની વિગત<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (૧) હપ્તાની રકમ રૂ. : '.$sch_nm['installment_amount'].'<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (૨) હપ્તાની મુદત : '.$tems.' <br>
૮. લોન માટે તમોએ આપેલ જામીનની હકીકત<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૧) જામીન થનારનું પુરુ નામ  : '.$sch_nm['bailer_name'].' <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૨) પત્રની વ્યવહાર માટેનું સરનામું   : '.$sch_nm['bailer_address'].' <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૩) ઉંમર/વર્ષ   : '.$sch_nm['bailer_age'].'  <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૪) જામીન થનારનો વ્યવસાય, ધંધો, ઉદ્યોગ  : '.$sch_nm['bailer_business'].' </p>
(૫) જામીન થનારની વિગત <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;૧. માલિકીના રહેણાંકનું મકાન તથા કિંમત &nbsp; રૂ. : '.$sch_nm['bailer_home_val'].' <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;૨. માલિકીની ખેતીની જમીન તથા અંદાજિત કિંમત રૂ. : '.$sch_nm['bailer_farmming_val'].' <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;૩. માલિકીની દુકાન તથા અંદાજિત કિંમત રૂ. : '.$sch_nm['bailer_shop_val'].' <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;૪. માલિકીના વાહન-ટ્રેકટર, જીપ, ટ્રક વગેરેની કિંમત રૂ. : '.$sch_nm['bailer_vehical_val'].' <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp; કે તથા અંદાજિત કિંમત<br>
(૬) જામીન થનાર પર કોઇપણ નાણાંકીય સંસ્થાની બાકી લેણી રકમ હોય તો તેની વિગત<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(અ) બેંક/નાણાંકીય સંસ્થાનું નામ તથા સરનામું : '.$sch_nm['bailer_bank_name'].' , '.$sch_nm['bailer_loan_org_address'].' <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૨) લીધેલ કરજ-ધિરાણ-લોનની રકમ રૂ. : '.$sch_nm['bailer_loan_amt'].'   જામીન થયાના સમયે પૈકી બાકી નિકળતી રકમ રૂ. : '.$sch_nm['bailer_loan_rem_amt'].' <br>
<br></p> '.$sch_nm['bailer_name'].'<br>
(જામીનનું નામ)
<p class="break">&nbsp;</p>
<p>૯.જામીનની હકીકત માટેના સાક્ષીની પુરેપૂરી વિગત <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (૧) સાક્ષી થનારનું પુરુ નામ  : '.$sch_nm['witness_name'].'<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (૨) પત્ર વ્યવહાર માટેનું સરનામું  : '.$sch_nm['witness_address'].'<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (૩) ઉંમર/વર્ષ  : '.$sch_nm['witness_age'].'<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (૪) સાક્ષી થનારનો વ્યવસાય, ધંધો, ઉદ્યોગ  : '.$sch_nm['witness_business_name'].'<br>
</p> '.$sch_nm['witness_name'].'<br>
<p>( સાક્ષી થનારનું નામ )</p>
સ્થળ:- '.$sch_nm['communicationdistrict'].' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;('.$sch_nm['applicant_name'].')<br>

તારીખ:- '.date('d-m-Y',strtotime($sch_nm['accept_app_date'])).'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp; (લાભાર્થીનું નામ)<br>
<br><br>
	<table width="100%" class="td title">
		<tbody>
			<tr>
				<td width="369">
						<table width="100%">
							<tbody>
								<tr>
									<td>
									<p><strong>અરજી સ્થળ તપાસણી કરવાનો અહેવાલ</strong></p>
									<p>&nbsp;</p>
									</td>
								</tr>
							</tbody>
						</table>
				</td>
			</tr>
		</tbody>
	</table>
<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; સદરહુ અરજીના અનુ નં.૧ થી ૯ સુધીની માહિતી મે જાતે સ્થળ ઉપર તપાસ કરી છે. તેમાં દર્શાવેલ માહિતી સાચી જણાઇ છે/સાચી જણાતી નથી. <br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; જેથી અરજદારને માંગણી કરેલ લોન રૂ. '.$sch_nm['loan_amount'].'/- આપવા મારી સ્પષ્ટ ભલામણ છે. /ભલામણ નથી. <br>

સ્થળઃ  '.$sch_nm['communicationdistrict'].' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; મ.સ.ક.અ./સમાજ કલ્યાણ નિરીક્ષકની સહી <br>
તારીખઃ  '.date('d-m-Y',strtotime($sch_nm['accept_app_date'])).' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; તાલુકો '.$sch_nm['proposedunittaluka'].' જિલ્લો '.$sch_nm['proposedunitdistrict'].'<br>
<br><br><br>
<table width="100%" class="td title">
		<tbody>
			<tr>
				<td width="369">
						<table width="100%">
							<tbody>
								<tr>
									<td>
									<p><strong>ભલામણ કરનાર અધિકારીનો શેરો</strong></p>
									<p>&nbsp;</p>
									</td>
								</tr>
							</tbody>
						</table>
				</td>
			</tr>
		</tbody>
	</table><br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; અરજદારશ્રી '.$sch_nm['firstname'].' '.$sch_nm['middlename'].' '.$sch_nm['lastname'].' ની અરજી નિયમોનુસાર આગળ તજવીજ કરવા સારૂ મોકલું છું. અરજદારને ................................................. કુટીર ઉદ્યોગ વ્યવસાય કરવા માટે રૂ. '.$sch_nm['loan_amount'].'/- ની લોન આપવાની ભલામણ કરવામાં આવે છે. લોન મંજુર કે નામંજુર થયેથી તેની જાણ કરવા વિનંતી છે.</p>
<p>&nbsp;</p>
<p>સ્થળઃ  '.$sch_nm['communicationdistrict'].' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;નાયબ નિયામક/સમાજ કલ્યાણ અધિકારી</p>
<p>તારીખઃ  '.date('d-m-Y',strtotime($sch_nm['accept_app_date'])).' &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(વિકસતી જાતિ)</p>
<p>&nbsp;</p>
	';

// $mpdf->writeHTML($html);
// $mpdf->Output();
	
require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('DCY');
$mpdf->SetKeywords('DCY');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle('વિકસતી જાતિ બેંકેબલ યોજના');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.' સામાજિક અને શૈક્ષણિક રીતે પછાતવર્ગના લાભાર્થીઓને બેક મારફત નવા ઉદ્યોગ-વ્યવસાય કરવાના હેતું માટે ધિરાણ મેળવવાનું અરજી પત્રક (અરજી નંબર- '.$sch_nm['application_no'].').pdf','I');
?>

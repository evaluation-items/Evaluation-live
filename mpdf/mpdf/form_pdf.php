<?php 
include ("../connection/conn.php");
include("mpdf.php");
require_once('../couchdb.php');

if(empty($_SERVER['HTTP_REFERER'])){
	echo '<script>alert("Sorry you are not allowed to access this page"); window.location = "../logout.php";</script>';
	exit;   
  }
$extended = new CouchDBclass(URL_COUCHDB,USERNAME,PASSWORD);
$extended->InitConnection();
$extended->isRunning();

$application_no=base64_decode($_REQUEST['app_no']);
$html = '';
$html1 = '';
$qry = "SELECT b.*, a.*, d.d_name_guj AS communicationdistrict, d1.d_name AS proposedunitdistrict, t.name_g AS communicationtaluka, t1.name_e AS proposedunittaluka, e1.name AS educational_qualification_name,bnk.bank_name as bankname,brn.branch_name as brnname,ifscode FROM TRANSACTION.shree_vajpayee b INNER JOIN TRANSACTION.sch_trans_master a ON a.application_no = b.application_no LEFT JOIN master.district d ON a.communication_district = d.dcode LEFT JOIN master.district d1 ON a.proposed_unit_district = d1.dcode LEFT JOIN master.taluka t ON a.communication_taluka = t.tcode LEFT JOIN master.taluka t1 ON a.proposed_unit_taluka = t1.tcode LEFT JOIN master.qualification e1 ON a.educational_qualification = e1.mdds_id 
LEFT JOIN master.bank_master bnk ON bnk.bankid= b.bank_name::integer 
LEFT JOIN master.branch_master brn ON brn.branch_id = b.branch_name::integer and brn.bankid = bnk.bankid 
where a.application_no='$application_no'";
$sch = pg_query($link,$qry);
$sch_nm = pg_fetch_assoc($sch);

if($sch_nm['public_user_id']!=""){
	$cdqry = "SELECT to_char(created_date, 'DD-MM-YYYY') as created_date FROM transaction.application_status_log WHERE s_id!=90 and application_no='$application_no' ORDER BY id ASC LIMIT 1";
	$cd = pg_query($link,$cdqry);
	$cd_nm = pg_fetch_assoc($cd);
	$created_date = $cd_nm['created_date'];
	if($created_date==""){
		$created_date = $sch_nm['appldate'];
		$created_date = date('d-m-Y', strtotime($created_date));
	}
}else{
	$created_date = $sch_nm['appldate'];
	$created_date = date('d-m-Y', strtotime($created_date));
	
}
// echo "<pre>"; print_r($sch_nm); die;
$new_emp = '';
$exp_emp = '';
$inv = '0';
$investment_working = '0';

if($sch_nm['social_category'] == 1){
	$cat = "GENERAL";
}else if($sch_nm['social_category'] == 2){
	$cat = "SEBC / OBC";
} else if($sch_nm['social_category'] == 3){
	$cat = "SC";
} else if($sch_nm['social_category'] == 4){
	$cat = "ST";
}
if($sch_nm['project_type'] == 1){
	$p_type = 'New';
	$new_emp =  $sch_nm['no_of_employees'];
}else{
	$p_type = 'Old';
	$exp_emp =  $sch_nm['no_of_employees'];
	$inv = $sch_nm['investment_capital'];
	$investment_working = $sch_nm['investment_working'];
}
$scheme_id=$sch_nm['scheme_id'];

$qry2="select * from transaction.bank_forward_detail bf 
left join master.branch_master bm  on bf.branch_id=bm.branch_id 
left join master.bank_master b  on bf.bankid=b.bankid 
where application_no='$application_no' order by id DESC limit 1";
$bankdtl = pg_query($link,$qry2);
$bank_details = pg_fetch_assoc($bankdtl);
// $loan=$bank_details[0]['section_amt_bank_w']+$bank_details[0]['section_amt_bank'];

$qry1="select s.doc_id,s.doc_name as doc_name,f.valid_status as valid_status,f.file_name,f.result,f.rev_id ,f.application_no from transaction.file_list f LEFT JOIN master.document_master s ON s.doc_id = f.doc_id 
where application_no = '$application_no' and s.scheme_id = '$scheme_id'";
$sch1 = pg_query($link,$qry1);
$documentlist= pg_fetch_all($sch1);
$iddentiy="ના";
 $cast="ના";
 $quo_mach_supply="";
 $quo_f_o_item="";
foreach($documentlist as $doc){
    if($doc['doc_id']=='1'){
         $iddentiy='હા';
    }
	if($doc['doc_id']=='3' || $doc['doc_id']=='4'){
         $cast='હા';
    }
	if($doc['doc_id']=='5'){
        $quo_mach_supply=$doc['supplier_name'];
    }
}
$app=$sch_nm['field_officer_id'];	
$sql = "select sv.*,fo.officer_name from transaction.shree_vajpayee sv LEFT JOIN master.feild_officer_details fo ON sv.field_officer_id = fo.sso_id WHERE sv.field_officer_id='$app'";
$qry3 = pg_query($link,$sql);	
$no = pg_fetch_assoc($qry3);
$mtype="SELECT sv.*, activity.activity_name from transaction.shree_vajpayee sv LEFT JOIN master.activity activity ON sv.activity_id = activity.activity_id WHERE sv.application_no='$application_no'";
$qry6 = pg_query($link,$mtype);
$type = pg_fetch_assoc($qry6);
$activity_id = $sch_nm['activity_type'];
$active = "SELECT  * FROM master.activity_type WHERE id=$activity_id";
$q = pg_query($link,$active);
$ac = pg_fetch_assoc($q);

$total = $sch_nm['finance_capex']+$sch_nm['finance_working_capital'];

$start_date= $sch_nm['dob']; 
$end_date=date('Y-m-d');
$end_date = strtotime($end_date);
$start_date = strtotime($start_date);

$diffInSeconds = abs($end_date - $start_date);

// Convert the difference in seconds to years
$diffInYears = $diffInSeconds / (60 * 60 * 24 * 365.25); // 365.25 accounts for leap years

$diff = floor($diffInYears);


    if($sch_nm['area']=='U'){
         $urban='હા';
		 $rular='ના';
    }
	else if($sch_nm['area']=='R'){
		$rular='હા';
		$urban='ના';
		 
    }

$qry1="select s.doc_id,s.doc_name as doc_name,f.valid_status as valid_status,f.file_name,f.result,f.rev_id ,f.application_no from transaction.file_list f LEFT JOIN master.document_master s ON s.doc_id = f.doc_id and s.scheme_id=f.scheme_id
where application_no = '$application_no' and f.scheme_id = '$scheme_id'";


$sch1 = pg_query($link,$qry1);
$countdocument = pg_num_rows($sch1);
$documentlist= pg_fetch_all($sch1);


foreach($documentlist as $d){
	if($d['doc_id']==1){
		$response = $extended->getDocument(DATABASE,$d['file_name']);
		$array = json_decode($response, True);
        $data = $array['_attachments'];
		 foreach($data as $key => $value)
        {
            $cont  = file_get_contents(COUCHDB_DOWNLOADURL."/".DATABASE."/".$d['file_name']."/".$key."");
			
        }
		
	}
	
	
$work_help_list11 = ($sch_nm['social_category']=='1') ? '<span style="font-size:15px;font-family:"Helvetica Neue",Helvetica,Arial,sans-serif;">∇</span>' :'<span style="font-size:15px;">&#10006;</span>';

// $mpdf=new mPDF();

$html .=<<<EOF

<style>
	
	table {
		width : 100%
        text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
		border-collapse: collapse;
	}
	
	td {
		
		font-family:ind_gu_1_001;
		font-size: 55%;
		border-style: solid;
		border: 0.5px solid black;
	}
	th {
		font-family:ind_gu_1_001;
		font-size: 55%;
		border-style: solid;
		border: 0.5px solid black;
	}
	th.numeric {
		text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
	}
	td.numeric {
		text-align:right; 
	}
	tr {
		border-style: solid;
		border: 0.5px solid black;
	}
</style>
EOF;
// $html1 .= $_POST['tb2'];
$html1 .=<<<EOF

<style>
	
	table {
		width : 50%
        text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
		border-collapse: collapse;
	}
	
	td {
		
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th {
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th.numeric {
		text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
	}
	td.numeric {
		text-align:right; 
	}
	tr {
		border-style: solid;
		border: 0.5px solid black;
	}
	p,b,div,.font {
		font-family:ind_gu_1_001;
	}
</style>
EOF;

$url = URL;
// $mpdf->writeHTML($html1);

$html = '<div class="font">
<h6 align="left"> અરજી નંબર : '.$sch_nm['application_no'].' (Submitted on - '.$created_date.')</h6>
<img src="../images/logo_main.png" class="logo" style=" display: block; margin-left: 320px; margin-right: 30px; width: 5%;" align="center">';

if (isset($array['_id'])) {
    $encodedId = base64_encode($array['_id']);
    $html .= '<img src="'.$url.'/download.php?application_id='.$encodedId.'" class="logo" style="display: block; float:right; width: 15%;">';
}

	$html .= '<!-- <div id="example1" align="right">
	  <p align="center">PASSPORT SIZE</p>
	</div> -->
	<div align="center" style=" margin-top: 10px;">
		<b>કમિશ્રનર, કુટિર અને ગ્રામોધોગ<br>
		શ્રી વાજપાઇ બેંકેબલ યોજના  સ્વરોજગાર લોન સહાય અરજી</b>
	</div>
	<!-- <h1 style="text-align:center;">શ્રી વાજપાઇ બેંકેબલ યોજના </h1>
	<pre style="text-align:right;">ક્રમાંક.જીઉકે/અરજી નં:           /બેંકેબલ/          /</pre>
	<pre style="text-align:right;">જિલ્લા ઉધોગ કેન્દ્ર, xyz            </pre> -->
	<hr>
	<table style="width:100%; text-align:center; border:hidden !important; ">
		<tr style="border:hidden !important; ">
			<td style="border:hidden !important; ">ધંધાનો પ્રકાર <u><br>'.$ac['activiy_name'].'</u></td>
			<td style="border:hidden !important; ">ધંધાનુ નામ &nbsp;<u><br>'.$sch_nm['proposed_unit_businessname'].'</u></td>
			<td style="border:hidden !important; ">લોન રકમ રૂ।. <u><br>'.$total.'</u></td>
		</tr>
	</table>
૧. &nbsp;&nbsp; <b>અરજદારની વિગત :-</b><br>
	&nbsp;&nbsp;&nbsp;&nbsp; (૧) પૂરુંનામ: અટક :<u> '.$sch_nm['lastname'].'</u> નામ:<u> '.$sch_nm['firstname'].'&nbsp;&nbsp;</u>પિતા/પતિ નું નામ:<u> '.$sch_nm['middlename'].'</u><br>
	&nbsp;&nbsp;&nbsp;&nbsp; (૨) સરનામું:<u>'.$sch_nm['communication_address']	.'</u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ફોન નંબર:.................................. મો.નંબર <u>'.$sch_nm['mobile_number'].'</u><br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; તાલુકો:<u>'.$sch_nm['communicationtaluka'].'</u>જિલ્લો:<u>'.$sch_nm['communicationdistrict'].'</u>પીનકોડ નંબર<u>'.$sch_nm['proposed_unit_pin'].'</u><br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૩) પુરૂષ/સ્ત્રી :- <u>'.$sch_nm['gender'].'</u><br>&nbsp;&nbsp;&nbsp;&nbsp;(૪) જન્મ તારીખ:- <u>'.date("d-m-Y",strtotime($sch_nm['dob'])).'</u>ઉંમર :-'.$diff.' <br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૫) કેટેગરી: '.$cat.' <br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;અંધજન        અપંગ     અપંગતા/અંધત્વની ટકાવારી  <u> '.$sch_nm['is_physically_challenged'].'</u><br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૬) શહેરી   <u> '.$urban.'</u> ગ્રામ્ય  <u> '.$rular.'</u> <br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૭) લાયકાત :- (અ)  શૈક્ષણિક:<u>'.$sch_nm['educational_qualification_name'].'</u><br>';
	// &nbsp;&nbsp;&nbsp;&nbsp;(૭) લાયકાત :- (અ)  શૈક્ષણિક:............................. (બ) ટેકનિકલ:............................... <br>
	$html.='&nbsp;&nbsp;&nbsp;&nbsp;(૮) અરજદાર બેરોજગાર છે ? હા   <input type="checkbox" name="employment"> ના  <input type="checkbox" name="employment">  જો "ના"  તો આવકનું સાધન: '.$sch_nm['proposed_unit_businessname'].' -  '.$ac['activiy_name'].'<br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૯) રોજગાર વિનિમય કચેરીમાં નામ નોંધાવેલ હોય તો રજીસ્ટ્રેશન નંબર:...........................તારીખ:............<br></div>';
	//&nbsp;&nbsp;&nbsp;&nbsp;(૧૦) ચુંટણી ઓળખ કાડ (EPIC)નંબર:...........................(૧૦) બી.પી.લ કાડ નંબર (જો હોય તો):.........................<br>
$html .='<div class="font">&nbsp;&nbsp;&nbsp;&nbsp;(૧૧) અધાર કાડ નંબર : <u>'.$sch_nm['aadhar_no'].'</u>	(જો હોય તો)<br>
૨. &nbsp;&nbsp; <b>અરજી કરેલા ધંધાનો ઉધોગો/સેવા/વેપારનો પ્રકાર:<u>'.$ac['activiy_name'].'</u> </b><br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૧) ધંધાનુ નામ:<u>'.$sch_nm['proposed_unit_businessname'].'</u>&nbsp;&nbsp; ધંધાનુ સરનામું:<u>'.$sch_nm['proposed_unit_address'].','.$sch_nm['proposedunittaluka'].','.$sch_nm['proposedunitdistrict'].'</u><br>
	 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; તાલુકો:<u>'.$sch_nm['proposedunittaluka'].'</u>&nbsp;&nbsp;જિલ્લો:<u>'.$sch_nm['proposedunitdistrict'].'</u>&nbsp;&nbsp; પીનકોડ નંબર...........................ફોન નંબર:.................................. <br>
	 &nbsp;&nbsp;&nbsp;&nbsp;(૨) ધંધો વારસાગત છે? હા <input type="checkbox" name="varasagat"> ના <input type="checkbox" name="varasagat">  જો "ના" તો તાલીમ/અનુભવની વિગતો આપવી :<br>
	 <table border="1" style="width:100%">
		<tr>
			<th>વિગત</th>
			<th>તાલીમ</th>
			<th>અનુભવ</th>
		</tr>
		<tr>
			<td>વિષય</td>
			<td>'.$sch_nm['education_subject'].'</td>
			<td>'.$sch_nm['experience_subject'].'</td>
		</tr>
		<tr>
			<td>સમયગાળો</td>
			<td>'.$sch_nm['education_duratin'].'</td>
			<td>'.$sch_nm['experience_duratin'].'</td>
		</tr>
		<tr>
			<td>સંસ્થા/ફેકટરીનું નામ અને સરનામુ</td>
			<td>'.$sch_nm['education_address'].'</td>
			<td>'.$sch_nm['experience_address'].'</td>
		</tr>
	 </table><br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૩)ધંધો ચાલુ છે કે નવો ચાલુ કરવાનો છે :'.$p_type.'<br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૪)જો ચાલુ હોય તો રોકેલી મૂડી:રૂ। <u>'.$type['investment_capital'].'</u><br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; (અ) મશીનરી /સાધન ઓજાર:રૂ। '.$inv.' (બ) કાર્યકારી મૂડી:રૂ।'.$investment_working.'<br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૫)ધંધો ચાલુ હોય તો કેટલા ને રોજગારી આપો છો?<u>'.$exp_emp.'</u><br>
	&nbsp;&nbsp;&nbsp;&nbsp;(૬) જો નવો ચાલુ કરવાનો હોય તો કેટલાને રોજગારી આપશો? <u>'.$new_emp.'</u><br>
	<b> ૩. નાણાંકીય જરૂરીયાત :</b><br>
	&nbsp;&nbsp;&nbsp;&nbsp;(અ) મશીનરી સાધનો/ઓજારો વગેરે માટે 		રૂ।. <u>'.$sch_nm['finance_capex'].'</u><br>
	&nbsp;&nbsp;&nbsp;&nbsp;(બ) કાર્યકારી મુડી માટે			 	રૂ।. <u>'.$sch_nm['finance_working_capital'].'</u> <br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<b>કુલ નાણાંકીય જરૂરીયાત				રૂ।. <u>'.$total.'</u></b> <br>
	<b> ૪. અરજદાર જે બેંક/નાણાંકીય સંસ્થામાંથી લોન</b><br>
	&nbsp;&nbsp;&nbsp;&nbsp;મેળવવા માગતા હોય તેનુ નામ :&nbsp;&nbsp;<u>'.$sch_nm['bankname'].'</u>&nbsp;&nbsp;શાખા :<u>'.$sch_nm['brnname'].'</u><br>
    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;સરનામું :<u>'.$sch_nm['ifscode'].'</u><br>
	૫. અરજદાર ની વાષિૅક આવક રૂ।..........................ક્યા ધંધામાંથી આવક છે તે સ્પષ્ટ દશૉવવું.....................................<br>
	<b>૬. લીધેલ કરજની વિગત :</b><br>
	<table border="1" style="width:100%">
		<tr>
			<th>ક્રમ</th>
			<th>બેંક/બોડૅ/કોપૉરેશન/સંસ્થા/<br>સરકારી એજન્સીનું નામ </th>
			<th>&nbsp;હેતુ </th>
			<th>લોન લીધાની રકમ <br>અને વષૅ</th>
			<th>અરજીની તારીખે <br>બાકી રકમ</th>
		</tr>
		<tr>
			<td>1</td>
			<td></td>
			<td></td>
			<td></td>
			<td></td>
		</tr>
		<tr>
			<td>2</td>
			<td></td>
			<td></td>
			<td></td>
			<td></td>
		</tr>
		<tr>
			<td>3</td>
			<td></td>
			<td></td>
			<td></td>
			<td></td>
		</tr>
	</table>
	
	&nbsp;&nbsp;<p>આથી હું/અમે પ્રમાણિત કરૂં છું/કરીએ છીએ કે મેં/અમોએ આપેલી બધી મહિતી સાચી છે અને આ માહિતી ના આધારે જાહેર વિભાગની બેંક કે સહકારી બેંક પોતાના અધિકારની રૂએ જે ધિરાણ મંજુર કરશે તે અંગેની શરતો અને બોલીઓ પ્રમાણે વર્તવા આથી હું/અમો બંધાઉ છુ/બંધાઇ છીએ.તેમજ ઉપર્યુક્ત હકીકત અસત્ય પુરવાર થશે તો બેંકે ધીરેલ લોન તેમજ વ્યાજ અને સરકારશ્રીની સબસીડી એકી સાથે ભરપાઇ કરવા હું/અમો બંધાઉં છું. /બંધાઇએ છીએ.તમો/તમારા પ્રતિનિધિઓ/રિઝર્વ બેંક ઓફ ઇન્ડીયાના પ્રતિનિધિઓ અને તમે જેને સત્તા આપી હોય એવી બીજી કોઇ એજન્સી અમારી ફેક્ટરીમાં અને ધંધાન સ્થળે અમારી અસ્ક્યામતો,હિસાબના ચોપડા વગેરે ગમે ત્યારે તપાસી જોઇ શકશો.જે હેતુ માટે લોન મંજુર થઇ છે તે સિવાય અન્ય હેતુ માટે તેનો ઉપયોગ નહીં કરવા બાંહેધરી આપું છું/આપીએ છીએ.જો અન્ય હેતુ માટે ઉપયોગ કરીશ તો જમીન મહેસુલની બાકી રકમ તરીકે વસુલ કરવા સંમતી આપુ છું.</p>
	<p style="text-align:left">સ્થળ :..........................................
		<span style="float:right">અરજદારની સહી........................................</span>
	</p>	
	<p align="left">તારીખ :..........................................</p>
	<hr>
	&nbsp;&nbsp;<b>સુચના:</b> <!--(૧) અરજીમાં સંપુર્ણ વિગતો ભરી બિડાણો સાથે જિલ્લા ઉધોગ કેન્દ્રને બે નકલમાં મોકલવાની રહેશે.<br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;-->(૧) બેંક ધિરાણને અનુલક્ષીને ભરતીય રિઝર્વ બેંકના નોમ્સૅ મુજબ જરૂરી જામીન કક્ષાએ જરૂરી  <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;આધાર-પુરાવા સાથે રજૂ કરવાના રહેશે.<br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૨) વારસાગત કારીગર માટે સંસ્થાકીય તાલીમ કે ફેક્ટરીના અનુભવનું પ્રમાણપત્ર ફરજીયાત નથી.<br>
	&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;(૩) આ ફોર્મ ભરવા બાબતે કોઇ મુંઝવણ હોય કે માર્ગદર્શનની જરૂર હોય તો જિલ્લા ઉધોગ કેન્દ્રનો સંપર્ક કરવો.<br>
	<b><hr/></b>
	<table border="1" style="width:100%">
		<tr>
			<td><b><u>અરજદારને સુચનાઓ :</u></b><br>
				૧. પાસપોટૅ સાઇઝના સહી કરેલા બે ફોટા.(ફોટા ફોર્મની બંને નકલો ઉપર ચોંટાડવા)<br>
				૨. <b><u>અરજી નીચે મુજબના કાગળોની પ્રમાણિત નકલ જોડવી :</u></b><br>
				(૧) ચુંટણી ઓળખપત્ર./ આધાર કાર્ડ .<br>
				(૨) જન્મ નોંધણીનુ પ્રમાણપત્ર અથવા શાળા છોડ્યાનું પ્રમાણપત્ર.<br>
				(૩) શૈક્ષણિક લાયકાતનું પ્રમાણપત્ર.(છેલ્લી પરીક્ષા પાસ કરેલ હોય તેની માર્કશીટ)<br>
				(૪)જતિનું અધિકૃત પ્રમાણપત્ર.(અનુસૂચિત જાતિ/જનજાતિ માટે)<br>
				(૫) અપંગ / અંધ લાભાર્થીના કિસ્સામાં અપંગતા/અંધત્વની ટકાવારીનું સિવિલ સર્જનનું/સક્ષમ અધિકારીનું પ્રમાણપત્ર.<br>
				(૬) ધંધામાં તાલીમ / અનુભવનું પ્રમાણપત્ર (વારસાગત કારીગર સિવય).<br>
				(૭) જે સાધન-ઓજાર ખરીદવાના છે તેના વેટ નંબરવાળા ભાવપત્રકો.<br>
				(૮) સૂચિત ધંધાના સ્થળનો આધાર.(ભાડાચિઠ્ઠી / ભાડા કરાર, મકાનવેરાની પહોંચ વગેરે)<br>
				(૯) વીજળી વપરાશ કરવાની હોય તો તેનો પુરાવો/ સંમતિ પત્રક.<br>	
			</td>
			<td>
				<b><u>પાત્રતાની શરતો:</u></b><br>
				(૧) <b>ઉંમર:</b> ૧૮ થી ૬૫ વષૅ<br>
				(૨) <b>અભ્યાસ:</b> ધોરણ ૪(પાસ)<br>
				(૩) <b>તાલીમ / અનુભવ:</b><br>
				  વ્યવસાયને અનુરૂપ ૩ <br>
				માસની તાલીમ અથવા ધંધાનો એક વષૅનો અનુભવ<br>
				અથવા વારસાગત કારીગર.<br>
				(૪) <b>આવક મર્યાદા નથી.</b></br>
			</td>
		</tr>
	</table> <div class="font">';
$html .=<<<EOF

<style>
	
	table {
		width : 100%
        text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
		border-collapse: collapse;
	}
	
	td {
		
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th {
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th.numeric {
		text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
	}
	td.numeric {
		text-align:right; 
	}
	tr {
		border-style: solid;
		border: 0.5px solid black;
	}
</style>
EOF;
}

// $mpdf->writeHTML($html);
// $mpdf->Output();
// exit

require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('VBY');
$mpdf->SetKeywords('VBY');
//$stylesheet = file_get_contents('dist/css/form.css');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle('શ્રી વાજપાઇ બેંકેબલ યોજના');
$mpdf->WriteHTML($html);
$mpdf->WriteHTML($html1);
$mpdf->Output($file_name.'.pdf','I');

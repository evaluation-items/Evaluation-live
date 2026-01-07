<?php 
include ("../connection/conn.php");
include("mpdf.php");
require_once('../couchdb.php');
$extended = new CouchDBclass(URL_COUCHDB,USERNAME,PASSWORD);
$extended->InitConnection();
$extended->isRunning();

$application_no=base64_decode($_REQUEST['app_no']);
$html = '';
$html1 = '';
$qry = "SELECT 
b.*, 
a.*, 
d.d_name_guj AS communicationdistrict, 
d1.d_name AS proposedunitdistrict, 
t.name_g AS communicationtaluka, 
t1.name_e AS proposedunittaluka, 
e1.name AS educational_qualification_name, 
bnk.bank_name as bankname, 
brn.branch_name as brnname, 
-- d1.d_nname as kendra_dis,
ifscode 
FROM 
TRANSACTION.shree_vajpayee b 
INNER JOIN TRANSACTION.sch_trans_master a ON a.application_no = b.application_no 
LEFT JOIN master.district d ON a.communication_district = d.dcode 
LEFT JOIN master.district d1 ON a.proposed_unit_district = d1.dcode 
LEFT JOIN master.taluka t ON a.communication_taluka = t.tcode 
LEFT JOIN master.taluka t1 ON a.proposed_unit_taluka = t1.tcode 
LEFT JOIN master.qualification e1 ON a.educational_qualification = e1.mdds_id 
LEFT JOIN master.bank_master bnk ON bnk.bankid = b.bank_name :: integer 
LEFT JOIN master.branch_master brn ON brn.branch_id = b.branch_name :: integer 
and brn.bankid = bnk.bankid 
where 
a.application_no = '$application_no'
";
$sch = pg_query($link,$qry);
$sch_nm = pg_fetch_assoc($sch);

// echo '<pre>';
// print_r($sch_nm);
// die;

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

if($sch_nm['gender'] == 'M'){
	$gender = 'Male';
}else if($sch_nm['gender'] == 'F'){
	$gender = 'Female';
}

if($sch_nm['is_physically_challenged']== 'Y'){
	$ph = 'Yes';
}else if($sch_nm['is_physically_challenged']== ''){
	$ph = 'No';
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
left join master.branch_master bm on bf.branch_id = bm.branch_id 
left join master.bank_master b on bf.bankid = b.bankid 
left join master.taluka tal on bm.tcode = tal.tcode :: integer 
where application_no='$application_no' order by id DESC limit 1";
$bankdtl = pg_query($link,$qry2);
$bank_details = pg_fetch_assoc($bankdtl);
// echo '<pre>';
// print_r ($bank_details);die;
$approve_date = $bank_details['approve_date'];
		$approve_date = date('d-m-Y', strtotime($approve_date));
		$bank_created_date = $bank_details['created_date'];
		$bank_created_date = date('d-m-Y', strtotime($bank_created_date));

$req_total = $bank_details['section_amt_bank'];

if($sch_nm['is_physically_challenged'] == '' && $sch_nm['is_exserviceman'] == ''){
	if($cat == 'GENERAL' || $cat == 'SEBC / OBC'){
		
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

	$pure_loan_amt = $bank_details['section_amt_bank'] - $fund;

$loan=$bank_details['section_amt_bank_w']+$bank_details['section_amt_bank'];

$qry1="select s.doc_id,s.doc_name as doc_name,f.valid_status as valid_status,f.file_name,f.result,f.rev_id ,f.application_no,f.supplier_name from transaction.file_list f LEFT JOIN master.document_master s ON s.doc_id = f.doc_id 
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

$total = $bank_details['requested_amt']+$bank_details['requested_amt_w'];

$start_date= $sch_nm['dob']; 
$end_date=date('Y-m-d');
// $diff = abs($end_date - $start_date); 


    if($sch_nm['proposed_unit_area']=='U'){
         $urban='Yes';
		 $rural='No';
    }
	else if($sch_nm['proposed_unit_area']=='R'){
		$rural='Yes';
		$urban='No';
		 
    }

$bank_appro= "select *,bm.bank_name,br.branch_name from transaction.machine_bank_detail mbd
left join master.bank_master bm on mbd.bankid = bm.bankid
left join master.branch_master br on mbd.branch_id = br.branch_id where appplication_no= '$application_no' ";
$bank_appro_detail = pg_query($link,$bank_appro);
$ac_bank = pg_fetch_all($bank_appro_detail);

$subsidy_query="select * FROM transaction.subsidy_details where application_no= '$application_no'";
$subsidy_rs = pg_query($link,$subsidy_query);
$sub_rs = pg_fetch_assoc($subsidy_rs);

$claim_date = $sub_rs['claim_date'];
		$claim_date = date('d-m-Y', strtotime($claim_date));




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
<h6 align="left"> Application No. : '.$sch_nm['application_no'].' (Submitted on - '.$created_date.')</h6>
<img src="../images/logo_main.png" class="logo" style=" display: block; margin-left: 320px; margin-right: 30px; width: 5%;" align="center">

	<!-- <div id="example1" align="right">
	  <p align="center">PASSPORT SIZE</p>
	</div> -->
	<div align="center" style=" margin-top: 10px;">
		<b>Shri Vajpayee Bankable Yojana Subsidy Claim Form
        </b>
	</div>
	<br>
	<table style="width:100%;  border:hidden !important; ">
		<tbody>
			<tr>
				<td width="652">
				<p>&nbsp;Bank Name  : <u> '.$bank_details['bank_name'].' </u> &nbsp;&nbsp;&nbsp;&nbsp;Branch  : <u>'.$bank_details['branch_name'].' </u>&nbsp;&nbsp;&nbsp; Taluka  : <u> '.$bank_details['name_e'].' </u>&nbsp;&nbsp;&nbsp;</p>
				<br>
				<p>&nbsp;Branch Ac.No  : <u>'.$sub_rs['bank_ac_no'].'</u>&nbsp;&nbsp;&nbsp;&nbsp;IFSC CODE : <u>'.$bank_details['ifscode'].' </u>&nbsp;&nbsp;&nbsp;TAN NO. :  <u>'.$sub_rs['tan_no'].'</u></p>
				</td>
			</tr>
		</tbody>
	</table>
	
<p>Dear, &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Date : <u>'.$claim_date.'</u>&nbsp;<br>
General Manager<br>
District Industries Center  - <u>'.$sch_nm['proposedunitdistrict'].'</u>&nbsp;District &nbsp;</p>
<p style="text-align:center;"><strong><strong>Subject :-</strong></strong>&nbsp;Regarding submission of subsidy claim form.</p>

<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;In pursuance of the above subject, the loan application of the beneficiary as detailed below has been approved under Shri Vajpayee Bankable Yojana. Accordingly, it is requested to approve and send the subsidy as per the following details.
</p>
<p>(1) Date of Recommendation by DIC  : <u> '.$bank_created_date.' </u><br>
(2)&nbsp;Name of Borrower &nbsp;Beneficiary : <u> '.$sch_nm['lastname'].'&nbsp;'.$sch_nm['firstname'].'&nbsp;'.$sch_nm['middlename'].'</u><br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Address : <u>'.$sch_nm['communication_address']	.'</u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Aadhar Card No: : <u>'.$sch_nm['aadhar_no'].'</u><br>
(3) Type of Business : <u>'.$ac['activiy_name'].'</u><br>
(4) Business Name : <u>'.$sch_nm['proposed_unit_businessname'].'</u><br>
(5) Full Business Address : <br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<u>'.$sch_nm['proposed_unit_address'].',&nbsp;'.$sch_nm['proposedunittaluka'].',&nbsp;'.$sch_nm['proposedunitdistrict'].'</u><br>
(6) Urban :  <u> '.$urban.'</u> Rural :  <u> '.$rural.'</u> (7) Male/Female : <u>'.$gender.'</u><br>
(8) Caste : <u>'.$cat.'</u> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;40% or more blind or disabled : <u>'.$ph.'</u><br>
(9) Loan Details : &nbsp;<br>
<table style="width:100%;  border:hidden !important; ">
<tbody>
<tr>
<td width="12.8800%">
<p>1</p>
</td>
<td width="12.8000%">
<p>2</p>
</td>
<td width="14.3000%">
<p>3</p>
</td>
<td width="13.0800%">
<p>4</p>
</td>
<td width="11.6200%">
<p>5</p>
</td>
<td width="11.1600%">
<p>6</p>
</td>
<td width="13.6600%">
<p>7</p>
</td>
<td width="10.5000%">
<p>8</p>
</td>
</tr>
<tr>
<td width="12.8800%">
<p>&nbsp;</p>
</td>
<td width="12.8000%">
<p>Amount Recommended by DIC</p>
</td>
<td width="14.3000%">
<p>Approved Loan Amount by Bank</p>
</td>
<td width="13.0800%">
<p>Date of Approved loan by Bank</p>
</td>
<td width="11.6200%">
<p>Loan disbursement date </p>
</td>
<td width="11.1600%">
<p>Loan Amount</p>
</td>
<td width="13.6600%">
<p>Beneficiary</p> <p>Contribution amount </p><p>(5% or 10% As per )</p>
</td>
<td width="10.5000%">
<p>Net Loan </p>
<p>Amount (Column</p>
<p>6-7) &nbsp;</p>
</td>
</tr>
<tr>
<td width="12.8800%">
<p>Tool/Instrument</p>
</td>
<td width="12.8000%">
<p>&nbsp;'.$bank_details['requested_amt'].'</p>
</td>
<td width="14.3000%">
<p>&nbsp;</p>
</td>
<td width="13.0800%">
<p>&nbsp;</p>
</td>
<td width="11.6200%">
<p>&nbsp;</p>
</td>
<td width="11.1600%">
<p>&nbsp;</p>
</td>
<td colspan="2" rowspan="2" width="24.1600%">
<p>&nbsp;</p>
</td>
</tr>
<tr>
<td width="12.8800%">
<p>Working Capital</p>
</td>
<td width="12.8000%">
<p>&nbsp;'.$bank_details['requested_amt_w'].'</p>
</td>
<td width="14.3000%">
<p>&nbsp;</p>
</td>
<td width="13.0800%">
<p>&nbsp;</p>
</td>
<td width="11.6200%">
<p>&nbsp;</p>
</td>
<td width="11.1600%">
<p>&nbsp;</p>
</td>
</tr>
<tr>
<td width="12.8800%">
<p>Total Amount</p>
</td>
<td width="12.8000%">
<p>&nbsp;'.$total.'</p>
</td>
<td width="14.3000%">
<p>&nbsp;'.$bank_details['section_amt_bank'].'</p>
</td>
<td width="13.0800%">
<p>&nbsp;'.$approve_date.'</p>
</td>
<td width="11.6200%">
<p>&nbsp;'.$claim_date.'</p>
</td>
<td width="11.1600%">
<p>&nbsp;'.$bank_details['section_amt_bank'].'</p>
</td>
<td width="13.6600%">
<p>&nbsp;('.$sub.'%),'.$fund .'</p>
</td>
<td width="10.5000%">
<p>&nbsp;'.$pure_loan_amt.'</p>
</td>
</tr>
</tbody>
</table>
<p>&nbsp;</p>
<p>Note: The cost of plant/machinery/equipment/furniture should not be less than 10% of the total loan facility for industry and service sector and 5% of the total loan facility for business sector.
</p>
<p>(10) Amount of subsidy eligible to be sanctioned on the basis of column 6 Rs : &nbsp;<u>'.$sub_rs['subsidy_claim_amt'].'</u></p><br>
<p style="text-align:center;font-size:15; font-weight: bold;"><b><u>Certificate</u></b></p>
<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;A certificate is hereby written that, the Bank has purchased machinery/raw materials/equipment to the above loan beneficiary as per the price list submitted by the beneficiary in the loan application, which has been verified by us after visiting the site.</p>';

$html .= '<table style="width:100%;  border:hidden !important; ">
<tbody>

<tr>
<td width="108"><p>A. No.</p></td>
<td width="117"><p>equipment/ raw material / machinery</p></td>
<td width="114"><p>Name of Supplier</p></td>
<td width="109"><p>Amount Rs</p></td>
<td width="99"><p>Check Number / DD Number / UTR Number/Bank transaction Details&nbsp;</p></td>
<td width="110"><p>Check No. / DD No. / Date of UTR/Bank transaction Date</p></td>
</tr>';
$i= 1;
foreach ($ac_bank as $item) {
    $html .= '<tr>';
	$html .= '<td width="108"><p>' . htmlspecialchars($i) . '</p></td>';
	if($item['tools'] == 'M'){
		$tool= 'Machinery';
	}else if ($item['tools'] == 'R'){
		$tool= 'Raw Material';
	}
	$html .= '<td width="117"><p>' . htmlspecialchars($tool) . '</p></td>';
	$html .= '<td width="114"><p>' . htmlspecialchars($item['supplier_name']) . '</p></td>';
	$html .= '<td width="109"><p>' . htmlspecialchars($item['amount']) . '</p></td>';
	$html .= '<td width="99"><p>' . htmlspecialchars($item['cheque_dd_no']) . '' . htmlspecialchars($item['utr_transaction_no']);

	// Check if 'account_holder_name' exists
	if (isset($item['account_holder_name']) && !empty($item['account_holder_name'])) {
		$html .= htmlspecialchars($item['account_holder_name']) . '<br>(' . htmlspecialchars($item['account_no']) . ')<br>(' . htmlspecialchars($item['bank_name']) . ')<br>(' . htmlspecialchars($item['branch_name']) . ')';
	}
		$ch_dd_date = $item['cheque_dd_date'];
		$ch_dd_date = date('d-m-Y', strtotime($ch_dd_date));
		$utr_date = $item['utr_transaction_date'];
		$utr_date = date('d-m-Y', strtotime($utr_date));
		$bnk_date = $item['bank_transaction_date'];
		$bnk_date = date('d-m-Y', strtotime($bnk_date));
		if($utr_date != '01-01-1970'){
			$html .= '<td width="110"><p>'.htmlspecialchars($utr_date) . '</p></td>';
		}
		if($ch_dd_date != '01-01-1970'){
			$html .= '<td width="110"><p>'.htmlspecialchars($ch_dd_date) . '</p></td>';
		}
		if($bnk_date != '01-01-1970'){
			
			$html .= '<td width="110"><p>'.htmlspecialchars($bnk_date) . '</p></td>';
		}
	
		$html .= '</tr>';
$i++;
}
// echo $html ;die;
$html .= '</tbody>
</table>
<p>Rate of interest fixed by the bank  <u>'.$sub_rs['bank_interest'].'</u> %</p>
<p>N.B:- The Disbursement of above Subsidy will be made through RTGS/e-Payment only Please give details like A/C No. IFSC Code, TAN No. &amp; Aadhar no. carefully</p>
<p>&nbsp;</p>
<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
Branch Name<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
'.$bank_details['branch_name'].'</p>
<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Branch Manager&nbsp;Name<br>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
'.$bank_details['manager_name'].'</p>
<p>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;Date of Approved by Bank</p>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<u>'.$claim_date.'</u>
<p><u>This is computer generated print signature is not required.</u></p>


	<div class="font">';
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
$mpdf->SetTitle('Shree Vajpayee Bankable Yojna');
$mpdf->WriteHTML($html);
$mpdf->WriteHTML($html1);
$mpdf->Output($file_name.'.pdf','I');

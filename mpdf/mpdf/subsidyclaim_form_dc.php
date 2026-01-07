<?php
include_once ("../connection/conn.php");
include_once ("mpdf.php");

if($_SESSION['s_level']==''){
	   echo '<script>alert("Sorry you are not allow to access this site"); window.location = "logout.php";</script>';
	   exit;
   }
   
if($_SESSION['s_deptid'] == 24){
	 if($_SESSION['s_designationcode'] != 390 && $_SESSION['s_level']!=30){
		echo '<script>alert("You are not authorized to view this page"); window.location = "../dashboard_common.php";</script>';
		exit;
	 } 
}

$application_no=base64_decode($_REQUEST['app_no']);

  $qry="SELECT a.application_no,a.firstname,a.middlename,a.lastname,a.dob,a.communication_address,cat.category_name,scat.subcategory_name as cname,b.annual_income,a.proposed_unit_businessname,
		bfd.requested_amt,bfd.section_amt_bank_w,bfd.approve_date,b.loan_exist,bfd.account_no,bfd.remarks,bfd.manager_name,
		bm.bank_name,br.branch_name,d1.d_name AS proposedunitdistrict,t1.name_e AS proposedunittaluka,s1.subsidy_claim_amt
FROM   TRANSACTION.developing_caste b 
       INNER JOIN TRANSACTION.sch_trans_master a 
               ON a.application_no = b.application_no 
 	   LEFT JOIN master.dcwd_subcategory scat 
				ON scat.id=b.sub_category 
	   LEFT JOIN master.dcwd_category cat 
				ON cat.id=a.social_category
	   LEFT JOIN master.bank_master bm 
				ON bm.bankid=b.bank_id
	   LEFT JOIN master.branch_master br
			  ON br.branch_id=b.branch_id
	   LEFT JOIN TRANSACTION.bank_forward_detail bfd
			  ON bfd.application_no=b.application_no
	   LEFT JOIN master.district d1 
              ON a.proposed_unit_district = d1.dcode
	   LEFT JOIN master.taluka t1 
              ON a.proposed_unit_taluka = t1.tcode
		LEFT JOIN TRANSACTION.subsidy_details s1 
              ON a.application_no = s1.application_no 
          where a.application_no='$application_no'";

$sch = pg_query($link,$qry);
$sch_nm = pg_fetch_assoc($sch);

$dob = date("Y",strtotime($sch_nm['dob']));
$apprv_date = date("Y",strtotime($sch_nm['approve_date']));
$age = ($apprv_date - $dob);
	
$html = <<<EOF
	<style>
		table,th,td {
		border: 1px solid #ddd;
		
		}
	</style>
EOF;
$html .= '
<h1 align="center">Developing Caste Welfare Departments Bankable Yojana</h1>
<h3 align="center">Subsidy Claim Form</h3>
<div style="padding-top:10%;">
<p>To,<br>
Sistrict Deputy Director / District social walfare officer <br>
'.$sch_nm['proposedunitdistrict'].' District</p>
</div>
			<span>Bank Nme <strong><u>'.$sch_nm['bank_name'].'</u></strong> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
			<span align = center>Branch Nme <strong><u>'.$sch_nm['branch_name'].'</u></strong></span> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
			<span align = center>District Nme <strong><u>'.$sch_nm['proposedunitdistrict'].'</u></strong></span> &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
			<span align = center>Taluka Nme <strong><u>'.$sch_nm['proposedunittaluka'].'</u></strong></span>
			</span>
<div style="padding-top:50px;">
</div>
<table>
	<thead>
		<tr>
			<th>Application No</th>
			<th>Name of Benificeary </th>
			<th>Age</th>
			<th>Address</th>
			<th>Caste/Sub Caste</th>
			<th>Annual Income</th>
			<th>Purpose Loan</th>
			<th>Recomonded Project Cost</th>
			<th>Sactioned/disbursed loan amount & date</th>
			<th>Which agency sent the application?</th>
			<th>From any other agency if so give detail</th>
			<th>amount of Eligible Subsidy</th>
			<th>Rate of Interest</th>
			<th>amount of margin money</th>
			<th>Account No </th>
			<th>Remarks</th>
		</tr>
	</thead>
	<tbody>
	<tr>
		<tr>
			<td>'.$sch_nm['application_no'].'</td>
			<td>'.$sch_nm['firstname'].' '.$sch_nm['middlename'].' '.$sch_nm['lastname'].'</td>
			<td>'.$age.'</td>
			<td>'.$sch_nm['communication_address'].'</td>
			<td>'.$sch_nm['category_name'].' / '.$sch_nm['cname'].'</td>
			<td>'.round($sch_nm['annual_income']).'</td>
			<td>'.$sch_nm['proposed_unit_businessname'].'</td>
			<td>'.$sch_nm['requested_amt'].'</td>
			<td>'.$sch_nm['section_amt_bank_w'].' / '.date("d-m-Y",strtotime($sch_nm['approve_date'])).'</td>
			<td> DC</td>
			<td>'.$sch_nm['loan_exist'].'</td>
			<td>'.$sch_nm['subsidy_claim_amt'].'</td>
			<td></td>
			<td></td>
			<td>'.$sch_nm['account_no'].'</td>
			<td>'.$sch_nm['remarks'].'</td>
		</tr>
	</tbody>
</table> <br>
<p align="right">Branch Manager Name : '.$sch_nm['manager_name'].' <br><br>
Date : '.date("d-m-Y",strtotime($sch_nm['approve_date'])).'&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
';


require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf(['orientation' => 'L']);
$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('DCY');
$mpdf->SetKeywords('DCY');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle('વિકસતીજાતી  બેંકેબલ યોજના ક્લેઇમ ફોર્મ  ');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.' વિકસતીજાતી  બેંકેબલ યોજના કલેઇમ  ફોર્મ (અરજી નંબર- '.$sch_nm['application_no'].').pdf','I');
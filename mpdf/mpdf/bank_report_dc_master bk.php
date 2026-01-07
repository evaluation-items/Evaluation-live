<?php 
include_once ("../connection/conn.php");
include_once ("mpdf.php");

if($_SESSION['s_level']==''){
   echo '<script>alert("Sorry you are not allow to access this site"); window.location = "../logout.php";</script>';
   exit;
}
if($_SESSION['s_level']!=40){
	echo '<script>alert("Sorry you are not allowed to access this page"); window.location = "../dashboard_common.php";</script>';
	exit;
}
   
$qry1 = "SELECT * 
FROM   (SELECT bankid, 
               bank_name 
        FROM   master.bank_master
        ORDER  BY bank_name ASC) AS a 
       LEFT JOIN (SELECT b.bankid, 
                         Count(*) AS sanctioned 
                  FROM   TRANSACTION.developing_caste dc 
                         LEFT JOIN TRANSACTION.bank_forward_detail b 
                                ON dc.application_no = b.application_no 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON dc.application_no = s.application_no 
                         LEFT JOIN master.bank_master d 
                                ON d.bankid = b.bankid
                  WHERE  bank_status = 'A' 
                  GROUP  BY b.bankid)AS b using(bankid) 
       LEFT JOIN (SELECT f.bankid, 
                         Count(*) AS pending 
                  FROM   TRANSACTION.bank_forward_detail f 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON f.application_no = s.application_no 
                         LEFT JOIN master.bank_master d 
                                ON d.bankid = f.bankid 
                  WHERE  bank_status = 'P' 
                         AND scheme_id = 6
                  GROUP  BY f.bankid)AS c using(bankid) 
       LEFT JOIN (SELECT f.bankid, 
                         Count(*) AS reject 
                  FROM   TRANSACTION.bank_forward_detail f 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON f.application_no = s.application_no 
                         LEFT JOIN master.bank_master d 
                                ON d.bankid = f.bankid
                  WHERE  bank_status = 'R' 
                         AND scheme_id = 6
                  GROUP  BY f.bankid)AS d using(bankid) 
       LEFT JOIN (SELECT b.bankid, 
                         Count(*) AS total_app 
                  FROM   TRANSACTION.sch_trans_master s 
                         LEFT JOIN transaction.developing_caste dc
                                ON s.application_no = dc.application_no
                         LEFT JOIN TRANSACTION.bank_forward_detail b 
                                ON s.application_no = b.application_no 
			 LEFT JOIN master.bank_master d 
                                ON d.bankid = b.bankid
                  WHERE  b.bank_status in ('A','P','R') and scheme_id = 6
                  GROUP  BY b.bankid)AS e using(bankid) 
       LEFT JOIN (SELECT b.bankid, 
                         Count(*) AS reject_office 
                  FROM   TRANSACTION.developing_caste f 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON f.application_no = s.application_no 
			 LEFT JOIN TRANSACTION.bank_forward_detail b 
                                ON f.application_no = b.application_no 
                         LEFT JOIN master.bank_master d 
                                ON d.bankid = b.bankid 
                  WHERE  scheme_id = 6 
                         AND app_status IN ( 49 ) 
                  GROUP  BY b.bankid)AS f using(bankid) 
       LEFT JOIN (SELECT b.bankid, 
                         Sum(section_amt_bank_w) AS disbursed_bank 
                  FROM   TRANSACTION.developing_caste dc 
                         LEFT JOIN TRANSACTION.bank_forward_detail b 
                                ON dc.application_no = b.application_no 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON dc.application_no = s.application_no 
                         LEFT JOIN master.bank_master d 
                                ON d.bankid = b.bankid
                  WHERE  bank_status = 'A' 
                  GROUP  BY b.bankid)AS g using(bankid) 
       LEFT JOIN (SELECT d.bankid, 
                         Sum(subsidy_claim_amt) AS disbursed_subsidy 
                  FROM   TRANSACTION.developing_caste dc 
                         LEFT JOIN TRANSACTION.subsidy_details b 
                                ON dc.application_no = b.application_no 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON dc.application_no = s.application_no 
                         LEFT JOIN master.branch_master br 
				ON b.subsidy_bank = br.branch_id 
                         LEFT JOIN master.bank_master d 
                                ON d.bankid = br.bankid 
                  WHERE  settlement_date IS NOT NULL and s.scheme_id =6
                  GROUP  BY d.bankid)AS h using(bankid)
								  ";	
	   $sch1 = pg_query($link,$qry1);
	   $scheme_details = pg_fetch_all($sch1);
	   
	   $totalapp = array_sum(array_column($scheme_details,'total_app'));	   
	   $sanctioned = array_sum(array_column($scheme_details,'sanctioned'));	   
	   $reject = array_sum(array_column($scheme_details,'reject'));
	   $pending = array_sum(array_column($scheme_details,'pending'));
	   $disbursed_bank = array_sum(array_column($scheme_details,'disbursed_bank'));
	   $disbursed_subsidy = array_sum(array_column($scheme_details,'disbursed_subsidy'));
	   
	   $dbank = $disbursed_bank/100000;
	   $dsub = $disbursed_subsidy/100000;

$html .=<<<EOF
<style>
#table {
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  border-collapse: collapse;
  width: 100%;
}

#table th {
  border: 1px solid #ddd;
  padding: 5px;
  font-size:18px;
}
#table td{
  border: 1px solid #ddd;
  padding: 1px;
  font-size:15px;
  	line-height:25px;
}
#table tr:nth-child(even){background-color: #f2f2f2;}

#table tr:hover {background-color: #ddd;}

#table th {
  padding-top: 12px;
  padding-bottom: 12px;
  text-align: left;
  background-color: #5bc0de;
  color: white;
}
p {
	text-align:left;
}
</style>
EOF;

$html .='

<table id="table">
	<thead>
		<tr>
			<th colspan="10" align="center"><h2>Developing Caste Welfare Department, Gandinagar</h2>
				<h4>Statement Showing the District Wise No. of Application Sponsored,Sactioned,Rejected,Returned
				and Pending during the Year 2019-20</h4>
			</th>
		</tr>
		<tr>
			<th>Sr No</th>
			<th>Bank Name</th>
			<th>Target</th>
			<th>Total Applications</th>
			<th>Applications sanction By Bank</th>
			<th>Amount Disbursed By bank Rs in Lackhs</th>
			<th>Amount Disbursed By Subsidy Rs in Lackhs</th>
			<th>Applications Rejected By Bank</th>
			<th>Applications Pending With Bank</th>
			<th>%age</th>
		</tr>
	</thead>
	<tbody>';
	if(!empty($scheme_details)) 
		$i = 1;
		foreach($scheme_details as $sd){
			
			
			$html .= '<tr>
						<td>'.$i.'</td>
						<td>'.$sd['bank_name'].'</td>
						<td></td>
						<td>'.$sd['total_app'].'</td>
						<td>'.$sd['sanctioned'].'</td>
						<td>';
						$bank = (isset($sd['disbursed_bank'])) ? $sd['disbursed_bank']/100000 : $bank = '';
						$html.=''.$bank.'</td>
						<td>';
						if($sd['disbursed_subsidy']){
							$subsidy = $sd['disbursed_subsidy']/100000;
						}
						$html.='</td>
						<td>'.$sd['reject'].'</td>
						<td>'.$sd['pending'].'</td>
						<td>'.$sd['reject_office'].'</td>
					</tr>'; 
			$i++; 
		}
	$html .= '
	<tr>
		<td></td>
		<td>Total</td>
		<td></td>
		<td>'.$totalapp.'</td>
		<td>'.$sanctioned.'</td>
		<td>'.$dbank.'</td>
		<td>'.$dsub.'</td>
		<td>'.$reject.'</td>
		<td>'.$pending.'</td>
		<td></td>
	</tr>
	</tbody>
</table>
<br><br>
<p align="right">Director &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<br>
Developing Caste Welfare<br>
Gandhinagar &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>

';

require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('Bank Master');
$mpdf->SetKeywords('Bank Master');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle($scheme_name.' Bank Level Report(HO)');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.$scheme_name.'Bank Level Report(HO).pdf','I');	 
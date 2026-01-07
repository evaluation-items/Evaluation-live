<?php
include_once ("../connection/conn.php");
include_once ("mpdf.php");

if($_SESSION['s_level']==''){
	   echo '<script>alert("Sorry you are not allow to access this site"); window.location = "../logout.php";</script>';
	   exit;
   }

$sid = $_REQUEST['id'] !='' ? htmlentities(strip_tags($_REQUEST['id']),ENT_QUOTES):NULL;
$scheme_id = base64_decode($sid);

	if($scheme_id == 1){
			$scheme_name = "Vajpayee Banakabale Yojana";
			$table = "TRANSACTION.shree_vajpayee";
			$status = "6,28,29,31";
		} else if($scheme_id == 4){
			$scheme_name = "Mahila Swavlamban Banakabale Yojana";
			$table = "TRANSACTION.gh_divda";
			$status = "63";
		} else if($scheme_id == 5){
			$scheme_name = "Schedule Caste Banakabale Yojana";
			$table = "TRANSACTION.schedual_caste";
			$status = "49";
		} else if($scheme_id == 6){
			$scheme_name = "Developing Caste Banakabale Yojana";
			$table = "TRANSACTION.developing_caste";
			$status = "46";
		}
		
		$qry1 = "SELECT * 
				FROM   (SELECT dcode, 
							   d_name 
						FROM   master.district 
						WHERE  dcode IN (SELECT dcode 
										 FROM   master.taluka) 
						ORDER  BY d_name ASC) AS a 
					   LEFT JOIN (SELECT dcode, 
										 Count(*) AS sanctioned 
								  FROM   TRANSACTION.bank_forward_detail f 
										 LEFT JOIN TRANSACTION.sch_trans_master s 
												ON f.application_no = s.application_no 
										 LEFT JOIN master.district d 
												ON d.dcode = s.proposed_unit_district 
								  WHERE  bank_status = 'A' 
										 AND scheme_id = $scheme_id 
								  GROUP  BY dcode)AS b using(dcode) 
					   LEFT JOIN (SELECT dcode, 
										 Count(*) AS pending 
								  FROM   TRANSACTION.bank_forward_detail f 
										 LEFT JOIN TRANSACTION.sch_trans_master s 
												ON f.application_no = s.application_no 
										 LEFT JOIN master.district d 
												ON d.dcode = s.proposed_unit_district 
								  WHERE  bank_status = 'P' 
										 AND scheme_id = $scheme_id 
								  GROUP  BY dcode)AS c using(dcode) 
					   LEFT JOIN (SELECT dcode, 
										 Count(*) AS reject 
								  FROM   TRANSACTION.bank_forward_detail f 
										 LEFT JOIN TRANSACTION.sch_trans_master s 
												ON f.application_no = s.application_no 
										 LEFT JOIN master.district d 
												ON d.dcode = s.proposed_unit_district 
								  WHERE  bank_status = 'R' 
										 AND scheme_id = $scheme_id 
								  GROUP  BY dcode)AS d using(dcode) 
					   LEFT JOIN (SELECT dcode, 
										 Count(*) AS total_app 
								  FROM  TRANSACTION.sch_trans_master s 
										 LEFT JOIN master.district d 
												ON d.dcode = s.proposed_unit_district 
								  WHERE  scheme_id = $scheme_id 
								  GROUP  BY dcode)AS e using(dcode)
					   LEFT JOIN (SELECT dcode, 
										 Count(*) AS reject_office 
								  FROM   $table f 
										 LEFT JOIN TRANSACTION.sch_trans_master s 
												ON f.application_no = s.application_no 
										 LEFT JOIN master.district d 
												ON d.dcode = s.proposed_unit_district 
								  WHERE  scheme_id = $scheme_id and app_status in ($status)
								  GROUP  BY dcode)AS f using(dcode)
					   LEFT JOIN (SELECT dcode, 
										 Count(*) AS male 
								  FROM   TRANSACTION.sch_trans_master f 
										LEFT JOIN master.district d 
											   ON d.dcode = f.proposed_unit_district 
								WHERE  gender='M' and scheme_id = $scheme_id
								GROUP  BY dcode)AS g using(dcode) 
					   LEFT JOIN (SELECT dcode, 
										 Count(*) AS female 
								  FROM   TRANSACTION.sch_trans_master f 
										LEFT JOIN master.district d 
											   ON d.dcode = f.proposed_unit_district 
								WHERE  gender='F' and scheme_id = $scheme_id
								GROUP  BY dcode)AS h using(dcode) ORDER  BY d_name ASC
								  ";	
	   $sch1 = pg_query($link,$qry1);
	   $scheme_details = pg_fetch_all($sch1);
		
		$totalapp = array_sum(array_column($scheme_details,'total_app'));
		$totalm = array_sum(array_column($scheme_details,'male'));
		$totalf = array_sum(array_column($scheme_details,'female'));
		$totalro = array_sum(array_column($scheme_details,'reject_office'));
		$totals = array_sum(array_column($scheme_details,'sanctioned'));
		$totalp = array_sum(array_column($scheme_details,'pending'));
		$totalr = array_sum(array_column($scheme_details,'reject'));
		
$html .=<<<EOF
<style>
#table {
  font-family: "Trebuchet MS", Arial, Helvetica, sans-serif;
  border-collapse: collapse;
  width: 100%;
}

#table td, #table th {
  border: 1px solid #ddd;
  padding: 8px;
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
<h2 align="center">'.$scheme_name.'</h2><h3 align="center"> District Level Report</h3>
<table id="table">
	<thead>
		<tr>
			<th>Sr No</th>
			<th>District Name</th>
			<th>Total Applications</th>
			<th colspan="2">Gender(M/F)</th>
			<th>Applications Rejected By Office</th>
			<th>Applications Pending With Bank </th>
			<th>Applications Approved by Bank</th>
			<th>Applications Rejected By Bank</th>
		</tr>
	</thead>
	<tbody>';
	if(!empty($scheme_details)) 
		$i = 1;
		foreach($scheme_details as $sd){
			$html .= '<tr>
						<td>'.$i.'</td>
						<td>'.$sd['d_name'].'</td>
						<td>'.$sd['total_app'].'</td>
						<td>'.$sd['male'].'</td>
						<td>'.$sd['female'].'</td>
						<td>'.$sd['reject_office'].'</td>
						<td>'.$sd['pending'].'</td>
						<td>'.$sd['sanctioned'].'</td>
						<td>'.$sd['reject'].'</td>
					</tr>'; 
			$i++; 
		}
	$html .= '
		<tfoot>
			<tr>
				<td></td>
				<td>Total</td>
				<td>'.$totalapp.'</td>
				<td>'.$totalm.'</td>
				<td>'.$totalf.'</td>
				<td>'.$totalro.'</td>
				<td>'.$totalp.'</td>
				<td>'.$totals.'</td>
				<td>'.$totalr.'</td>
			</tr>
		<tfoot>
	</tbody>
</table>';

require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('District Master');
$mpdf->SetKeywords('District Master');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle($scheme_name.' District Level Report');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.$scheme_name.' District Level Report.pdf','I');
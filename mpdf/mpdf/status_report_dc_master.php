<?php
include_once ("../connection/conn.php");
include_once ("mpdf.php");

if($_SESSION['s_level']==''){
	echo '<script>alert("Sorry you are not allow to access this site"); window.location = "logout.php";</script>';
	exit;
}
   
if($_SESSION['s_level']!=40){
	echo '<script>alert("You are not authorized to view this page"); window.location = "../dashboard_common.php";</script>';
	exit;
}

$datefrom=date('Y-m-d',strtotime(base64_decode($_REQUEST['from'])));
$dateto=date('Y-m-d',strtotime(base64_decode($_REQUEST['to']))); 

$qry1= "SELECT * 
			FROM   (SELECT dcode, 
				   d_name 
			FROM   master.district
			ORDER  BY d_name ASC) AS a 
		   LEFT JOIN (SELECT dcode, 
							 Count(*) AS received 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 41 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS b using(dcode) 
		   LEFT JOIN (SELECT dcode, 
							 Count(*) AS fswi 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 45 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					   GROUP  BY dcode)AS c using(dcode) 
		   LEFT JOIN (SELECT dcode, 
							 Count(*) AS dhead 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 42 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS d using(dcode) 
		   LEFT JOIN (SELECT dcode, 
							 Count(*) AS sswi 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 44 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS e using(dcode) 
		   LEFT JOIN (SELECT dcode, 
							 Count(*) AS rejecto 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 46 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS f using(dcode) 
		   LEFT JOIN (SELECT dcode, 
							 Count(*) AS frwdbank 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 43 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS g using(dcode)
			LEFT JOIN (SELECT dcode, 
							 Count(*) AS approvebank 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 53 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS h using(dcode) 
			LEFT JOIN (SELECT dcode, 
							 Count(*) AS rejectbank 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 55 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS i using(dcode) 
			LEFT JOIN (SELECT dcode, 
							 Count(*) AS benificiary 
					  FROM   TRANSACTION.developing_caste dc 
							 LEFT JOIN TRANSACTION.sch_trans_master s 
									ON dc.application_no = s.application_no 
							 LEFT JOIN master.district d 
									ON d.dcode = s.proposed_unit_district 
					  WHERE  app_status = 66 and s.appldate BETWEEN '$datefrom' AND '$dateto'
					  GROUP  BY dcode)AS j using(dcode)";
$sch1 = pg_query($link,$qry1);
$sch_nm1 = pg_fetch_all($sch1);

	$treceived = array_sum(array_column($sch_nm1,'received'));   
	$tfswi = array_sum(array_column($sch_nm1,'fswi'));   
	$tdhead = array_sum(array_column($sch_nm1,'dhead'));   
	$tsswi = array_sum(array_column($sch_nm1,'sswi'));   
	$trejecto = array_sum(array_column($sch_nm1,'rejecto'));   
	$tfrwdbank = array_sum(array_column($sch_nm1,'frwdbank'));   
	$tapprovebank = array_sum(array_column($sch_nm1,'approvebank'));   
	$trejectbank = array_sum(array_column($sch_nm1,'rejectbank'));   
	$tbenificiary = array_sum(array_column($sch_nm1,'benificiary')); 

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

$from = date('d-m-Y',strtotime($datefrom));
$to = date('d-m-Y',strtotime($dateto));

$html .='
<h2 align="center">'.$district['d_name'].' Application Status Report</h2>
<h4 align="center"> '.$from.' to '.$to.' </h4>
<table id="table">
	<thead>
		<tr>
			<th>Sr No</th>  
			<th>District Name</th>
			<th>Received Application</th>
			<th>Forward Social welfare Inspactor</th>
			<th>Forward District Head </th>
			<th>Send Back Social welfare Inspactor </th>
			<th>Rejecy By Office</th>
			<th>Forward To Bank</th>													  
			<th>Approval by Bank</th>													  
			<th>Reject by Bank</th>													  
			<th>Benificiary</th>
		</tr>
	</thead>
	<tbody>';
$j=1;
if(!empty($sch_nm1))
	$i=1;
	foreach($sch_nm1 as $h)
	{
		if(!empty($h['received'])) { $rec =  $h['received']; } else { $rec = 0; }
		if(!empty($h['fswi'])) { $fswi =  $h['fswi']; } else { $fswi = 0; }
		if(!empty($h['dhead'])) { $dhead =  $h['dhead']; } else { $dhead = 0; }
		if(!empty($h['sswi'])) { $sswi =  $h['sswi']; } else { $sswi = 0; }
		if(!empty($h['rejecto'])) { $rejecto =  $h['rejecto']; } else { $rejecto = 0; }
		if(!empty($h['frwdbank'])) { $frwdbank =  $h['frwdbank']; } else { $frwdbank = 0; }
		if(!empty($h['approvebank'])) { $approvebank =  $h['approvebank']; } else { $approvebank = 0; }
		if(!empty($h['rejectbank'])) { $rejectbank =  $h['rejectbank']; } else { $rejectbank = 0; }
		if(!empty($h['benificiary'])) { $benificiary =  $h['benificiary']; } else { $benificiary = 0; }
		$html .= '<tr>
			<td>'.$i.'</td> 
			<td>'.$h['d_name'].'</td> 
			<td>'.$rec.'</td>
			<td>'.$fswi.'</td>
			<td>'.$dhead.'</td>
			<td>'.$sswi.'</td>
			<td>'.$rejecto.'</td>
			<td>'.$frwdbank.'</td>
			<td>'.$approvebank.'</td>
			<td>'.$rejectbank.'</td>
			<td>'.$benificiary.'</td>
		 </tr>';
	}
	  
	 $html .= '
		<tfoot>
			<tr>
				<th></th>  
				<th>Total</th>
				<th>'.$treceived.'</th>
				<th>'.$tfswi.'</th>
				<th>'.$tdhead.'</th>
				<th>'.$tsswi.'</th>
				<th>'.$trejecto.'</th>													  
				<th>'.$tfrwdbank.'</th>
				<th>'.$tapprovebank.'</th>													  
				<th>'.$trejectbank.'</th>													  
				<th>'.$tbenificiary.'</th>
			</tr>
		</tfoot>
	 </tbody>
 </table>';

require_once __DIR__ . '/vendor/autoload.php';
$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('VBY');
$mpdf->SetKeywords('VBY');
$stylesheet = file_get_contents('dist/css/form.css');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle($district['d_name'].' Application Status Report');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.$district['d_name'].' District Level Report.pdf','I');
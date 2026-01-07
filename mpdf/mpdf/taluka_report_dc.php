<?php
include_once ("../connection/conn.php");
include_once ("mpdf.php");

if($_SESSION['s_level']==''){
	   echo '<script>alert("Sorry you are not allow to access this site"); window.location = "logout.php";</script>';
	   exit;
   }
   
if($_SESSION['s_deptid'] == 24){
	 if($_SESSION['s_level']!=30){
		echo '<script>alert("You are not authorized to view this page"); window.location = "../dashboard_common.php";</script>';
		exit;
	 } 
}

$datefrom=date('Y-m-d',strtotime(base64_decode($_REQUEST['from'])));
$dateto=date('Y-m-d',strtotime(base64_decode($_REQUEST['to'])));
$dcode = $_SESSION['s_districtcode'];

$qry1= "SELECT name_e, 
       dcode, 
       tcode, 
       recommanded, 
       sanctioned, 
       pandingwithbank, 
       rejectwithbank 
FROM  (SELECT * 
       FROM   master.taluka 
       WHERE  dcode = $dcode)AS main 
      LEFT JOIN (SELECT Count(*)               AS recommanded, 
                        s.proposed_unit_taluka AS tcode 
                 FROM   TRANSACTION.developing_caste f 
                        LEFT JOIN TRANSACTION.sch_trans_master s 
                               ON f.application_no = s.application_no 
                        LEFT JOIN TRANSACTION.bank_forward_detail bf 
                               ON bf.application_no = s.application_no
                 WHERE  f.app_status = 43 
                        AND scheme_id = 6 
                        AND bf.created_date BETWEEN '$datefrom' AND '$dateto'
                 GROUP  BY tcode) AS recommanded using(tcode) 
      LEFT JOIN (SELECT Count(*)               AS sanctioned, 
                        s.proposed_unit_taluka AS tcode 
                 FROM   TRANSACTION.bank_forward_detail f 
                        LEFT JOIN TRANSACTION.sch_trans_master s 
                               ON f.application_no = s.application_no 
                 WHERE  bank_status = 'A' 
                        AND scheme_id = 6 
                        AND f.created_date BETWEEN '$datefrom' AND '$dateto'
                 GROUP  BY tcode) AS sanctioned using(tcode) 
      LEFT JOIN (SELECT Count(*)               AS pandingwithbank, 
                        s.proposed_unit_taluka AS tcode 
                 FROM   TRANSACTION.bank_forward_detail f 
                        LEFT JOIN TRANSACTION.sch_trans_master s 
                               ON f.application_no = s.application_no 
                 WHERE  bank_status = 'P' 
                        AND scheme_id = 6 
                        AND f.created_date BETWEEN '$datefrom' AND '$dateto'
                 GROUP  BY tcode) AS pandingwithbank using(tcode) 
      LEFT JOIN (SELECT Count(*)               AS rejectwithbank, 
                        s.proposed_unit_taluka AS tcode 
                 FROM   TRANSACTION.bank_forward_detail f 
                        LEFT JOIN TRANSACTION.sch_trans_master s 
                               ON f.application_no = s.application_no 
                 WHERE  bank_status = 'R' 
                        AND scheme_id = 6 
                        AND f.created_date BETWEEN '$datefrom' AND '$dateto'
                 GROUP  BY tcode) AS rejectwithbank using(tcode)";
$sch1 = pg_query($link,$qry1);
$scheme_details = pg_fetch_all($sch1);

$dcode = $_SESSION['s_districtcode'];
$dis = pg_query($link,"select * from master.district where dcode = $dcode");
$district = pg_fetch_assoc($dis);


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
</style>
EOF;

$from = date('d-m-Y',strtotime($datefrom));
$to = date('d-m-Y',strtotime($dateto));

$html .='
<h2 align="center">'.$district['d_name'].' Taluka Level Report</h2>
<h4 align="center"> '.$from.' AND '.$to.' </h4>
<table id="table">
			  	<thead>
		<tr>
			<th>Sr. No</th>
			<th>Name of Taluka</th>
			<th>Applications Recommended to Bank</th>
			<th>Applications Sanctioned by Bank</th>
			<th>Applications Rejected By Bank</th>
			<th>Applications Pending With Bank</th> 
		</tr>
	</thead>
	<tbody>';

if(!empty($scheme_details))
	$i=1;
	$j=1;
	if(!empty($scheme_details))
	foreach ($scheme_details as $scheme){
	    
   $html .= '<tr>
				<td>'.$i++.'</td>
				<td>'.$scheme['name_e'].'</td> 
				<td>'.$scheme['recommanded'].'</td>
				<td>'.$scheme['sanctioned'].'</td>
				<td>'.$scheme['rejectwithbank'].'</td>
				<td>'.$scheme['pandingwithbank'].'</td>
			 </tr> ';
			$j++;
	}
			$html.= '</tbody></table>
			<p>Created By '.$_SESSION['s_officeeng'].'<p>';
			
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
$mpdf->SetTitle($district['d_name'].' Taluka Level Report');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.$district['d_name'].' Taluka Level Report.pdf','I');
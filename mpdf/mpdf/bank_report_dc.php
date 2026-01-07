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
$tcode=base64_decode($_REQUEST['tcode']);

$qry1= "SELECT DISTINCT bid, 
       bank_name, 
       branch_name, 
       recommanded, 
       sanctioned, 
       pandingwithbank, 
       rejectwithbank 
FROM   (SELECT bfd.branch_id AS bid, 
               * 
        FROM   TRANSACTION.bank_forward_detail bfd 
               LEFT JOIN TRANSACTION.sch_trans_master sm 
                      ON bfd.application_no = sm.application_no 
               LEFT JOIN master.bank_master bm 
                      ON bfd.bankid = bm.bankid 
               LEFT JOIN master.branch_master br 
                      ON bfd.branch_id = br.branch_id 
        WHERE  proposed_unit_taluka = '$tcode' 
               AND scheme_id = '6' 
               AND bfd.created_date BETWEEN '$datefrom' AND '$dateto')AS main 
       LEFT JOIN (SELECT Count(*)    AS recommanded, 
                         b.branch_id AS bid 
                  FROM   TRANSACTION.developing_caste f 
                         INNER JOIN TRANSACTION.sch_trans_master s 
                                 ON f.application_no = s.application_no 
                         INNER JOIN TRANSACTION.bank_forward_detail b 
                                 ON s.application_no = b.application_no 
                  WHERE  f.app_status = 43 
                         AND s.scheme_id = 6 
                         AND b.created_date BETWEEN '$datefrom' AND '$dateto' 
                         AND s.proposed_unit_taluka = '$tcode' 
                  GROUP  BY bid) AS recommanded using(bid) 
       LEFT JOIN (SELECT Count(*)    AS sanctioned, 
                         f.branch_id AS bid 
                  FROM   TRANSACTION.bank_forward_detail f 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON f.application_no = s.application_no 
                         LEFT JOIN TRANSACTION.bank_forward_detail b 
                                ON s.application_no = b.application_no 
                  WHERE  f.bank_status = 'A' 
                         AND scheme_id = 6 
                         AND f.created_date BETWEEN '$datefrom' AND '$dateto' 
                         AND s.proposed_unit_taluka = '$tcode' 
                  GROUP  BY bid) AS sanctioned using(bid) 
       LEFT JOIN (SELECT Count(*)    AS pandingwithbank, 
                         f.branch_id AS bid 
                  FROM   TRANSACTION.bank_forward_detail f 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON s.application_no = f.application_no 
                  WHERE  bank_status = 'P' 
                         AND scheme_id = 6 
                         AND f.created_date BETWEEN '$datefrom' AND '$dateto' 
                         AND proposed_unit_taluka = '$tcode' 
                  GROUP  BY bid) AS pandingwithbank using(bid) 
       LEFT JOIN (SELECT Count(*)    AS rejectwithbank, 
                         f.branch_id AS bid 
                  FROM   TRANSACTION.bank_forward_detail f 
                         LEFT JOIN TRANSACTION.sch_trans_master s 
                                ON f.application_no = s.application_no 
                  WHERE  bank_status = 'R' 
                         AND scheme_id = 6 
                         AND f.created_date BETWEEN '$datefrom' AND '$dateto' 
                         AND proposed_unit_taluka = '$tcode' 
                  GROUP  BY bid) AS rejectwithbank using(bid) ";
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
<h2 align="center">'.$district['d_name'].' Bank Wise Report</h2>
<h4 align="center"> '.$from.' AND '.$to.' </h4>
<table id="table">
			  	<thead>
		<tr>
			<th>Sr. No</th>
			<th>Name of Bank</th>
			<th>Name of Branch</th>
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
				<td>'.$scheme['bank_name'] .'</td>
				<td>'.$scheme['branch_name'].'</td>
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
$mpdf->SetTitle($district['d_name'].' Bank Wise Report');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.$district['d_name'].' Bank Wise Report.pdf','I');
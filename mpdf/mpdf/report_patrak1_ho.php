<?php
include_once ("../connection/conn.php");
include_once ("mpdf.php");

$datefrom=date('Y-m-d',strtotime(base64_decode($_REQUEST['from'])));
$dateto=date('Y-m-d',strtotime(base64_decode($_REQUEST['to'])));
$datefrom_month = substr($datefrom,5,2);
$datefrom_year = substr($datefrom,0,4);
if($datefrom_month<=3){
	$temp = substr($datefrom_year, -2);
	$lastyear = $temp - 1;
	$finyear = substr($datefrom_year, 0,2).$lastyear.substr($datefrom_year,2,2);
}else{
	$temp = substr($datefrom_year, -2);
	$nextyear = $temp + 1;
	$finyear = $datefrom_year.$nextyear;
}

$qry1= "with bankforwardfinallist as (select b.* from (SELECT application_no, max(created_date) created_date FROM transaction.bank_forward_detail 
					   GROUP BY application_no) as a inner join (select * from transaction.bank_forward_detail) as b 
							  using(application_no,created_date) where b.created_date::date between '$datefrom' AND '$dateto')
SELECT d_name, dcode, CASE WHEN target IS NULL THEN 0 ELSE target END, CASE when recommanded IS NULL THEN 0 ELSE recommanded END, 
CASE when pandingwithbank IS NULL THEN 0 ELSE pandingwithbank END, CASE when rejectwithbank IS NULL THEN 0 ELSE rejectwithbank END, 
CASE when sanctioned IS NULL THEN 0 ELSE sanctioned END from
( select * from master.district)as main left join 
(SELECT Count(distinct(bnk.application_no)) AS recommanded ,s.proposed_unit_district as dcode FROM 
 bankforwardfinallist bnk  left join
 transaction.sch_trans_master s on bnk.application_no=s.application_no WHERE scheme_id=1 group by dcode) as recommanded using(dcode) left join 
  (SELECT Count(*) AS pandingwithbank ,s.proposed_unit_district as dcode FROM bankforwardfinallist f 
   left join transaction.sch_trans_master s on f.application_no=s.application_no WHERE bank_status = 'P' and scheme_id=1 group by dcode) as pandingwithbank using(dcode) left join 
   (SELECT Count(*) AS rejectwithbank ,s.proposed_unit_district as dcode FROM bankforwardfinallist f 
	left join transaction.sch_trans_master s on f.application_no=s.application_no WHERE bank_status = 'R' and scheme_id=1 group by dcode ) as rejectwithbank using(dcode) left join 
 (SELECT Count(*) AS sanctioned ,s.proposed_unit_district as dcode FROM bankforwardfinallist f 
  left join transaction.sch_trans_master s on f.application_no=s.application_no WHERE bank_status = 'A' and scheme_id=1 group by dcode ) as sanctioned using(dcode) 
  left join ( SELECT  distinct(s.proposed_unit_district) as dcode,fy.total_target as target FROM transaction.finyeartarget fy left join transaction.sch_trans_master s on fy.dcode = s.proposed_unit_district WHERE
    fy.finyear = '$finyear' and fy.scheme_id=1 
) as target using(dcode) 
 order by d_name ";
   $sch1 = pg_query($link,$qry1);
   $scheme_details = pg_fetch_all($sch1);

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
<h2 align="center">Report Patrak 2(c) HO </h2>
<h4 align="center"> '.$from.' AND '.$to.' </h4>
<table id="table">
			  <thead>
				 <tr>
					<th>Sr. No</th>
					<th>Name of Districts</th>
					<th>Target</th>
					<th>Applications Recommended to Bank</th>
					<th>% recommended against Target</th>
					<th>Applications Sanctioned by Bank</th>
					<th>% sanctioned against Target</th>
					<th>Applications Rejected By Bank</th>
					<th>Applications Pending With Bank</th>
					
					
				 </tr>
			   
			  </thead>
			  <tbody>';

$i=1;
$j=1;
if(!empty($scheme_details))
foreach ($scheme_details as $scheme){
	/* $per=($scheme['sanctioned']/ $scheme['target'])*100; 
	$per_recom=($scheme['recommanded']/ $scheme['target'])*100;  */
	if($scheme['sanctioned']){
		if($scheme['target']!=0){
			$per=($scheme['sanctioned']/ $scheme['target'])*100;
			$per1 = number_format((float)$per, 2, '.', '').'%';
		}else{
			$per1 = 0;
		}
	}else{
		$per1 = 0;
	}
	
	if($scheme['recommanded']){
		if($scheme['target']!=0){
			$per_recom=($scheme['recommanded']/ $scheme['target'])*100;
			$per_recommended = number_format((float)$per_recom, 2, '.', '').'%';
		}else{
			$per_recommended = 0;
		}
	}else{
		$per_recommended = 0;
	}
	$html .=  '<tr>
					<td> '.$i++.'</td>
					<td>'.$scheme['d_name'].'</td>
					<td>'.$scheme['target'].'</td>
					<td>'.$scheme['recommanded'].'</td>
					<td>'.$per_recommended.'</td>
					<td>'.$scheme['sanctioned'].'</td>
					<td>'.$per1.'</td>
					<td>'.$scheme['rejectwithbank'].'</td>
					<td>'.$scheme['pandingwithbank'].'</td>
				</tr>'; $j++; 
}      
$html .= '</tbody></table>';
						   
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
$mpdf->SetTitle('Report Patrak 2(c)');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.'Report Patrak 2(c).pdf','I');
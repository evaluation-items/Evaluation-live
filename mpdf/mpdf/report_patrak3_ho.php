<?php
include_once ("../connection/conn.php");
include_once ("mpdf.php");

$datefrom=date('Y-m-d',strtotime(base64_decode($_REQUEST['from'])));
$dateto=date('Y-m-d',strtotime(base64_decode($_REQUEST['to']))); 

 $qry1= "select dcode,d_name ,industries_total ,industries_amt,service_amt,service_total,bussiness_amt,bussiness_total,gender_total,gender_amt,ph_total,ph_amt,ex_amt,ex_total from (
select dcode,d_name from master.district
)as  main 
left join (
     select sum(subsidy_limit_amt) as industries_amt,count(*) as industries_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
left join  transaction.shree_vajpayee v on  v.application_no=s.application_no
   
 where  subsidy_claim_date is not null and activity_id=1 and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
   
)as industries using(dcode)
left join (
     select sum(subsidy_limit_amt) as service_amt,count(*) as service_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
    left join  transaction.shree_vajpayee v on  v.application_no=s.application_no
 where  subsidy_claim_date is not null and activity_id=2 and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
   
)as service using(dcode)
left join (
     select sum(subsidy_limit_amt) as bussiness_amt,count(*) as  bussiness_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
        left join  transaction.shree_vajpayee v on  v.application_no=s.application_no
 where  subsidy_claim_date is not null and activity_id=3 and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
   
)as  bussiness using(dcode)

left join (
     select sum(subsidy_limit_amt) as gender_amt,count(*) as gender_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and gender='F' and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
   
)as gender using(dcode)
left join (
     select sum(subsidy_limit_amt) as ph_amt,count(*) as ph_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and is_physically_challenged='Y' and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
   
)as phisi using(dcode)
left join (
     select sum(subsidy_limit_amt) as ex_amt,count(*) as ex_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and is_exserviceman='Y' and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
   
)as ex using(dcode)
";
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
<h2 align="center">Report Patrak 3 HO </h2>
<h4 align="center"> '.$from.' AND '.$to.' </h4>
<table id="table">
			  	<thead>
		<tr>
			<th >Sr. No</th>
			<th  >Details</th>
			<th colspan="2">Industries</th>
			<th colspan="2">Service</th>
			<th colspan="2">Business</th>
			<th colspan="2">Total </th>
			<th colspan="2">Woman</th>
			<th colspan="2">Handicap (above 40 %) </th>
			<th colspan="2">Ex-army</th>
			<th colspan="2">Total</th>
		</tr>
		<tr>
			<td></td>
			<td></td>
			<td>No</td>
			<td>Amt.</td>
			<td>No</td>
			<td>Amt.</td>
			<td>No</td>
			<td>Amt.</td>
			<td>No</td>
			<td>Amt.</td>
			<td>No</td>
			<td>Amt.</td>
			<td>No</td>
			<td>Amt.</td>
			<td>No</td>
			<td>Amt.</td>
			<td>No</td>
			<td>Amt.</td>
		</tr>	
	</thead>
	<tbody>';
$j=1;
if(!empty($scheme_details))
	foreach ($scheme_details as $v){
		$total_cat=$v['industries_total']+ $v['service_total']+$v['bussiness_total'];
		$total_sp=$v['industries_amt']+ $v['service_amt']+$v['bussiness_amt'];
		$total_no2=$v['gender_total']+ $v['ph_total']+$v['ex_total'];
		$total_amt2=$v['gender_amt']+ $v['ph_amt']+$v['ex_amt'];
$html .=  '<tr>
			<td>'.$j.'</td>
			<td>'.$v['d_name'].'</td>

			<td>'.$v['industries_total'].'</td>
			<td>'.$v['industries_amt'].'</td>

			<td>'.$v['service_total'].'</td>
			<td>'.$v['service_amt'].'</td>

			<td>'.$v['bussiness_total'].'</td>
			<td>'.$v['bussiness_amt'].'</td>

			<td>'.$total_cat.'</td>
			<td>'.$total_sp.'</td>

			<td>'.$v['gender_total'].'</td>
			<td>'.$v['gender_amt'].'</td>

			<td>'.$v['ph_total'].'</td>
			<td>'.$v['ph_amt'].'</td>

			<td>'.$v['ex_total'].'</td>
			<td>'.$v['ex_amt'].'</td>

			<td>'.$total_no2.'</td>
			<td>'.$total_amt2.'</td>
		</tr>'; 
		$j++; }      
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
$mpdf->SetTitle('Report Patrak 3 HO');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.'Report Patrak 2(c).pdf','I');
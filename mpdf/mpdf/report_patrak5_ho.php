<?php
include_once ("../connection/conn.php");
include_once ("mpdf.php");

$datefrom=date('Y-m-d',strtotime(base64_decode($_REQUEST['from'])));
$dateto=date('Y-m-d',strtotime(base64_decode($_REQUEST['to']))); 

$qry1= "select dcode,d_name ,st_amt ,st_total,sc_amt ,sc_total,obc_amt,obc_total,mino_amt,mino_total,ger_amt,ger_total,gender_amt,gender_total,ph_amt,ph_total,ex_amt,ex_total from (
select dcode,d_name from master.district
)as  main 
left join (
     select sum(subsidy_limit_amt) as st_amt,count(*) as st_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and social_category=4 and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode   
)as main1 using(dcode)
left join (
     select sum(subsidy_limit_amt) as sc_amt,count(*) as sc_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and social_category=3 and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
)as sc using(dcode)
left join (
     select sum(subsidy_limit_amt) as obc_amt,count(*) as obc_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and social_category=2 and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
)as obc using(dcode)
left join (
     select sum(subsidy_limit_amt) as mino_amt,count(*) as mino_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and is_minority='Y' and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
)as minority using(dcode)
left join (
     select sum(subsidy_limit_amt) as ger_amt,count(*) as ger_total, s.proposed_unit_district as dcode from  transaction.sch_trans_master s
    left join transaction.subsidy_details f on  f.application_no=s.application_no 
 where  subsidy_claim_date is not null and social_category=1 and s.scheme_id=1 and appldate between '$datefrom' AND '$dateto'
group by dcode
)as ger using(dcode)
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
<h2 align="center">Report Patrak 5 HO </h2>
<h4 align="center"> '.$from.' AND '.$to.' </h4>
<table id="table">
	  <thead>
			<tr>
				<th rowspan="2">Sr. No</th>
				<th rowspan="2">Districts Name</th>
				<th colspan="2"> S.T.</th>
				<th colspan="2">S.C.</th>
				<th colspan="2">Baxi</th>
				<th colspan="2">Minority</th>
				<th colspan="2">Other</th>
				<th colspan="2">Total</th>
				<th colspan="2">Women</th>
				<th colspan="2"> Handicap (above 40 %) </th>
				<th colspan="2">Ex-arm</th>
				<th colspan="2">Total</th>
			</tr>
			<tr>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
				<th>No</th>
				<th>Amt.</th>
			</tr>
		</thead>
		<tbody>';


$j=1;
if(!empty($scheme_details))
	foreach ($scheme_details as $v){
		$total_no1=$v['st_total']+$v['sc_total']+$v['obc_total']+$v['mino_total']+$v['ger_total'];
		$total_amt1=$v['st_amt']+$v['sc_amt']+$v['obc_amt']+$v['mino_amt']+$v['ger_amt'];
		$total_no2=$v['gender_total']+$v['ph_total']+$v['ex_total'];
		$total_amt2=$v['gender_amt']+$v['ph_amt']+$v['ex_amt'];
$html .=  '<tr>
				<td>'.$j.'</td>
				<td>'.$v['d_name'].'</td>
				  
				<td>'.$v['st_total'].'</td>
				<td>'.$v['st_amt'].'</td>
				  
				<td>'.$v['sc_total'].'</td>
				<td>'.$v['sc_amt'].'</td>
				  
				<td>'.$v['obc_total'].'</td>
				<td>'.$v['obc_amt'].'</td>

				<td>'.$v['mino_total'].'</td>
				<td>'.$v['mino_amt'].'</td>

				<td>'.$v['ger_total'].'</td>
				<td>'.$v['ger_amt'].'</td>

				<td>'.$total_no1.'</td>
				<td>'.$total_amt1.'</td>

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
$mpdf->SetTitle('Report Patrak 5 HO');
$mpdf->WriteHTML($html);
$mpdf->Output($file_name.'Report Patrak 5 HO.pdf','I');
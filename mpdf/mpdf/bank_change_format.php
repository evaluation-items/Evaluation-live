<?php
	include ("../connection/conn.php");
	include("mpdf.php");
	$application_no=base64_decode($_REQUEST['app_no']);
	
	$qry = "SELECT b.*, a.*, d.d_name_guj AS communicationdistrict, d1.d_name AS proposedunitdistrict, t.name_g AS communicationtaluka, t1.name_e AS proposedunittaluka, e1.name AS educational_qualification_name FROM TRANSACTION.shree_vajpayee b INNER JOIN TRANSACTION.sch_trans_master a ON a.application_no = b.application_no LEFT JOIN master.district d ON a.communication_district = d.dcode LEFT JOIN master.district d1 ON a.proposed_unit_district = d1.dcode LEFT JOIN master.taluka t ON a.communication_taluka = t.tcode LEFT JOIN master.taluka t1 ON a.proposed_unit_taluka = t1.tcode LEFT JOIN master.qualification e1 ON a.educational_qualification = e1.mdds_id where a.application_no='$application_no'";
	$sch = pg_query($link,$qry);
	$sch_nm = pg_fetch_assoc($sch);
	
	$qry2="select * from transaction.bank_forward_detail bf left join master.branch_master bm  on bf.branch_id=bm.branch_id left join master.bank_master b  on bf.bankid=b.bankid  where application_no='$application_no' order by id DESC limit 1";
	$bankdtl = pg_query($link,$qry2);
	$bank_details = pg_fetch_assoc($bankdtl);
	// $mpdf=new mPDF();
	$html = '<div class="font"><p style="text-align: right;">નામઃ- <u>'.$sch_nm['firstname'] . $sch_nm['middlename']. $sch_nm['lastname'].'</u><br />તા: &nbsp;___________&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</p>
	<p style="text-align: left;">પ્રતિ,<br />આઈ.પી.ઓ. સાહેબશ્રી,<br />જિલ્લા ઉદ્યોગ કેન્દ્ર,<br /><u>'.$sch_nm['proposedunitdistrict'].'</u></p>
	<p style="text-align: center;"><br /><strong>વિષયઃ- બેંકેબલ અરજી નં '.$application_no.' ને પુનઃ</strong><br /><strong>ભલામણ બાબત.</strong></p>
	<p align="justify">અમારી બેંકેબલ અરજી નંબર.<strong>'.$application_no.'.&nbsp;</strong>તારીખ.<strong>'.date("d-m-Y",strtotime($sch_nm['accept_app_date'])).'</strong>&nbsp;જે બેંક.<strong>'.$bank_details['bank_name'].'</strong>શાખા <strong>'.$bank_details['branch'].'</strong> માં ભલામણ કરવામાં આવેલ હતી. જે બેંકમાંથી પરત કરવામાં આવેલ છે. જે અરજી<br />બેંક ......................................................બ્રાંચ..............................................માં <strong>IFSC</strong><strong>Code</strong>.......................છે જેમાં મોકલી આપવા મહેરબાની કરશોજી.<br />આભાર,</p>
	<p style="text-align: right;"><strong>આપનો વિશ્વાસુ.&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;&nbsp;</strong></p>
	<p style="text-align: right;">અરજદારની સહી........................................</p>
	<p style="text-align: right;">અરજદાર નું નામ(<u>'.$sch_nm['firstname'] . $sch_nm['middlename']. $sch_nm['lastname'].'</u>)</p></div>';
	$html .=<<<EOF
		<style>
			.font {
				font-family:ind_gu_1_001;
			}
		</style>
EOF;
	
//print_r($html); die;
// $mpdf->writeHTML($html);
// $mpdf->Output();
 	require_once __DIR__ . '/vendor/autoload.php';
	$mpdf = new \Mpdf\Mpdf(); 

	$mpdf->setFooter('{PAGENO}');
	$mpdf->SetAuthor('Bankable Yojana');
	$mpdf->SetCreator('NIC Gujarat');
	$mpdf->SetSubject('Bank Change Format');
	$mpdf->SetKeywords('Bank Change Format');
	$stylesheet = file_get_contents('dist/css/form.css'); 
	$mpdf->autoScriptToLang = true;
	$mpdf->autoLangToFont = true;
	$mpdf->SetTitle('શ્રી વાજપાઇ બેંકેબલ યોજના લોન અરજી બાબતે દસ્તાવેજ');
	$mpdf->WriteHTML($html);
	$mpdf->Output($file_name.'.pdf','I');

exit;
?>
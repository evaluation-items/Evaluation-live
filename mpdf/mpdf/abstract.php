<?php
//echo $_POST['tb1'];exit;
//$date = date("d-m-Y",strtotime($_REQUEST['date']));
//echo $_POST['tableData'];exit;

// Include the main TCPDF library (search for installation path).
//require_once('tcpdf_include.php');
include("mpdf.php");
// create new PDF document
//$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);


//$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
//$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
// set auto page breaks
//$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_FOOTER);

// set image scale factor
//$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
/* if (@file_exists(dirname(__FILE__).'/lang/eng.php')) {
	require_once(dirname(__FILE__).'/lang/eng.php');
	$pdf->setLanguageArray($l);
} */

// ---------------------------------------------------------

// set font
//$pdf->SetFont('shruti', '', 10);


// add a page
/* $pagetype = $_POST['pagetype'];
if($pagetype == 'P'){$pdf->AddPage("P");}
if($pagetype == 'L'){$pdf->AddPage("L","A2");} */
$mpdf=new mPDF();
// $mpdf->AddPage();

//$txt ="Computer Generated Report"; 
//$txt1="Date :- $date";
//$pdf->Write(0, $txt1, '', 0, 'R', true, 0, false, false, 0);
//$pdf->Write(0, $txt, '', 0, 'C', true, 0, false, false, 0);

// define some HTML content with style
$html = $_POST['tb1'];
// echo $html;
$html .=<<<EOF

<style>
	
	table {
		width : 100%
        text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
		border-collapse: collapse;
	}
	
	td {
		
		font-family:ind_gu_1_001;
		font-size: 55%;
		border-style: solid;
		border: 0.5px solid black;
	}
	th {
		font-family:ind_gu_1_001;
		font-size: 55%;
		border-style: solid;
		border: 0.5px solid black;
	}
	th.numeric {
		text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
	}
	td.numeric {
		text-align:right; 
	}
	tr {
		border-style: solid;
		border: 0.5px solid black;
	}
</style>
EOF;
$html1 .= $_POST['tb2'];
$html1 .=<<<EOF

<style>
	
	table {
		width : 50%
        text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
		border-collapse: collapse;
	}
	
	td {
		
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th {
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th.numeric {
		text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
	}
	td.numeric {
		text-align:right; 
	}
	tr {
		border-style: solid;
		border: 0.5px solid black;
	}
</style>
EOF;

#echo dirname(dirname(dirname(__FILE__))).'/table.css';exit;
#$html .= '<style>'.file_get_contents(dirname(dirname(dirname(__FILE__))).'/stylepdf.css').'</style>';
#$html .= '<style>'.file_get_contents(dirname(dirname(dirname(__FILE__))).'/table.css').'</style>';
//$pdf->SetCellPadding(0);

// output the HTML content
//$mpdf->WriteHTML($html);
$mpdf->writeHTML($html);
$mpdf->writeHTML($html1);
// $mpdf->writeHTML("sfsdfsdf");
#$pdf->writeHTML(0, 0, '', '', utf8_encode($html), 0, 1, 0, true, '', true);

$mpdf->AddPage("P");
$html = $_POST['tb3'];
$html .=<<<EOF

<style>
	
	table {
		width : 100%
        text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
		border-collapse: collapse;
	}
	
	td {
		
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th {
		font-family:ind_gu_1_001;
		
		border-style: solid;
		border: 0.5px solid black;
	}
	th.numeric {
		text-align:right; 
		border-style: solid;
		border: 0.5px solid black;
	}
	td.numeric {
		text-align:right; 
	}
	tr {
		border-style: solid;
		border: 0.5px solid black;
	}
</style>
EOF;
//$html .= '<style>'.file_get_contents(dirname(dirname(dirname(__FILE__))).'/stylepdf.css').'</style>';

// output the HTML content
$mpdf->writeHTML($html);
//Close and output PDF document
$mpdf->Output();
// $mpdf->Output('MyPDF.pdf', 'D');
exit;
//D
//============================================================+
// END OF FILE
//============================================================+

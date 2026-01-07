<?php
include ("../connection/conn.php");
include("mpdf.php");
require_once('../couchdb.php');
$extended = new CouchDBclass(URL_COUCHDB,USERNAME,PASSWORD);
$extended->InitConnection();
$extended->isRunning();


$finyear=base64_decode($_REQUEST['finyear']);
$scheme_id=base64_decode($_REQUEST['scheme_id']);
$social_type=base64_decode($_REQUEST['social_type']);
$officecode=base64_decode($_REQUEST['officecode']);
$districtcode=base64_decode($_REQUEST['districtcode']);
$order_id=base64_decode($_REQUEST['order_id']);

$order_id = str_replace(' ', '', $order_id);

$year = substr($finyear, 0, 4);
$lastDigits = substr($finyear, -2);

// Combine the extracted values with a hyphen to form the desired format
$finyear_Format = $year . '-' . $lastDigits;


// echo $finyear ,$scheme_id,$social_type,$officecode,$districtcode,$order_id;die;
$date = date('d-m-y');
$currentYear = date('Y');

$dis =pg_query($link,"select * from master.district where dcode =$districtcode ");
$dis_name = pg_fetch_assoc($dis);
// echo '<pre>';
$dis_name= $dis_name['d_name'];

if($social_type == 1 || $social_type == 2){
    $plan = 'જનરલ';
}else if($social_type == 4){
    $plan = 'ટ્રાયબલ';
}else if($social_type == 3){
    $plan = 'કોમ્પો';
}

if($social_type == 1 || $social_type == 2){
    $magani = '<u>બજેટ હેડ:જનરલ પ્લાન.</u> <br>માગણી.નં.: ૪૯ (પ્લાન)<br>
                મુખ્ય સદર :  ૨૮૫૧-ગ્રામ અને લઘુ ઉધોગ<br>
                ગૌણ સદર : ૮૦૦-અન્ય ખર્ચ.<br>
                પેટા સદર  : (૦૨) આઇ.એન.ડી.-૩૩ રાષ્ટીયકુત બેંકો મારફત<br>
                વ્યક્તિગત કારીગરોને સહાયીત નાણાકીય સહાય<br>
                હેતુ સદર:   (૩૩૫૫) સહાયકી (ગ) અન્યને<br>     
                કો.કો.નં.:   ૨૮૫૧ ૦૦ ૮૦૦ ૦૨<br>
                યોજના નં.: ૧૬૩૫૩૨';
}else if($social_type == 3){
    $magani = '<u>બજેટ હેડ: કોમ્પો. પ્લાન.</u><br>માગણી.નં.: ૯૫ (પ્લાન)<br>
                મુખ્ય સદર : ૨૮૫૧-ગ્રામ અને લઘુ ઉધોગ<br>
                ગૌણ સદર : ૮૦૦-અન્ય ખર્ચ.<br>
                પેટા સદર  : (૦૧) આઇ.એન.ડી.-૩૩  અનુ.જાતિઓ માટે ખાસ<br>                 
                અંગભુત યોજના રાષ્ટીયકુત બેંકો મારફત વ્યક્તિગત કારીગરોને<br>
                સહાયીત નાણાકીય સહાય<br>
                હેતુ સદર: (૩૩૫૫) સહાયકી (ગ) અન્યને <br>
                કો.કો.નં.: ૨૮૫૧ ૦૦ ૮૦૦ ૦૧<br>
                યોજના નં.: ૧૩૩૫૩૨';
}else if($social_type == 4){
    $magani = '<u>બજેટ હેડ: ટ્રાયબલ પ્લાન.</u><br> માગણી.નં.: ૯૬ (પ્લાન)<br>
            મુખ્ય સદર :   ૨૮૫૧-ગ્રામ અને લઘુ ઉધોગ<br>
            ગૌણ સદર :  ૭૯૬.આદિજાતિ વિસ્તાર પેટા યોજના.<br>
            પેટા સદર  : (૦૭) આઇ.એન.ડી.-૩૩ આદિજાતિ વિસ્તારોમાં <br>
            રાષ્ટીયકુત બેંકો મારફત વ્યક્તિગત કારીગરોને સહાયીત<br>
            નાણાકીય સહાય<br>
            હેતુ સદર :   (૩૩૫૫) સહાયકી (ગ) અન્યને <br>
            કો.કો.નં.:   ૨૮૫૧ ૦૦ ૭૯૬ ૦૭<br>
            યોજના નં.: ૧૧૩૫૩૨';
}
if($social_type == 1){
    $social_type = '1,2';
}
$select_query="
select  sum(subsidy_claim_amt) as amount,  
count(a.application_no) as applicant_count
from transaction.subsidy_details inner join transaction.shree_vajpayee b using(application_no) 
inner join transaction.bank_forward_detail fd using(application_no) 
inner join transaction.sch_trans_master a using(application_no) 
left join master.bank_master bm on fd.bankid = bm.bankid 
left join master.branch_master brm on fd.branch_id = brm.branch_id 
where 
--b.app_status = 155 AND
 a.social_category IN ($social_type) and finyear = '$finyear'
AND a.proposed_unit_district = $districtcode and subsidy_office = $officecode 
and order_id = '$order_id'
and settlement_date IS NULL AND fd.bank_status = 'A' AND claim_date IS NOT NULL";
// echo $social_type;die;

$hukum_data =pg_query($link,$select_query);
$result = pg_fetch_assoc($hukum_data);

$total_appl = $result['applicant_count'];
$total_amt = $result['amount'];


$html = '';
$html1 = '';


$html = '
<p style="text-align: right;">જા.નં. જીઉકે/બ.કા/છ/બેંકેબલ/'.$plan.' /..../'.$currentYear.'<br>જિલ્લા ઉધોગ કેન્દ્ર, '.$dis_name.'&nbsp;</p>
<p style="text-align: right;">તા.'.$date.'</p>
<p style="text-align: left;">વંચાણે  લીધા:-<br>(૧) સરકારશ્રીના ઉધોગ અને ખાણ વિભાગના તા ૭/૦૮/૨૦૦૬ના ઠરાવ ક્રમાંક :એસ.એ.આઇ ૧૦૨૦૦૬ ૬૯ ખ.૧<br>
(૨) સરકારશ્રીના ઉધોગ અને ખાણ વિભાગના તા.૨૫/૦૮/૨૦૦૬ ના ઠરાવ ક્રમાક :એસ.એ.આઇ ૧૦૨૦૦૬ ૬૯ ખ.૧.<br>
(૩) સરકારશ્રીના ઉધોગ અને ખાણ વિભાગના તા.૧૮/૦૯/૨૦૦૭ ના ઠરાવ ક્રમાક :એસ.એ. ૧૦૨૦૦૬ ૬૯ ખ.૧<br>
(૪) સરકારશ્રીના ઉધોગ અને ખાણ વિભાગના તા.૦૨/૦૮/૨૦૧૪ ના ઠરાવ ક્રમાક &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;:વબય/૧૦૨૦૧૪/૪૩૭(૩૪૪૫૮૦) એસ.એ. ખ.૧<br>
(૫) સરકારશ્રીના ઉધોગ અને ખાણ વિભાગના તા.૧૪/૦૮/૨૦૧૫ ના ઠરાવ ક્રમાક :વબય/૧૦/૨૦૧૫/૧૨૫૩૨૨/ખ૧<br>
(૬) સામેલ યાદી મુજબ રાષ્ટ્રીયક્રુત બેકો અને સહકારી બેકોના મેનેજરશ્રીઓ તરફથી કુટિર ઉધોગના કારીગરોનેઆ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;કચેરીની ભલામણ તથા તાલુકા વિકાસ અધીકારીઓની આ યોજના અંતગર્ત કરવામાં આવેલ લોન ભલામણ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;અન્વયે કરવામાં આવેલ ધિરાણ અનુસંધાનેના સબસીડી કલેઇમ પત્રકો.<br>
(૭) અધિક નિયામકશ્રી, કુટિર અને ગ્રામોધોગ ગુજરાત રાજ્ય ગાંધીનગરના પત્ર બેંકેબલ/૦૨/છ/૫૭/૨૦ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;તા.૨૦/૧/૨૦<br> 
(૮) સંયુક્ત નિયામકશ્રી(ટેક્ષ),કમિશ્નરશ્રી,કુટિર અને ગ્રામોધોગ ગુજરાત રાજ્ય ગાંધીનગરના પત્ર બેંકેબલ &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;/_________________________ ના હુકમથી આ જિલ્લાને ફાળવેલ ગ્રાન્ટ.</p>
<p style="text-align: center;"><strong><u>'.$plan.' પ્લાન</u></strong></p>
<p style="text-align: left;"><u><strong>હુકમ :-</strong></u></p>
<p style="text-align: left;"><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; જાહેર વિભાગની બેંકો મારફતે કુટિર ઉધોગના કારીગરોને,વ્યક્તીગત નાણાકીય સહાય આપવાની યોજના, વંચાણે લેવામાં આવેલ ઠરાવ ક્રમાંક 
(૧) થી અમલમાં આવેલ છે, વંચાણે લેવામાં આવેલ ઠરાવ ક્રમાંક (૨) થી (૫) અન્વયે આ યોજના ચાલુ રાખવાની મંજૂરી મળેલ છે.&nbsp;</strong></p>
<p style="text-align: left;"><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;કુટિર ઉધોગ કારીગરોને વ્યક્તિગત નાણાકીય સહાય આપવાની યોજના અંતગર્ત , વંચાણે લેવામાં આવેલ ક્રમાંક 
(૬) મુજબની જાહેર વિભાગની બેકો દ્વારા કાર્યકારી મૂડી અને સાધન ઓજારો &ndash;ફર્નિચર માટે ધિરાણ કરવામાં આવેલ છે, આ બેંકો દ્વારા નાણાકીય સહાયતા પ્રાપ્ત કરનાર એકમોના સ્થળની મુલાકાત લીધા બાદ,લાભાર્થી દ્વારા એસેટસ વસાવ્યા હોવાની ખાતરી કરવામાં આવેલ છે. તથા મળવાપાત્ર સબસીડી પત્રકો રજુ થયેલ છે.&nbsp;</strong></p>
<p style="text-align: left;"><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;વંચાણે લેવામાં આવેલ ક્રમાંક (૮) ના હુકમથી યોજના અંતગર્ત પાત્રતા ધરાવતા , લાભાર્થીને સહાય ચુકવણી કરવા ગ્રાન્ટ ફાળવવામાં આવેલ છે અને સત્તા સુપ્રત કરવામાં આવેલ છે. આથી વંચાણે લેવામાં આવેલ ક્રમાંક (૬) મુજબની વિભાગની બેકોના સામેલ યાદી મુજબના <u>કુલ '.$total_appl.'</u> લાભાર્થીઓ માટે <u> રૂ '.$total_amt.'</u> નાણાકીય સહાય મંજુર કરવામાં આવે છે અને બેકોની શાખાઓને ચુકવણી કરવા હુકમ કરવામાં આવે છે.</strong></p>
<p style="text-align: left;"><strong>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
વંચાણે લેવામાં આવેલ ક્રમાંક(૭) થી બ્રાન્ચ મેનેજરશ્રીઓએ આ સહાયની રકમ લાભાર્થીના નામે બેંક શાખાના સ્તરે મુદતી થાપણ (ટર્મ ડિપોઝીટ રીસીપ્ટ) તરીકે રાખવાની રહેશે. લાભાર્થીને કોઇ વ્યાજ ચુકવવામાં રહેશે નહી અને સહાયની મુદતી થાપણ (ટર્મ ડિપોઝીટ રીસીપ્ટ) ની રકમ જેિલી રકમનું અરજદારના લોન ખાતામાંથી વ્યાજ ઓછું લેવાનુ રહેશે. 
આ મુદતી થાપણ (ટર્મ ડિપોઝીટ રીસીપ્ટ) નો સમયગાળો અરજદારની લોન મંજુરીની તારીખથી ત્રણ વર્ષ સુધીનો રહેશે. અને લોન મંજુરી તારીખના ત્રણ વર્ષ થયેથી મુદતી થાપણ (ટર્મ ડિપોઝીટ રીસીપ્ટ) ની રકમ અરજદારના લોન ખાતે સરભર કરવાની રહેશે. 
કોઇ કિસ્સામાં અરદાર દ્વારા લોન નિયત સમય કરતા વહેલી ભરપાઇ કરવામાં આવે તેવા કીસ્સામાં સહાયની મુદતી થાપણ (ટર્મ ડિપોઝીટ રીસીપ્ટ) જમા આપી અરજદારનું લોન ખાતુ સરભર કરવાનું રહેશે.
<br>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ઉપરોક્ત રકમનો ખર્ચ સને <u>'.$finyear_Format.'</u> ના નાણાકીય વર્ગમાં નીચેના સદરે કરવાનો રહેશે.</strong></p>
<p style="text-align: left;">
<strong>'.$magani.'</strong></p>
<p style="text-align: left;"><br></p>
<p style="text-align: right;"><strong>જનરલ મેનેજર</strong></p>
<p style="text-align: right;"><strong>&nbsp;જિલ્લા ઉધોગ કેન્દ્ર<br>&nbsp;</strong></p>
<p style="text-align: left;"><strong>પ્રતિ,
<br> ૧. જિલ્લા તિજોરી અધીકારીશ્રી , જિલ્લા તિજોરી કાર્યાલય .
<br> ૨. કચેરીની હિસાબી શાખા તરફ , સંબધિત બેંકોની શાખાઓમાં RTGS થી ચુકવણા કરવા સારૂ.
<br>૩. પ્રતિ બ્રાન્ચ મેનેજરશ્રી ................................................... મુ................... તા....................... જી.'.$dis_name.'</strong></p>';
require_once __DIR__ . '/vendor/autoload.php';

$mpdf = new \Mpdf\Mpdf();

$mpdf->setFooter('{PAGENO}');
$mpdf->SetAuthor('Bankable Yojana');
$mpdf->SetCreator('NIC Gujarat');
$mpdf->SetSubject('VBY');
$mpdf->SetKeywords('VBY');
//$stylesheet = file_get_contents('dist/css/form.css');
$mpdf->autoScriptToLang = true;
$mpdf->autoLangToFont = true;
$mpdf->SetTitle('શ્રી વાજપાઇ બેંકેબલ યોજના');
$mpdf->WriteHTML($html);
$mpdf->WriteHTML($html1);
$mpdf->Output($plan.'.pdf','D');

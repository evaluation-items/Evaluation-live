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

if($social_type == 1){
    $social_type = '1,2';
}
// echo $social_type;die;

$html = '';
$html1 = '';
?>
<p>&nbsp;જાનં/જીઉકે/દા/બેંકેબલ/ &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; /૨૦૨૩-૨૪ &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; તારીખ :- &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; / &nbsp; &nbsp; &nbsp; &nbsp;/૨૦૨૩</p>
<p><br></p>
<p>વંચાણે લીધા:-</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; GENERAL PLAN &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;&nbsp;</p>
<p>૧. &nbsp; સરકારશ્રીના ઉઘોગ અને ખાણ વિભાગના ઠરાવ નં.ક્રમાંક :વબય-૧૦-૨૦૧૫-૧૨૫૩૨૨-ખ-૧ તારીખ :-૦૪/૦૮/૨૦૧૫</p>
<p>૨. &nbsp; સરકારશ્રીના ઉઘોગ અને ખાણ વિભાગના ઠરાવ નં.ક્રમાંક :IMD/WRT/e-File/9/2022/1207/KH1 તારીખ :-૦૩/૦૪/૨૦૨૩</p>
<p>૩. &nbsp; કમિ.શ્રી કુટીર અને ગ્રામોદ્યોગ,ગાંધીનગર ક્રમાંક : બેંકેબલ/૦૨/છ/૫૯૨/૨૦૨૩ &nbsp;તા :-૦૪/૧૦/૨૦૨૩</p>
<p>હુકમ :-&nbsp;</p>
<p>&nbsp; &nbsp; &nbsp;આમુખ -૧ના ઠરાવથી મંજુર થયેલી યોજના હેઠળ આ સાથેના પત્રક-અ માં દર્શાવેલ જાહેર વિભાગની બેંકોએ પત્રક-બ,કોલમ-૨માં જણાવેલ કુટીર ઉઘોગના કારીગરોને કોલમ નં-૫(ક)મુજબ સબસીડી ચુકવવા પાત્ર થાય છે.જેથી પત્રક-બ ના કોલમ નં-૨ માં દર્શાવેલ લાભાર્થીઓના નામ સામે કોલમ-૬માં જણાવેલ સાધન ઓજાર મશીનરી સહાય પેટે કુલ રૂપિયા :- ૨૧,૦૦,૦૦૦/-( અંકે રૂપિયા એકવીસ લાખ પુરા ) આથી નીચેની શરતોને આધીન મંજુર કરવામાં આવે છે.</p>
<p><br></p>
<p>લાભાર્થી સંખ્યા :-૧૮</p>
<p><br></p>
<p>અ.નં &nbsp; &nbsp;વિસ્તાર &nbsp; &nbsp;જનરલ કેટેગરી &nbsp; &nbsp;એસ.સી / એસ.ટી / માજી સૈનિક/મહિલા/અપંગ-અંધ ૪૦ %. કે તેથી વધુ</p>
<p>૧. &nbsp; &nbsp;ગ્રામ્ય &nbsp; &nbsp;૨૫ % &nbsp; &nbsp;૪૦ %</p>
<p>૨. &nbsp; &nbsp;શહેરી &nbsp; &nbsp;૨૦ % &nbsp; &nbsp;૩૦ %</p>
<p>૩/-સહાયની મહત્તમ મર્યાદા અ.જ.જા.,અ.જા.અને અન્ય (૧) ઉધોગમાં રૂ./-૧,૨૫,૦૦૦/- (૨) સેવામાં રૂ/-૧,૦૦,૦૦૦/- (૩) વેપારમાં રૂ/-૮૦,૦૦૦/-</p>
<p>શરતો :-</p>
<p>૧. &nbsp; &nbsp;યોજના હેઠળ સબસીડીની રકમ લાભાર્થીઓના બેંક ધિરાણ સામે ખાતામાં જમાં રાખવાની હોઈ પત્રક-અ માં જણાવેલ &nbsp; &nbsp; બેંકોને,બેંકોના નામ સામે જણાવેલ રકમનું ચુકવણું &nbsp;RTGS થી કરવાનું રહેશે.</p>
<p>૨. &nbsp; &nbsp;જેતે બેંકોને સબસીડી રકમ જી.ટી.આર-૬૨- સીમાં જનરલ મેનેજરશ્રી જિલ્લા ઉઘોગ કેન્દ્ર દાહોદ ખાતેથી ચુકવવાની રહેશે.</p>
<p>૩. &nbsp; &nbsp;સદરહું ખર્ચ સને .૨૦૨૩-૨૪ ના વર્ષ માટે ફાળવેલ ગ્રાંટ માંથી કરવાનો રહે છે.</p>
<p>&nbsp; &nbsp; આ ગ્રાંટના વપરાશ અંગેના પ્રમાણ પત્રની જરૂરત રહેતી નથી.</p>
<p><br></p>
<p>બજેટ સદર :- &nbsp; &nbsp; &nbsp; &nbsp;જનરલ પ્લાન&nbsp;</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; માંગણીનંબર-૪૯ (પ્લાન)</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; ૨૮૫૧-ગ્રામ અને લઘુઉધોગો.૮૦૦-અન્ય ખર્ચ</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; (૨) આઈ.એન.ડી-૩૩ રાષ્ટ્રીયકૃત બેંકો મારફત વ્યક્તિગત કારીગરોને નાણાંકીય સહાય.</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; (ક) સહાયકી (ગ) અન્યને સ્કીમ નંબર -૧૬૩૫૩૨ &nbsp; &nbsp;</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;કો.કો.નંબર-૨૮૫૧૦૦૮૦૦૦૨-IND-૩૩</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;જનરલ મેનેજર&nbsp;</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;જિલ્લા ઉઘોગ કેન્દ્ર</p>
<p>&nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp; &nbsp;દાહોદ.</p>
<p>નકલ સવિનય રવાના :-</p>
<p>૧.જિલ્લા તિજોરી અધિકારીશ્રી, દાહોદ.</p>
<p>૨.હિસાબી શાખા,સદર કચેરી (બે-નકલમાં)</p>
<p>૩.કમિશનરશ્રી કુટિર અને ગ્રામોધોગ ગુજરાત રાજ્ય,ગાંધીનગર.</p>
<p><br></p>
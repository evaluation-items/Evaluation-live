@extends('layouts.app')
@section('content')
<div class="row" style="margin-top:5%">

            {{-- 📍 Address Section (Left) --}}
            <div class="col-md-3" style="margin-top:41px; margin-left: 6%;">
                <p><strong>Address:</strong><br>
                    Directorate of Evaluation of Gujarat<br>
                    <span>Sector 18, Gandhinagar,<br>Gujarat- 382009</span><br>
                    <span><strong>Ph. No.:</strong> <a href="tel:079-23252861">079-23252861</a></span><br>
                    <span><strong>E-mail:</strong> <a href="mailto:dirdes@gujarat.gov.in">direvl@gujarat.gov.in</a></span>
                </p>
            </div>

            {{-- 🗺️ Map Section (Middle) - made larger --}}
            <div class="col-md-6">
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3666.786831048218!2d72.6594427!3d23.214437999999994!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x395c2babb2d53019%3A0x36c6aec1097de573!2sDirectorate%20Of%20Economics%20And%20Statistics!5e0!3m2!1sen!2sin!4v1718779749402!5m2!1sen!2sin"
                    width="100%"
                    height="250"
                    style="border:0;"
                    allowfullscreen=""
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade">
                </iframe>
            </div>

            {{-- 🏢 Other Offices Section (Right) --}}
            {{-- <div class="col-md-2" style="margin-top: 10px;">
                <div class="link-sec">
                    <div class="sub-title">
                        <h4>Other Offices</h4>
                    </div>
                    <div class="box_wrap">
                        <h2>Other Offices</h2>
                        <div class="office-content">
                            <ul class="listed">
                                <li><a href="{{ Config::get('custom_url.url') }}gujarat-social-infrastructure-development-society">Gujarat Social Infrastructure Development Society</a></li>
                                <li><a href="{{ Config::get('custom_url.url') }}">Directorate of Economics Statestics</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="read-more">
                        <a href="{{ Config::get('custom_url.url') }}other-offices">more+</a>
                    </div>
                </div>

               
            </div> --}}


</div>
<section>
    <div class="media-photo">
        <div class="container">
            <div class="row">
                <div id="footer_logos">
                    <div class="container">
                        <div class="col-md-12 customer-logos">
                            <div id="sponsor-slider">
                                <div class="slider-item">
                                    <img alt="Sponsor Image" src="{{ asset('css/main_index_css/Sponsersoi99Cm54sMzjlcZw-Gk0SAgu2wgMpZhU.jpg') }}" class="img-responsive img-thumbnail">
                                </div>
                                <div class="slider-item">
                                    <img alt="Sponsor Image" src="{{ asset('css/main_index_css/Sponsers38JyAsNgwhEKXVZcEyrdw69P3BNMrnBu.jpg') }}" class="img-responsive img-thumbnail">
                                </div>
                                <div class="slider-item">
                                    <img alt="Sponsor Image" src="{{ asset('css/main_index_css/SponsersgmPixRRy-_TiLtt_3sqNUbETDRBYBLFL.jpg') }}" class="img-responsive img-thumbnail">
                                </div>
                                <div class="slider-item">
                                    <img alt="Sponsor Image" src="{{ asset('css/main_index_css/Sponsersi_pzy_jmPI4sT8qPOszNOAxDWI1GnYUe.jpg') }}" class="img-responsive img-thumbnail">
                                </div>
                                <div class="slider-item">
                                    <img alt="Sponsor Image" src="{{ asset('css/main_index_css/SponsersSZw8qMUVHA7_dFHXpd8hzBqPv8-axvHo.png') }}" class="img-responsive img-thumbnail">
                                </div>
                                <div class="slider-item">
                                    <img alt="Sponsor Image" src="{{ asset('css/main_index_css/SponserseatoNGTlC0c4Cy4fGFKHDoc99qb7vTgo.jpg') }}" class="img-responsive img-thumbnail">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section> 
@endsection
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml"
   xmlns:v="urn:schemas-microsoft-com:vml"
   xmlns:o="urn:schemas-microsoft-com:office:office">
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width">
      <meta http-equiv="X-UA-Compatible" content="IE=edge">
      <meta name="x-apple-disable-message-reformatting">
      <link
         href="https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700"
         rel="stylesheet">
      <!-- CSS Reset : BEGIN -->
      <style>
         html, body {
         margin: 0 auto !important;
         padding: 0 !important;
         height: 100% !important;
         width: 100% !important;
         background: #fff;
         }
         * {
         -ms-text-size-adjust: 100%;
         -webkit-text-size-adjust: 100%;
         }
         div[style*="margin: 16px 0"] {
         margin: 0 !important;
         }
         table, td {
         mso-table-lspace: 0pt !important;
         mso-table-rspace: 0pt !important;
         }
         table, th, td {   
         border: none;
         padding: 7px;
         color: #000;
         }
         table {
         border-spacing: 0 !important;
         border-collapse: collapse !important;
         table-layout: fixed !important;
         margin: 0 auto !important;
         }
         img {
         -ms-interpolation-mode: bicubic;
         }
         a {
         text-decoration: none;
         }
         *[x-apple-data-detectors], /* iOS */ .unstyle-auto-detected-links *,
         .aBn {
         border-bottom: 0 !important;
         cursor: default !important;
         color: inherit !important;
         text-decoration: none !important;
         font-size: inherit !important;
         font-family: inherit !important;
         font-weight: inherit !important;
         line-height: inherit !important;
         }
         .a6S {
         display: none !important;
         opacity: 0.01 !important;
         }
         .im {
         color: inherit !important;
         }
         img.g-img+div {
         display: none !important;
         }
         @media  only screen and (min-device-width: 320px) and (max-device-width:
         374px) {
         u ~ div .email-container {
         min-width: 320px !important;
         }
         }
         @media  only screen and (min-device-width: 375px) and (max-device-width:
         413px) {
         u ~ div .email-container {
         min-width: 375px !important;
         }
         }
         @media  only screen and (min-device-width: 414px) {
         u ~ div .email-container {
         min-width: 414px !important;
         }
         }
         .bg_white {
         background: #000;
         }
         .bg_light {
         background: #fafafa;
         }
         .email-section {
         padding: 15px 10px;
         }
         h1, h2, h3, h4, h5, h6 {
         font-family: 'Poppins', sans-serif;
         color: #000000;
         margin-top: 0;
         }
         body {
         font-family: 'Poppins', sans-serif;
         font-weight: 400;
         font-size: 15px;
         line-height: 1.8;
         color: rgba(0, 0, 0, .4);
         }
         a {
         color: #0d0cb5;
         }
         .logo h1 {
         margin: 0;
         }
         .logo h1 a {
         color: #000000;
         font-size: 20px;
         font-weight: 700;
         text-transform: uppercase;
         font-family: 'Poppins', sans-serif;
         }
         .heading-section h2 {
         color: #000000;
         font-size: 20px;
         margin-top: 0;
         line-height: 1.4;
         font-weight: 500;
         margin-bottom: 0;
         }
         .heading-section h3 {
         color: #ea2b19;
         font-size: 35px;
         margin-top: 0;
         line-height: 1.4;
         font-weight: 900;
         }
         .email-section h4 {
         color: #000;
         font-size: 28px;
         margin-top: 0;
         line-height: 1.4;
         font-weight: bold;
         margin-top: 30px;
         }
         .email-section h4 span.red {
         color: #ea2b19;
         }
         .email-section h4 span.blue {
         color: #34bfc9;
         }
         .services-list {
         padding: 0;
         margin: 0 0 7px 0;
         width: 100%;
         float: left;
         }
         .services-list .text {
         width: calc(100% - 30px);
         float: right;
         }
         .services-list img {
         float: left;
         margin-top: 4px;
         }
         .services-list h3 {
         margin-top: 0;
         margin-bottom: 0;
         }
      </style>
   </head>
   <body width="100%"
      style="margin: 0; padding: 0 !important; mso-line-height-rule: exactly; background-color: #222222;">
      <center
         style="width: 100%; background-color: #fff; margin-top:0px; height: 100%;">
         <div style="max-width: 640px; margin: 0 auto;" class="email-container">
            <!-- BEGIN BODY -->
            <table align="center" role="presentation" cellspacing="0"
               cellpadding="0" border="0" width="100%"
               style="margin: auto; border: 1px solid #e8eaea;">
               <tr>
                  <td valign="top" class="" style="padding:15px 15px; background:#000;">
                     <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
                        <tr>
                           <td width="50%" class="logo" style="text-align: left; float:left; border: none;">
                              @if(isset($details) && (isset($details->VenueLogo)) && ($details->VenueLogo != null))
    							<img src="{{ App\Models\Venue::getVenueLogoImage($details) }}" alt="" style="width: 150px; max-width: 150px; height: auto; display: block;">
    						  @else
                              	<img src="{{ getAssetUrl('email.app_white_logo') }}" alt="" style="width: 150px; max-width: 150px; height: auto; display: block;">
                           	  @endif
                           </td>
                           <td width="60%" class="logo" style="text-align: right;">
                              <p style="color: #fff; font-size: 13px; font-weight: 600; margin: 0;">
                                 Powered by
                              </p>
                              @if(isset($details) && ($details->VenueLogo != null))
								<img src="{{ getAssetUrl('email.app_white_logo') }}" alt="" style="width: 40px; max-width: 150px; height: auto; display: block; float: right;">
    						  @else
                              	<img src="{{ getAssetUrl('email.powered_by_logo') }}" alt="" style="width: 40px; max-width: 150px; height: auto; display: block; float: right;">
                           	  @endif
                           </td>
                        </tr>
                     </table>
                  </td>
               </tr>
               @yield('content')
            </table>
         </div>
         </span>
         </td>
      </center>
   </body>
</html>
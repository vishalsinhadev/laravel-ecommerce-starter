@extends('mails.layouts.main')

@section('content')	

<tr>
  <td>
     <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
        <tr>
           <td>
              <p style="color:#171717; font-size:16px; margin-top:0px; margin-bottom:0px;">
                 <strong>{{ $user }}</strong>
              </p>
              <p style="color:#171717; font-size:16px;">
                 
                 Did you forget something? We have a record of you asking to reset your login information for 
                 
                 {{ getAppConfig('name') }}
              </p>
              <p style="color:#171717; font-size:16px;">
                 Your Email :<a style="color:#ea2b19; font-weight: 600; text-decoration:underline;" href="#">
                 {{ $email }}
                 </a>
              </p>
              <p style="color:#171717; font-size:16px; display:block; margin-bottom:30px;">
                 Please click on this link to Change your password
              </p>
              <p></p>
              <p></p>
              <p style="display:block; margin-bottom:80px;">
                 <a style="color:#fff; font-weight: 500; background:#ea2b19;
                    padding:12px 25px; border-radius:5px; font-size:14px;" href="{{ $link }}">
                 	Change Password
                 </a>
              </p>
           </td>
        </tr>
     </table>
  </td>
</tr>
<!-- end:tr -->
<tr>
  <td valign="middle" class="bg_light footer email-section">
     <table>
        <tr>
           <td valign="top" width="33.333%" style="padding-top:0px;">
              <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
                 <tr>
                    <center>
                       <p style=" font-size:1em; line-heigh:20px; color:#171717;
                          margin:0; font-weight:600;">
                          <a style="color:#171717;" href="mailto:{{ getAppConfig('email.support') }}">
                          	{{ getAppConfig('email.support') }}
                          </a>
                       </p>
                    </center>
                 </tr>
              </table>
           </td>
        </tr>
     </table>
  </td>
</tr>
      
@endsection
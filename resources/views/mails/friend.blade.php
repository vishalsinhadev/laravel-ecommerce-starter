@extends('mails.layouts.main')

@section('content')	

<tr>
	<td class="" style="border-top: 1px solid #e8eaea;">
		<table role="presentation" cellspacing="0" cellpadding="0"
			border="0" width="100%">
			<tr>
				<td class=" email-section heading-section">
					<p style="color: #171717; font-size: 16px;">
						<strong>{{ $user }}, {{ $friend }} </strong>has added that you're friends on {{ getAppConfig('name') }}.
					</p>
					<p style="display: block; margin-bottom: 30px;">
					<center>
						<span
							style="border: 1px solid #ededed; float: left; margin-right: 15px; padding: 15px;">
							<img src="images/user.jpg" alt="">
						</span>
					</center>
					<p style="color: #171717; font-size: 16px;">
						{{ $content }}
					</p> 
					<a
						style="
						  color: #fff; 
						  font-weight: 500; 
						  background: #ea2b19; 
						  padding: 10px 20px; 
						  border-radius: 5px; 
						  font-size: 14px;"
						  href=#"> Accept
					</a> 
					<a
						style="
						  color: #fff; 
						  font-weight: 500; 
						  background: #171717; 
						  padding: 10px 20px; 
						  border-radius: 5px; 
						  font-size: 14px;"
						  href="#"> Reject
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
				<td valign="top" width="33.333%" style="padding-top: 0px;">
					<table role="presentation" cellspacing="0" cellpadding="0"
						border="0" width="100%">
						<tr>
							<center>
								<p
									style="font-size: 1em; line-heigh: 20px; color: #171717; margin: 0; font-weight: 600;">
									<a style="color: #171717;"
										href="mailto:{{ getAppConfig('email.support') }}">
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
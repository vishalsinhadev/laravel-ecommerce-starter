@extends('mails.layouts.main') 

@section('content')

<tr>
	<td class="" style="border-top: 1px solid #e8eaea;">
		<table role="presentation" cellspacing="0" cellpadding="0"
			border="0" width="100%">
			<tr>
				<td class=" email-section heading-section"
					style="padding: 5px 22px;">
					<p style="color: #171717; font-size: 16px; margin-bottom: 0;">
						<strong>Hello, </strong>
					</p>

					<p style="color: #171717; font-size: 16px; margin-top: 0;">
						<span style="font-weight: 600; color: #ea2b19;"> {{ $model->from_name }}</span>
						has sent you a gift card
					</p>
					<p></p>
				</td>
			</tr>
		</table>
	</td>
</tr>
<!-- end:tr -->

<tr>
	<td valign="middle" class="bg_light footer email-section">
		<p style="color: #171717; font-size: 16px; margin-top: 0;">
			<strong>Gift Card</strong>
			<center>
				<span
					style="border: 1px solid #ededed; float: left; margin-right: 15px; padding: 15px; background: #fff;">
					<img src="{{ $model->getFileFromS3() }}" alt="" width="100px;">
				</span>
			</center>
			<p
				style="color: #171717; font-size: 20px; font-weight: 600; margin-bottom: 0;">
					{{ $model->message }}
			</p>
			<p
				style="font-weight: 600; color: #ea2b19; font-size: 30px; margin: 0;">
					${{ $model->amount }}
			</p>
		</p>
	</td>
</tr>
<!-- end:tr -->

<tr>
	<td valign="middle" class="footer email-section">
		<p
			style="color: #171717; font-size: 17px; font-weight: 600; margin-bottom: 0;">
			Use this code to redeem your card</p>
		<p
			style="background: #f8f9fa; padding: 10px 30px; font-size: 12px; font-weight: 500; color: #171717; border: 1px dashed #171717; border-radius: 5px; display: inline-block; margin-top: 0;">
			{{ $model->gift_card_number }}
		</p>

		<p style="display: block; margin-bottom: 30px;">
			<a
				style="color: #fff; font-weight: 500; background: #ea2b19; padding: 12px 25px; border-radius: 5px; font-size: 14px;"
				href="{{ $redeemUrl }}"> Redeem Now</a>
		</p>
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
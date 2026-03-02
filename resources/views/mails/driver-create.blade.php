@extends('mails.layouts.main')

@section('content')			
<tr>
	<td valign="middle" class="hero" style="padding: 2em 0 6em 0;">
		<table>
			<tr>
				<td>
					<div class="text" style="padding: 0 3em; text-align: center;">
						<h2>Welcome {{ $user->name }}</h2>
					</div>
				</td>
			</tr>
			<tr style="text-align: center;">
				<td>
					<p> Email : <strong>{{ $user->email }}</strong> </p>
				</td>
			</tr>
			<tr>
				<td style="text-align: center;">
					<a 
						href="{{ $url }}"
						style="background: #e12c2c; 
						color: #fff; 
						border-radius: 60px; 
						border: none; 
						padding: 12px 40px; 
						font-weight: bold; 
						font-size: 15px; 
						letter-spacing: 1px;">
							Login Now</a>
				</td>
			</tr>
		</table>
	</td>
</tr>
@endsection
@extends('mails.layouts.main')

@section('content')			
<tr>
	<td valign="middle" class="hero" style="padding: 2em 0 6em 0;">
		<table>
			<tr>
				<td>
					<p> Name : <strong>{{ $name }}</strong> </p>
				</td>
			</tr>
			<tr >
				<td>
					<p> Phone : <strong>{{ $phone }}</strong> </p>
				</td>
			</tr>
			<tr >
				<td>
					<p> Subject : <strong>{{ $subject }}</strong> </p>
				</td>
			</tr>
			<tr>
				<td>
					<p> Message : <strong>{{ $message }}</strong> </p>
				</td>
			</tr>
			
		</table>
	</td>
</tr>
@endsection
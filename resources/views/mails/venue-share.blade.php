@extends('mails.layouts.main')

@section('content')			
<tr>
	<td valign="middle" class="hero" style="padding: 2em 0 6em 0;">
		<table>
			<tr style="text-align: center;">
				<td>
					<br>
					<h2> <strong><a href="{{ $url }}">{{ $venue->Name }}</a></strong> </h2>
				</td>
			</tr>
			<tr>
				<td>
					<div class="text" style="padding: 0 3em; text-align: center;">
						<h2>{{ $data }}</h2>
					</div>
					<br />
					<br />
				</td>
			</tr>
			
		</table>
	</td>
</tr>
@endsection
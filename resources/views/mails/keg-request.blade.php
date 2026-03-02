@extends('mails.layouts.main')

@section('content')		
<table 
	style="width:95%;
	padding:5px 0px; 
	margin-top:20px; 
	margin-bottom:30px;">
		<tbody>
            <tr>
            	<td valign="middle" class="hero" style="padding: 2em 0 6em 0;">
            		<table>
            			<tr>
            				<td>
            					<div class="text" style="padding: 0 3em; text-align: center;">
            						<h3>Thank you For your keg request to <b>{{ $data->venue->Name ?? '' }}</b></h3>
            					</div>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Product Name : <strong>{{ $data->product_name ?? '' }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">	
            				<td>
            					<p> Keg Size : <strong>{{ $data->keg->format ?? '' }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Phone Number : <strong>{{ $data->phone_no ?? '' }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> User Email : <strong>{{ $data->email ?? '' }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Date : <strong>{{ date('Y-m-d',strtotime($data->by_date)) ?? '' }}</strong> </p>
            				</td>
            			</tr>
            		</table>
            	</td>
            </tr>
		</tbody>
</table>
@endsection
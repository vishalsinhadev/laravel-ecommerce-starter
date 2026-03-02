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
            						<h3>New Store Enquiry</h3>
            					</div>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Name : <strong>{{ $model->name ?? '' }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">	
            				<td>
            					<p> Email : <strong>{{ $model->email ?? '' }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Phone Number : <strong>{{ $model->phone_no }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Store Name : <strong>{{ $model->store_name }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Address : <strong>{{ $model->address }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> Store Type : <strong>{{ $model->store_type }}</strong> </p>
            				</td>
            			</tr>
            			<tr style="text-align: center;">
            				<td>
            					<p> About : <strong>{{ $model->about }}</strong> </p>
            				</td>
            			</tr>
            		</table>
            	</td>
            </tr>
        </tbody>
</table>
@endsection
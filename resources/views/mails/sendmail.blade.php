@extends('mails.layouts.main')

@section('content')	
<tr>
  <td class="" style="padding:10px 10px;">
     <table role="presentation" cellspacing="0" cellpadding="0"
        border="0" width="100%">
        <tr>
           <td width="65%" class=" email-section heading-section" style="padding: 0px 0px; border: none !important;">
              <span style="float: left; display: block;">
                 <p style="color: #171717; font-size: 15px; margin-top: 0; margin-bottom: 0; font-weight: bold;">
                    <strong>Order Detail </strong>
                 </p>
                 <p
                    style="color: #171717; font-size: 16px; margin-bottom: 0; margin-top: 0; display: inline-block;">
                    Your Order ID: <span style="margin-left: 10px;">#{{ $orderId }}</span>
                 </p>
                 <p style="color: #171717;font-size: 15px;margin-top: 0;">
                    Placed on: <span style="margin-left: 5px;">
                    {{ $date = getDateTimeByTimeZone( $details->orderdate, $details->timeZone ) }}
                    </span>
                 </p>
                 <p style="color: #171717; font-size: 15px; margin-top: 0;">
					@if(($orderDetails->delivery_pickup_slot != null) && ($newordertype == 'Delivery'))
        	 			<br>
             			<strong>Delivery Time: </strong>
        	 				{{ $orderDetails->getCustomDeliveryPickupSlot($orderDetails->delivery_pickup_slot) }}
        	 		@endif
    	 		</p>
                 <p style="color: #171717; font-size: 15px; margin-top: 0;">
                 </p>
              </span>
           </td>
           <td width="40%" style="border: none !important; padding: 0px 0px; text-align:right;">
              <span>
                 <p style="color: #171717; font-size: 15px; margin-bottom: 0; margin-top: 0; font-weight: bold; line-height: 20px;">
                    Order Total 
                    <span style="color: #ea2b19; display:block;"> ${{ getFormatedPrice($details->venuegrandtotal) }}</span>
                 </p>
                 <p style="color: #171717; font-size: 13px; margin-top: 0; margin-bottom: 0; font-weight: 500;">
                    Billed to card ending with {{ substr($details->str_cust_card_no,15) }}: ${{ getFormatedPrice($orderDetails->cc_amount) }}
                 </p>
              </span>
           </td>
        </tr>
     </table>
  </td>
</tr>
<tr>
  <td style ="padding:10px 10px; background: #fafafa;" valign="middle" class="bg_light footer email-section">
     <p style="color: #171717; font-size: 16px; margin-top: 0; margin-bottom: 0;">
        <strong>{{ $newordertype}} Address</strong>
     </p>
     @if($newordertype == 'Pickup')
     	 <p style="color: #171717; font-size: 16px; font-weight: 500; margin-bottom: 0; margin-top: 0;">
            {{ $details->venuename }}
         </p>
         <p style="color: #171717; font-size: 16px; font-weight: 500; margin-bottom: 0; margin-top: 0;">
            {{ $details->vaddress1.' '.$details->vaddress2 }}  
         </p>
         <p style="color: #171717; font-size: 16px; font-weight: 500; margin-bottom: 0; margin-top: 0;">
            {{ $details->vcity.', '.$details->vstate.', '.$details->vcountry.', '.$details->vzip }}<br>
            <strong>Phone:</strong> {{ $details->vPhone }}<br>
         </p>
     @else
     	<p style="color: #171717; font-size: 16px; font-weight: 500; margin-bottom: 0; margin-top: 0;">
     		{{ $details->name }}<br>
     	</p>
        <p style="color: #171717; font-size: 16px; font-weight: 500; margin-bottom: 0; margin-top: 0;">
			{{ $details->Address1.' '.$details->Address2 }}<br>
		</p>
        <p style="color: #171717; font-size: 16px; font-weight: 500; margin-bottom: 0; margin-top: 0;">
			{{ $details->City.', '.$details->State.', '.$details->Country.', '.$details->ZipCode }}<br>
			Phone: {{ $details->phonenumber }}<br>
		</p>
     @endif
     
  </td>
</tr>
<tr>
  <td valign="middle" class="footer email-section" style="padding: 10px 10px;">
     <p style="color: #171717; font-size: 16px; font-weight: 500; margin-bottom: 0;">							
		@if($orderDetails->customer_comment != null)
			<b> Comment: </b>{{ $orderDetails->customer_comment }} 
		@endif
		@if($orderDetails->gift_message != null)
			<b> Gift Message: </b>{{ $orderDetails->gift_message }} 
		@endif
		@if($newordertype == 'Pickup')
			@if(isset($emailConfigText) && ($emailConfigText != null))
    			{!! $emailConfigText->text !!}
    		@else
    			You will get a  <span style="color: #ea2b19; text-decoration: underline;"> separate email </span>, 
				when your order is  <span style="color: #ea2b19; text-decoration: underline;"> ready for pickup. </span>
    		@endif
		@endif
	 </p>
     <div
        style="overflow-x: auto; color: #171717; margin-bottom:0px; margin-top: 20px;">
        <table cellpadding="8" cellpadding="0" style="border: 1px solid #e8eaea;" width="100%">
           <tr
              style="font-size: 12px; text-align: left; background: #f8f8f8; word-break: break-all;">
              <th>SKU</th>
              <th>Product Name</th>
              <th>Quantity</th>
              <th>Unit Price</th>
              <th>Subtotal</th>
           </tr>
           
           @foreach ($orders as $orders)
    			<tr style="font-size: 13px; word-break: break-all;">
    				<td>{{ $orders->SKU }}</td>
    				<td>{{ $orders->name }}
    					<span style="font-weight: 700; display: block;">{{ $orders->productformat }}</span>
    				</td>
    				<td>{{ $orders->quantity }}</td>
    				<td>$ {{ getFormatedPrice($orders->price / $orders->quantity )}}</td>
    				<td>$ {{ getFormatedPrice($orders->price) }}</td>
    			</tr>
    		@endforeach
    		
           <table style="width: 100%;" cellpadding="12">
              <tr style="font-size: 13px; background: #f8f8f8;">
              <tr style="font-size: 13px; background: #f8f8f8;">
                 <td colspan="3" style="border:none !important;"></td>
                 <td style="float: right; text-align: right; font-weight: 600; border:none !important;">
                    <p>
                       Product Subtotal <span style="margin-left: 0px; font-size:14px; display: block">${{ $details->venueproducttotal }}</span>
                    </p>
                    @if($details->tax_amount != 0)
					<p>
						Tax <span style="margin-left: 0px; font-size:14px; display: block;">$ {{ getFormatedPrice($details->tax_amount) }}</span>
					</p>
					@endif
					@if(($details->service_charge_from_customer == 1) && ($details->ecommerce_fee > 0))
					<p>
						Service Charge <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($details->ecommerce_fee) }}</span>
					</p>
					@endif
					
					@if($details->pickupfees != 0)
					<p>
						Pickup Fee <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($details->pickupfees) }}</span>
					</p>
					@endif
					@if($details->venuedeliverfee != 0)
					<p>
						Delivery Fee <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($details->venuedeliverfee) }}</span>
					</p>
					@endif
					@if($details->venueshippingfee != 0)
					<p>
						Ship Fee <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($details->venueshippingfee) }}</span>
					</p>
					@endif
					 @if ($details->venuedrivertip != 0)
					<p>
						Tip <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($details->venuedrivertip) }}</span>
					</p>
					@endif							
					<p>
						Order Total: <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($details->venuegrandtotal) }}</span>
					</p>
                 </td>
              </tr>
           </table>
        </table>
     </div>
  </td>
</tr>
@endsection
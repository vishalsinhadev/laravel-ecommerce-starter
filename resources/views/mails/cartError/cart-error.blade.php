@extends('mails.layouts.main')

@section('content')	
<tr>
  <td class="" style="padding:10px 10px;">
     <table role="presentation" cellspacing="0" cellpadding="0"
        border="0" width="100%">
        <tr>
           <td width="40%" style="border: none !important; padding: 0px 0px; text-align:right;">
              <span>
                 <p style="color: #171717; font-size: 15px; margin-bottom: 0; margin-top: 0; font-weight: bold; line-height: 20px;">
                    Venue Name: {{ $venue->Name }} <br />
                    User Mail: {{ $user->email }}
                 </p>
              </span>
           </td>
           
        </tr>
     </table>
  </td>
</tr>

<tr>
  <td valign="middle" class="footer email-section" style="padding: 10px 10px;">
     
     <div
        style="overflow-x: auto; color: #171717; margin-bottom:0px; margin-top: 20px;">
        <h3>API Data</h3>
        <table cellpadding="8" cellpadding="0" style="border: 1px solid #e8eaea;" width="100%">
           <tr
              style="font-size: 12px; text-align: left; background: #f8f8f8; word-break: break-all;">
              <th>Product Name</th>
              <th>Quantity</th>
              <th>Unit Price</th>
              <th>Subtotal</th>
           </tr>
           
           @foreach ($carts as $cart)
    			<tr style="font-size: 13px; word-break: break-all;">
    				<td>{{ $cart->name }}
    					<span style="font-weight: 700; display: block;">{{ $cart->productformat }}</span>
    				</td>
    				<td>{{ $cart->quantity }}</td>
    				<td>$ {{ getFormatedPrice($cart->price)}}</td>
    				<td>$ {{ getFormatedPrice($cart->newprice) }}</td>
    			</tr>
    		@endforeach
    		
           <table style="width: 100%;" cellpadding="12">
              <tr style="font-size: 13px; background: #f8f8f8;">
              <tr style="font-size: 13px; background: #f8f8f8;">
                 <td colspan="3" style="border:none !important;"></td>
                 <td style="float: right; text-align: right; font-weight: 600; border:none !important;">
                    <p>
                       Product Subtotal <span style="margin-left: 0px; font-size:14px; display: block">
                       ${{ $cartvenue->venueproducttotal }}</span>
                    </p>
                    @if($cartvenue->tax_amount != 0)
					<p>
						Tax <span style="margin-left: 0px; font-size:14px; display: block;">$ {{ getFormatedPrice($cartvenue->tax_amount) }}</span>
					</p>
					@endif
					@if(($cartvenue->service_charge_from_customer == 1) && ($cartvenue->ecommerce_fee > 0))
					<p>
						Service Charge <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($cartvenue->ecommerce_fee) }}</span>
					</p>
					@endif
					
					@if($cartvenue->pickupfees != 0)
					<p>
						Pickup Fee <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($cartvenue->pickupfees) }}</span>
					</p>
					@endif
					@if($cartvenue->venuedeliverfee != 0)
					<p>
						Delivery Fee <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($cartvenue->venuedeliverfee) }}</span>
					</p>
					@endif
					@if($cartvenue->venueshippingfee != 0)
					<p>
						Ship Fee <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($cartvenue->venueshippingfee) }}</span>
					</p>
					@endif
					@if ($cartvenue->venuedrivertip != 0)
					<p>
						Tip <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($cartvenue->venuedrivertip) }}</span>
					</p>
					@endif							
					<p>
						Order Total: <span style="margin-left: 0px; font-size:14px; display: block;">${{ getFormatedPrice($cartvenue->venuegrandtotal) }}</span>
					</p>
                 </td>
              </tr>
           </table>
        </table>
     </div>
  </td>
</tr>






<tr>
  <td valign="middle" class="footer email-section" style="padding: 10px 10px;">
     
     <div
        style="overflow-x: auto; color: #171717; margin-bottom:0px; margin-top: 20px;">
        <h3>{{ $frontEndCarts['come_from'] ?? '' }}</h3>
        <table cellpadding="8" cellpadding="0" style="border: 1px solid #e8eaea;" width="100%">
           <tr
              style="font-size: 12px; text-align: left; background: #f8f8f8; word-break: break-all;">
              <th>Product Name</th>
              <th>Quantity</th>
              <th>Unit Price</th>
              <th>Subtotal</th>
           </tr>
           
           @foreach ($frontEndCarts['cart_items'] as $frontEndCart)
    			<tr style="font-size: 13px; word-break: break-all;">
    				<td>{{ $frontEndCart['Name'] }}
    					<span style="font-weight: 700; display: block;">{{ $frontEndCart['meta']['format']['format'] }}</span>
    				</td>
    				<td>{{ $frontEndCart['meta']['quantity'] ?? '' }}</td>
    				<td>{{ $frontEndCart['meta']['Price'] ?? '' }}</td>
    				<td>{{ $frontEndCart['meta']['total_price'] ?? '' }}</td>
    			</tr>
    		@endforeach
    		
           <table style="width: 100%;" cellpadding="12">
              <tr style="font-size: 13px; background: #f8f8f8;">
              <tr style="font-size: 13px; background: #f8f8f8;">
                 <td colspan="3" style="border:none !important;"></td>
                 <td style="float: right; text-align: right; font-weight: 600; border:none !important;">
                    <p>
                       Product Subtotal 
                       <span style="margin-left: 0px; font-size:14px; display: block">
                       {{ $frontEndCarts['price_attribute']['sub_total'] ?? "" }}
                       </span>
                    </p>
                    @if($frontEndCarts['price_attribute']['tax'] != 0)
					<p>
						Tax <span style="margin-left: 0px; font-size:14px; display: block;">$ {{ $frontEndCarts['price_attribute']['tax'] }}</span>
					</p>
					@endif
					@if( $frontEndCarts['price_attribute']['service_fee'] > 0 )
					<p>
						Service Charge 
							<span style="margin-left: 0px; font-size:14px; display: block;">
								${{ $frontEndCarts['price_attribute']['service_fee'] }}
							</span>
					</p>
					@endif
					
					@if( isset($frontEndCarts['price_attribute']['pickup_fee']) && $frontEndCarts['price_attribute']['pickup_fee'] != 0)
					<p>
						Pickup Fee <span style="margin-left: 0px; font-size:14px; display: block;">${{ $frontEndCarts['price_attribute']['pickup_fee'] }}</span>
					</p>
					@endif
					@if( isset($frontEndCarts['price_attribute']['delivery_fee']) && $frontEndCarts['price_attribute']['delivery_fee'] != 0)
					<p>
						Delivery Fee <span style="margin-left: 0px; font-size:14px; display: block;">
							${{ $frontEndCarts['price_attribute']['delivery_fee'] }}</span>
					</p>
					@endif
					@if( isset($frontEndCarts['price_attribute']['shipping_fee']) && $frontEndCarts['price_attribute']['shipping_fee'] != 0)
					<p>
						Shipping Fee <span style="margin-left: 0px; font-size:14px; display: block;">
							${{ $frontEndCarts['price_attribute']['shipping_fee'] }}
							</span>
					</p>
					@endif
												
					<p>
						Order Total: 
							<span style="margin-left: 0px; font-size:14px; display: block;">
								${{ $frontEndCarts['cart_amount'] }}
							</span>
					</p>
                 </td>
              </tr>
           </table>
        </table>
     </div>
  </td>
</tr>
@endsection
<?php

/**
 * @author Sinha
 */

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Favourite;
use App\Models\Product;
use App\Models\ProductFormat;
use App\Models\Venue;
use App\Models\VenueProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
{

    public function barcodesearch(Request $request)
    {
        $sku = $request->sku;
        $userid = getLoggedInUserId();

        $productlistdata = Product::whereIn('ProductId', function ($query) use ($sku) {
            $query->select('productid')
                ->from('productformat')
                ->where('sku', 'LIKE', '%' . $sku . '%');
        })->first();
        // echo $productlistdata->ProductId;// dd($productlistdata->toArray());
        if ($productlistdata != null) {
            $prodformatarr = array();
            $final = array();
            $proddata = ProductFormat::where('productid', '=', $productlistdata->ProductId)->get();

            $subfinall = array();
            if ($proddata) {
                foreach ($proddata as $proddatad) {
                    $pfid = $proddatad['pfID'];
                    $venueproductd = VenueProduct::where('productformatid', '=', $pfid)->orderBy('Price', 'asc')->get();
                    // dd($venueproductd->toArray());
                    $venueproductfinal = array();
                    if ($venueproductd) {
                        foreach ($venueproductd as $venueproductdata) {
                            $venueproductarray = array();
                            $venueproductarray['VenueId'] = $venueproductdata->VenueId;
                            $venueproductarray['Price'] = $venueproductdata->Price;
                            $venueproductarray['tax'] = $venueproductdata->tax;
                            $venueproductarray['stockqty'] = $venueproductdata->stockqty;

                            $venuedetail = Venue::where('VenueId', '=', $venueproductdata->VenueId)->first();
                            $venueproductarray['VenueName'] = $venuedetail->Name;

                            $venueproductarray['City'] = $venuedetail->City;
                            $venueproductarray['State'] = $venuedetail->State;
                            $venueproductarray['Country'] = $venuedetail->Country;

                            $lat = $venuedetail->latitude;
                            $long = $venuedetail->longitude;
                            $delivery = $venuedetail->deliverradiusinmiles;
                            $unit = 'M';

                            array_push($venueproductfinal, $venueproductarray);
                        }
                    }

                    $prodformatarr = array();
                    $prodformatarr['pfid'] = $proddatad['pfID'];
                    $prodformatarr['Format'] = $proddatad['format'];
                    $prodformatarr['Sku'] = $proddatad['sku'];
                    $prodformatarr['venueproduct'] = $venueproductfinal;
                    array_push($subfinall, $prodformatarr);
                }
            }

            $unfavourite = Favourite::where('ProductId', $productlistdata->ProductId)->where('UserId', '=', $userid)->first();
            if ($unfavourite) {
                $favorite = '1';
            } else {
                $favorite = '0';
            }

            $prating = DB::table('checkin')->where('ProductId', $productlistdata->ProductId)->avg('Rating');

            $productlistarray = array();
            $productlistarray['ProductId'] = $productlistdata->ProductId;
            $productlistarray['Name'] = $productlistdata->Name;
            $productlistarray['Region'] = $productlistdata->Region;
            $productlistarray['Region'] = $productlistdata->Region;
            $productlistarray['ABV'] = $productlistdata->ABV;
            $productlistarray['Producttype'] = getProductType($productlistdata->maincatid);
            $productlistarray['ProductLogo'] = $productlistdata->ProductLogo;
            $productlistarray['prating'] = round($prating);
            $productlistarray['isFavorite'] = $favorite;
            $productlistarray['Format'] = $productlistdata->Format;
            $productlistarray['prodformat'] = $subfinall; // $arr to display multiple array names
            array_push($final, $productlistarray);

            return json_encode(array(
                'status' => 1,
                'response' => $final
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'No Item Found'
            ));
        }
    }
}

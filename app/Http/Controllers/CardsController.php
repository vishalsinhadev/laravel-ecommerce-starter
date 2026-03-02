<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use App\Service\CardsService;
use App\Http\Resources\Cards\CardsResource;
use App\Models\CardCategory;
use App\Models\CardUserHistory;
use App\Http\Resources\Cards\CardUserHistoryResource;
use App\Models\CardOrder;
use App\Models\CardUser;
use App\Models\Cart;
use App\Models\CartVenue;
use App\Http\Resources\Cart\CartResource;
use Illuminate\Support\Facades\Storage;
use Stripe\Stripe;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\OrderGiftCard;
use App\Models\UserGiftCardPurchase;
use App\Models\UserGiftCardRedemption;
use App\Models\UserGiftCardBalance;
use App\Helper\FileHelper;
use App\Models\UserGiftCardVenueOrder;
use App\Models\Cards;

class CardsController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(CardsService $service)
    {
        $this->service = $service;
    }

    public function list(Request $request)
    {
        $data = [];
        $cards = $this->service->getLists($request);
        $data['result'] = CardsResource::collection($cards);
        $data['categories'] = CardCategory::all();
        $data['pagination'] = getPaginationData($cards);
        $userId = getLoggedInUserId();
        if ($userId != null) {
            $data['balance'] = UserGiftCardBalance::select('balance')->where([
                'user_id' => $userId
            ])->first();
        }
        return $this->successWithData($data);
    }

    public function details($id, Request $request)
    {
        $data = [];
        $card = $this->service->get($id);
        if ($card == null) {
            return $this->errorsWithMessage(true, 'Not Found', 500);
        }
        $data['result'] = new CardsResource($card);
        $userId = getLoggedInUserId();
        if ($userId != null) {
            $data['balance'] = UserGiftCardBalance::select('balance')->where([
                'user_id' => $userId
            ])->first();
        }

        return $this->successWithData($data);
    }

    public function history(Request $request)
    {
        $data = [];
        $userId = getLoggedInUserId();

        $userGiftCardPurchase = DB::table('user_gift_card_purchase')->select([
            'amount as purchaseAmount',
            'created_at',
            'user_id',
            'state_id'
        ])
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'purchase_user_id')
            ->selectSub(function ($query) {
            $query->selectRaw("to_email");
        }, 'to_email')
            ->selectSub(function ($query) {
            $query->selectRaw("from_name");
        }, 'from_name')
            ->selectSub(function ($query) {
            $query->selectRaw("message");
        }, 'message')
            ->selectSub(function ($query) {
            $query->selectRaw("'purchase'");
        }, 'type')
            ->selectSub(function ($query) {
            $query->selectRaw('image_file');
        }, 'image_file')
            ->selectSub(function ($query) {
            $query->selectRaw("CONCAT( `order_id`,  ', (Code: ', `gift_card_number`, ')' )");
        }, 'order_id')
            ->where([
            'user_id' => $userId
        ]);
        $userGiftCardRedeem = DB::table('user_gift_card_redemption as gcr')->select([
            'gcr.amount as RedemptAmount',
            'gcr.created_at',
            'gcr.user_id',
            'gcr.state_id',
            'gcr.purchase_user_id'
        ])
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'to_email')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'from_name')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'message')
            ->selectSub(function ($query) {
            $query->selectRaw("'redeem'");
        }, 'type')
            ->selectSub(function ($query) {
            $query->selectRaw("image_file");
        }, 'image_file')
            ->selectSub(function ($query) {
            $query->selectRaw("order_id");
        }, 'order_id')
            ->where([
            'gcr.user_id' => $userId
        ]);
        $userGiftCardRefunded = DB::table('user_gift_card_venue_orders')->select([
            'gift_card_amount_used as amount',
            'created_at',
            'user_id',
            'state_id'
        ])
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'purchase_user_id')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'to_email')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'from_name')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'message')
            ->selectSub(function ($query) {
            $query->selectRaw("'refunded'");
        }, 'type')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'image_file')
            ->selectSub(function ($query) {
            $query->selectRaw('order_id');
        }, 'order_id')
            ->where([
            'user_id' => $userId,
            'state_id' => UserGiftCardVenueOrder::STATE_CANCEL
        ]);
        $userGiftCardVenueOrder = DB::table('user_gift_card_venue_orders')->select([
            'gift_card_amount_used as amount',
            'created_at',
            'user_id',
            'state_id'
        ])
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'purchase_user_id')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'to_email')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'from_name')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'message')
            ->selectSub(function ($query) {
            $query->selectRaw("'used'");
        }, 'type')
            ->selectSub(function ($query) {
            $query->selectRaw("NULL");
        }, 'image_file')
            ->selectSub(function ($query) {
            $query->selectRaw('order_id');
        }, 'order_id')
            ->where([
            'user_id' => $userId,
            'state_id' => UserGiftCardVenueOrder::STATE_NEW
        ])
            ->union($userGiftCardPurchase, true)
            ->union($userGiftCardRedeem, true)
            ->union($userGiftCardRefunded, true)
            ->orderBy('created_at', 'DESC')
            ->paginate();

        // getCustomQuery($userGiftCardVenueOrder);
        // die();
        // print_r($userGiftCardVenueOrder);
        // die();

        // $userGiftCardPurchase = UserGiftCardPurchase::selectRaw("'purchase' as type")->select([
        // 'amount as purchaseAmount',
        // 'created_at'
        // ])->where([
        // 'user_id' => $userId
        // ]);
        // $userGiftCardRedeem = UserGiftCardRedemption::selectRaw("'redeem' as type")->select([
        // // "'redeem' as type",
        // 'amount as RedemptAmount',
        // 'created_at'
        // ])->where([
        // 'user_id' => $userId
        // ]);
        // $userGiftCardVenueOrder = UserGiftCardVenueOrder::selectRaw("'used' as type")->select([
        // // "'used' as type",
        // 'gift_card_amount_used as amount',
        // 'created_at'
        // ])
        // ->where([
        // 'user_id' => $userId
        // ])
        // ->union($userGiftCardRedeem)
        // ->union($userGiftCardPurchase)
        // ->paginate();

        // getCustomQuery($userGiftCardVenueOrder);
        // die();

        // $models = UserGiftCardPurchase::where([
        // 'user_id' => $userId
        // ])->union()->paginate();
        $data['result'] = CardUserHistoryResource::collection($userGiftCardVenueOrder);
        $data['pagination'] = getPaginationData($userGiftCardVenueOrder);
        $data['balance'] = UserGiftCardBalance::select('balance')->where([
            'user_id' => $userId
        ])->first();
        return $this->successWithData($data);
    }

    public function redeem($code)
    {
        try {
            $userId = getLoggedInUserId();
            $isValid = UserGiftCardPurchase::where([
                'gift_card_number' => $code
                // 'state_id' => 0
            ])->first();
            if ($isValid == null) {
                return $this->errorsWithMessage(true, 'Code is not valid', 500);
            }
            $isUsed = UserGiftCardRedemption::where([
                'gift_card_number' => $code
                // 'state_id' => 0
            ])->first();
            if ($isUsed != null) {
                return $this->errorsWithMessage(true, 'Code is already used', 500);
            }
            UserGiftCardRedemption::create([
                'gift_card_number' => $code,
                'user_id' => $userId,
                'amount' => $isValid->amount,
                'purchase_user_id' => $isValid->user_id
            ]);
            UserGiftCardBalance::handleBalance($userId, $isValid->amount);

            return $this->successWithMessage("Successfully Applied, \${$isValid->amount} added into your account");
        } catch (\Exception $e) {
            return $this->errorsWithMessage(true, $e->getMessage(), 500);
        }
    }

    public function cartStore(Request $request)
    {
        $data = [];
        $imageFileName = null;
        $userId = getLoggedInUserId();
        /**
         * [
         * 'gift_card_id' => 1,
         * 'image_file' => '',
         * 'price' => '',
         * 'to_email' => '',
         * 'from_name' => '',
         * 'message' => ''
         * ]
         *
         * @var Ambiguous $details
         */
        $details = $request->get('details', []);
        $deviceToken = $request->get('device_token');

        $clearCarts = Cart::where([
            'userid' => $userId,
            'devicetoken' => $deviceToken
        ])->get();
        foreach ($clearCarts as $clearCart) {
            // if ($clearCart->photo != null) {
            // FileHelper::removeFileInS3('Cards/' . $clearCart->photo);
            // }
            $clearCart->delete();
        }
        foreach ($details as $detail) {
            if (isset($detail['image_file']) && ($detail['image_file'] != '')) {
                $imageFileName = $detail['image_file'];
            } else {
                $giftCard = Cards::where([
                    'id' => $detail['gift_card_id']
                ])->first();
                if ($giftCard == null) {
                    return $this->errorsWithMessage(true, 'Invalid Card', 500);
                }
                $imageFileName = $giftCard->image_file;
            }
            $cart = Cart::create([
                'name' => 'Gift card',
                'quantity' => 1,
                'price' => $detail['price'],
                'photo' => $imageFileName,
                'venuename' => getAppConfig('name') . ' Venue',
                'pid' => $detail['gift_card_id'],
                'otype' => null,
                'productformat' => null,
                'venueid' => '0',
                'userid' => $userId,
                'newprice' => $detail['price'],
                'devicetoken' => $deviceToken,
                'comesform' => 'w',
                'vpid' => 0,
                'to_email' => $detail['to_email'] ?? null,
                'from_name' => $detail['from_name'] ?? null,
                'message' => $detail['message'] ?? null
            ]);
            // CartVenue::create([
            // 'cartid' => $cart->Id,
            // 'userid' => $userId,
            // 'venueid' => '0',
            // 'venuegrandtotal'
            // ]);
        }
        $modelCarts = Cart::where([
            'userid' => $userId,
            'devicetoken' => $request->get('device_token')
        ])->get();
        $data['result'] = CartResource::collection($modelCarts);
        return $this->successWithData($data);
    }

    public function cartPayments(Request $request)
    {
        Stripe::setApiKey(env('STRIPE_SECRET'));
        $this->validate($request, [
            'device_token' => 'required',
            'amount' => 'required'
            // 'api_token' => 'required'
        ]);
        $userId = getLoggedInUserId();
        Cart::where([
            'devicetoken' => $request->get('device_token')
        ])->update([
            'userid' => $userId
        ]);

        $modelCarts = Cart::where([
            'userid' => $userId,
            'devicetoken' => $request->get('device_token')
        ])->get();
        if ($modelCarts->isEmpty()) {
            return $this->errorsWithMessage(true, 'No Data Found', 500);
        }

        $totalPrice = 0;
        foreach ($modelCarts as $model) {
            $totalPrice = $totalPrice + $model->price;
        }
        if ($totalPrice > 0) {
            // Here is a stripe payments
            // Stripe::setApiKey(env('STRIPE_SECRET'));

            // $token = \Stripe\Token::create(array(
            // "card" => array(
            // "number" => "4242424242424242",
            // "exp_month" => 1,
            // "exp_year" => 2022,
            // "cvc" => "314"
            // )
            // ));

            // echo "<pre>";
            // print_r($token->id);
            // die();

            // $request->merge([
            // 'api_token' => $token->id
            // ]);
            try {
                DB::beginTransaction();
                $insert_pay_method = OrderGiftCard::createPayment($request);
                if ($insert_pay_method) {
                    DB::commit();
                    return $this->successWithMessage('Successfully Paid');
                } else {
                    DB::rollBack();
                    return $this->errorsWithMessage(true, 'Something Went Wrong', 500);
                }
            } catch (\Exception $e) {
                Log::error($e->getMessage());
                DB::rollBack();
                return $this->errorsWithMessage(true, $e->getMessage(), 500);
            }
        }
    }

    public function imageUpload(Request $request)
    {
        if ($request->hasFile('image_file')) {
            $image = $request->file('image_file');
            $imageFileName = $image->getClientOriginalName() . '-' . time() . '.' . $image->getClientOriginalExtension();
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("Cards/{$imageFileName}");
            $s3->put($filePath, file_get_contents($image));
            return $this->successWithData([
                'fileName' => $imageFileName
            ]);
        }
        return $this->errorsWithMessage(true, 'Not a file', 500);
    }
}
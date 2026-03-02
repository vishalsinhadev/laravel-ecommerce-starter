<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Http\Traits\SearchableTrait;

class VenueEmailConfig extends Model
{
    use SearchableTrait;

    const TYPE_PICKUP_ORDER_PLACED = 'pickup_order_placed';

    const TYPE_PICKUP_ORDER_READY = 'pickup_order_ready';

    const TYPE_PICKUP_ORDER_CANCEL = 'pickup_order_cancel';

    const TYPE_DELIVERY_ORDER_PLACED = 'delivery_order_placed';

    const TYPE_DELIVERY_ORDER_READY = 'delivery_order_ready';

    const TYPE_DELIVERY_ORDER_CANCEL = 'delivery_order_cancel';

    const TYPE_SHIPPING_ORDER_PLACED = 'shipping_order_placed';

    const TYPE_SHIPPING_ORDER_READY = 'shipping_order_ready';

    const TYPE_SHIPPING_ORDER_CANCEL = 'shipping_order_cancel';

    const TYPE_OTHER_WELCOME = 'other_welcome';

    const TYPE_OTHER_FORGOT = 'other_forgot';

    protected $table = 'venue_email_config';

    protected $primaryKey = 'id';

    protected $fillable = [
        'venue_id',
        'type',
        'text'
    ];

    protected $searchable = [
        /**
         * Columns and their priority in search results.
         * Columns with higher values are more important.
         * Columns with equal values have equal importance.
         *
         * @var array
         */
        'columns' => [
            'venue_email_config.type' => 10
        ]
    ];

    static public function getTypes()
    {
        return [
            self::TYPE_PICKUP_ORDER_PLACED => 'Order Place',
            self::TYPE_PICKUP_ORDER_READY => 'Order Ready',
            self::TYPE_PICKUP_ORDER_CANCEL => 'Order Cancel',
            self::TYPE_DELIVERY_ORDER_PLACED => 'Order Place',
            self::TYPE_DELIVERY_ORDER_READY => 'Order Ready',
            self::TYPE_DELIVERY_ORDER_CANCEL => 'Order Cancel',
            self::TYPE_SHIPPING_ORDER_PLACED => 'Order Place',
            self::TYPE_SHIPPING_ORDER_READY => 'Order Ready',
            self::TYPE_SHIPPING_ORDER_CANCEL => 'Order Cancel',
            self::TYPE_OTHER_WELCOME => 'Welcome',
            self::TYPE_OTHER_FORGOT => 'Forgot Password'
        ];
    }

    static public function getDefaultTextByType($type)
    {
        $orderReadyText = '<p style="color: #171717; font-size: 16px;">
    							<span style="font-weight: 600; color: #ea2b19;">
    								All sales are Final.
    							</span>
    							While picking up, Please verify all the items
    							are correct in your order. Once your order is picked up, No
    							refunds or returns are accepted.
    						</p>
    						<p style="color: #171717; font-size: 16px;">Any Order that is
    							not picked up within 72 Hours, will be cancelled & charged a
    							re-stocking fees of 40%. In case of cancellation, Only 60% of
    							the Original order amount will be refunded to your Credit
    							Card.
    						</p>';
        // $cancelText = '<p style="color: #171717; font-size: 16px;">
        // <span style="font-weight: 600; color: #ea2b19;">
        // All sales are Final.
        // </span>
        // While picking up, Please verify all the items
        // are correct in your order. Once your order is picked up, No
        // refunds or returns are accepted.
        // </p>
        // <p style="color: #171717; font-size: 16px;">Any Order that is
        // not picked up within 72 Hours, will be cancelled & charged a
        // re-stocking fees of 40%. In case of cancellation, Only 60% of
        // the Original order amount will be refunded to your Credit
        // Card.
        // </p>';
        $arrr = [
            self::TYPE_PICKUP_ORDER_PLACED => [
                'type' => self::TYPE_PICKUP_ORDER_PLACED,
                'text' => 'You will get a  <span style="color: #ea2b19; text-decoration: underline;"> separate email </span>, 
			               when your order is  <span style="color: #ea2b19; text-decoration: underline;"> ready for pickup. </span>'
            ],
            self::TYPE_PICKUP_ORDER_READY => [
                'type' => self::TYPE_PICKUP_ORDER_READY,
                'text' => $orderReadyText
            ],
            self::TYPE_PICKUP_ORDER_CANCEL => [
                'type' => self::TYPE_PICKUP_ORDER_CANCEL,
                'text' => ''
            ],
            self::TYPE_DELIVERY_ORDER_PLACED => [
                'type' => self::TYPE_DELIVERY_ORDER_PLACED,
                'text' => ''
            ],
            self::TYPE_DELIVERY_ORDER_READY => [
                'type' => self::TYPE_DELIVERY_ORDER_READY,
                'text' => $orderReadyText
            ],
            self::TYPE_DELIVERY_ORDER_CANCEL => [
                'type' => self::TYPE_DELIVERY_ORDER_CANCEL,
                'text' => ''
            ],
            self::TYPE_SHIPPING_ORDER_PLACED => [
                'type' => self::TYPE_SHIPPING_ORDER_PLACED,
                'text' => ''
            ],
            self::TYPE_SHIPPING_ORDER_READY => [
                'type' => self::TYPE_SHIPPING_ORDER_READY,
                'text' => $orderReadyText
            ],
            self::TYPE_SHIPPING_ORDER_CANCEL => [
                'type' => self::TYPE_SHIPPING_ORDER_CANCEL,
                'text' => ''
            ],
            self::TYPE_OTHER_WELCOME => [
                'type' => self::TYPE_OTHER_WELCOME,
                'text' => ''
            ],
            self::TYPE_OTHER_FORGOT => [
                'type' => self::TYPE_OTHER_FORGOT,
                'text' => ''
            ]
            // self::TYPE_PICKUP_ORDER_CANCEL => [
            // 'type' => self::TYPE_PICKUP_ORDER_CANCEL,
            // 'text' => $cancelText
            // ]
        ];
        return (object) $arrr[$type];
    }

    public function venue()
    {
        return $this->hasOne(Venue::class, 'venue_id', 'VenueId');
    }
}

<?php
/**
 * @author Sinha
 */
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\VenueResource;
use App\Http\Traits\ApiResponseTrait;
use App\Service\VenueService;
use Illuminate\Http\Request;
use App\Models\Venue;
use App\Models\FavouriteVenue;
use App\Http\Resources\Venue\VenueDetailResource;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{}
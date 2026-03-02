<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\VenueCheckin\VenueCheckinResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\VenueCheckin;
use App\Service\VenueCheckinService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\VenueCheckin\VenueCheckinImageResource;
use App\Models\VenueRating;
use App\Models\Venue;

class VenueCheckinController extends Controller
{
    use ApiResponseTrait;

    public $venueCheckin;

    public function __construct(VenueCheckinService $venueService)
    {
        $this->venueCheckin = $venueService;
    }

    public function create(Request $request, $venueId)
    {
        $this->validate($request, [
            'rating' => 'required'
        ]);
        if (is_numeric($venueId)) {
            $venue = Venue::where([
                'venue_id_integer' => $venueId
            ])->first();
            $venueId = $venue->VenueId;
        }
        $image = $request->file('image_file');
        if ($image != null) {
            $imageFileName = $image->getClientOriginalName() . '-' . time() . '.' . $image->getClientOriginalExtension();
            $s3 = Storage::disk('s3');
            $filePath = createFilePath("VenueCheckin/{$venueId}/{$imageFileName}");
            $s3->put($filePath, file_get_contents($image));
            $request->merge([
                'image' => $imageFileName
            ]);
        }
        $request->merge([
            'venue_id' => $venueId,
            'user_id' => getLoggedInUserId()
        ]);
        $model = VenueCheckin::create($request->only([
            'venue_id',
            'user_id',
            'rating',
            'comment',
            'image'
        ]));
        // $venueRating = VenueRating::where([
        // 'VenueId' => $venueId,
        // 'UserId' => getLoggedInUserId()
        // ])->first();
        // if ($venueRating == null) {
        // $venueRating = new VenueRating();
        // $venueRating->VenueId = $venueId;
        // $venueRating->UserId = getLoggedInUserId();
        // $venueRating->Rating = $model->getAvgRating();
        // $venueRating->save();
        // } else {
        // $venueRating->update([
        // 'Rating' => $model->getAvgRating()
        // ]);
        // }

        $data = [];
        $data['result'] = new VenueCheckinResource($model);
        return $this->successWithData($data);
    }

    public function list(Request $request, $venueId)
    {
        $data = [];
        if (is_numeric($venueId)) {
            $venue = Venue::where([
                'venue_id_integer' => $venueId
            ])->first();
            $venueId = $venue->VenueId;
        }
        $models = VenueCheckin::where([
            'venue_id' => $venueId
        ]);
        if ($request->has('sortby')) {
            $sortBy = $request->get('sortby');
            switch ($sortBy) {
                case 'newest':
                    $models->orderBy('venue_checkin.created_at', 'DESC');
                    break;
                case 'oldest':
                    $models->orderBy('venue_checkin.created_at', 'ASC');
                    break;
                case 'ratehighlow':
                    $models->orderBy('venue_checkin.rating', 'DESC');
                    break;
                case 'ratelowhigh':
                    $models->orderBy('venue_checkin.rating', 'ASC');
                    break;
            }
        } else {
            $models = $models->orderBy('venue_checkin.created_at', 'DESC');
        }
        $models = $models->paginate();
        $data['result'] = VenueCheckinResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }

    public function images(Request $request, $venueId)
    {
        $data = [];
        $models = VenueCheckin::where([
            'venue_id' => $venueId
        ]);
        $models = $models->whereNotNull('image');
        $models = $models->paginate();
        $data['result'] = VenueCheckinImageResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }
}
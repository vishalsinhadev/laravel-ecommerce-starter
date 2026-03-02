<?php
namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CheckinNearByResource extends JsonResource
{

    public static $lat = null;

    public static $long = null;

    public static $userid = null;

    /**
     * Transform the resource into an array.
     *
     * @param \Illuminate\Http\Request $request
     * @return array
     */
    public function toArray($request)
    {
        $distance = 0;
        if (($this->userlat != null) && ($this->userlong != null) && (self::$lat != null) && (self::$long != null)) {
            $distance = $this->distance($this->userlat, $this->userlong, self::$lat, self::$long, 'M');
        }
        $addedDate = explode(' ', $this->addeddate);
        return [
            'checkinid' => $this->CheckinId,
            'UserId' => $this->UserId,
            'ProductId' => $this->ProductId,
            'myrating' => $this->Rating,
            'purchasevenueid' => $this->purchasevenueid,
            'FriendId' => $this->FriendId,
            'flavourprofile' => $this->flavourprofile,
            'servingstyle' => $this->servingstyle,
            'nearvenueid' => $this->nearvenueid,
            'addeddate' => $this->addeddate,
            'checkinimage' => $this->getFileFromS3(),
            'Productname' => $this->productname,
            'getdistance' => $distance, // Wrong
            'likecount' => $this->like->where('likereaction', '=', 'like')->count(),
            'lovecount' => $this->like->where('likereaction', '=', 'love')->count(),
            'hahacount' => $this->like->where('likereaction', '=', 'haha')->count(),
            'wowcount' => $this->like->where('likereaction', '=', 'wow')->count(),
            'sadcount' => $this->like->where('likereaction', '=', 'sad')->count(),
            'angrycount' => $this->like->where('likereaction', '=', 'angry')->count(),
            'tagfrend' => $this->getFriendArray(),
            'tagfrendcount' => count($this->getFriendArray()),
            'mylikereaction' => $this->userid == self::$userid ? /* $this->like->likereaction  */: '',
            'mylikecheckin' => $this->userid == self::$userid ? 1 : 0,
            'commentcount' => $this->comment_count ?? '',
            'totallikecount' => $this->like_count ?? '',
            'checkincomment' => $this->Comment,
            'createddate' => $this->created_at,
            'addeddate' => $this->addeddate,
            'addedformatdate' => date('M d, Y', strtotime(explode(' ', $this->addeddate)[0])),
            'addedformattime' => isset($addedDate[1]) ? date('h:i A', strtotime(explode(' ', $this->addeddate)[1])) : null,
            'username' => $this->user->FirstName . ' ' . $this->user->LastName ?? '',
            'UserFirstName' => $this->user->FirstName ?? '',
            'UserLastName' => $this->user->LastName ?? '',
            'useremail' => $this->user ? $this->user->email : null,
            'userphoto' => $this->user ? $this->user->getFileFromS3() : null,
            'userphonenumber' => $this->user ? $this->user->phonenumber : null,
            'nearvenue' => $this->nearvenue->Name ?? '',
            'purchasevenue' => $this->purchasevenue->Name ?? '',
            'venuetype' => $this->venuename,
            'newformatcurrentdate' => date('M d, Y', strtotime(date('Y-m-d')))
        ];
    }
}

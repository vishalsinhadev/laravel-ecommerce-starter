<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Resources\Friend\FriendResource;
use App\Http\Resources\Friend\UserFriendResource;
use App\Http\Traits\ApiResponseTrait;
use App\Models\EmailQueue;
use App\Models\Friend;
use App\Models\NotificationQueue;
use App\Models\User;
use App\Service\FriendService;
use Illuminate\Http\Request;

class FriendController extends Controller
{
    use ApiResponseTrait;

    public $service;

    public function __construct(FriendService $venueService)
    {
        $this->service = $venueService;
    }

    public function list(Request $request)
    {
        $data = [];
        $result = $this->service->list($request)
            ->where([
            'state_id' => Friend::STATE_ACCEPT
        ])
            ->paginate(20);
        $data['result'] = FriendResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function pendingRequest(Request $request)
    {
        $data = [];
        $result = Friend::where([
            'friend_id' => getLoggedInUserId(),
            'state_id' => Friend::STATE_PENDING
        ])->paginate(20);
        $data['result'] = FriendResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function sentRequest(Request $request)
    {
        $data = [];
        $result = Friend::where([
            'user_id' => getLoggedInUserId(),
            'state_id' => Friend::STATE_PENDING
        ])->paginate(20);
        $data['result'] = FriendResource::collection($result);
        $data['pagination'] = getPaginationData($result);
        return $this->successWithData($data);
    }

    public function sendRequest(Request $request, $friendId)
    {
        $data = [];
        $userId = getLoggedInUserId();
        $friend = User::where([
            'id' => $friendId
        ])->first();
        if ($friend == null) {
            return $this->errorsWithMessage(true, 'Friend Not Found', 500);
        }
        $friendRequest = Friend::where([
            'user_id' => $userId,
            'friend_id' => $friendId
        ])->first();
        if ($friendRequest != null) {
            if ($friendRequest->state_id == Friend::STATE_PENDING) {
                return $this->errorsWithMessage(true, 'Already Requested', 500);
            }
            if ($friendRequest->state_id == Friend::STATE_ACCEPT) {
                return $this->errorsWithMessage(true, 'Already Accepted', 500);
            }
            if (($friendRequest->state_id == Friend::STATE_REJECT) || ($friendRequest->state_id == Friend::STATE_REMOVE)) {
                $friendRequest->update([
                    'state_id' => Friend::STATE_PENDING
                ]);
                EmailQueue::add([
                    'view' => 'mails.friend',
                    'data' => [
                        'user' => $friendRequest->user->name,
                        'friend' => $friendRequest->friend->name,
                        'content' => 'You got a new friend request'
                    ],
                    'subject' => "New Friend Request",
                    'to_email' => $friendRequest->friend->email,
                    'to_name' => $friendRequest->friend->name,
                    'cc_email' => null,
                    'cc_name' => null,
                    'bcc_email' => null,
                    'bcc_name' => null
                ]);
                NotificationQueue::add([
                    'message' => sprintf('%s has sent you a friend request.', $friendRequest->user->name),
                    'title' => 'New Friend Request',
                    'type' => 'Friend',
                    'modulename' => 'Friend',
                    'userid' => $friendId,
                    'venueid' => 0
                ]);
                $data['result'] = new FriendResource($friendRequest);
                return $this->successWithData($data);
            }
        }
        $friendRequest = Friend::create([
            'user_id' => $userId,
            'friend_id' => $friendId,
            'state_id' => Friend::STATE_PENDING
        ]);
        EmailQueue::add([
            'view' => 'mails.friend',
            'data' => [
                'user' => $friendRequest->user->name,
                'friend' => $friendRequest->friend->name,
                'content' => 'You got a new friend request'
            ],
            'subject' => "New Friend Request",
            'to_email' => $friendRequest->friend->email,
            'to_name' => $friendRequest->friend->name,
            'cc_email' => null,
            'cc_name' => null,
            'bcc_email' => null,
            'bcc_name' => null
        ]);
        NotificationQueue::add([
            'message' => sprintf('%s has sent you a friend request.', $friendRequest->user->name),
            'title' => 'New Friend Request!!',
            'type' => 'Friend',
            'modulename' => 'Friend',
            'userid' => $friendId,
            'venueid' => 0
        ]);
        $data['result'] = new FriendResource($friendRequest);
        return $this->successWithData($data);
    }

    public function acceptRequest(Request $request, $id)
    {
        $data = [];
        $friendRequest = Friend::where([
            'id' => $id,
            'friend_id' => getLoggedInUserId()
        ])->first();
        if ($friendRequest == null) {
            return $this->errorsWithMessage(true, 'Friend Request Not Found', 500);
        }
        $friendRequest->update([
            'state_id' => Friend::STATE_ACCEPT
        ]);
        if (getLoggedInUserId() == $friendRequest->friend_id) {
            $user = $friendRequest->user->name;
            $friend = $friendRequest->friend->name;
            $toEmail = $friendRequest->user->email;
        } else {
            $user = $friendRequest->friend->name;
            $friend = $friendRequest->user->name;
            $toEmail = $friendRequest->friend->email;
        }

        EmailQueue::add([
            'view' => 'mails.friend',
            'data' => [
                'user' => $user,
                'friend' => $friend,
                'content' => 'Your Friend request has been accepted'
            ],
            'subject' => "Friend Request Accepted",
            'to_email' => $toEmail,
            'to_name' => $user,
            'cc_email' => null,
            'cc_name' => null,
            'bcc_email' => null,
            'bcc_name' => null
        ]);
        
        NotificationQueue::add([
            'message' => sprintf('%s has accepted your friend request.', $user),
            'title' => 'Friend Accepted!!',
            'type' => 'Friend',
            'modulename' => 'Friend',
            'userid' => getLoggedInUserId() == $friendRequest->friend_id ? $friendRequest->user_id : $friendRequest->friend_id,
            'venueid' => 0
        ]);
        $data['result'] = new FriendResource($friendRequest);
        return $this->successWithData($data);
    }

    public function rejectRequest(Request $request, $id)
    {
        $data = [];
        $friendRequest = Friend::where([
            'id' => $id,
            'friend_id' => getLoggedInUserId()
        ])->first();
        if ($friendRequest == null) {
            return $this->errorsWithMessage(true, 'Friend Request Not Found', 500);
        }
        $friendRequest->update([
            'state_id' => Friend::STATE_REJECT
        ]);
        $data['result'] = new FriendResource($friendRequest);
        return $this->successWithData($data);
    }

    public function userSearch(Request $request)
    {
        $data = [];
        $models = User::search($request->get('q'))->paginate(20);
        $data['result'] = UserFriendResource::collection($models);
        $data['pagination'] = getPaginationData($models);
        return $this->successWithData($data);
    }

    public function remove(Request $request, $id)
    {
        $data = [];
        $friendRequest = Friend::where([
            'id' => $id
        ])->where(function ($q) {
            $q->where('user_id', getLoggedInUserId())
                ->orWhere('friend_id', getLoggedInUserId());
        })
            ->first();
        if ($friendRequest == null) {
            return $this->errorsWithMessage(true, 'Not Found', 500);
        }
        $friendRequest->update([
            'state_id' => Friend::STATE_REMOVE
        ]);
        $data['result'] = new FriendResource($friendRequest);
        return $this->successWithData($data);
    }
}
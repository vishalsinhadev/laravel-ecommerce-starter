<?php
namespace App\Service;

use App\Models\Friend;

/**
 *
 * @author Sinha
 *        
 */
class FriendService
{

    private $model = Friend::class;

    public function list($request)
    {
        $model = $this->model::search($request->get('q'))->where(function ($q) {
            $q->where('user_id', getLoggedInUserId())
                ->orWhere('friend_id', getLoggedInUserId());
        });
        return $model;
    }
}
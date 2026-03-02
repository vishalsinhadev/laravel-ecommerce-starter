<?php
namespace App\Service;

use App\Models\Group;
use App\Models\GroupMember;
use Illuminate\Support\Facades\Storage;
use App\Models\NotificationQueue;
use App\Models\EmailQueue;

/**
 *
 * @author Sinha
 *        
 */
class GroupService
{

    private $model = Group::class;

    public function list($request)
    {
        $model = $this->model::search($request->get('q'))->whereIn('id', function ($q) {
            return $q->select('group_id')
                ->where([
                'user_id' => getLoggedInUserId()
            ])
                ->from('group_members');
        });
        return $model;
    }

    public function create($request)
    {
        $title = $request->get('title');
        $model = $this->model::where([
            'title' => $title,
            'created_by' => getLoggedInUserId()
        ])->first();
        if ($model == null) {
            $file = $request->file('image_file');

            $image = null;
            if ($file != null) {
                $imageFileName = 'group_' . '-' . time() . '.' . $file->getClientOriginalExtension();
                $s3 = Storage::disk('s3');
                $filePath = createFilePath("Group/$imageFileName");
                $s3->put($filePath, file_get_contents($file));
                $image = $imageFileName;
            }
            $model = $this->model::create([
                'title' => $title,
                'image' => $image,
                'created_by' => getLoggedInUserId()
            ]);
            GroupMember::create([
                'group_id' => $model->id,
                'user_id' => getLoggedInUserId(),
                'added_by_id' => getLoggedInUserId(),
                'is_admin' => GroupMember::ADMIN_USER
            ]);
        }
        return $model;
    }

    public function addMember($request)
    {
        $groupId = $request->get('group_id');

        $model = GroupMember::where([
            'group_id' => $groupId,
            'user_id' => getLoggedInUserId(),
            'is_admin' => GroupMember::ADMIN_USER
        ])->first();
        if ($model == null) {
            return 'Either group not exist or you are not authorised to add member in the group';
        }
        $userIds = $request->get('user_ids', []);
        foreach ($userIds as $userId) {
            $isAlreadyExist = GroupMember::where([
                'group_id' => $groupId,
                'user_id' => $userId
            ])->first();
            if ($isAlreadyExist == null) {
                EmailQueue::add([
                    'view' => 'mails.friend',
                    'data' => [
                        'user' => $model->user->name,
                        'friend' => '',
                        'content' => 'You are added by ' . $model->addedBy->name ?? ''
                    ],
                    'subject' => "Friend Request Accepted",
                    'to_email' => $model->user->email,
                    'to_name' => $model->user->name,
                    'cc_email' => null,
                    'cc_name' => null,
                    'bcc_email' => null,
                    'bcc_name' => null
                ]);
                $addedByName = $model->addedBy->name ?? ''; 
                $groupTitle = $model->group->title ?? '';
                NotificationQueue::add([
                    'message' => sprintf('%s has added you in %s group.', $addedByName, $groupTitle),
                    'title' => 'You are added in a group!!',
                    'type' => 'Group',
                    'modulename' => 'Group',
                    'userid' => $userId,
                    'venueid' => 0
                ]);
                GroupMember::create([
                    'group_id' => $groupId,
                    'user_id' => $userId,
                    'added_by_id' => getLoggedInUserId(),
                    'state_id' => GroupMember::STATE_ACTIVE
                ]);
            } else {
                $isAlreadyExist->update([
                    'state_id' => GroupMember::STATE_ACTIVE
                ]);
            }
        }

        return 'Added';
    }

    public function leave($request)
    {
        $groupId = $request->get('group_id');
        $userId = $request->get('user_id');
        $model = GroupMember::where([
            'group_id' => $groupId,
            'user_id' => $userId
        ])->first();
        if ($model != null) {
            $model->update([
                'state_id' => GroupMember::STATE_REMOVE
            ]);
            return 'removed';
        }
    }

    public function edit($request, $id)
    {
        $model = $this->model::where([
            'id' => $id
        ])->first();
        if ($model != null) {
            $file = $request->file('image_file');
            $image = $model->image;
            if ($file != null) {
                $imageFileName = 'group_' . '-' . time() . '.' . $file->getClientOriginalExtension();
                $s3 = Storage::disk('s3');
                $filePath = createFilePath("Group/$imageFileName");
                $s3->put($filePath, file_get_contents($file));
                $image = $imageFileName;
            }

            $request->merge([
                'image' => $image
            ]);
            $model->update($request->only([
                'title',
                'image'
            ]));
        }
        return $model;
    }

    public function markAdmin($request)
    {
        $groupId = $request->get('group_id');
        $userId = $request->get('user_id');
        $isAdmin = GroupMember::where([
            'group_id' => $groupId,
            'user_id' => getLoggedInUserId(),
            'is_admin' => GroupMember::ADMIN_USER
        ])->first();
        if ($isAdmin == null) {
            return 'You are not an admin';
        }
        $isUserExist = GroupMember::where([
            'group_id' => $groupId,
            'user_id' => $userId
        ])->first();
        if ($isUserExist == null) {
            return 'User is not exist in a group';
        }
        $isUserExist->update([
            'is_admin' => GroupMember::ADMIN_USER
        ]);
        return 'Admin assigned';
    }
}
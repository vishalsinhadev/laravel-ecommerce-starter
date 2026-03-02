<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckinLike;
use App\Models\CommentLike;
use Illuminate\Http\Request;

class CheckinController extends Controller
{

    public function likedislikecheckin(Request $request)
    {
        $userid = getLoggedInUserId();
        $checkinid = $request->checkinid;
        $likereaction = $request->likereaction;
        $type = $request->type;
        if ($type == 'Like') {
            $count = CheckinLike::where('userid', '=', $userid)->where('checkinid', '=', $checkinid)->count();

            if ($count > 0) {
                $affectedRows = CheckinLike::where('userid', '=', $userid)->where('checkinid', '=', $checkinid)->update([
                    'likereaction' => $likereaction
                ]);
                // $CheckinLike = CheckinLike::where('userid', '=', $userid)->where('checkinid', '=', $checkinid)->delete();
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Updated successfully'
                ));
            } else {
                $CheckinLike = new CheckinLike();
                $CheckinLike->checkinid = $checkinid;
                $CheckinLike->userid = $userid;
                $CheckinLike->likereaction = $likereaction;
                $CheckinLike->save();
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Added successfully'
                ));
            }
        }

        if ($type == 'Unlike') {
            $count = CheckinLike::where('userid', '=', $userid)->where('checkinid', '=', $checkinid)->count();
            if ($count > 0) {
                $CheckinLike = CheckinLike::where('userid', '=', $userid)->where('checkinid', '=', $checkinid)->delete();
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Updated successfully'
                ));
            }
        }
    }

    public function likediscommentcheckin(Request $request)
    {
        $userid = getLoggedInUserId();
        $commentid = $request->commentid;
        $likereaction = $request->likereaction;
        $type = $request->type;

        $sentdatetime = date('Y-m-d H:i:s');

        if ($type == 'Like') {
            $count = CommentLike::where('userid', '=', $userid)->where('commentid', '=', $commentid)->count();

            if ($count > 0) {
                $affectedRows = CommentLike::where('userid', '=', $userid)->where('commentid', '=', $commentid)->update([
                    'likereaction' => $likereaction,
                    'addeddate' => $sentdatetime
                ]);
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Updated successfully'
                ));
            } else {
                $CommentLike = new CommentLike();
                $CommentLike->commentid = $commentid;
                $CommentLike->userid = $userid;
                $CommentLike->likereaction = $likereaction;
                $CommentLike->addeddate = $sentdatetime;
                $CommentLike->save();
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Added successfully'
                ));
            }
        }

        if ($type == 'Unlike') {
            $count = CommentLike::where('userid', '=', $userid)->where('commentid', '=', $commentid)->count();
            if ($count > 0) {
                $CommentLike = CommentLike::where('userid', '=', $userid)->where('commentid', '=', $commentid)->delete();
                return json_encode(array(
                    'status' => 1,
                    'response' => 'Updated successfully'
                ));
            }
        }
    }
}

<?php
/**
 * @author Sinha
 */
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CheckinComments;
use App\Models\CommentReply;
use Illuminate\Http\Request;

class CommentController extends Controller
{

    public function commentcheckin(Request $request)
    {
        $userid = getLoggedInUserId();
        $checkinid = $request->checkinid;
        $comment = $request->comment;
        $sentdatetime = date('Y-m-d H:i:s');

        $CheckinComments = new CheckinComments();
        $CheckinComments->checkinid = $checkinid;
        $CheckinComments->userid = $userid;
        $CheckinComments->comment = $comment;
        $CheckinComments->addeddate = $sentdatetime;
        if ($CheckinComments->save()) {
            return json_encode(array(
                'status' => 1,
                'response' => 'Added successfully'
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'Please try again'
            ));
        }
    }

    public function commentreply(Request $request)
    {
        $userid = getLoggedInUserId();
        $checkinid = $request->checkinid;
        $commentid = $request->commentid;
        $comment = $request->comment;
        $sentdatetime = date('Y-m-d H:i:s');

        $CommentReply = new CommentReply();
        $CommentReply->checkinid = $checkinid;
        $CommentReply->userid = $userid;
        $CommentReply->commentid = $commentid;
        $CommentReply->comment = $comment;
        $CommentReply->addeddate = $sentdatetime;
        if ($CommentReply->save()) {
            return json_encode(array(
                'status' => 1,
                'response' => 'Added successfully'
            ));
        } else {
            return json_encode(array(
                'status' => 0,
                'response' => 'Please try again'
            ));
        }
    }

    public function editcomment(Request $request)
    {
        $UserId = getLoggedInUserId();
        $checkinid = $request->checkin;
        $commentid = $request->commentid;
        $commenttext = $request->commenttext;

        $getcheckincoment = CheckinComments::where('checkinid', '=', $checkinid)->where('userid', '=', $UserId)
            ->where('Id', '=', $commentid)
            ->first();
        if (! $getcheckincoment) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Checkin Comment not exists.'
            ));
        }

        $checkinuserid = $getcheckincoment->userid;
        if ($checkinuserid != $UserId) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Comment not yours.'
            ));
        }

        CheckinComments::where('checkinid', $checkinid)->where('userid', $UserId)
            ->where('Id', '=', $commentid)
            ->update([
            'comment' => $commenttext
        ]);

        return json_encode(array(
            'status' => 1,
            'response' => 'Updated successfully'
        ));
    }

    public function deletecomment(Request $request)
    {
        $UserId = getLoggedInUserId();
        $checkinid = $request->checkin;
        $commentid = $request->commentid;
        $getcheckincoment = CheckinComments::where('checkinid', '=', $checkinid)->where('userid', '=', $UserId)
            ->where('Id', '=', $commentid)
            ->first();
        if (! $getcheckincoment) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Comment not exists.'
            ));
        }

        $checkinuserid = $getcheckincoment->userid;
        if ($checkinuserid != $UserId) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Comment not yours.'
            ));
        }

        $checkincomment = CheckinComments::where('checkinid', '=', $checkinid)->where('Id', '=', $commentid)->delete();

        return json_encode(array(
            'status' => 1,
            'response' => 'Deleted successfully'
        ));
    }

    public function editreply(Request $request)
    {
        $UserId = getLoggedInUserId();
        $checkinid = $request->checkin;
        $commentid = $request->commentid;
        $replyid = $request->replyid;
        $commenttext = $request->commenttext;

        $getreplycomment = CommentReply::where('checkinid', '=', $checkinid)->where('userid', '=', $UserId)
            ->where('Id', '=', $replyid)
            ->where('commentid', '=', $commentid)
            ->first();
        if (! $getreplycomment) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Comment Reply not exists.'
            ));
        }

        $checkinuserid = $getreplycomment->userid;
        if ($checkinuserid != $UserId) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Reply not yours.'
            ));
        }

        CommentReply::where('checkinid', $checkinid)->where('userid', $UserId)
            ->where('Id', '=', $replyid)
            ->where('commentid', '=', $commentid)
            ->update([
            'comment' => $commenttext
        ]);

        return json_encode(array(
            'status' => 1,
            'response' => 'Updated successfully'
        ));
    }

    public function deletereply(Request $request)
    {
        $UserId = getLoggedInUserId();
        $checkinid = $request->checkin;
        $commentid = $request->commentid;
        $replyid = $request->replyid;

        $getreplycomment = CommentReply::where('checkinid', '=', $checkinid)->where('userid', '=', $UserId)
            ->where('Id', '=', $replyid)
            ->where('commentid', '=', $commentid)
            ->first();
        if (! $getreplycomment) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Comment Reply not exists.'
            ));
        }

        $checkinuserid = $getreplycomment->userid;
        if ($checkinuserid != $UserId) {
            return json_encode(array(
                'status' => 0,
                'response' => 'Reply not yours.'
            ));
        }

        $checkincomment = CommentReply::where('checkinid', '=', $checkinid)->where('commentid', '=', $commentid)
            ->where('Id', '=', $replyid)
            ->delete();

        return json_encode(array(
            'status' => 1,
            'response' => 'Deleted successfully'
        ));
    }
}
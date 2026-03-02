<?php
/**
 * @author Vishal Sinha <vishalsinhadev@gmail.com>
 */
namespace App\Http\Controllers;

use App\Http\Traits\ApiResponseTrait;
use App\Service\CheckinService;
use Illuminate\Http\Request;
use App\Models\EmailQueue;

class ContactController extends Controller
{
    use ApiResponseTrait;

    public $checkin;

    public function __construct(CheckinService $service)
    {
        $this->checkin = $service;
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            EmailQueue::add([
                'view' => 'mails.contact-us',
                'data' => [
                    'name' => $request->get('first_name') . ' ' . $request->get('last_name'),
                    'phone' => $request->get('phone'),
                    'subject' => $request->get('subject'),
                    'message' => $request->get('message')
                ],
                'subject' => "New Message from Website",
                'to_email' => getAppConfig('email.support'),
                'to_name' => getAppConfig('email.from'),
                'cc_email' => null,
                'cc_name' => null,
                'bcc_email' => null,
                'bcc_name' => null
            ]);
            return $this->successWithMessage("Successfully Sent");
        } catch (\Exception $e) {
            return $this->errorsWithMessage(true, $e->getMessage(), 500);
        }
    }
}

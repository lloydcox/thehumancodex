<?php

namespace App\Http\Controllers;

use App\BugAttachment;
use App\BugReport;
use App\Helpers\Common;
use App\Mail\SendBug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Contracts\View\View;

/**
 * Handles the submission and processing of bug reports.
 *
 * This controller is responsible for displaying the bug report form,
 * validating and storing the submitted bug report data, handling file uploads
 * for attachments, and sending an email notification to the administrator.
 */
class BugReportController extends Controller
{
    /**
     * @var \App\Helpers\Common
     */
    private $common;


    /**
     * BugReportController constructor.
     *
     * @param \App\Helpers\Common $common An instance of the Common helper class.
     */
    public function __construct(
        Common $common
    ) {
        $this->common = $common;
    }

    /**
     * Display the bug report submission form.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show(): View
    {
        return view('bugs.bugs');
    }

    /**
     * Store a newly created bug report in storage.
     *
     * This method validates the incoming request data, creates a new bug report,
     * handles up to three image attachments (decoding them from base64),
     * saves them to the server, and associates them with the bug report.
     * Finally, it sends an email notification.
     *
     * @param \Illuminate\Http\Request $request The incoming HTTP request.
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $attachments = ['image1' => null, 'image2' => null, 'image3' => null];
        $validator = Validator::make($request->all(), [
            'title' => 'required|string',
            'description' => 'required|string'
        ]);

        if ($validator->fails()) {
            return redirect('bugs.bugs')
                ->withErrors($validator)->withInput();
        }

        $bugData = BugReport::create([
            'title' => $request['title'],
            'description' => $request['description']
        ]);

        if (request('images') && sizeof(request('images')) > 0) {
            if (array_key_exists(0, request('images'))) {
                $request->request->add(['image1' => request('images')[0]]);
            }
            if (array_key_exists(1, request('images'))) {
                $request->request->add(['image2' => request('images')[1]]);
            }
            if (array_key_exists(2, request('images'))) {
                $request->request->add(['image3' => request('images')[2]]);
            }
        }

        if ($bugData && ($request->has('image1') || $request->has('image2') || $request->has('image3'))) {
            $expl = [
                'image1' => $request->get('image1') ? explode(',', $request->get('image1')) : null,
                'image2' => $request->get('image2') ? explode(',', $request->get('image2')) : null,
                'image3' => $request->get('image3') ? explode(',', $request->get('image3')) : null
            ];

            $dcode = [
                'image1' => $request->get('image1') ? base64_decode($expl['image1'][1]) : null,
                'image2' => $request->get('image2') ? base64_decode($expl['image2'][1]) : null,
                'image3' => $request->get('image3') ? base64_decode($expl['image3'][1]) : null
            ];

            $extension = [
                'image1' => $expl['image1'] && str_contains($expl['image1'][0], 'png') ? 'png' : 'jpg',
                'image2' => $expl['image2'] && str_contains($expl['image2'][0], 'png') ? 'png' : 'jpg',
                'image3' => $expl['image3'] && str_contains($expl['image3'][0], 'png') ? 'png' : 'jpg'
            ];

            $title = $this->common->slugify($request->input('title'));
            $fileName = [
                'image1' => $dcode['image1'] ? $title . '_1.' . $extension['image1'] : null,
                'image2' => $dcode['image2'] ? $title . '_2.' . $extension['image2'] : null,
                'image3' => $dcode['image3'] ? $title . '_3.' . $extension['image3'] : null
            ];

            $filePath = [
                'image1' => $fileName['image1'] ? public_path('images/bugs') . '/' . $fileName['image1'] : null,
                'image2' => $fileName['image2'] ? public_path('images/bugs') . '/' . $fileName['image2'] : null,
                'image3' => $fileName['image3'] ? public_path('images/bugs') . '/' . $fileName['image3'] : null
            ];

            if ($dcode['image1']) file_put_contents($filePath['image1'], $dcode['image1']);
            if ($dcode['image2']) file_put_contents($filePath['image2'], $dcode['image2']);
            if ($dcode['image3']) file_put_contents($filePath['image3'], $dcode['image3']);

            $attachments = BugAttachment::create([
                'bug_id' => $bugData->id,
                'image1' => $fileName['image1'],
                'image2' => $fileName['image2'],
                'image3' => $fileName['image3']
            ]);
        }
        $this->sendMail($bugData, $attachments);

        return response()->json([
            'attachments' => $attachments,
            'report' => $bugData,
            'message' => 'Bug report successfully !'
        ]);
    }

    /**
     * Send an email notification to the admin about the new bug report.
     *
     * @param \App\BugReport $bugData The bug report data.
     * @param \App\BugAttachment|array $attachments The bug attachment data.
     * @return void
     */
    public function sendMail(BugReport $bugData, $attachments): void
    {
        Mail::to(env('ADMIN_EMAIL'))->send(
            new SendBug(
                $bugData,
                $attachments['image1'] ?? null,
                $attachments['image2'] ?? null,
                $attachments['image3'] ?? null
            )
        );
    }
}

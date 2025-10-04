<?php

namespace App\Http\Controllers;

use App\Post;
use App\UserDataDownloadRequest;
use Barryvdh\DomPDF\Facade as PDF;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Handles user data download requests in compliance with GDPR.
 *
 * This controller provides functionality for users to select categories of their
 * personal data, which is then compiled into PDF files, compressed into a
 * single ZIP archive, and made available for download.
 */
class DownloadUserDataController extends Controller
{
    /**
     * Display the page where users can select data to download.
     *
     * @return \Illuminate\Contracts\View\View
     */
    public function show(): View
    {
        return view('user.gdpr.download_data');
    }

    /**
     * Generate PDFs for requested data, zip them, and provide for download.
     *
     * This method processes the user's selection of data categories (moments,
     * comments, kudos, profile). For each selected category, it fetches the
     * relevant data, generates a PDF from a Blade view, and saves it temporarily.
     * All generated PDFs are then added to a ZIP archive. The temporary PDFs are
     * deleted, a record of the download request is created, and the ZIP file is
     * returned to the user for download.
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\RedirectResponse
     * @throws \Exception
     */
    public function printPDF(): BinaryFileResponse|RedirectResponse
    {
        $pdfDirName = public_path('PDFs');
        $zipDirName = public_path('ZIPs');
        foreach ([$pdfDirName, $zipDirName] as $dirName) {
            if (!is_dir($dirName)) {
                mkdir($dirName, 0755, true);
            }
        }

        $requestedCategories = [];

        // Clean up previous download requests from the last 24 hours for the same user.
        $limit = Carbon::now()->subDay();
        $existingFile = UserDataDownloadRequest::where('created_at', '>', $limit)
            ->where('user_id', Auth::id())->first();

        if ($existingFile) {
            $zipPath = public_path($existingFile->zip_file);
            if (file_exists($zipPath)) {
                unlink($zipPath);
            }
            $existingFile->delete();
        }

        // Generate PDF for 'Moments' (Posts) if requested.
        if (request()->has('download_data_moments')) {
            $posts = Auth::user()->posts()->with('postCategory', 'comments.user', 'kudos.user', 'user')
                ->orderBy('updated_at', 'DESC')->get();
            $groupedResult = [];
            foreach ($posts as $post) {
                $date = Carbon::parse($post->date)->format('l jS \\of F Y');
                $groupedResult[$date][] = $post;
            }
            $pdf = PDF::loadView('user.gdpr.download_moments', ['posts' => $groupedResult]);
            file_put_contents($pdfDirName . '/moments.pdf', $pdf->output());
            $requestedCategories[] = 'Moments';
        }

        // Generate PDF for 'Comments' if requested.
        if (request()->has('download_data_comments')) {
            $comments = Auth::user()->comments()->with('user')
                ->orderBy('updated_at', 'DESC')->get();
            $groupedResult = [];
            foreach ($comments as $index => $comment) {
                $date = Carbon::parse($comment->updated_at)->format('l jS \\of F Y');
                $post = Post::where('id', $comment->post_id)->with('postCategory', 'comments.user', 'kudos.user', 'user')->first();
                if ($post) {
                    $comment->post = $post;
                    $groupedResult[$date][] = $comment;
                }
            }
            $pdf = PDF::loadView('user.gdpr.download_comments', ['comments' => $groupedResult, 'baseURL' => url('/')]);
            file_put_contents($pdfDirName . '/comments.pdf', $pdf->output());
            $requestedCategories[] = 'Comments';
        }

        // Generate PDF for 'Kudos' if requested.
        if (request()->has('download_data_kudos')) {
            $kudos = Auth::user()->kudos()->with('user')
                ->orderBy('updated_at', 'DESC')->get();
            $groupedResult = [];
            foreach ($kudos as $index => $kudosItem) {
                $date = Carbon::parse($kudosItem->updated_at)->format('l jS \\of F Y');
                $post = Post::where('id', $kudosItem->post_id)->with('postCategory', 'comments.user', 'kudos.user', 'user')->first();
                if ($post) {
                    $kudosItem->post = $post;
                    $groupedResult[$date][] = $kudosItem;
                }
            }
            $pdf = PDF::loadView('user.gdpr.download_kudos', ['kudos' => $groupedResult, 'baseURL' => url('/')]);
            file_put_contents($pdfDirName . '/kudos.pdf', $pdf->output());
            $requestedCategories[] = 'Kudos';
        }

        // Generate PDF for 'Profile' data if requested.
        if (request()->has('download_data_profile')) {
            $profile = Auth::user()->load('data', 'categoryInputs');
            $pdf = PDF::loadView('user.gdpr.download_profile', ['profile' => $profile, 'public_path' => public_path()]);
            file_put_contents($pdfDirName . '/profile.pdf', $pdf->output());
            $requestedCategories[] = 'Profile';
        }

        if (empty($requestedCategories)) {
            return redirect()->back()->with('error', 'Please select at least one category to download.');
        }

        // Create the ZIP archive.
        $zip_file = $zipDirName . '/' . Auth::id() . '-UserData.zip';
        $zip = new ZipArchive();
        $zip->open($zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $path = $pdfDirName;
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = 'MyUserData/' . substr($filePath, strlen($path) + 1);
                $zip->addFile($filePath, $relativePath);
            }
        }
        $zip->close();

        // Clean up the individual PDF files.
        foreach (scandir($pdfDirName) as $file) {
            if ($file !== '.' && $file !== '..') {
                unlink($pdfDirName . '/' . $file);
            }
        }

        // Record the download request in the database.
        UserDataDownloadRequest::create([
            'user_id' => Auth::id(),
            'requested_categories' => implode(', ', $requestedCategories),
            'zip_file' => 'ZIPs/' . Auth::id() . '-UserData.zip',
            'status' => 'existing'
        ]);

        return response()->download($zip_file)->deleteFileAfterSend(true);
    }
}

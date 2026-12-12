<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\UploadResume;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreResumeRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResumeController extends Controller
{
    public function store(StoreResumeRequest $request, UploadResume $uploadResume): RedirectResponse
    {
        $uploadResume->handle(
            $request->user()->studentProfileOrCreate(),
            $request->file('resume'),
        );

        return back()->with('status', __('Existing resume uploaded.'));
    }

    public function destroy(Request $request, UploadResume $deleteResume): RedirectResponse
    {
        $deleteResume->delete($request->user()->studentProfileOrCreate());

        return back()->with('status', __('Uploaded resume removed.'));
    }

    public function download(Request $request): Response
    {
        $profile = $request->user()
            ->studentProfileOrCreate()
            ->load(['experiences', 'educations', 'skills']);

        $filename = 'LivWork-resume-'.Str::slug($request->user()->name).'.pdf';

        return Pdf::loadView('student.resume.pdf', [
            'profile' => $profile,
            'user' => $request->user(),
            'showContact' => true,
        ])
            ->setPaper('a4')
            ->download($filename);
    }

    public function downloadUploaded(Request $request): StreamedResponse
    {
        $profile = $request->user()->studentProfileOrCreate();

        abort_unless($profile->resume_path, 404);

        return Storage::disk('local')->download(
            $profile->resume_path,
            $profile->resume_original_name ?? 'resume.pdf',
        );
    }
}

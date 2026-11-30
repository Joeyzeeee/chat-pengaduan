<?php

namespace App\Http\Controllers;

use App\Models\ReportPhoto;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportPhotoController extends Controller
{
    public function show(ReportPhoto $photo): StreamedResponse
    {
        Gate::authorize('view', $photo->report);

        if (! Storage::disk('local')->exists($photo->path)) {
            abort(404);
        }

        return Storage::disk('local')->response($photo->path);
    }
}

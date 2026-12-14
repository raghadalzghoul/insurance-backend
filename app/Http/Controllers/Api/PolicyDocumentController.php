<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UploadPolicyDocumentRequest;
use App\Http\Resources\PolicyDocumentResource;
use App\Models\Policy;
use App\Models\PolicyDocument;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class PolicyDocumentController extends Controller
{
    public function index(Policy $policy)
    {
        Gate::authorize('view', $policy);

        return PolicyDocumentResource::collection($policy->documents()->with('uploader')->latest()->get());
    }

    public function store(UploadPolicyDocumentRequest $request, Policy $policy)
    {
        $file = $request->file('document');

        // store() gives the file a random name. The "local" disk is storage/app/private,
        // so nobody can open it by URL; it is only sent through download() below.
        $path = $file->store("policy-documents/{$policy->id}", 'local');

        $document = $policy->documents()->create([
            'uploaded_by' => $request->user()->id,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
        ]);

        return (new PolicyDocumentResource($document->load('uploader')))
            ->response()
            ->setStatusCode(201);
    }

    public function download(Policy $policy, PolicyDocument $document)
    {
        Gate::authorize('view', $policy);

        abort_unless(Storage::disk('local')->exists($document->path), 404);

        return Storage::disk('local')->download($document->path, $document->original_name);
    }
}

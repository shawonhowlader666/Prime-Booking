<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Staff;

use App\Http\Controllers\Controller;
use App\Models\StaffDocument;
use App\Models\StaffMember;
use App\Services\Staff\StaffAccounts;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Papers of staff. They live on the private disk and only leave it through show(). */
class StaffDocumentController extends Controller
{
    private const DISK = 'local';

    public function __construct(private readonly StaffAccounts $accounts)
    {
    }

    public function store(Request $request, int $member): RedirectResponse
    {
        $member = StaffMember::findOrFail($member);
        $data = $request->validate([
            'type'       => ['required', Rule::in(array_keys(StaffDocument::TYPES))],
            'title'      => 'nullable|string|max:120',
            'expires_on' => 'nullable|date',
            'file'       => 'required|file|max:8192|mimes:pdf,jpg,jpeg,png,webp',
        ]);
        $file = $request->file('file');
        $document = $member->documents()->create([
            'type' => $data['type'], 'title' => $data['title'] ?? StaffDocument::TYPES[$data['type']], 'expires_on' => $data['expires_on'] ?? null,
            'path' => $file->store("staff-documents/{$member->id}", self::DISK), 'original_name' => mb_substr($file->getClientOriginalName(), 0, 200), 'uploaded_by' => $request->user()->id,
        ]);
        $this->accounts->log('staff_document_added', $member, "Added \"{$document->title}\" to the papers of {$member->name}");

        return back()->with('success', "{$document->title} uploaded.");
    }

    public function show(int $document): StreamedResponse
    {
        $document = StaffDocument::with('member')->findOrFail($document);
        abort_unless(Storage::disk(self::DISK)->exists($document->path), 404);
        $this->accounts->log('staff_document_opened', $document->member, "Opened \"{$document->title}\" of {$document->member->name}");

        return Storage::disk(self::DISK)->download($document->path, $document->original_name);
    }

    public function destroy(int $document): RedirectResponse
    {
        $document = StaffDocument::with('member')->findOrFail($document);
        $document->delete();
        Storage::disk(self::DISK)->delete($document->path);
        $this->accounts->log('staff_document_deleted', $document->member, "Deleted \"{$document->title}\" of {$document->member->name}");

        return back()->with('success', "{$document->title} deleted.");
    }
}

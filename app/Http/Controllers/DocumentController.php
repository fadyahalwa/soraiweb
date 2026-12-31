<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentCategory;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DocumentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $roleName = (string) ($user?->role?->name ?? '');
        $tab = $request->query('tab') === 'categories' ? 'categories' : 'all';
        $categoryId = (int) $request->query('category_id', 0);
        $search = trim((string) $request->query('q', ''));

        $query = Document::with(['category', 'uploader'])->orderByDesc('created_at');

        if ($categoryId > 0) {
            $query->where('category_id', $categoryId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('document_number', 'like', "%{$search}%");
            });
        }

        $documents = $query->get()->filter(fn (Document $d) => $d->canBeAccessedBy($roleName))->values();
        $categories = DocumentCategory::withCount('documents')->orderBy('name')->get();
        $canManage = in_array($roleName, ['super_admin', 'founder', 'admin'], true);

        return view('documents.index', [
            'activeTab' => $tab,
            'documents' => $documents,
            'categories' => $categories,
            'canManage' => $canManage,
            'filters' => [
                'category_id' => $categoryId,
                'q' => $search,
            ],
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $roleName = (string) ($request->user()?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki izin menambah kategori dokumen.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:document_categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.unique' => 'Kategori dokumen sudah ada.',
        ]);

        $cat = DocumentCategory::create($validated);
        ActivityLogger::log($request->user()->id, 'create_document_category', 'document_category', $cat->id, "Menambahkan kategori dokumen: {$cat->name}");

        return redirect()->route('documents.index', ['tab' => 'categories'])->with('success', "Kategori {$cat->name} berhasil ditambahkan.");
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $roleName = (string) ($user?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true)) {
            abort(403, 'Anda tidak memiliki izin mengunggah dokumen.');
        }

        $validated = $request->validate([
            'category_id' => ['required', 'exists:document_categories,id'],
            'title' => ['required', 'string', 'max:180'],
            'document_number' => ['nullable', 'string', 'max:100'],
            'access_level' => ['required', 'in:all,founder_only,management'],
            'related_type' => ['required', 'in:company,client,project,employee,founder,finance,other'],
            'issue_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ], [
            'category_id.required' => 'Kategori dokumen wajib dipilih.',
            'title.required' => 'Nama dokumen wajib diisi.',
            'file.required' => 'Pilih file dokumen untuk diunggah.',
            'file.mimes' => 'Format file yang didukung: PDF, JPG, PNG, DOC, DOCX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        $file = $request->file('file');
        $storageDir = storage_path('documents');
        File::ensureDirectoryExists($storageDir);

        $ext = strtolower($file->extension() ?: $file->getClientOriginalExtension());
        $storedName = bin2hex(random_bytes(20)) . '.' . $ext;
        $mime = $file->getMimeType();
        $size = $file->getSize();
        $file->move($storageDir, $storedName);

        $doc = Document::create([
            'category_id' => (int) $validated['category_id'],
            'uploaded_by' => $user->id,
            'title' => $validated['title'],
            'document_number' => $validated['document_number'] ?? null,
            'version' => '1.0',
            'file_path' => 'storage/documents/' . $storedName,
            'mime_type' => $mime,
            'file_size' => $size,
            'related_type' => $validated['related_type'],
            'issue_date' => $validated['issue_date'] ?? null,
            'expiry_date' => $validated['expiry_date'] ?? null,
            'status' => 'active',
            'access_level' => $validated['access_level'],
        ]);

        ActivityLogger::log($user->id, 'upload_document', 'document', $doc->id, 'Mengunggah dokumen: ' . $doc->title);

        return back()->with('success', 'Dokumen berhasil diunggah ke Wiki Legal.');
    }

    public function download(Request $request, Document $document): BinaryFileResponse
    {
        $roleName = (string) ($request->user()?->role?->name ?? '');
        if (! $document->canBeAccessedBy($roleName)) {
            abort(404, 'Dokumen tidak ditemukan.');
        }

        $storageRoot = realpath(storage_path('documents'));
        $fullPath = realpath(base_path(ltrim((string) $document->file_path, '/\\')));

        if (! $storageRoot || ! $fullPath || ! str_starts_with($fullPath, $storageRoot . DIRECTORY_SEPARATOR) || ! is_file($fullPath)) {
            abort(404, 'File dokumen tidak tersedia di server.');
        }

        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION)) ?: 'bin';
        $safeName = 'dokumen-' . $document->id . '.' . $ext;

        return response()->download($fullPath, $safeName, [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Document $document): RedirectResponse
    {
        $user = $request->user();
        $roleName = (string) ($user?->role?->name ?? '');
        if (! in_array($roleName, ['super_admin', 'founder', 'admin'], true) || ! $document->canBeAccessedBy($roleName)) {
            abort(403, 'Anda tidak memiliki izin menghapus dokumen ini.');
        }

        $storageRoot = realpath(storage_path('documents'));
        $fullPath = realpath(base_path(ltrim((string) $document->file_path, '/\\')));
        $title = $document->title;
        $id = $document->id;

        $document->delete();

        if ($storageRoot && $fullPath && str_starts_with($fullPath, $storageRoot . DIRECTORY_SEPARATOR) && is_file($fullPath)) {
            @unlink($fullPath);
        }

        ActivityLogger::log($user->id, 'delete_document', 'document', $id, 'Menghapus dokumen: ' . $title);

        return back()->with('success', 'Dokumen berhasil dihapus.');
    }
}

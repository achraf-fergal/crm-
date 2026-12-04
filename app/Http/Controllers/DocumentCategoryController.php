<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentCategoryRequest;
use App\Models\AuditLog;
use App\Models\DocumentCategory;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Str;

class DocumentCategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:document-categories.view', only: ['index', 'show']),
            new Middleware('permission:document-categories.create', only: ['create', 'store']),
            new Middleware('permission:document-categories.edit', only: ['edit', 'update']),
            new Middleware('permission:document-categories.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;

        $categories = DocumentCategory::when($search, function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%");
        })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('document-categories.index', compact('categories', 'search', 'status'));
    }

    public function create()
    {
        return view('document-categories.create');
    }

    public function store(DocumentCategoryRequest $request)
    {
        $data = $request->validated();
        $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

        $category = DocumentCategory::create($data);

        $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_CATEGORY_CREATED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::DOCUMENT_CATEGORY_CREATED,
            'description' => 'Création de la catégorie de document : '.$category->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => auth()->user()->name,
                'category_id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('document-categories.index')
            ->with('success', 'Catégorie de document créée avec succès.');
    }

    public function show(DocumentCategory $documentCategory)
    {
        return view('document-categories.show', compact('documentCategory'));
    }

    public function edit(DocumentCategory $documentCategory)
    {
        return view('document-categories.edit', compact('documentCategory'));
    }

    public function update(DocumentCategoryRequest $request, DocumentCategory $documentCategory)
    {
        $original = $documentCategory->getOriginal();
        $data = $request->validated();

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $documentCategory->update($data);

        $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_CATEGORY_UPDATED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::DOCUMENT_CATEGORY_UPDATED,
            'description' => 'Modification de la catégorie de document : '.$documentCategory->name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'updated_by' => auth()->user()->name,
                'category_id' => $documentCategory->id,
                'before' => [
                    'name' => $original['name'] ?? null,
                    'slug' => $original['slug'] ?? null,
                    'status' => $original['status'] ?? null,
                ],
                'after' => [
                    'name' => $documentCategory->name,
                    'slug' => $documentCategory->slug,
                    'status' => $documentCategory->status,
                ],
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('document-categories.index')
            ->with('success', 'Catégorie de document modifiée avec succès.');
    }

    public function destroy(DocumentCategory $documentCategory)
    {
        $categoryId = $documentCategory->id;
        $name = $documentCategory->name;

        $documentCategory->delete();

        $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_CATEGORY_DELETED);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => AuditLog::DOCUMENT_CATEGORY_DELETED,
            'description' => 'Suppression de la catégorie de document : '.$name,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => auth()->user()->name,
                'category_id' => $categoryId,
                'name' => $name,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('document-categories.index')
            ->with('success', 'Catégorie de document supprimée avec succès.');
    }
}

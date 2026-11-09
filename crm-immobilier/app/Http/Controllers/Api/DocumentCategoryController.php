<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentCategoryRequest;
use App\Http\Resources\DocumentCategoryResource;
use App\Models\AuditLog;
use App\Models\DocumentCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DocumentCategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:document-categories.view', only: ['index', 'show']),
            new Middleware('permission:document-categories.create', only: ['store']),
            new Middleware('permission:document-categories.edit', only: ['update']),
            new Middleware('permission:document-categories.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des catégories de documents.
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;
        $status = $request->status;

        $categories = DocumentCategory::query()
            ->when($search, function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => DocumentCategoryResource::collection($categories),
        ]);
    }

    /**
     * Créer une catégorie.
     */
    public function store(DocumentCategoryRequest $request): JsonResponse
    {
        try {
            $category = DB::transaction(function () use ($request) {
                $data = $request->validated();
                $data['slug'] = $data['slug'] ?? Str::slug($data['name']);

                $category = DocumentCategory::create($data);

                $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_CATEGORY_CREATED);

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => AuditLog::DOCUMENT_CATEGORY_CREATED,
                    'description' => 'Création de la catégorie de document : '.$category->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'created_by' => $request->user()->name,
                        'category_id' => $category->id,
                        'name' => $category->name,
                        'slug' => $category->slug,
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $category;
            });

            return response()->json([
                'success' => true,
                'message' => 'Catégorie créée avec succès.',
                'data' => new DocumentCategoryResource($category),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la création de la catégorie.',
            ], 500);
        }
    }

    /**
     * Afficher une catégorie.
     */
    public function show(DocumentCategory $document_category): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => new DocumentCategoryResource($document_category),
        ]);
    }

    /**
     * Modifier une catégorie.
     */
    public function update(DocumentCategoryRequest $request, DocumentCategory $document_category): JsonResponse
    {
        try {
            $category = DB::transaction(function () use ($request, $document_category) {
                $original = $document_category->getOriginal();
                $data = $request->validated();

                if (empty($data['slug'])) {
                    $data['slug'] = Str::slug($data['name']);
                }

                $document_category->update($data);

                $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_CATEGORY_UPDATED);

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => AuditLog::DOCUMENT_CATEGORY_UPDATED,
                    'description' => 'Modification de la catégorie de document : '.$document_category->name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'updated_by' => $request->user()->name,
                        'category_id' => $document_category->id,
                        'before' => [
                            'name' => $original['name'] ?? null,
                            'slug' => $original['slug'] ?? null,
                            'status' => $original['status'] ?? null,
                        ],
                        'after' => [
                            'name' => $document_category->name,
                            'slug' => $document_category->slug,
                            'status' => $document_category->status,
                        ],
                        'risk_label' => $risk['label'],
                    ],
                ]);

                return $document_category;
            });

            return response()->json([
                'success' => true,
                'message' => 'Catégorie modifiée avec succès.',
                'data' => new DocumentCategoryResource($category),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la modification de la catégorie.',
            ], 500);
        }
    }

    /**
     * Supprimer une catégorie.
     */
    public function destroy(Request $request, DocumentCategory $document_category): JsonResponse
    {
        try {
            DB::transaction(function () use ($request, $document_category) {
                $categoryId = $document_category->id;
                $name = $document_category->name;

                $document_category->delete();

                $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_CATEGORY_DELETED);

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => AuditLog::DOCUMENT_CATEGORY_DELETED,
                    'description' => 'Suppression de la catégorie de document : '.$name,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $request->user()->name,
                        'category_id' => $categoryId,
                        'name' => $name,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Catégorie supprimée avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression de la catégorie.',
            ], 500);
        }
    }
}

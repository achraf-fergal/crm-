<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DocumentRequest;
use App\Http\Resources\DocumentResource;
use App\Models\AuditLog;
use App\Models\Document;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:documents.view', only: ['index', 'show', 'download']),
            new Middleware('permission:documents.create', only: ['store']),
            new Middleware('permission:documents.edit', only: ['update']),
            new Middleware('permission:documents.delete', only: ['destroy']),
        ];
    }

    /**
     * Liste des documents.
     */
    public function index(Request $request): JsonResponse
    {
        $search = $request->search;
        $categoryId = $request->document_category_id;
        $documentableType = $request->documentable_type;
        $documentableId = $request->documentable_id;

        $documents = Document::with(['category', 'uploader'])
            ->when($search, function ($query) use ($search) {
                $query->where('title', 'like', "%{$search}%")
                    ->orWhere('original_name', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%");
            })
            ->when($categoryId, function ($query) use ($categoryId) {
                $query->where('document_category_id', $categoryId);
            })
            ->when($documentableType && $documentableId, function ($query) use ($documentableType, $documentableId) {
                $query->where('documentable_type', $documentableType)
                    ->where('documentable_id', $documentableId);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => DocumentResource::collection($documents),
            'meta' => [
                'current_page' => $documents->currentPage(),
                'last_page' => $documents->lastPage(),
                'per_page' => $documents->perPage(),
                'total' => $documents->total(),
            ],
        ]);
    }

    /**
     * Créer un document.
     */
    public function store(DocumentRequest $request): JsonResponse
    {
        try {
            $document = DB::transaction(function () use ($request) {
                $file = $request->file('file');
                $documentable = $this->resolveDocumentable($request);

                $path = $this->storeFile($file, $documentable);

                $document = Document::create([
                    'documentable_type' => get_class($documentable),
                    'documentable_id' => $documentable->id,
                    'document_category_id' => $request->document_category_id,
                    'title' => $request->title,
                    'original_name' => $file->getClientOriginalName(),
                    'path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'notes' => $request->notes,
                    'uploaded_by' => $request->user()->id,
                ]);

                $this->logAction($request, AuditLog::DOCUMENT_CREATED, 'Création du document : '.$document->reference, $document);

                return $document;
            });

            return response()->json([
                'success' => true,
                'message' => 'Document créé avec succès.',
                'data' => new DocumentResource($document->load(['category', 'uploader'])),
            ], 201);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Afficher un document.
     */
    public function show(Document $document): JsonResponse
    {
        $document->load(['category', 'uploader', 'documentable']);

        return response()->json([
            'success' => true,
            'data' => new DocumentResource($document),
        ]);
    }

    /**
     * Modifier un document.
     */
    public function update(DocumentRequest $request, Document $document): JsonResponse
    {
        try {
            $document = DB::transaction(function () use ($request, $document) {
                $data = $request->only(['document_category_id', 'title', 'notes']);

                if ($request->hasFile('file')) {
                    $this->deleteFile($document);

                    $file = $request->file('file');
                    $documentable = $document->documentable;

                    $data['original_name'] = $file->getClientOriginalName();
                    $data['path'] = $this->storeFile($file, $documentable);
                    $data['mime_type'] = $file->getMimeType();
                    $data['size'] = $file->getSize();
                }

                $document->update($data);

                $this->logAction($request, AuditLog::DOCUMENT_UPDATED, 'Modification du document : '.$document->reference, $document);

                return $document;
            });

            return response()->json([
                'success' => true,
                'message' => 'Document modifié avec succès.',
                'data' => new DocumentResource($document->load(['category', 'uploader'])),
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Supprimer un document.
     */
    public function destroy(Request $request, Document $document): JsonResponse
    {
        try {
            DB::transaction(function () use ($request, $document) {
                $documentId = $document->id;
                $reference = $document->reference;

                $document->delete(); // Le modèle supprime le fichier automatiquement

                $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_DELETED);

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'action' => AuditLog::DOCUMENT_DELETED,
                    'description' => 'Suppression du document : '.$reference,
                    'ip_address' => $request->ip(),
                    'risk_score' => $risk['score'],
                    'details' => [
                        'deleted_by' => $request->user()->name,
                        'document_id' => $documentId,
                        'reference' => $reference,
                        'risk_label' => $risk['label'],
                    ],
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Document supprimé avec succès.',
            ]);

        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de la suppression du document.',
            ], 500);
        }
    }

    /**
     * Télécharger un document.
     */
    public function download(Document $document)
    {
        if (! Storage::disk('local')->exists($document->path)) {
            abort(404, 'Fichier introuvable.');
        }

        return Storage::disk('local')->download($document->path, $document->original_name);
    }

    /**
     * Résout le modèle parent depuis la requête.
     */
    protected function resolveDocumentable(Request $request): object
    {
        $class = $request->documentable_type;
        $id = $request->documentable_id;

        if (! class_exists($class)) {
            throw new \InvalidArgumentException('Type de parent invalide.');
        }

        $model = $class::find($id);

        if (! $model) {
            throw new \InvalidArgumentException('Parent introuvable.');
        }

        return $model;
    }

    /**
     * Stocke le fichier et retourne le chemin.
     */
    protected function storeFile($file, object $documentable): string
    {
        $folder = 'documents/'.strtolower(class_basename($documentable)).'s/'.$documentable->id;

        return $file->store($folder, 'local');
    }

    /**
     * Supprime l'ancien fichier.
     */
    protected function deleteFile(Document $document): void
    {
        if ($document->path && Storage::disk('local')->exists($document->path)) {
            Storage::disk('local')->delete($document->path);
        }
    }

    /**
     * Enregistre un audit log.
     */
    protected function logAction(Request $request, string $action, string $description, Document $document): void
    {
        $risk = AuditLog::riskLevel($action);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => $request->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'created_by' => $request->user()->name,
                'document_id' => $document->id,
                'reference' => $document->reference,
                'document_category_id' => $document->document_category_id,
                'documentable_type' => $document->documentable_type,
                'documentable_id' => $document->documentable_id,
                'title' => $document->title,
                'risk_label' => $risk['label'],
            ],
        ]);
    }
}

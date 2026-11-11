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
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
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

$documents = $this->documentsVisibleTo($request->user())
    ->with(['category', 'uploader', 'documentable'])
    ->when($search, function ($query) use ($search) {
        $query->where(function ($q) use ($search) {
            $q->where('title', 'like', "%{$search}%")
                ->orWhere('original_name', 'like', "%{$search}%")
                ->orWhere('reference', 'like', "%{$search}%");
        });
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
    $documentable = $this->resolveDocumentable($request);

    $this->authorize('createFor', [
        Document::class,
        $documentable,
    ]);

    $path = null;

    try {
        $document = DB::transaction(function () use (
            $request,
            $documentable,
            &$path
        ) {
            $file = $request->file('file');

            $path = $this->storeFile($file, $documentable);

            if (! $path) {
                throw new \RuntimeException('File storage failed.');
            }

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

            $this->logAction(
                $request,
                AuditLog::DOCUMENT_CREATED,
                'Création du document : '.$document->reference,
                $document
            );

            return $document;
        });

        return response()->json([
            'success' => true,
            'message' => 'Document créé avec succès.',
            'data' => new DocumentResource(
                $document->load(['category', 'uploader'])
            ),
        ], 201);

    } catch (\Throwable $e) {
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Une erreur est survenue lors de la création du document.',
        ], 500);
    }
}

    /**
     * Afficher un document.
     */
    public function show(Document $document): JsonResponse
    {$this->authorize('view', $document);
        $document->load(['category', 'uploader', 'documentable']);

        return response()->json([
            'success' => true,
            'data' => new DocumentResource($document),
        ]);
    }

    /**
     * Modifier un document.
     */
public function update(
    DocumentRequest $request,
    Document $document
): JsonResponse {
    $this->authorize('update', $document);

    $oldPath = null;
    $newPath = null;

    try {
        $document = DB::transaction(function () use (
            $request,
            $document,
            &$oldPath,
            &$newPath
        ) {
            $data = $request->only([
                'document_category_id',
                'title',
                'notes',
            ]);

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $documentable = $document->documentable;

                if (! $documentable) {
                    throw new \RuntimeException(
                        'Document parent resource not found.'
                    );
                }

                // تخزين الملف الجديد أولًا.
                $newPath = $this->storeFile($file, $documentable);

                if (! $newPath) {
                    throw new \RuntimeException('File storage failed.');
                }

                $oldPath = $document->path;

                $data['original_name'] = $file->getClientOriginalName();
                $data['path'] = $newPath;
                $data['mime_type'] = $file->getMimeType();
                $data['size'] = $file->getSize();
            }

            $document->update($data);

            $this->logAction(
                $request,
                AuditLog::DOCUMENT_UPDATED,
                'Modification du document : '.$document->reference,
                $document
            );

            return $document;
        });

        // حذف الملف القديم بعد نجاح المعاملة فقط.
        if ($oldPath && $oldPath !== $newPath) {
            try {
                Storage::disk('local')->delete($oldPath);
            } catch (\Throwable $cleanupError) {
                report($cleanupError);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Document modifié avec succès.',
            'data' => new DocumentResource(
                $document->load(['category', 'uploader'])
            ),
        ]);

    } catch (\Throwable $e) {
        // في حالة فشل التحديث نحذف الملف الجديد فقط.
        if ($newPath) {
            Storage::disk('local')->delete($newPath);
        }

        report($e);

        return response()->json([
            'success' => false,
            'message' => 'Une erreur est survenue lors de la modification du document.',
        ], 500);
    }
}

    /**
     * Supprimer un document.
     */
    public function destroy(Request $request, Document $document): JsonResponse
    {$this->authorize('delete', $document);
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
    {$this->authorize('view', $document);
        if (! Storage::disk('local')->exists($document->path)) {
            abort(404, 'Fichier introuvable.');
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download($document->path, $document->original_name);
    }
protected function documentsVisibleTo(User $user): Builder
{
    $query = Document::query();

    if ($user->hasAnyRole([
        'Super Administrateur',
        'Administrateur',
    ])) {
        return $query;
    }

    $userId = $user->getKey();

    return $query->where(function (Builder $q) use ($userId) {

        $q->where('uploaded_by', $userId)

            ->orWhereHasMorph(
                'documentable',
                [Client::class],
                function ($subQuery) use ($userId) {
                    $subQuery->where(function ($clientQuery) use ($userId) {
                        $clientQuery->where('assigned_to', $userId)
                            ->orWhere('created_by', $userId);
                    });
                }
            )

            ->orWhereHasMorph(
                'documentable',
                [Property::class],
                function ($subQuery) use ($userId) {
                    $subQuery->whereHas(
                        'phase.project.agents',
                        fn ($agentQuery) => $agentQuery->where('users.id', $userId)
                    );
                }
            )

            ->orWhereHasMorph(
                'documentable',
                [Appointment::class],
                function ($subQuery) use ($userId) {
                    $subQuery->where('user_id', $userId)
                        ->orWhereHas(
                            'property.phase.project.agents',
                            fn ($agentQuery) => $agentQuery->where('users.id', $userId)
                        );
                }
            )

            ->orWhereHasMorph(
                'documentable',
                [Transaction::class],
                function ($subQuery) use ($userId) {
                    $subQuery->where(function ($transactionQuery) use ($userId) {
                        $transactionQuery->where('user_id', $userId)
                            ->orWhere('created_by', $userId);
                    })->orWhereHas(
                        'property.phase.project.agents',
                        fn ($agentQuery) => $agentQuery->where('users.id', $userId)
                    );
                }
            );
    });
}
    /**
     * Résout le modèle parent depuis la requête.
     */
protected function resolveDocumentable(Request $request): Model
{
    $allowedTypes = [
        Client::class,
        Property::class,
        Transaction::class,
        Appointment::class,
    ];

    $class = $request->input('documentable_type');

    abort_unless(
        in_array($class, $allowedTypes, true),
        422,
        'Type de parent invalide.'
    );

    return $class::query()->findOrFail(
        $request->input('documentable_id')
    );
}

    /**
     * Stocke le fichier et retourne le chemin.
     */
    protected function storeFile(UploadedFile $file, object $documentable): string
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

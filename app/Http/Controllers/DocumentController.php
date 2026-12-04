<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentRequest;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\Document;
use App\Models\DocumentCategory;
use App\Models\Property;
use App\Models\Project;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:documents.view', only: ['index', 'show', 'download']),
            new Middleware('permission:documents.create', only: ['create', 'store']),
            new Middleware('permission:documents.edit', only: ['edit', 'update']),
            new Middleware('permission:documents.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $categoryId = $request->document_category_id;
        $documentableType = $request->documentable_type;
        $documentableId = $request->documentable_id;

        $user = $this->currentUser();

        $documents = Document::with(['category', 'uploader', 'documentable'])
            ->when(! $user->hasAnyRole(['Super Administrateur', 'Administrateur']), function ($query) use ($user) {
                $query->where(function ($q) use ($user) {
                    $q->where('uploaded_by', $user->id)
                        ->orWhereHasMorph('documentable', [Property::class], function ($sq) use ($user) {
                            $sq->whereHas('phase.project.agents', function ($ssq) use ($user) {
                                $ssq->where('users.id', $user->id);
                            });
                        })
                        ->orWhereHasMorph('documentable', [Project::class], function ($sq) use ($user) {
                            $sq->whereHas('agents', fn ($ssq) => $ssq->where('users.id', $user->id));
                        })
                        ->orWhereHasMorph('documentable', [Client::class], function ($sq) use ($user) {
                            $sq->where('assigned_to', $user->id)
                                ->orWhere('created_by', $user->id);
                        });
                });
            })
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

        $categories = DocumentCategory::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('documents.index', compact(
            'documents',
            'categories',
            'search',
            'categoryId',
            'documentableType',
            'documentableId'
        ));
    }

    public function create(Request $request)
    {
        $user = $this->currentUser();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $categories = DocumentCategory::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $clients = Client::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $properties = Property::forUser($user)->orderBy('reference')->get();

        $transactions = Transaction::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('user_id', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->with('client', 'property')
            ->latest()
            ->get();

        $appointments = Appointment::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->with('client', 'property')
            ->latest()
            ->get();

        $projects = Project::forUser($user)->orderBy('label')->get();

        $preselected = $this->preselectedParent($request);

        return view('documents.create', compact(
            'categories',
            'clients',
            'properties',
            'transactions',
            'appointments',
            'projects',
            'preselected'
        ));
    }

    public function store(DocumentRequest $request)
    {
        $documentable = $this->resolveDocumentable($request);
        $this->authorize('createFor', $documentable);

        try {
            $file = $request->file('file');

            $path = $file->store('documents/'.strtolower(class_basename($documentable)).'s/'.$documentable->id, 'local');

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
                'uploaded_by' => $this->currentUser()->getKey(),
            ]);

            $this->logAction($this->currentUser(), AuditLog::DOCUMENT_CREATED, 'Création du document : '.$document->reference, $document);

            return redirect()
                ->route('documents.index')
                ->with('success', 'Document ajouté avec succès.');

        } catch (\Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->withErrors(['file' => 'Une erreur est survenue lors de l’enregistrement du fichier.']);
        }
    }

    public function show(Document $document)
    {
        $this->authorize('view', $document);

        $document->load(['category', 'uploader', 'documentable']);

        return view('documents.show', compact('document'));
    }

    public function edit(Document $document)
    {
        $this->authorize('update', $document);

        $document->load('documentable');

        $user = $this->currentUser();
        $isAdmin = $user->hasAnyRole(['Super Administrateur', 'Administrateur']);

        $categories = DocumentCategory::where('status', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $clients = Client::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('assigned_to', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $properties = Property::forUser($user)->orderBy('reference')->get();

        $transactions = Transaction::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where(function ($sq) use ($user) {
                    $sq->where('user_id', $user->id)
                        ->orWhere('created_by', $user->id);
                });
            })
            ->with('client', 'property')
            ->latest()
            ->get();

        $appointments = Appointment::query()
            ->when(! $isAdmin, function ($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->with('client', 'property')
            ->latest()
            ->get();

        return view('documents.edit', compact(
            'document',
            'categories',
            'clients',
            'properties',
            'transactions',
            'appointments'
        ));
    }

    public function update(DocumentRequest $request, Document $document)
    {
        $this->authorize('update', $document);

        $newPath = null;
        $oldPath = null;
        try {
            $data = $request->only(['document_category_id', 'title', 'notes']);

            if ($request->hasFile('file')) {
                $file = $request->file('file');
                $documentable = $document->documentable;

                $newPath = $file->store('documents/'.strtolower(class_basename($documentable)).'s/'.$documentable->id, 'local');
                $oldPath = $document->path;

                $data['original_name'] = $file->getClientOriginalName();
                $data['path'] = $newPath;
                $data['mime_type'] = $file->getMimeType();
                $data['size'] = $file->getSize();
            }

            $document->update($data);

            if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                Storage::disk('local')->delete($oldPath);
            }

            $this->logAction($this->currentUser(), AuditLog::DOCUMENT_UPDATED, 'Modification du document : '.$document->reference, $document);

            return redirect()
                ->route('documents.index')
                ->with('success', 'Document modifié avec succès.');

        } catch (\Throwable $e) {
            if ($newPath && Storage::disk('local')->exists($newPath)) {
                Storage::disk('local')->delete($newPath);
            }
            report($e);

            return back()
                ->withInput()
                ->withErrors(['file' => 'Une erreur est survenue lors de l’enregistrement du fichier.']);
        }
    }

    public function destroy(Document $document)
    {
        $this->authorize('delete', $document);

        $reference = $document->reference;

        $document->delete();

        $risk = AuditLog::riskLevel(AuditLog::DOCUMENT_DELETED);

        $user = $this->currentUser();

        AuditLog::create([
            'user_id' => $user->getKey(),
            'action' => AuditLog::DOCUMENT_DELETED,
            'description' => 'Suppression du document : '.$reference,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'deleted_by' => $user->name,
                'document_id' => $document->id,
                'reference' => $reference,
                'risk_label' => $risk['label'],
            ],
        ]);

        return redirect()
            ->route('documents.index')
            ->with('success', 'Document supprimé avec succès.');
    }

    public function download(Document $document)
    {
        $this->authorize('view', $document);

        if (! Storage::disk('local')->exists($document->path)) {
            abort(404, 'Fichier introuvable.');
        }

        $this->logAction($this->currentUser(), AuditLog::DOCUMENT_DOWNLOADED, 'Téléchargement du document : '.$document->reference, $document);

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('local');

        return $disk->download($document->path, $document->original_name);
    }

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

    protected function deleteFile(Document $document): void
    {
        if ($document->path && Storage::disk('local')->exists($document->path)) {
            Storage::disk('local')->delete($document->path);
        }
    }

    protected function logAction(User $user, string $action, string $description, Document $document): void
    {
        $risk = AuditLog::riskLevel($action);

        AuditLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => [
                'user_name' => $user->name,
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

    protected function preselectedParent(Request $request): array
    {
        $type = $request->documentable_type;
        $id = $request->documentable_id;

        $label = null;

        if ($type && $id && class_exists($type)) {
            $model = $type::find($id);

            if ($model) {
                $label = match ($type) {
                    Client::class => $model->full_name,
                    Property::class => $model->reference,
                    Transaction::class => $model->reference,
                    Appointment::class => $model->reference,
                    Project::class => $model->reference . ' — ' . $model->label,
                    default => null,
                };
            }
        }

        return [
            'type' => $type,
            'id' => $id,
            'label' => $label,
        ];
    }

    protected function currentUser(): User
    {
        /** @var User $user */
        $user = request()->user();

        return $user;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\NewsletterRequest;
use App\Http\Resources\NewsletterResource;
use App\Mail\NewsletterMail;
use App\Models\Client;
use App\Models\Newsletter;
use App\Models\NewsletterLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

class NewsletterController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('permission:newsletters.view', only: ['index', 'show']),
            new Middleware('permission:newsletters.create', only: ['store']),
            new Middleware('permission:newsletters.edit', only: ['update']),
            new Middleware('permission:newsletters.delete', only: ['destroy']),
            new Middleware('permission:newsletters.send', only: ['send', 'schedule']),
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $newsletters = Newsletter::with('creator')
            ->withCount(['logs', 'sentLogs', 'failedLogs'])
            ->when($request->status, fn ($q) => $q->where('status', $request->status))
            ->when($request->search, function ($q) use ($request) {
                $q->where(function ($query) use ($request) {
                    $query->where('name', 'like', "%{$request->search}%")
                        ->orWhere('subject', 'like', "%{$request->search}%");
                });
            })
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => NewsletterResource::collection($newsletters),
            'meta' => [
                'current_page' => $newsletters->currentPage(),
                'last_page' => $newsletters->lastPage(),
                'per_page' => $newsletters->perPage(),
                'total' => $newsletters->total(),
            ],
        ]);
    }

    public function store(NewsletterRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;
        $data['filters'] = $this->buildFilters($request);

        $newsletter = Newsletter::create($data);

        if ($request->input('action') === 'send_now') {
            $this->sendNewsletter($newsletter);
        } elseif ($request->input('action') === 'schedule') {
            $this->scheduleNewsletter($newsletter, $request->input('scheduled_at'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Newsletter créée avec succès.',
            'data' => new NewsletterResource($newsletter->load('creator')),
        ], 201);
    }

    public function show(Newsletter $newsletter): JsonResponse
    {
        $newsletter->load(['creator', 'logs']);

        return response()->json([
            'success' => true,
            'data' => new NewsletterResource($newsletter),
        ]);
    }

    public function update(NewsletterRequest $request, Newsletter $newsletter): JsonResponse
    {
        if (! $newsletter->canBeEdited()) {
            return response()->json([
                'success' => false,
                'message' => 'Cette newsletter ne peut plus être modifiée.',
            ], 422);
        }

        $data = $request->validated();
        $data['filters'] = $this->buildFilters($request);

        $newsletter->update($data);

        if ($request->input('action') === 'send_now') {
            $this->sendNewsletter($newsletter);
        } elseif ($request->input('action') === 'schedule') {
            $this->scheduleNewsletter($newsletter, $request->input('scheduled_at'));
        }

        return response()->json([
            'success' => true,
            'message' => 'Newsletter modifiée avec succès.',
            'data' => new NewsletterResource($newsletter->load('creator')),
        ]);
    }

    public function destroy(Newsletter $newsletter): JsonResponse
    {
        if (! $newsletter->canBeDeleted()) {
            return response()->json([
                'success' => false,
                'message' => 'Cette newsletter ne peut pas être supprimée.',
            ], 422);
        }

        $newsletter->delete();

        return response()->json([
            'success' => true,
            'message' => 'Newsletter supprimée avec succès.',
        ]);
    }

    public function send(Request $request, Newsletter $newsletter): JsonResponse
    {
        if (! $newsletter->canBeSent()) {
            return response()->json([
                'success' => false,
                'message' => 'Cette newsletter ne peut pas être envoyée.',
            ], 422);
        }

        $this->sendNewsletter($newsletter);

        return response()->json([
            'success' => true,
            'message' => 'Newsletter envoyée avec succès.',
            'data' => new NewsletterResource($newsletter->fresh()->load('logs')),
        ]);
    }

    public function schedule(Request $request, Newsletter $newsletter): JsonResponse
    {
        if (! $newsletter->canBeSent()) {
            return response()->json([
                'success' => false,
                'message' => 'Cette newsletter ne peut pas être programmée.',
            ], 422);
        }

        $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $this->scheduleNewsletter($newsletter, $request->scheduled_at);

        return response()->json([
            'success' => true,
            'message' => 'Newsletter programmée avec succès.',
            'data' => new NewsletterResource($newsletter->fresh()),
        ]);
    }

    protected function buildFilters(Request $request): array
    {
        return [
            'audience' => $request->input('filters.audience', 'all'),
            'status' => $request->input('filters.status', null),
            'property_type_id' => $request->input('filters.property_type_id', null),
            'campaign_id' => $request->input('filters.campaign_id', null),
            'source_id' => $request->input('filters.source_id', null),
            'budget_min' => $request->input('filters.budget_min', null),
            'budget_max' => $request->input('filters.budget_max', null),
        ];
    }

    protected function getRecipients(array $filters): Collection
    {
        $query = Client::query()
            ->whereNotNull('email');

        $audience = $filters['audience'] ?? 'all';

        switch ($audience) {
            case 'prospects':
                $query->where('status', 'prospect');
                break;
            case 'clients':
                $query->where('status', 'client');
                break;
            case 'interested_apartment':
                $query->whereHas('propertyType', fn ($q) => $q->where('name', 'like', '%appartement%'));
                break;
            case 'interested_villa':
                $query->whereHas('propertyType', fn ($q) => $q->where('name', 'like', '%villa%'));
                break;
            case 'budget_above_2m':
                $query->where('budget', '>', 2000000);
                break;
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['property_type_id'])) {
            $query->where('property_type_id', $filters['property_type_id']);
        }

        if (! empty($filters['campaign_id'])) {
            $query->where('campaign_id', $filters['campaign_id']);
        }

        if (! empty($filters['source_id'])) {
            $query->where('client_source_id', $filters['source_id']);
        }

        if (! empty($filters['budget_min'])) {
            $query->where('budget', '>=', $filters['budget_min']);
        }

        if (! empty($filters['budget_max'])) {
            $query->where('budget', '<=', $filters['budget_max']);
        }

        return $query->get();
    }

    protected function sendNewsletter(Newsletter $newsletter): void
    {
        $newsletter->update(['status' => 'sending']);

        $recipients = $this->getRecipients($newsletter->filters ?? []);

        $logs = $recipients->map(function (Client $client) use ($newsletter) {
            return [
                'newsletter_id' => $newsletter->id,
                'recipient_email' => $client->email,
                'recipient_name' => $client->full_name,
                'recipient_type' => $client->getMorphClass(),
                'recipient_id' => $client->id,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ];
        });

        if ($logs->isNotEmpty()) {
            NewsletterLog::insert($logs->toArray());
        }

        foreach ($recipients as $client) {
            try {
                Mail::to($client->email)->send(new NewsletterMail($newsletter, $client));

                $newsletter->logs()
                    ->where('recipient_type', $client->getMorphClass())
                    ->where('recipient_id', $client->id)
                    ->update([
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
            } catch (\Throwable $e) {
                $newsletter->logs()
                    ->where('recipient_type', $client->getMorphClass())
                    ->where('recipient_id', $client->id)
                    ->update([
                        'status' => 'failed',
                        'error_message' => $e->getMessage(),
                    ]);
            }
        }

        $newsletter->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    protected function scheduleNewsletter(Newsletter $newsletter, ?string $scheduledAt): void
    {
        $newsletter->update([
            'status' => 'scheduled',
            'scheduled_at' => $scheduledAt,
        ]);
    }
}

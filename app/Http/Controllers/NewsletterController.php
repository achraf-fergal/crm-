<?php

namespace App\Http\Controllers;

use App\Http\Requests\NewsletterRequest;
use App\Mail\NewsletterMail;
use App\Models\AuditLog;
use App\Models\Campaign;
use App\Models\Client;
use App\Models\ClientSource;
use App\Models\Newsletter;
use App\Models\NewsletterLog;
use App\Models\PropertyType;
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
            new Middleware('permission:newsletters.create', only: ['create', 'store']),
            new Middleware('permission:newsletters.edit', only: ['edit', 'update']),
            new Middleware('permission:newsletters.delete', only: ['destroy']),
            new Middleware('permission:newsletters.send', only: ['send', 'schedule', 'cancel']),
            new Middleware('permission:newsletters.preview', only: ['preview']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $status = $request->status;

        $newsletters = Newsletter::with('creator')
            ->withCount(['logs', 'sentLogs', 'failedLogs'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('subject', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($query) use ($status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('newsletters.index', compact('newsletters', 'search', 'status'));
    }

    public function create()
    {
        return view('newsletters.create', [
            'audiences' => $this->audienceOptions(),
            'campaigns' => Campaign::orderBy('name')->get(),
            'sources' => ClientSource::where('status', true)->orderBy('name')->get(),
            'propertyTypes' => PropertyType::where('status', true)->orderBy('name')->get(),
        ]);
    }

    public function store(NewsletterRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['filters'] = $this->buildFilters($request);

        $newsletter = Newsletter::create($data);

        $this->log('newsletter_created', 'Création de la newsletter : '.$newsletter->name, [
            'newsletter_id' => $newsletter->id,
            'name' => $newsletter->name,
        ]);

        if ($request->input('action') === 'send_now') {
            $this->sendNewsletter($newsletter);
        } elseif ($request->input('action') === 'schedule') {
            $this->scheduleNewsletter($newsletter, $request->scheduled_at);
        }

        return redirect()
            ->route('newsletters.index')
            ->with('success', 'Newsletter enregistrée avec succès.');
    }

    public function show(Newsletter $newsletter)
    {
        $newsletter->load(['creator', 'logs.recipient']);

        return view('newsletters.show', compact('newsletter'));
    }

    public function edit(Newsletter $newsletter)
    {
        if (! $newsletter->canBeEdited()) {
            return redirect()
                ->route('newsletters.index')
                ->with('error', 'Cette newsletter ne peut plus être modifiée.');
        }

        return view('newsletters.edit', [
            'newsletter' => $newsletter,
            'audiences' => $this->audienceOptions(),
            'campaigns' => Campaign::orderBy('name')->get(),
            'sources' => ClientSource::where('status', true)->orderBy('name')->get(),
            'propertyTypes' => PropertyType::where('status', true)->orderBy('name')->get(),
        ]);
    }

    public function update(NewsletterRequest $request, Newsletter $newsletter)
    {
        if (! $newsletter->canBeEdited()) {
            return redirect()
                ->route('newsletters.index')
                ->with('error', 'Cette newsletter ne peut plus être modifiée.');
        }

        $data = $request->validated();
        $data['filters'] = $this->buildFilters($request);

        $newsletter->update($data);

        $this->log('newsletter_updated', 'Modification de la newsletter : '.$newsletter->name, [
            'newsletter_id' => $newsletter->id,
            'name' => $newsletter->name,
        ]);

        if ($request->input('action') === 'send_now') {
            $this->sendNewsletter($newsletter);
        } elseif ($request->input('action') === 'schedule') {
            $this->scheduleNewsletter($newsletter, $request->scheduled_at);
        }

        return redirect()
            ->route('newsletters.index')
            ->with('success', 'Newsletter modifiée avec succès.');
    }

    public function destroy(Newsletter $newsletter)
    {
        if (! $newsletter->canBeDeleted()) {
            return redirect()
                ->route('newsletters.index')
                ->with('error', 'Cette newsletter ne peut pas être supprimée.');
        }

        $name = $newsletter->name;
        $newsletterId = $newsletter->id;

        $newsletter->delete();

        $this->log('newsletter_deleted', 'Suppression de la newsletter : '.$name, [
            'newsletter_id' => $newsletterId,
            'name' => $name,
        ]);

        return redirect()
            ->route('newsletters.index')
            ->with('success', 'Newsletter supprimée avec succès.');
    }

    public function preview(Newsletter $newsletter)
    {
        return view('newsletters.preview', compact('newsletter'));
    }

    public function send(Request $request, Newsletter $newsletter)
    {
        if (! $newsletter->canBeSent()) {
            return redirect()
                ->route('newsletters.index')
                ->with('error', 'Cette newsletter ne peut pas être envoyée.');
        }

        $this->sendNewsletter($newsletter);

        return redirect()
            ->route('newsletters.show', $newsletter)
            ->with('success', 'Newsletter envoyée avec succès.');
    }

    public function schedule(Request $request, Newsletter $newsletter)
    {
        if (! $newsletter->canBeSent()) {
            return redirect()
                ->route('newsletters.index')
                ->with('error', 'Cette newsletter ne peut pas être programmée.');
        }

        $request->validate([
            'scheduled_at' => ['required', 'date', 'after:now'],
        ]);

        $this->scheduleNewsletter($newsletter, $request->scheduled_at);

        return redirect()
            ->route('newsletters.show', $newsletter)
            ->with('success', 'Newsletter programmée avec succès.');
    }

    public function cancel(Newsletter $newsletter)
    {
        if (! $newsletter->canBeCancelled()) {
            return redirect()
                ->route('newsletters.index')
                ->with('error', 'Cette newsletter ne peut pas être annulée.');
        }

        $newsletter->update(['status' => 'cancelled']);

        $this->log('newsletter_cancelled', 'Annulation de la newsletter : '.$newsletter->name, [
            'newsletter_id' => $newsletter->id,
            'name' => $newsletter->name,
        ]);

        return redirect()
            ->route('newsletters.index')
            ->with('success', 'Newsletter annulée avec succès.');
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

    protected function audienceOptions(): array
    {
        return [
            'all' => 'Tous les prospects et clients',
            'prospects' => 'Prospects uniquement',
            'clients' => 'Clients uniquement',
            'interested_apartment' => 'Intéressés par appartement',
            'interested_villa' => 'Intéressés par villa',
            'budget_above_2m' => 'Budget > 2 MDH',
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

        $this->log('newsletter_sent', 'Envoi de la newsletter : '.$newsletter->name, [
            'newsletter_id' => $newsletter->id,
            'name' => $newsletter->name,
            'recipients_count' => $recipients->count(),
        ]);
    }

    protected function scheduleNewsletter(Newsletter $newsletter, ?string $scheduledAt): void
    {
        $newsletter->update([
            'status' => 'scheduled',
            'scheduled_at' => $scheduledAt,
        ]);

        $this->log('newsletter_scheduled', 'Programmation de la newsletter : '.$newsletter->name, [
            'newsletter_id' => $newsletter->id,
            'name' => $newsletter->name,
            'scheduled_at' => $scheduledAt,
        ]);
    }

    protected function log(string $action, string $description, array $details = []): void
    {
        $risk = AuditLog::riskLevel($action);

        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'description' => $description,
            'ip_address' => request()->ip(),
            'risk_score' => $risk['score'],
            'details' => array_merge($details, [
                'created_by' => auth()->user()->name,
                'risk_label' => $risk['label'],
            ]),
        ]);
    }
}

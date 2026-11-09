<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\Inquiry;
use App\Models\Note;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class NoteController extends Controller implements HasMiddleware
{
    protected const ALLOWED_TYPES = [
        'client' => Client::class,
        'property' => Property::class,
        'inquiry' => Inquiry::class,
        'appointment' => Appointment::class,
        'transaction' => Transaction::class,
    ];

    public static function middleware(): array
    {
        return [
            new Middleware('permission:notes.view', only: ['index']),
            new Middleware('permission:notes.create', only: ['store']),
            new Middleware('permission:notes.edit', only: ['update']),
            new Middleware('permission:notes.delete', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $search = $request->search;
        $type = $request->type;
        $authorId = $request->author_id;

        $authors = User::orderBy('name')->get(['id', 'name']);

        $notes = Note::with(['user', 'noteable'])
            ->when($search, function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('content', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($sub) use ($search) {
                            $sub->where('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($type && array_key_exists($type, self::ALLOWED_TYPES), function ($query) use ($type) {
                $query->where('noteable_type', self::ALLOWED_TYPES[$type]);
            })
            ->when($authorId, function ($query) use ($authorId) {
                $query->where('user_id', $authorId);
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('notes.index', compact('notes', 'search', 'type', 'authorId', 'authors'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'noteable_type' => ['required', Rule::in(array_keys(self::ALLOWED_TYPES))],
            'noteable_id' => ['required', 'integer'],
            'content' => ['required', 'string', 'max:5000'],
        ]);

        $modelClass = self::ALLOWED_TYPES[$data['noteable_type']];
        $noteable = $modelClass::findOrFail($data['noteable_id']);

        $noteable->internalNotes()->create([
            'user_id' => auth()->id(),
            'content' => $data['content'],
        ]);

        return back()->with('success', 'Note ajoutée avec succès.');
    }

    public function destroy(Note $note)
    {
        $note->delete();

        return back()->with('success', 'Note supprimée avec succès.');
    }
}

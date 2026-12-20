<?php

namespace App\Http\Controllers;

use App\Mail\InquiryReceived;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Inquiry;
use App\Models\Ticket;
use App\Services\Chat\Urja;
use App\Services\Support\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * JSON endpoints for the live chat widget (resources/js/chat.js). Every call is a POST with the CSRF token.
 * A visitor only ever reaches their own threads: signed-in clients by user id, guests by a random key in their session.
 * User text is stored as plain text and the widget inserts it with textContent, never as HTML.
 */
class ChatController extends Controller
{
    public function __construct(private Urja $urja, private TicketService $tickets) {}

    public function state(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->json([
            'signed_in' => (bool) $user,
            'email' => $user?->email ?? $request->session()->get('chat_email'),
            'name' => config('chat.name'),
            'login' => route('login'),
            'register' => route('register'),
        ]);
    }

    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'topic' => ['required', 'in:sales,support'],
            'email' => [$request->user() ? 'nullable' : 'required', 'email:rfc', 'max:255'],
        ], ['email.required' => 'Please share your email address so we can reply.', 'email.email' => 'That does not look like an email address. Please check it.']);

        $user = $request->user();
        if (! $user) {
            $request->session()->put('chat_email', strtolower($data['email']));
        }

        $thread = $this->scope($request)->where('topic', $data['topic'])->where('status', 'open')
            ->where('updated_at', '>', now()->subDay())->latest('id')->first()
            ?? ChatThread::create([
                'user_id' => $user?->id, 'session_key' => $this->key($request), 'topic' => $data['topic'],
                'email' => $user?->email ?? strtolower($data['email']), 'ip' => $request->ip(),
            ]);

        return $this->json(['thread' => $thread->id, 'messages' => $this->messages($thread)]);
    }

    public function send(Request $request): JsonResponse
    {
        $data = $request->validate(['thread' => ['required', 'integer'], 'text' => ['required', 'string'], 'since' => ['nullable', 'integer']],
            ['text.required' => 'Message is empty.']);
        $thread = $this->thread($request, (int) $data['thread']);
        $text = mb_substr(trim($data['text']), 0, (int) config('chat.max_message'));
        $history = $thread->messages()->whereIn('sender', ['customer', 'ai'])->latest('id')->limit(10)->get(['sender', 'body'])->reverse()->values()->toArray();
        $thread->add('customer', $text);

        if ($thread->status === 'escalated') {
            // People are handling it: add the message to their ticket, no assistant reply.
            if ($thread->ticket && $request->user()) {
                $this->tickets->reply($thread->ticket, $request->user(), $text);
            } elseif ($thread->inquiry_id) {
                $inquiry = Inquiry::find($thread->inquiry_id);
                $inquiry?->update(['message' => Str::limit($inquiry->message."\n\nVisitor: {$text}", 5000, '')]);
            }
            $thread->add('system', 'Added to '.$this->reference($thread).'. Our team will reply by email.');

            return $this->json(['messages' => $this->messages($thread, (int) ($data['since'] ?? 0))]);
        }

        if (! $thread->messages()->where('sender', 'ai')->exists()) {
            $thread->add('ai', $this->urja->intro());
        }

        $answer = $this->urja->reply($text, $thread->topic, $history);
        $reply = $answer['reply'];
        if ($answer['escalate']) {
            $this->escalate($thread, $answer['reason']);
            $reply = str_replace('{REF}', $this->reference($thread), $reply);
        }
        $thread->add('ai', $reply);

        return $this->json(['messages' => $this->messages($thread, (int) ($data['since'] ?? 0)), 'escalated' => $answer['escalate'],
            'ticket_url' => $thread->ticket ? route('dashboard.tickets.show', $thread->ticket) : null]);
    }

    public function poll(Request $request): JsonResponse
    {
        $data = $request->validate(['thread' => ['required', 'integer'], 'since' => ['nullable', 'integer']]);

        return $this->json(['messages' => $this->messages($this->thread($request, (int) $data['thread']), (int) ($data['since'] ?? 0))]);
    }

    public function rate(Request $request): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'integer'], 'rating' => ['required', 'in:up,down']]);
        ChatMessage::whereKey($data['message'])->where('sender', 'ai')
            ->whereIn('chat_thread_id', $this->scope($request)->select('id'))
            ->update(['rating' => $data['rating'] === 'up' ? 1 : -1]);

        return $this->json(['ok' => true]);
    }

    public function tickets(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return $this->json(['signed_in' => false, 'login' => route('login')]);
        }

        return $this->json(['signed_in' => true, 'all' => route('dashboard.tickets'), 'tickets' => Ticket::where('user_id', $user->id)->latest('last_reply_at')->limit(20)->get()
            ->map(fn (Ticket $t) => ['number' => $t->number, 'subject' => $t->subject, 'status' => Str::headline($t->status),
                'updated' => $t->last_reply_at?->diffForHumans(), 'url' => route('dashboard.tickets.show', $t)])]);
    }

    public function newTicket(Request $request): JsonResponse
    {
        $data = $request->validate([
            'department' => ['required', 'in:'.implode(',', array_keys(TicketService::departments()))],
            'text' => ['required', 'string', 'min:5', 'max:'.config('chat.max_message')],
            'email' => [$request->user() ? 'nullable' : 'required', 'email:rfc', 'max:255'],
        ], ['text.min' => 'Please describe the problem in a few words.', 'email.required' => 'Please share your email address so we can reply.']);

        if ($user = $request->user()) {
            $ticket = $this->tickets->open($user, $data['department'], Str::limit($data['text'], 80), $data['text']);

            return $this->json(['ok' => true, 'reference' => 'ticket #'.$ticket->number, 'url' => route('dashboard.tickets.show', $ticket)]);
        }

        $inquiry = $this->inquiry(strtolower($data['email']), $data['department'], 'Chat ticket: '.Str::limit($data['text'], 80), $data['text'], $request);

        return $this->json(['ok' => true, 'reference' => 'reference #'.$inquiry->id]);
    }

    /** Hands the conversation to people: a support ticket for a client, a contact inquiry for a guest. */
    private function escalate(ChatThread $thread, string $reason): void
    {
        $transcript = $thread->messages()->orderBy('id')->get()
            ->map(fn (ChatMessage $m) => ($m->sender === 'customer' ? 'Visitor' : config('chat.name')).': '.$m->body)->implode("\n\n");
        $first = $thread->messages()->where('sender', 'customer')->orderBy('id')->value('body');
        $subject = 'Live chat: '.Str::limit((string) $first, 70);
        $body = "Raised from live chat #{$thread->id}. Reason: ".($reason ?: 'needs a person')."\n\n".$transcript;

        if ($thread->user) {
            $ticket = $this->tickets->open($thread->user, $thread->topic, $subject, $body);
            $thread->update(['status' => 'escalated', 'ticket_id' => $ticket->id, 'escalate_reason' => mb_substr($reason, 0, 200)]);
        } else {
            $inquiry = $this->inquiry((string) $thread->email, $thread->topic, $subject, $body, request());
            $thread->update(['status' => 'escalated', 'inquiry_id' => $inquiry->id, 'escalate_reason' => mb_substr($reason, 0, 200)]);
        }
        $thread->refresh();
    }

    private function inquiry(string $email, string $department, string $subject, string $message, Request $request): Inquiry
    {
        $inquiry = Inquiry::create([
            'department' => $department, 'name' => Str::before($email, '@'), 'email' => $email,
            'subject' => Str::limit($subject, 160, ''), 'message' => Str::limit($message, 5000, ''),
            'ip' => $request->ip(), 'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
        try {
            Mail::to(config('ambition.contact.inquiry_recipient'))->send(new InquiryReceived($inquiry));
        } catch (Throwable $e) {
            Log::warning('Chat inquiry notification failed', ['inquiry' => $inquiry->id, 'error' => $e->getMessage()]);
        }

        return $inquiry;
    }

    private function reference(ChatThread $thread): string
    {
        return $thread->ticket ? 'ticket #'.$thread->ticket->number : 'reference #'.$thread->inquiry_id;
    }

    private function key(Request $request): string
    {
        if (! $request->session()->has('chat_key')) {
            $request->session()->put('chat_key', Str::random(40));
        }

        return $request->session()->get('chat_key');
    }

    private function scope(Request $request)
    {
        $user = $request->user();

        return ChatThread::query()->where(fn ($q) => $user
            ? $q->where('user_id', $user->id)->orWhere(fn ($g) => $g->whereNull('user_id')->where('session_key', $this->key($request)))
            : $q->whereNull('user_id')->where('session_key', $this->key($request)));
    }

    private function thread(Request $request, int $id): ChatThread
    {
        return $this->scope($request)->whereKey($id)->firstOrFail();
    }

    private function messages(ChatThread $thread, int $since = 0): array
    {
        return $thread->messages()->where('id', '>', $since)->orderBy('id')->get()->map->toWidget()->all();
    }

    private function json(array $data): JsonResponse
    {
        return response()->json($data)->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }
}

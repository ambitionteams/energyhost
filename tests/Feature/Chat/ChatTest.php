<?php

namespace Tests\Feature\Chat;

use App\Mail\InquiryReceived;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Inquiry;
use App\Models\Ticket;
use App\Models\User;
use App\Services\Chat\Urja;
use Database\Seeders\PricingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PricingSeeder::class);
        config(['chat.ai.key' => null]);
        Mail::fake();
    }

    public function test_widget_is_on_every_public_page(): void
    {
        $this->get('/')->assertOk()->assertSee('id="eh-chat"', false)->assertSee(str_replace('/', '\\/', route('chat.send')), false)->assertSee('data-open-chat', false);
    }

    public function test_guest_needs_an_email_and_gets_faq_answers_with_live_prices(): void
    {
        $this->postJson(route('chat.start'), ['topic' => 'sales'])->assertStatus(422)->assertJsonValidationErrors('email');

        $thread = $this->postJson(route('chat.start'), ['topic' => 'sales', 'email' => 'Asha@Example.in'])->assertOk()->json('thread');
        $this->assertSame('asha@example.in', ChatThread::find($thread)->email);

        $res = $this->postJson(route('chat.send'), ['thread' => $thread, 'text' => 'Do prices go up at renewal?'])->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex');
        $bodies = array_column($res->json('messages'), 'body');
        $this->assertStringStartsWith("I'm Urja", $bodies[1]);
        $this->assertStringContainsString('same price', end($bodies));
        $this->assertFalse($res->json('escalated'));

        // The same session continues the same thread.
        $this->assertSame($thread, $this->postJson(route('chat.start'), ['topic' => 'sales', 'email' => 'asha@example.in'])->json('thread'));
    }

    public function test_faq_answers_render_price_tokens_as_live_prices(): void
    {
        $text = implode(' ', array_column(app(Urja::class)->knowledge(), 1));
        $this->assertStringNotContainsString('{price:', $text);
        $this->assertStringNotContainsString('{tld:', $text);
    }

    public function test_refund_request_from_a_guest_becomes_an_inquiry_and_the_thread_is_handed_over(): void
    {
        $thread = $this->postJson(route('chat.start'), ['topic' => 'support', 'email' => 'ravi@example.in'])->json('thread');
        $res = $this->postJson(route('chat.send'), ['thread' => $thread, 'text' => 'I want a refund for my order'])->assertOk();

        $inquiry = Inquiry::sole();
        $this->assertTrue($res->json('escalated'));
        $this->assertSame('ravi@example.in', $inquiry->email);
        $this->assertStringContainsString('I want a refund', $inquiry->message);
        $this->assertStringContainsString('reference #'.$inquiry->id, collect($res->json('messages'))->last()['body']);
        Mail::assertSent(InquiryReceived::class);

        // Later messages go to people, with no assistant reply.
        $since = ChatMessage::max('id');
        $more = $this->postJson(route('chat.send'), ['thread' => $thread, 'text' => 'Order EH-1001', 'since' => $since])->json('messages');
        $this->assertSame(['customer', 'system'], array_column($more, 'sender'));
        $this->assertStringContainsString('Order EH-1001', $inquiry->fresh()->message);
    }

    public function test_unknown_question_from_a_client_opens_a_real_ticket(): void
    {
        $user = User::factory()->create();
        $thread = $this->actingAs($user)->postJson(route('chat.start'), ['topic' => 'support'])->assertOk()->json('thread');
        $res = $this->postJson(route('chat.send'), ['thread' => $thread, 'text' => 'Zebra quantum flux capacitor xylophone'])->assertOk();

        $ticket = Ticket::sole();
        $this->assertSame($user->id, $ticket->user_id);
        $this->assertSame('support', $ticket->department);
        $this->assertSame(route('dashboard.tickets.show', $ticket), $res->json('ticket_url'));
        $this->assertStringContainsString('ticket #'.$ticket->number, collect($res->json('messages'))->last()['body']);

        $list = $this->postJson(route('chat.tickets'))->assertOk()->json('tickets');
        $this->assertSame($ticket->number, $list[0]['number']);
    }

    public function test_visitors_only_reach_their_own_threads(): void
    {
        $other = ChatThread::create(['session_key' => 'someone-else', 'topic' => 'support', 'email' => 'x@example.in']);
        $msg = $other->add('ai', 'Hello');

        $this->postJson(route('chat.poll'), ['thread' => $other->id])->assertNotFound();
        $this->postJson(route('chat.send'), ['thread' => $other->id, 'text' => 'hi'])->assertNotFound();
        $this->postJson(route('chat.rate'), ['message' => $msg->id, 'rating' => 'down'])->assertOk();
        $this->assertNull(ChatMessage::find($msg->id)->rating);
    }

    public function test_guest_can_raise_a_ticket_from_the_tickets_tab_and_clients_get_a_ticket(): void
    {
        $this->postJson(route('chat.tickets'))->assertOk()->assertJson(['signed_in' => false]);
        $this->postJson(route('chat.ticket'), ['department' => 'billing', 'text' => 'Need a GST invoice copy', 'email' => 'meera@example.in'])
            ->assertOk()->assertJsonPath('reference', 'reference #'.Inquiry::sole()->id);

        $user = User::factory()->create();
        $res = $this->actingAs($user)->postJson(route('chat.ticket'), ['department' => 'support', 'text' => 'My site shows a 500 error'])->assertOk();
        $this->assertSame(route('dashboard.tickets.show', Ticket::sole()), $res->json('url'));
    }

    public function test_optional_ai_model_is_used_when_configured_and_sees_no_account_data(): void
    {
        config(['chat.ai.key' => 'test-key', 'chat.ai.url' => 'https://ai.example.test/v1/chat/completions']);
        Http::fake(['ai.example.test/*' => Http::response(['choices' => [['message' => ['content' => json_encode(['reply' => 'Spark costs ₹39 a month.', 'escalate' => false, 'reason' => ''])]]]])]);

        $thread = $this->postJson(route('chat.start'), ['topic' => 'sales', 'email' => 'neha@example.in'])->json('thread');
        $res = $this->postJson(route('chat.send'), ['thread' => $thread, 'text' => 'How much is Spark hosting?'])->assertOk();

        $this->assertSame('Spark costs ₹39 a month.', collect($res->json('messages'))->last()['body']);
        Http::assertSent(fn (HttpRequest $r) => $r->hasHeader('Authorization', 'Bearer test-key')
            && str_contains($r['messages'][0]['content'], 'KNOWLEDGE')
            && ! str_contains(json_encode($r->data()), 'neha@example.in'));
    }

    public function test_ai_failure_falls_back_to_the_faq(): void
    {
        config(['chat.ai.key' => 'test-key', 'chat.ai.url' => 'https://ai.example.test/v1/chat/completions']);
        Http::fake(['ai.example.test/*' => Http::response('down', 500)]);

        $thread = $this->postJson(route('chat.start'), ['topic' => 'sales', 'email' => 'neha@example.in'])->json('thread');
        $res = $this->postJson(route('chat.send'), ['thread' => $thread, 'text' => 'Do prices go up at renewal?'])->assertOk();
        $this->assertStringContainsString('same price', collect($res->json('messages'))->last()['body']);
    }
}

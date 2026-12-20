<?php

namespace App\Services\Chat;

use App\Support\Copy;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The chat assistant. Answers only from the site's own copy (FAQs in config/energyhost.php + config/chat.php knowledge),
 * optionally phrased by an OpenAI-compatible model. Never invents prices: FAQ answers are rendered with live prices
 * through Copy::text() ({price:slug} tokens), and the model only sees those rendered answers.
 *
 * reply() returns ['reply' => string, 'escalate' => bool, 'reason' => string].
 */
class Urja
{
    private const STOP = ['the', 'a', 'an', 'is', 'are', 'i', 'my', 'me', 'to', 'of', 'and', 'or', 'in', 'on', 'for', 'it', 'do', 'does', 'can',
        'how', 'what', 'why', 'with', 'you', 'your', 'we', 'our', 'be', 'this', 'that', 'not', 'have', 'has', 'will', 'there', 'any', 'get',
        'kya', 'hai', 'ka', 'ki', 'ke', 'mera', 'meri', 'nahi', 'ho', 'raha', 'rahi', 'kaise', 'se', 'ko', 'hain', 'please', 'hi', 'hello'];

    public const HANDOVER = 'This needs my senior team, so I have passed it on. Your reference is {REF}. They will reply by email, usually within a few hours.';

    public function intro(): string
    {
        return "I'm ".config('chat.name').', the assistant at '.config('ambition.brand').'. I answer from our own help pages, and I hand you to a person whenever I am not sure.';
    }

    /** @param  array<int, array{sender: string, body: string}>  $history */
    public function reply(string $text, string $topic, array $history = []): array
    {
        $lower = mb_strtolower($text);
        foreach ((array) config('chat.escalate_words') as $word) {
            if (str_contains($lower, mb_strtolower($word))) {
                return ['reply' => self::HANDOVER, 'escalate' => true, 'reason' => "Asked about: {$word}"];
            }
        }

        $matches = $this->search($text.' '.implode(' ', array_column(array_slice($history, -2), 'body')));

        if ($ai = $this->askModel($text, $topic, $history, array_slice($matches, 0, 6))) {
            return $ai;
        }

        $best = $matches[0] ?? null;
        if ($best && $best['score'] >= (float) config('chat.min_score')) {
            return ['reply' => $best['answer'], 'escalate' => false, 'reason' => ''];
        }

        return ['reply' => "I could not find a sure answer to that in our help pages. ".self::HANDOVER, 'escalate' => true, 'reason' => 'No answer in the knowledge base'];
    }

    /** Knowledge entries ranked by word overlap with the text. @return array<int, array{question: string, answer: string, score: float}> */
    public function search(string $text): array
    {
        $query = array_count_values($this->words($text));
        $scored = [];
        foreach ($this->knowledge() as [$question, $answer]) {
            $doc = array_count_values($this->words($question.' '.$question.' '.$answer));
            $score = 0.0;
            foreach ($query as $word => $n) {
                if (isset($doc[$word])) {
                    $score += 1 + min(2, $doc[$word]) * 0.3;
                }
            }
            if ($score > 0) {
                $scored[] = ['question' => $question, 'answer' => $answer, 'score' => $score];
            }
        }
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return $scored;
    }

    /** Every FAQ pair on the site (rendered with live prices), plus config('chat.knowledge'). @return array<int, array{0: string, 1: string}> */
    public function knowledge(): array
    {
        $pairs = [];
        $walk = function ($node) use (&$walk, &$pairs) {
            if (! is_array($node)) {
                return;
            }
            foreach ($node as $key => $value) {
                if ($key === 'faq' && is_array($value)) {
                    foreach ($value as $item) {
                        if (is_array($item) && isset($item[0], $item[1]) && is_string($item[0]) && is_string($item[1])) {
                            $pairs[] = [Copy::text($item[0]), Copy::text($item[1])];
                        }
                    }
                } else {
                    $walk($value);
                }
            }
        };
        $walk((array) config('energyhost'));
        foreach ((array) config('chat.knowledge') as [$q, $a]) {
            $pairs[] = [Copy::text($q), Copy::text($a)];
        }

        return array_values(array_unique($pairs, SORT_REGULAR));
    }

    /** @return string[] */
    private function words(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}.]+/u', mb_strtolower(str_replace('**', '', $text)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_map(fn ($w) => rtrim($w, '.'), $words);

        return array_values(array_filter($words, fn ($w) => mb_strlen($w) > 1 && ! in_array($w, self::STOP, true)));
    }

    private function askModel(string $text, string $topic, array $history, array $matches): ?array
    {
        $key = (string) config('chat.ai.key');
        if ($key === '') {
            return null;
        }

        $knowledge = implode("\n\n", array_map(fn ($m) => "Q: {$m['question']}\nA: {$m['answer']}", $matches)) ?: '(nothing matches)';
        $system = 'You are '.config('chat.name').', the assistant of '.config('ambition.brand').', a web hosting company (shared, cloud and VPS hosting, domains, AI agent VPS). '
            .'You talk for the '.($topic === 'sales' ? 'sales' : 'support')." team.\n"
            ."Rules: answer ONLY from KNOWLEDGE; never invent prices, features, timelines or policies. Reply in the visitor's language and script. "
            .'Be warm and short (under 120 words). Never ask for passwords, card numbers, OTPs or keys. '
            .'Set escalate=true for refunds, cancellation, threats or legal matters, abuse or suspension, money debited for an unpaid order, '
            .'an angry complaint, or when KNOWLEDGE does not hold the answer; then keep the reply to one kind sentence.'."\n"
            .'Return ONLY JSON: {"reply": string, "escalate": boolean, "reason": string}'."\n\nKNOWLEDGE\n".$knowledge;

        $messages = [['role' => 'system', 'content' => $system]];
        foreach (array_slice($history, -10) as $m) {
            $messages[] = ['role' => $m['sender'] === 'customer' ? 'user' : 'assistant', 'content' => $m['body']];
        }
        $messages[] = ['role' => 'user', 'content' => $text];

        try {
            $response = Http::withToken($key)->timeout((int) config('chat.ai.timeout'))->acceptJson()->post((string) config('chat.ai.url'), [
                'model' => config('chat.ai.model'), 'messages' => $messages, 'temperature' => 0.3, 'max_tokens' => 600,
                'response_format' => ['type' => 'json_object'],
            ]);
            $out = json_decode((string) $response->json('choices.0.message.content'), true);
        } catch (Throwable $e) {
            Log::warning('Chat AI request failed', ['error' => $e->getMessage()]);

            return null;
        }
        if (! $response->successful() || ! is_array($out) || ! is_string($out['reply'] ?? null)) {
            return null;
        }
        $escalate = (bool) ($out['escalate'] ?? false);
        $reply = trim($out['reply']);

        return [
            'reply' => $escalate ? trim($reply.' '.self::HANDOVER) : ($reply !== '' ? $reply : self::HANDOVER),
            'escalate' => $escalate || $reply === '',
            'reason' => mb_substr((string) ($out['reason'] ?? ''), 0, 200),
        ];
    }
}

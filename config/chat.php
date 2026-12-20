<?php

/*
| Live chat widget "Urja" (resources/js/chat.js, App\Http\Controllers\ChatController, App\Services\Chat\Urja).
| Urja answers only from the site's own FAQs (config/energyhost.php) plus the extra entries below. When it cannot answer,
| or the visitor asks about refunds, cancellation, abuse, legal threats or a payment problem, it hands over to people:
| a signed-in client gets a real support ticket, a guest becomes a contact inquiry for the sales/support desk.
|
| Optional AI: any OpenAI-compatible chat completions endpoint (e.g. DeepSeek). Leave CHAT_AI_KEY empty to use only the
| built-in FAQ matching. Account data, phone numbers and addresses are never sent to the AI.
*/

return [
    'name' => env('CHAT_ASSISTANT_NAME', 'Urja'),

    'ai' => [
        'url' => env('CHAT_AI_URL', 'https://api.deepseek.com/chat/completions'),
        'key' => env('CHAT_AI_KEY'),
        'model' => env('CHAT_AI_MODEL', 'deepseek-chat'),
        'timeout' => 30,
    ],

    // A FAQ answer is used when its match score reaches this (word overlap with the question).
    'min_score' => 2.0,

    // Messages with these words go straight to people (any language the visitor types in English or Hinglish).
    'escalate_words' => ['refund', 'cancel', 'cancellation', 'chargeback', 'fraud', 'police', 'legal', 'lawyer', 'court', 'consumer forum',
        'abuse', 'suspended', 'hacked', 'debited', 'deducted', 'scam', 'complaint', 'paisa kat', 'paise kat', 'human', 'agent please', 'talk to a person'],

    // Extra knowledge (question, answer) beyond the page FAQs.
    'knowledge' => [
        ['What payment methods do you accept?', 'In India you can pay by UPI, RuPay, cards and net banking. Customers outside India pay in USD or EUR by card. GST invoices are issued for Indian billing addresses.'],
        ['Do prices go up at renewal?', 'No. Every plan renews at the same price you join at, monthly or yearly.'],
        ['How do I get support?', 'Use this chat any time. Signed-in customers can also open a ticket from the client area under Support tickets.'],
        ['Where are your servers?', 'Our servers are in India.'],
    ],

    'max_message' => 2000,
];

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
        // Prices: {price:slug} tokens render the live price from the Pricing Manager.
        ['What is the price of shared hosting? How much does shared hosting cost?', 'Shared hosting starts at {price:shared-spark}/month (Spark). Boost is {price:shared-boost}/month and Power {price:shared-power}/month, before GST. Renewal is the same price.'],
        ['What is the price of cloud hosting? How much does cloud hosting cost?', 'Cloud hosting starts at {price:cloud-charge}/month (Charge). Surge is {price:cloud-surge}/month and Turbo {price:cloud-turbo}/month, before GST.'],
        ['What is the price of a VPS? How much does VPS hosting cost?', 'VPS plans start at {price:vps-volt}/month (Volt). Thunder is {price:vps-thunder}/month and Titan {price:vps-titan}/month, before GST, with full root access.'],
        ['What is the price of n8n hosting? How much do AI agent servers cost?', 'n8n, Hermes Agent and OpenClaw servers start at {price:agent-n8n-volt}/month, before GST. We install the agent for you on its own VPS.'],
        ['What is the price of a .in or .com domain? How much does a domain cost?', 'A .in domain is {tld:in}/year and a .com is {tld:com}/year to register, before GST. See every extension on the Domains page.'],
    ],

    'max_message' => 2000,
];

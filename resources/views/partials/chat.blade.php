{{-- Live chat widget (Urja): the original EnergyHost widget (ehc-* classes in style.css), driven by resources/js/chat.js. --}}
<div id="eh-chat" hidden data-brand="{{ config('ambition.brand') }}" data-name="{{ config('chat.name') }}"
     data-routes="{{ json_encode(['state' => route('chat.state'), 'start' => route('chat.start'), 'send' => route('chat.send'), 'poll' => route('chat.poll'), 'rate' => route('chat.rate'), 'tickets' => route('chat.tickets'), 'ticket' => route('chat.ticket')]) }}"
     data-departments="{{ json_encode(\App\Services\Support\TicketService::departments()) }}"></div>

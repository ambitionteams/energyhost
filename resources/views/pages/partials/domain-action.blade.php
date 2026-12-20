{{-- Action button for one domain search result: add to cart, transfer, request (.ai) or check again. --}}
@if (in_array($d, $inCart, true))
  <a class="btn btn-dark" href="{{ route('cart.index') }}">In cart ✓</a>
@elseif ($r['manual'])
  <a class="btn btn-ghost" href="{{ route('contact', ['subject' => 'Domain request: '.$d]) }}">Request</a>
@elseif ($r['status'] === 'registered')
  <a class="btn btn-ghost" href="{{ route('domains.transfer', ['domain' => $d]) }}">Own it? Transfer</a>
@elseif ($r['status'] === 'available' && $r['price'] !== null)
  <form method="POST" action="{{ route('cart.add') }}" style="margin:0">
    @csrf
    <input type="hidden" name="type" value="domain">
    <input type="hidden" name="action" value="register">
    <input type="hidden" name="domain" value="{{ $d }}">
    <input type="hidden" name="back" value="{{ $back }}">
    <button @class(['btn', 'btn-lime' => $big, 'btn-ghost' => ! $big]) type="submit">Add to cart</button>
  </form>
@else
  <a class="btn btn-ghost" href="{{ route('domains.search', ['q' => $d]) }}">Check again</a>
@endif

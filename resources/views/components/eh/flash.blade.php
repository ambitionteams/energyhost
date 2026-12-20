{{-- Session flash (+ the validation summary unless :errors="false") in the EnergyHost alert style. --}}
@props(['errors' => true])
@if (session('status'))<div class="notice" role="status">{{ session('status') }}</div>@endif
@if (session('success'))<div class="notice" role="status">{{ session('success') }}</div>@endif
@if (session('error'))<div class="alert" role="alert">{{ session('error') }}</div>@endif
@if ($errors && $errors !== 'false' && session('errors')?->any())
  <div class="alert" role="alert">
    @foreach (session('errors')->all() as $message)<div>{{ $message }}</div>@endforeach
  </div>
@endif

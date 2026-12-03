{{-- Shown after a file bigger than PHP's post_max_size was dropped (see bootstrap/app.php). --}}
@if (request('upload') === 'too-big')
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-[#E8B4AD] bg-[#FBEDEB] px-4 py-3 text-sm text-[#8A3B33]']) }} role="alert">
        <strong class="font-semibold">Nothing was saved — that file was too big to upload.</strong>
        The server accepts up to {{ ini_get('post_max_size') }}B. Please choose a smaller photo and fill in the form again.
    </div>
@endif

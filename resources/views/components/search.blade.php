@props(['placeholder' => 'Cari nama atau kode…'])
<form class="search-form" method="get">
    <label class="search-field"><i data-lucide="search"></i><span class="sr-only">Pencarian</span><input name="q" value="{{ request('q') }}" placeholder="{{ $placeholder }}" maxlength="100"></label>
    <button class="button secondary" type="submit">Cari</button>
    @if(request()->filled('q'))<a class="button quiet" href="{{ url()->current() }}">Reset</a>@endif
</form>

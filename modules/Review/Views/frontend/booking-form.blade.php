@extends('layouts.app')
@section('content')
<div class="container pt-5 pb-5" style="max-width:820px">
    <h1>{{ __('Review your stay at :name', ['name' => $row->translate()->title ?? $row->title]) }}</h1>
    <p>{{ __('Stay date') }}: {{ display_date($booking->start_date) }}@if($booking->end_date && display_date($booking->end_date) !== display_date($booking->start_date)) – {{ display_date($booking->end_date) }}@endif</p>
    @include('admin.message')
    <form method="post" action="{{ request()->fullUrl() }}" class="needs-validation" novalidate>
        @csrf
        <div class="form-group"><label>{{ __('Title') }}</label><input name="review_title" class="form-control" required value="{{ old('review_title') }}"></div>
        <div class="form-group"><label>{{ __('Review content') }}</label><textarea name="review_content" class="form-control" minlength="10" required>{{ old('review_content') }}</textarea></div>
        <div class="review-items">
            @forelse($criteria as $criterion)
                @php $criterionTitle = $criterion['title'] ?? ''; @endphp
                <div class="review-rating mb-3"><label>{{ __($criterionTitle) }}</label><input class="review_stats" type="hidden" name="review_stats[{{ $criterionTitle }}]" value="{{ old('review_stats.'.$criterionTitle) }}"><div class="rates" role="radiogroup" aria-label="{{ __($criterionTitle) }}">@for($i=1;$i<=5;$i++)<i class="fa fa-star-o grey" data-rating="{{ $i }}" role="radio" tabindex="0"></i>@endfor</div></div>
            @empty
                <div class="review-rating mb-3"><label>{{ __('Review rate') }}</label><input class="review_stats" type="hidden" name="review_rate" value="{{ old('review_rate') }}"><div class="rates" role="radiogroup" aria-label="{{ __('Review rate') }}">@for($i=1;$i<=5;$i++)<i class="fa fa-star-o grey" data-rating="{{ $i }}" role="radio" tabindex="0"></i>@endfor</div></div>
            @endforelse
        </div>
        @if(setting_item('review_enable_recaptcha'))<div class="form-group">{{ recaptcha_field('review') }}</div>@endif
        <button class="btn btn-primary" type="submit">{{ __('Submit review') }}</button>
    </form>
</div>
@endsection
@push('css')<style>.review-rating .rates{display:flex;flex-wrap:nowrap;white-space:nowrap;gap:4px}.review-rating .rates i{flex:0 0 auto;cursor:pointer;font-size:20px}</style>@endpush
@push('js')
<script>
document.querySelectorAll('.review-rating .rates').forEach(function(rates){
 const input=rates.parentElement.querySelector('input.review_stats');
 function setRating(star){const value=star.dataset.rating;input.value=value;rates.querySelectorAll('i').forEach(function(icon){const active=Number(icon.dataset.rating)<=Number(value);icon.classList.toggle('fa-star',active);icon.classList.toggle('fa-star-o',!active);icon.classList.toggle('grey',!active)});}
 rates.querySelectorAll('i').forEach(function(star){star.addEventListener('click',function(){setRating(star)});star.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();setRating(star)}})});
});
</script>
@endpush

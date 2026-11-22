@foreach($queryHiddenValues as $queryKey => $queryValue)
    @if(is_scalar($queryValue))
        <input type="hidden" name="{{ $queryKey }}" value="{{ $queryValue }}">
    @elseif(is_array($queryValue))
        @foreach($queryValue as $queryIndex => $queryItem)
            @if(is_scalar($queryItem))<input type="hidden" name="{{ $queryKey }}[{{ $queryIndex }}]" value="{{ $queryItem }}">@endif
        @endforeach
    @endif
@endforeach

<div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Language') }}">
    @foreach(\App\Models\User::LANGUAGES as $code => $name)
        <form method="POST" action="{{ route('owner.language', $code) }}">
            @csrf
            <button type="submit" lang="{{ $code }}" title="{{ $name }}" @if(app()->getLocale() === $code) aria-current="true" @endif
                    class="btn btn-sm {{ app()->getLocale() === $code ? 'btn-primary' : 'btn-outline-secondary' }} {{ $loop->first ? 'rounded-end-0' : 'rounded-start-0' }}">{{ strtoupper($code) }}</button>
        </form>
    @endforeach
</div>

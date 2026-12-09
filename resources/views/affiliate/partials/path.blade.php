{{--
    The three steps of Earn with us: sign up, join a programme, earn.
    $current is the step the reader is on (1 to 3); earlier steps show as done.
    $actions puts the sign-up button and the programmes link inside the steps,
    which only the public page wants.
--}}
@php
    $current ??= 1;
    $actions ??= false;
    $compact ??= false;
    $digits = app()->getLocale() === 'bn' ? ['১', '২', '৩'] : ['1', '2', '3'];
@endphp

<ol @class(['earn-path', 'earn-path--compact' => $compact]) aria-label="{{ __('affiliate.steps.label') }}">
    @foreach (['signup', 'programme', 'earn'] as $index => $key)
        @php
            $number = $index + 1;
            $state = $number < $current ? 'done' : ($number === $current ? 'current' : 'next');
        @endphp
        <li class="earn-step earn-step--{{ $state }}" @if ($state === 'current') aria-current="step" @endif>
            <span class="earn-step__num" aria-hidden="true">
                @if ($state === 'done')
                    <x-ui-icon name="check" width="20" height="20" />
                @else
                    {{ $digits[$index] }}
                @endif
            </span>
            <div class="earn-step__body">
                <h3 class="earn-step__title">
                    {{ __("affiliate.steps.$key.title") }}
                    @if ($state === 'done')<span class="visually-hidden">({{ __('affiliate.steps.done') }})</span>@endif
                </h3>
                @unless ($compact)
                    <p class="earn-step__text">{{ __("affiliate.steps.$key.body") }}</p>
                @endunless
                @if ($actions && $key === 'signup')
                    <a class="earn-btn earn-step__action" href="{{ route('affiliate.join') }}">{{ __('affiliate.steps.signup.action') }}</a>
                @elseif ($actions && $key === 'programme')
                    <a class="earn-link earn-step__action" href="#programmes">{{ __('affiliate.steps.programme.action') }}</a>
                @endif
            </div>
        </li>
    @endforeach
</ol>

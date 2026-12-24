{{-- Cart > Address & payment > Confirmation, one small lamp each: lit up to the current step.
     Needs frontend.poojas._temple-art on the page. $current: 1-3; $first / $firstUrl: name and link of step 1. --}}
<ol class="sc-steps list-unstyled d-flex text-center mb-0 small" aria-label="Checkout progress">
    @foreach ([$first ?? 'Cart', 'Address & payment', 'Confirmation'] as $step)
        <li @class(['col-4 position-relative px-1 lh-sm', 'is-lit' => $loop->iteration <= $current]) @if ($loop->iteration === $current) aria-current="step" @endif>
            <span class="sc-lamp position-relative d-inline-block" aria-hidden="true">
                <svg class="position-absolute top-0 start-0 w-100 h-100"><use href="#tsBowl"/></svg>
                @if ($loop->iteration <= $current)
                    <span class="ts-flame position-absolute top-0 start-0 w-100 h-100"><svg class="w-100 h-100 d-block"><use href="#tsFlame"/></svg></span>
                @endif
            </span>
            <span class="d-block">
                @if ($loop->first && ! empty($firstUrl))<a href="{{ $firstUrl }}" class="sc-step-link stretched-link">{{ $step }}</a>@else{{ $step }}@endif
            </span>
        </li>
    @endforeach
</ol>

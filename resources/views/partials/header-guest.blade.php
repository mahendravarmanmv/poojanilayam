{{-- Login and Register for visitors. Register asks: devotee or priest? --}}
<a href="{{ route('auth.login') }}" class="btn pg-account-btn rounded-pill fw-semibold px-3 py-2 text-nowrap">Login</a>
<div class="dropdown">
    <button type="button" class="btn pg-login-btn border-0 rounded-pill fw-semibold px-3 py-2 text-nowrap position-relative overflow-hidden dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Register</button>
    <ul class="dropdown-menu dropdown-menu-end border-0 rounded-4 p-2 mt-3 pg-dropdown">
        @foreach ([
            ['auth.register', 'bi-person-heart', 'saffron', 'I am a devotee', 'Book poojas and priests'],
            ['priest.join', 'bi-person-badge', 'maroon', 'I am a priest', 'Join and get bookings'],
        ] as [$guestRoute, $guestIcon, $guestTone, $guestName, $guestHint])
            <li>
                <a class="dropdown-item pg-dd-item pg-tone-{{ $guestTone }} d-flex align-items-center gap-3 rounded-3 px-2 py-2" href="{{ route($guestRoute) }}">
                    <span class="pg-dd-gem rounded-3 d-inline-flex align-items-center justify-content-center flex-shrink-0"><i class="bi {{ $guestIcon }}" aria-hidden="true"></i></span>
                    <span class="flex-grow-1 lh-sm">
                        <span class="d-block fw-semibold">{{ $guestName }}</span>
                        <span class="d-block small pg-dd-hint">{{ $guestHint }}</span>
                    </span>
                    <i class="bi bi-chevron-right pg-dd-chevron" aria-hidden="true"></i>
                </a>
            </li>
        @endforeach
    </ul>
</div>

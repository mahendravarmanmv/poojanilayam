{{--
    "Continue with Google" button + "or" divider for the login and register pages.
    Pass $from ('login' or 'register'): failures come back to that page. Shown only when Google keys are in .env.
    Follows Google's sign-in branding: white button, grey #747775 outline, standard four-colour "G", Google's wording.
    Styles: .pg-google-* in resources/css/auth.css.
--}}
@if (\App\Support\GoogleSignIn::enabled())
    <a href="{{ route('auth.google.redirect', ['from' => $from]) }}" rel="nofollow"
       class="pg-google-btn btn btn-lg w-100 rounded-pill d-flex align-items-center justify-content-center gap-3">
        <svg class="pg-google-logo flex-shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
            <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
        </svg>
        <span class="pg-google-text">{{ $from === 'register' ? 'Sign up with Google' : 'Continue with Google' }}</span>
    </a>

    <div class="d-flex align-items-center gap-3 {{ $from === 'register' ? 'my-2' : 'my-4' }}" role="separator">
        <span class="pg-google-rule flex-grow-1"></span>
        <span class="pg-auth-eyebrow text-uppercase fw-semibold small text-nowrap">or</span>
        <span class="pg-google-rule pg-google-rule--end flex-grow-1"></span>
    </div>
@endif

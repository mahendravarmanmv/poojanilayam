{{-- Invitation for priests, shown on the home page and the Priests page. Opens /join-as-priest. --}}
<div class="pj-invite position-relative overflow-hidden rounded-4 px-3 px-sm-4 px-lg-5 pt-4 pb-0">
    <div class="row align-items-center g-3">
        <div class="col-md-8 pb-md-4">
            <span class="pg-kicker">For priests</span>
            <h2 class="font-serif h2 mb-2 pj-ink">Are you a priest? Join Pooja&nbsp;Go</h2>
            <p class="pj-ink opacity-75 mb-3">Register free and let devotees find and book you for their poojas.</p>
            <a href="{{ route('priest.join') }}" class="btn pg-btn-maroon rounded-pill px-4">
                Join as a Priest <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </a>
        </div>
        <div class="col-md-4 text-center">
            <img src="{{ asset('images/menu/priests-havan.webp') }}" width="300" height="261" class="pj-invite-art img-fluid" alt="" loading="lazy">
        </div>
    </div>
</div>

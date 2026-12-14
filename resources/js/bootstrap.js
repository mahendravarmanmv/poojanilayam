import * as bootstrapModule from 'bootstrap/dist/js/bootstrap.bundle.min.js';

// Some page scripts (wishlist, support tickets) call `new bootstrap.Modal(...)`;
// expose the bundled Bootstrap once so they work without a second copy.
const bootstrap = bootstrapModule.default ?? bootstrapModule;

if (!window.bootstrap) {
    window.bootstrap = bootstrap;
}

{{--
    Head untuk halaman privat (panel admin, login/daftar, halaman error):
    meta SEO lengkap dari partials.seo, tetapi selalu noindex, nofollow.
    Halaman publik memakai partials.seo langsung lewat frontend.layout.
--}}
@include('partials.seo', ['noindex' => true])

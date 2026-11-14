@extends('frontend.layouts.main')

@section('content')

    {{-- Homepage-only trust & certificate bar (previously in the shared layout;
         inner pages must start at <main> so their content stays above the fold). --}}
    @include('frontend.partials.trust-bar')

    {{-- 1. Hero Banner Slider & Floating KPI Widget --}}
    @include('frontend.home.partials.hero')

    {{-- 2. Visual Drone 4K & Site Monitoring Showcase --}}
    @include('frontend.home.partials.video-showcase')

    {{-- 3. Evidence-based Metrics & Capacity Report --}}
    @include('frontend.home.partials.evidence-metrics')

    {{-- 4. Featured Portfolio Projects & Filters --}}
    @include('frontend.home.partials.featured-projects')

    {{-- 5. ISO, HSE & ESG Certifications / Military Medals --}}
    @include('frontend.home.partials.compliance-iso')

    {{-- 6. Member Subsidiaries & Branch Directory --}}
    @include('frontend.home.partials.subsidiaries')

    {{-- 7. Latest News & Defense Activities --}}
    @include('frontend.home.partials.news')

    {{-- 8. Careers Recruitment & Talent Acquisition Banner --}}
    @include('frontend.home.partials.careers')

    {{-- 9. Contact Info & Interactive Quick Form --}}
    @include('frontend.home.partials.contact')

@endsection

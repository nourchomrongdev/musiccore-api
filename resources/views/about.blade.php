@extends('layouts.app')

@section('body')
    <main class="min-h-screen bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 text-white py-12">
        <div class="mx-auto max-w-6xl px-6">
            <header class="mb-10 rounded-3xl border border-white/10 bg-white/10 p-8 shadow-2xl backdrop-blur-xl">
                <p class="text-sm uppercase tracking-[0.3em] text-cyan-200/80">About Us</p>
                <h1 class="mt-4 text-5xl font-extrabold tracking-tight text-white">{{ $pageTitle ?? 'About Our Music Platform' }}</h1>
                @if(!empty($pageSubtitle))
                    <p class="mt-4 max-w-3xl text-lg leading-8 text-slate-200/90">{{ $pageSubtitle }}</p>
                @endif
            </header>

            @if(count($sections) > 0)
                @foreach($sections as $section)
                    <section class="mb-8 rounded-3xl border border-white/10 bg-white/10 p-10 shadow-2xl backdrop-blur-xl">
                        <h2 class="text-3xl font-bold text-white mb-3">{{ $section['title'] }}</h2>
                        @if(!empty($section['subtitle']))
                            <p class="text-lg text-slate-300 mb-6">{{ $section['subtitle'] }}</p>
                        @endif
                        @if(!empty($section['subtitle_content']))
                            <div class="prose prose-invert text-lg leading-8 mb-6">
                                {!! nl2br(e($section['subtitle_content'])) !!}
                            </div>
                        @endif
                        <div class="prose prose-invert text-lg leading-8">
                            {!! nl2br(e($section['content'])) !!}
                        </div>
                    </section>
                @endforeach
            @else
                <section class="rounded-3xl border border-white/10 bg-white/10 p-10 shadow-2xl backdrop-blur-xl">
                    <p class="text-lg leading-8 text-slate-200">About Us content has not been configured yet. Please update the About Us settings in the admin panel.</p>
                </section>
            @endif
        </div>
    </main>
@endsection

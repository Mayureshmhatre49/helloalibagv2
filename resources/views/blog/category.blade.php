@extends('layouts.app')

@section('title', $category->name . ' — Alibaug Blog')
@section('meta_description', $category->name . ' on the Hello Alibaug blog: local guides, tips and practical advice for visiting, staying in or settling in Alibaug.')
@section('canonical', \App\Services\SeoService::canonicalUrl(route('blog.category', $category->slug)))
{{-- A page with one or two posts adds nothing the posts don't; same rule as the blog sitemap. --}}
@if($posts->total() < \App\Http\Controllers\BlogController::MIN_INDEXABLE_POSTS)
    @section('robots', 'noindex, follow')
@endif

@section('jsonld')
@include('partials.schema.breadcrumbs', ['crumbs' => [
    ['label' => 'Home', 'url' => route('home')],
    ['label' => 'Blog', 'url' => route('blog.index')],
    ['label' => $category->name, 'url' => route('blog.category', $category->slug)],
]])
@include('partials.schema.collection', [
    'name' => $category->name . ' — Alibaug Blog',
    'description' => html_entity_decode(trim($__env->yieldContent('meta_description')), ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    'url' => route('blog.category', $category->slug),
    'items' => $posts->map(fn ($p) => ['name' => $p->title, 'url' => route('blog.show', $p->slug)])->all(),
])
@endsection

@section('content')
<main class="bg-slate-50 min-h-screen pb-20 pt-32 sm:pt-40">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-7xl">
        
        <!-- Breadcrumbs & Header -->
        <div class="mb-12 text-center">
            <nav class="flex justify-center text-sm text-slate-500 mb-6" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-3">
                    <li class="inline-flex items-center">
                        <a href="{{ route('home') }}" class="hover:text-primary transition-colors">Home</a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <span class="material-symbols-outlined text-[16px] mx-1">chevron_right</span>
                            <a href="{{ route('blog.index') }}" class="hover:text-primary transition-colors">Blog</a>
                        </div>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <span class="material-symbols-outlined text-[16px] mx-1">chevron_right</span>
                            <span class="text-charcoal font-semibold">{{ $category->name }}</span>
                        </div>
                    </li>
                </ol>
            </nav>
            <h1 class="font-display font-light text-4xl lg:text-5xl text-charcoal mb-4">{{ $category->name }}</h1>
            <p class="text-slate-500 max-w-2xl mx-auto">Showing latest articles and curated insights filed under {{ $category->name }}.</p>
        </div>

        <!-- Grid of Posts -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8 mt-12">
            @forelse($posts as $post)
                <a href="{{ route('blog.show', $post->slug) }}" class="bg-white rounded-3xl overflow-hidden group border border-slate-100 hover:shadow-xl hover:shadow-black/5 transition-all duration-300 flex flex-col h-full hover:-translate-y-1">
                    <div class="aspect-[4/3] relative overflow-hidden">
                        <img src="{{ $post->getFeaturedImageUrl() }}" alt="{{ $post->featured_image_alt ?: $post->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    </div>
                    <div class="p-6 flex flex-col flex-1">
                        <h2 class="font-display text-xl font-bold text-charcoal leading-snug mb-3 group-hover:text-primary transition-colors line-clamp-2">{{ $post->title }}</h2>
                        <p class="text-sm text-slate-600 line-clamp-2 mb-6 flex-1">{{ $post->excerpt ?? Str::limit(strip_tags($post->content), 100) }}</p>
                        <div class="flex items-center justify-between border-t border-slate-100 pt-4 mt-auto">
                            <span class="text-xs font-semibold text-slate-500">{{ $post->published_at->format('M d, Y') }}</span>
                            <span class="text-xs font-bold text-primary flex items-center gap-1">{{ $post->reading_time }} min read <span class="material-symbols-outlined text-[14px]">arrow_forward</span></span>
                        </div>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-20 text-center">
                    <div class="w-20 h-20 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <span class="material-symbols-outlined text-4xl text-slate-400">category</span>
                    </div>
                    <h2 class="text-xl font-bold text-charcoal mb-2">No articles found</h2>
                    <p class="text-slate-500">There are currently no published articles in this category.</p>
                </div>
            @endforelse
        </div>

        @if($posts->hasPages())
            <div class="mt-16 flex justify-center">
                {{ $posts->links() }}
            </div>
        @endif
    </div>
</main>
@endsection

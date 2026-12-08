<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SitemapController extends Controller
{
    public function blog()
    {
        $posts = \App\Models\BlogPost::where('status', 'published')
                    ->where('is_indexable', true)
                    ->orderBy('published_at', 'desc')
                    ->get();

        // Only the category and tag pages that are indexable themselves.
        $enough = fn ($query) => $query->whereHas('posts', fn ($q) => $q->where('status', 'published'), '>=', BlogController::MIN_INDEXABLE_POSTS)->get();
        $archives = $enough(\App\Models\BlogCategory::query())->map(fn ($c) => route('blog.category', $c->slug))
            ->concat($enough(\App\Models\BlogTag::query())->map(fn ($t) => route('blog.tag', $t->slug)));

        return response()->view('blog.sitemap', compact('posts', 'archives'))
                         ->header('Content-Type', 'text/xml');
    }
}

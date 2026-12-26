<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Support\Blog;
use App\Support\Seo;

/** Публичный блог: список статей (новые первыми), раздел или категория, статья. */
class BlogController extends Controller
{
    public function index()
    {
        abort_unless(Blog::hasPosts() || auth()->user()?->isAdmin(), 404);

        Seo::set(['title_full' => 'Блог — статьи о работе, поиске сотрудников и услугах', 'description' => 'Статьи о поиске работы, зарплатах, найме сотрудников и выборе исполнителей: советы, разборы и обзоры по городам.']);

        return view('blog.index', ['posts' => BlogPost::published()->with('category')->orderByDesc('published_at')->paginate(24),
            'categories' => $this->categories(), 'current' => null]);
    }

    public function category(BlogCategory $category)
    {
        $posts = BlogPost::published()->with('category')->whereIn('blog_category_id', $category->treeIds())->orderByDesc('published_at')->paginate(24);
        abort_if($posts->total() === 0 && ! auth()->user()?->isAdmin(), 404);

        Seo::set(['title_full' => $category->name.' — статьи блога', 'description' => 'Статьи раздела «'.$category->name.'»: советы и разборы о работе и услугах.']);

        return view('blog.index', ['posts' => $posts, 'categories' => $this->categories(), 'current' => $category]);
    }

    public function show(BlogPost $post)
    {
        $preview = $post->status !== 'published' || ! $post->published_at || $post->published_at->isFuture();
        abort_if($preview && ! auth()->user()?->isAdmin(), 404);

        return $this->render($post, $preview);
    }

    /**
     * Предпросмотр из админки: любая статья (и черновик) по id, на домене админки — там, где администратор вошёл.
     * Публичный /blog/{адрес} на домене админки уводит на основной сайт, где вход администратора не действует.
     */
    public function preview(string $id)
    {
        $post = BlogPost::findOrFail($id);
        $preview = $post->status !== 'published' || ! $post->published_at || $post->published_at->isFuture();

        return $this->render($post, $preview, true);
    }

    private function render(BlogPost $post, bool $preview, bool $fromAdmin = false)
    {
        if ($fromAdmin) {
            Seo::set(['noindex' => true]);
        }

        if (! $fromAdmin && ! $preview && ! auth()->user()?->isAdmin() && ! session()->has('bv.'.$post->id)
            && \App\Support\UserAgent::classify(request())['kind'] === 'human') {
            session()->put('bv.'.$post->id, true);
            BlogPost::whereKey($post->id)->increment('views_count');
        }

        $post->loadMissing('category.parent', 'author');
        $base = Seo::base();
        $url = $base.'/blog/'.$post->slug;

        Seo::set([
            'title_full' => $post->meta_title ?: $post->title,
            'description' => $post->meta_description ?: $post->excerpt(200),
            'keywords' => $post->meta_keywords,
            'og_type' => 'article',
            'image' => $post->coverUrl(),
            'noindex' => $preview || $fromAdmin,
        ]);
        Seo::addJsonLd(array_filter(['@type' => 'Article', 'headline' => mb_substr($post->title, 0, 110), 'description' => $post->meta_description ?: $post->excerpt(200),
            'image' => $post->coverUrl(), 'datePublished' => $post->published_at?->toAtomString(), 'dateModified' => $post->updated_at?->toAtomString(),
            'mainEntityOfPage' => $url, 'author' => ['@type' => 'Organization', 'name' => config('app.name')],
            'publisher' => ['@type' => 'Organization', 'name' => config('app.name')]]));

        $crumbs = [['Блог', $base.'/blog']];
        if ($post->category?->parent) {
            $crumbs[] = [$post->category->parent->name, $base.'/blog/razdel/'.$post->category->parent->slug];
        }
        if ($post->category) {
            $crumbs[] = [$post->category->name, $base.'/blog/razdel/'.$post->category->slug];
        }
        Seo::addJsonLd(['@type' => 'BreadcrumbList', 'itemListElement' => collect([...$crumbs, [$post->title, $url]])
            ->values()->map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1]])->all()]);

        // «Читайте также»: из той же категории, затем свежие
        $related = BlogPost::published()->where('id', '!=', $post->id)
            ->when($post->blog_category_id, fn ($q) => $q->orderByRaw('case when blog_category_id = ? then 0 else 1 end', [$post->blog_category_id]))
            ->orderByDesc('published_at')->limit(3)->get();

        $city = \App\Support\VisitorCity::get();
        $body = \App\Support\VisitorCity::fill(\App\Support\ArticleHtml::clean($post->body), $city);

        return view('blog.show', ['body' => $body, 'post' => $post, 'preview' => $preview, 'fromAdmin' => $fromAdmin, 'target' => Blog::target(\App\Support\VisitorCity::path($post->target_path, $city)), 'related' => $related]);
    }

    /** Разделы и категории, в которых есть опубликованные статьи (по мере их появления). */
    private function categories()
    {
        $used = BlogPost::published()->whereNotNull('blog_category_id')->distinct()->pluck('blog_category_id')->all();
        if (! $used) {
            return collect();
        }
        $cats = BlogCategory::whereIn('id', $used)->get(['id', 'parent_id']);
        $ids = array_unique([...$cats->pluck('id')->all(), ...$cats->pluck('parent_id')->filter()->all()]);

        return BlogCategory::whereIn('id', $ids)->orderByRaw('parent_id is not null')->orderBy('sort')->orderBy('name')->get();
    }
}

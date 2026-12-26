<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AdminAuditLog;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Services\ExecutorPhotoService;
use App\Support\ArticleHtml;
use App\Support\Blog as BlogSupport;
use App\Support\CityName;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Блог: статьи (черновик / опубликована) и разделы с категориями. */
#[Title('Блог')]
class Blog extends Component
{
    use RequiresAdmin, Flashes, WithFileUploads, \App\Livewire\Concerns\UsesPager;

    #[Url]
    public string $tab = 'posts';

    /** id статьи в редакторе, 'new' — новая, null — список */
    public ?string $editId = null;

    public string $title = '';
    public string $slug = '';
    public bool $slugTouched = false;
    public string $categoryId = '';
    public string $body = '';
    public string $targetPath = '';
    public string $metaTitle = '';
    public string $metaDescription = '';
    public string $metaKeywords = '';
    public string $coverBand = '#000000';
    public int $coverBandOpacity = 55;
    public string $coverTitleColor = '#ffffff';
    public $cover = null;
    public bool $removeCover = false;

    // Разделы и категории
    public string $catName = '';
    public string $catParent = '';
    public ?string $catEditId = null;
    public string $catEditName = '';

    public function create(): void
    {
        $this->resetForm();
        $this->editId = 'new';
    }

    public function edit(string $id): void
    {
        $p = BlogPost::findOrFail($id);
        $this->resetForm();
        $this->editId = $p->id;
        $this->fill([
            'title' => $p->title, 'slug' => $p->slug, 'slugTouched' => true, 'categoryId' => (string) $p->blog_category_id,
            'body' => (string) $p->body, 'targetPath' => (string) $p->target_path, 'metaTitle' => (string) $p->meta_title,
            'metaDescription' => (string) $p->meta_description, 'metaKeywords' => (string) $p->meta_keywords,
            'coverBand' => $p->cover_band, 'coverBandOpacity' => (int) $p->cover_band_opacity, 'coverTitleColor' => $p->cover_title_color,
        ]);
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->reset(['editId', 'title', 'slug', 'slugTouched', 'categoryId', 'body', 'targetPath', 'metaTitle', 'metaDescription', 'metaKeywords', 'cover', 'removeCover']);
        $this->coverBand = '#000000';
        $this->coverBandOpacity = 55;
        $this->coverTitleColor = '#ffffff';
        $this->resetErrorBag();
    }

    /** Адрес из названия, пока его не правили вручную */
    public function updatedTitle(): void
    {
        if (! $this->slugTouched) {
            $this->slug = mb_substr(CityName::slug($this->title), 0, 120);
        }
    }

    public function updatedSlug(): void
    {
        $this->slugTouched = true;
        $this->slug = mb_substr(CityName::slug($this->slug), 0, 120);
    }

    /** $publish: true — опубликовать, false — черновик, null — сохранить как есть */
    public function save(?bool $publish = null): void
    {
        $photos = app(ExecutorPhotoService::class);
        $this->slug = mb_substr(CityName::slug($this->slug ?: $this->title), 0, 120);
        $this->targetPath = trim($this->targetPath);
        $id = $this->editId === 'new' ? null : $this->editId;

        $this->validate([
            'title' => 'required|string|min:5|max:200',
            'slug' => ['required', 'string', 'max:120', 'not_in:razdel', Rule::unique('blog_posts', 'slug')->ignore($id)],
            'categoryId' => 'nullable|ulid|exists:blog_categories,id',
            'body' => 'required|string|min:50',
            'targetPath' => 'nullable|string|max:200',
            'metaTitle' => 'nullable|string|max:200',
            'metaDescription' => 'nullable|string|max:300',
            'metaKeywords' => 'nullable|string|max:300',
            'coverBand' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'coverTitleColor' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'coverBandOpacity' => 'required|integer|min:0|max:95',
            'cover' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
        ], ['slug.unique' => 'Такой адрес уже есть у другой статьи.', 'cover.mimes' => 'Обложка: JPG, PNG или WebP.', 'cover.max' => 'Файл не больше 8 МБ.'],
            ['title' => 'заголовок', 'slug' => 'адрес', 'body' => 'текст статьи', 'targetPath' => 'связанная страница', 'categoryId' => 'категория']);

        if (! BlogSupport::validTarget($this->targetPath)) {
            $this->addError('targetPath', 'Выберите страницу из списка: /rabota/город, /uslugi/город, /vacancies, /services или /requests.');

            return;
        }

        $post = $id ? BlogPost::findOrFail($id) : new BlogPost(['author_id' => auth()->id(), 'status' => 'draft']);
        $disk = config('slonj.media.disk');

        if ($this->cover) {
            try {
                $path = $photos->storeScaled($this->cover->getRealPath(), $disk, 'blog', 1920, 'public');
            } catch (\DomainException $e) {
                $this->addError('cover', $e->getMessage());

                return;
            }
            if ($post->cover_path) {
                Storage::disk($disk)->delete($post->cover_path);
            }
            $post->cover_path = $path;
        } elseif ($this->removeCover && $post->cover_path) {
            Storage::disk($disk)->delete($post->cover_path);
            $post->cover_path = null;
        }

        $post->fill([
            'title' => trim($this->title), 'slug' => $this->slug, 'blog_category_id' => $this->categoryId ?: null,
            'body' => ArticleHtml::clean($this->body), 'target_path' => $this->targetPath ?: null,
            'meta_title' => trim($this->metaTitle) ?: null, 'meta_description' => trim($this->metaDescription) ?: null, 'meta_keywords' => trim($this->metaKeywords) ?: null,
            'cover_band' => strtolower($this->coverBand), 'cover_band_opacity' => $this->coverBandOpacity, 'cover_title_color' => strtolower($this->coverTitleColor),
        ]);

        if ($publish === true) {
            $post->status = 'published';
            $post->published_at ??= now();
        } elseif ($publish === false) {
            $post->status = 'draft';
        }

        $post->save();
        BlogSupport::flush();
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'blog.save', 'subject_type' => 'BlogPost', 'subject_id' => $post->id, 'details' => ['status' => $post->status]]);

        $this->resetForm();
        if ($post->status === 'published') {
            $this->ok('Статья опубликована: /blog/'.$post->slug);
            return;
        }
        // Черновик: редактор остаётся открытым — можно сразу открыть предпросмотр и продолжить правку
        $this->edit($post->id);
        $this->ok('Черновик сохранён. Как статья будет выглядеть — кнопка «Предпросмотр».');
    }

    public function setStatus(string $id, string $status): void
    {
        $p = BlogPost::findOrFail($id);
        $p->status = $status === 'published' ? 'published' : 'draft';
        if ($p->status === 'published') {
            $p->published_at ??= now();
        }
        $p->save();
        BlogSupport::flush();
        $this->ok($p->status === 'published' ? 'Опубликована.' : 'Снята с публикации.');
    }

    public function delete(string $id): void
    {
        $p = BlogPost::findOrFail($id);
        if ($p->cover_path) {
            Storage::disk(config('slonj.media.disk'))->delete($p->cover_path);
        }
        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'blog.delete', 'subject_type' => 'BlogPost', 'subject_id' => $p->id, 'details' => ['title' => $p->title]]);
        $p->delete();
        BlogSupport::flush();
        $this->ok('Статья удалена.');
    }

    // ── Разделы и категории ──

    public function addCategory(): void
    {
        $this->validate(['catName' => 'required|string|min:2|max:120', 'catParent' => 'nullable|ulid|exists:blog_categories,id'], [], ['catName' => 'название']);
        BlogCategory::create(['name' => trim($this->catName), 'parent_id' => $this->catParent ?: null, 'slug' => $this->catSlug($this->catName)]);
        $this->reset(['catName', 'catParent']);
        $this->ok('Добавлено.');
    }

    public function editCategory(string $id): void
    {
        $this->catEditId = $id;
        $this->catEditName = (string) BlogCategory::findOrFail($id)->name;
    }

    public function saveCategory(): void
    {
        $this->validate(['catEditName' => 'required|string|min:2|max:120'], [], ['catEditName' => 'название']);
        BlogCategory::whereKey($this->catEditId)->update(['name' => trim($this->catEditName)]); // адрес не меняется: ссылки уже могут быть в поиске
        $this->catEditId = null;
        $this->ok('Сохранено.');
    }

    public function deleteCategory(string $id): void
    {
        $c = BlogCategory::findOrFail($id);
        if (BlogPost::whereIn('blog_category_id', $c->treeIds())->exists()) {
            $this->fail('В этом разделе или категории есть статьи. Сначала перенесите их в другую категорию.');

            return;
        }
        BlogCategory::whereIn('id', $c->treeIds())->delete(); // раздел вместе с его категориями
        BlogSupport::flush();
        $this->ok('Удалено.');
    }

    private function catSlug(string $name): string
    {
        $base = mb_substr(CityName::slug($name), 0, 120);
        $slug = $base;
        for ($n = 2; BlogCategory::where('slug', $slug)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    public function render()
    {
        $editing = $this->editId && $this->editId !== 'new' ? BlogPost::find($this->editId) : null;

        return view('livewire.admin.blog', [
            'posts' => BlogPost::with('category')->orderByRaw("status = 'published'")->orderByDesc('published_at')->orderByDesc('created_at')->paginate(20),
            'sections' => BlogCategory::whereNull('parent_id')->with('children')->orderBy('sort')->orderBy('name')->get(),
            'targets' => $this->editId ? BlogSupport::targetOptions() : [],
            'editing' => $editing,
            'coverPreview' => $this->cover ? \App\Support\Uploads::preview($this->cover) : $editing?->coverUrl(),
        ]);
    }
}

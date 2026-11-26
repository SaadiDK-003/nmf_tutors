<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBlogPostRequest;
use App\Http\Requests\Admin\UpdateBlogPostRequest;
use App\Models\BlogPost;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class BlogPostController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cms/BlogPosts', [
            'posts' => BlogPost::query()
                ->with('author:id,name')
                ->orderByDesc('updated_at')
                ->get(),
        ]);
    }

    public function store(StoreBlogPostRequest $request): RedirectResponse
    {
        $data = $this->payload($request->validated(), $request->input('status'));
        $data['author_id'] = $request->user()->id;

        BlogPost::query()->create($data);

        return redirect()
            ->route('admin.cms.blog.index')
            ->with('success', 'Blog post created.');
    }

    public function update(UpdateBlogPostRequest $request, BlogPost $blogPost): RedirectResponse
    {
        $blogPost->update($this->payload($request->validated(), $request->input('status')));

        return redirect()
            ->route('admin.cms.blog.index')
            ->with('success', 'Blog post updated.');
    }

    public function destroy(BlogPost $blogPost): RedirectResponse
    {
        abort_unless(auth()->user()?->canManageCms(), 403);

        $blogPost->delete();

        return redirect()
            ->route('admin.cms.blog.index')
            ->with('success', 'Blog post deleted.');
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payload(array $data, ?string $status): array
    {
        $data['slug'] = Str::slug($data['slug']);
        $data['status'] = $status === 'published' ? 'published' : 'draft';

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }

        if ($data['status'] === 'draft') {
            $data['published_at'] = $data['published_at'] ?? null;
        }

        return $data;
    }
}

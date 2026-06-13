<?php

declare(strict_types=1);

namespace App\Services\Blog;

use App\Models\Blog;
use App\Models\BlogContent;
use App\Models\BlogContentImage;
use App\Repositories\Blog\BlogRepositoryInterface;
use App\Support\ImageHelper;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BlogService implements BlogServiceInterface
{
    public function __construct(
        private BlogRepositoryInterface $blogRepository
    ) {}

    public function getAll(Request $request)
    {
        return $this->blogRepository->getAll($request);
    }

    public function findById(int|string $id): ?Blog
    {
        return $this->blogRepository->findById($id);
    }

    public function create(Request $request): Blog
    {
        $data = $request->validated();

        return DB::transaction(function () use ($request, $data) {
            $thumbnailName = null;
            if ($request->filled('main_image_data')) {
                $thumbnailName = ImageHelper::saveBase64Image($request->input('main_image_data'), 'blogs');
            } elseif ($request->hasFile('thumbnail')) {
                $thumbnailName = basename($request->file('thumbnail')->store('blogs', 'public'));
            }

            $blog = $this->blogRepository->create([
                'title' => $data['title'],
                'thumbnail' => $thumbnailName,
            ]);

            $this->syncSections($blog, $request);

            return $this->blogRepository->findById($blog->id);
        });
    }

    public function update(int|string $id, Request $request): Blog
    {
        $blog = $this->blogRepository->findById($id);
        if (! $blog) {
            throw new ModelNotFoundException('Blog not found');
        }

        $data = $request->validated();

        return DB::transaction(function () use ($request, $data, $blog) {
            $thumbnailName = $blog->thumbnail;
            if ($request->filled('main_image_data')) {
                if ($blog->thumbnail) {
                    Storage::disk('public')->delete('blogs/' . $blog->thumbnail);
                }
                $thumbnailName = ImageHelper::saveBase64Image($request->input('main_image_data'), 'blogs');
            } elseif ($request->hasFile('thumbnail')) {
                if ($blog->thumbnail) {
                    Storage::disk('public')->delete('blogs/' . $blog->thumbnail);
                }
                $thumbnailName = basename($request->file('thumbnail')->store('blogs', 'public'));
            }

            $this->blogRepository->update($blog, [
                'title' => $data['title'],
                'thumbnail' => $thumbnailName,
            ]);

            $this->removeSections($request);
            $this->removeSectionImages($request);
            $this->syncSections($blog->fresh(), $request);

            return $this->blogRepository->findById($blog->id);
        });
    }

    public function delete(int|string $id): bool
    {
        $blog = $this->blogRepository->findById($id);
        if (! $blog) {
            return false;
        }

        if ($blog->thumbnail) {
            Storage::disk('public')->delete('blogs/' . $blog->thumbnail);
        }

        foreach ($blog->contents as $content) {
            foreach ($content->images as $img) {
                Storage::disk('public')->delete($img->image_path);
            }
        }

        return $this->blogRepository->delete($id);
    }

    private function syncSections(Blog $blog, Request $request): void
    {
        $titles = $request->input('section_titles', []);
        $contentTexts = $request->input('section_contents', []);
        $sectionIds = $request->input('section_ids', []);
        $sectionImagesData = $request->input('section_images_data', []);

        foreach ($titles as $i => $heading) {
            $sectionId = $sectionIds[$i] ?? null;
            $section = null;

            if ($sectionId) {
                $section = BlogContent::find($sectionId);
                if ($section && (int) $section->blog_id === (int) $blog->id) {
                    $section->update([
                        'heading' => $heading,
                        'content' => $contentTexts[$i] ?? '',
                        'order' => $i,
                    ]);
                }
            }

            if (! $section) {
                $section = BlogContent::create([
                    'blog_id' => $blog->id,
                    'heading' => $heading,
                    'content' => $contentTexts[$i] ?? '',
                    'order' => $i,
                ]);
            }

            if (isset($sectionImagesData[$i]) && is_array($sectionImagesData[$i])) {
                foreach ($sectionImagesData[$i] as $imgData) {
                    $imgName = ImageHelper::saveBase64Image($imgData, 'blog_sections');
                    if ($imgName) {
                        BlogContentImage::create([
                            'blog_content_id' => $section->id,
                            'image_path' => 'blog_sections/' . $imgName,
                        ]);
                    }
                }
            }
        }
    }

    private function removeSections(Request $request): void
    {
        $removedSections = $request->input('removed_sections', []);
        if ($removedSections === []) {
            return;
        }

        $sectionsToRemove = BlogContent::whereIn('id', $removedSections)->with('images')->get();
        foreach ($sectionsToRemove as $sec) {
            foreach ($sec->images as $img) {
                Storage::disk('public')->delete($img->image_path);
            }
            $sec->delete();
        }
    }

    private function removeSectionImages(Request $request): void
    {
        $removedImages = $request->input('removed_images', []);
        foreach ($removedImages as $imageIds) {
            foreach ((array) $imageIds as $imageId) {
                $img = BlogContentImage::find($imageId);
                if ($img) {
                    Storage::disk('public')->delete($img->image_path);
                    $img->delete();
                }
            }
        }
    }
}

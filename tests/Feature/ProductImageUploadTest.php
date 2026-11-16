<?php

use App\Support\ImageHelper;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('reads uploaded files instead of empty image input', function () {
    Storage::fake('public');

    $file = UploadedFile::fake()->image('phone.jpg', 600, 600);
    $request = Request::create('/products/1', 'POST', [
        'phone_model_id' => 1,
        'product_type' => 'new',
    ], files: [
        'image' => [$file],
    ]);

    expect($request->input('image'))->toBeNull()
        ->and(ImageHelper::requestHasImages($request))->toBeTrue();

    $resolved = ImageHelper::resolveRequestImages($request);
    expect($resolved)->toHaveCount(1)
        ->and($resolved[0])->toBeInstanceOf(UploadedFile::class);

    $stored = ImageHelper::processImageArray($resolved, 'products');
    expect($stored)->not->toBeNull()
        ->and($stored)->toHaveCount(1);

    Storage::disk('public')->assertExists('products/'.$stored[0]);
});

it('appends newly uploaded images to existing product photos', function () {
    Storage::fake('public');

    Storage::disk('public')->put('products/old.jpg', 'old');
    $file = UploadedFile::fake()->image('new.jpg', 400, 400);

    $merged = ImageHelper::mergeImageUpdates(
        ['old.jpg'],
        [$file],
        'products'
    );

    expect($merged)->toHaveCount(2)
        ->and($merged[0])->toBe('old.jpg');

    Storage::disk('public')->assertExists('products/old.jpg');
    Storage::disk('public')->assertExists('products/'.$merged[1]);
});

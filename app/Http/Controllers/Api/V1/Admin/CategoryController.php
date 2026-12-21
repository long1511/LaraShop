<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(Category::query()->withCount('products')->orderBy('name')->get());
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        return CategoryResource::make(Category::query()->create($request->validated()))->response()->setStatusCode(201);
    }

    public function update(CategoryRequest $request, Category $category): CategoryResource
    {
        $category->update($request->validated());

        return CategoryResource::make($category);
    }

    public function destroy(Category $category): Response
    {
        if ($category->products()->exists()) {
            throw new BusinessRuleException('Danh mục vẫn còn sản phẩm, hãy chuyển hoặc xóa sản phẩm trước.');
        }

        $category->delete();

        return response()->noContent();
    }
}

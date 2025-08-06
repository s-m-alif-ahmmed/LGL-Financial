<?php

namespace App\Http\Controllers\API\Blog;

use App\Http\Controllers\Controller;
use App\Models\BlogCategory;
use App\Traits\ApiResponse;

class BlogCategoryController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $categories = BlogCategory::published()->latest()->get();

        return $this->ok('Blog Category retrieved successfully', $categories);
    }

    public function show($id)
    {
        $data = BlogCategory::published()->where('id', $id)->first();
        if($data){
            return $this->ok('Blog Category retrieved successfully', $data);
        }else{
            return $this->error("Blog Category not found", 404);
        }
    }
}

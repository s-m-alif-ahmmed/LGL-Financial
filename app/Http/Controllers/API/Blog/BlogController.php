<?php

namespace App\Http\Controllers\API\Blog;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $blogs = Blog::published()->with('category')->latest()->get();

        return $this->ok('Blogs retrieved successfully', $blogs);
    }

    public function show($id)
    {
        $data = Blog::published()->where('id', $id)->with('category')->first();

        if($data){
            return $this->ok('Blog retrieved successfully', $data);
        }else{
            return $this->error("Blog not found", 404);
        }
    }

}

<?php

namespace App\Http\Controllers\API\Faq;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    use ApiResponse;
    public function index(Request $request)
    {
        $limit = 10;
        if($request->has('limit') && $request->limit > 0){
            $limit = $request->limit;
        }
        $faqs = Faq::published()->select('id', 'question', 'answer')->latest()->paginate($limit);

        return $this->pagination('Faq retrieved successfully', $faqs);
    }

    public function show($id)
    {
        $data = Faq::published()->where('id', $id)->first();
        if($data){
            return $this->ok('Faq retrieved successfully', $data);
        }else{
            return $this->error("Faq not found", 404);
        }
    }
}

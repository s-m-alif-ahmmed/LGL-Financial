<?php

namespace App\Http\Controllers\API\Icon;

use App\Http\Controllers\Controller;
use App\Models\AddAmount;
use App\Models\Icon;
use App\Traits\ApiResponse;

class IconController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $data = Icon::published()->get();

        if (!$data) {
            return $this->error("Data not found", 404);
        }

        return $this->ok('Data retrieved successfully', $data);
    }

    public function show($id)
    {
        $data = Icon::published()->find($id);

        if($data){
            return $this->ok('Data retrieved successfully', $data);
        }else{
            return $this->error("Data not found", 404);
        }
    }
}

<?php

namespace App\Http\Controllers\API\Goal;

use App\Http\Controllers\Controller;
use App\Models\Goal;
use App\Models\Withdraw;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class WithdrawController extends Controller
{
    use ApiResponse;

    public function index($goalId)
    {
        $user = auth()->user();
        $goal = Goal::published()->find($goalId);

        if (!$goal) {
            return $this->error("Data not found", 404);
        }

        $data = Withdraw::published()->where('goal_id', $goal->id)->where('user_id', $user->id)->latest()->get();

        return $this->ok('Data retrieved successfully', $data);
    }

    public function show($id)
    {
        $user = auth()->user();
        $data = Withdraw::published()->where('id', $id)->where('user_id', $user->id)->first();

        if($data){
            return $this->ok('Data retrieved successfully', $data);
        }else{
            return $this->error("Data not found", 404);
        }
    }

    public function store(Request $request)
    {
        $validator = $request->validate([
            'amount' => 'required|numeric|min:1',
            'goal_id' => 'required|exists:goals,id',
        ]);

        if (!$validator) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $user = auth()->user();
            $goalId = $request->goal_id;

            $goal = Goal::find($goalId);

            if (!$goal) {
                return $this->error("Data not found", 404);
            }
            $withdraw = new Withdraw();
            $withdraw->user_id = $user->id;
            $withdraw->goal_id = $goal->id;
            $withdraw->amount = $request->amount;
            $withdraw->save();

            return $this->ok('Withdraw created successfully', $withdraw);

        }catch (\Exception $exception){
            return $this->error($exception->getMessage(),404);
        }
    }
}

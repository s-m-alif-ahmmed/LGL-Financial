<?php

namespace App\Http\Controllers\API\Goal;

use App\Http\Controllers\Controller;
use App\Models\AddAmount;
use App\Models\Goal;
use App\Models\Withdraw;
use App\Notifications\GoalProgressNotification;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class AddAmountController extends Controller
{
    use ApiResponse;

    public function index($goalId)
    {
        $user = auth()->user();
        $goal = Goal::published()->find($goalId);

        if (!$goal) {
            return $this->error("Data not found", 404);
        }

        $data = AddAmount::published()->where('goal_id', $goal->id)->where('user_id', $user->id)->latest()->get();

        return $this->ok('Data retrieved successfully', $data);
    }

    public function show($id)
    {
        $user = auth()->user();
        $data = AddAmount::published()->where('id', $id)->where('user_id', $user->id)->first();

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
            $addAmount = new AddAmount();
            $addAmount->user_id = $user->id;
            $addAmount->goal_id = $goal->id;
            $addAmount->amount = $request->amount;
            $addAmount->save();


            $totalAdded = AddAmount::where('goal_id', $goal->id)->sum('amount');
            $totalWithdrawn = Withdraw::where('goal_id', $goal->id)->sum('amount');
            $netTotal = $totalAdded - $totalWithdrawn;

            $halfGoal = $goal->goal_amount * 0.5;
            $fullGoal = $goal->goal_amount;

            // 50% Notification
            $alreadyHalfNotified = $user->notifications()
                ->where('type', GoalProgressNotification::class)
                ->where('data->goal_id', $goal->id)
                ->where('data->progress', '50%')
                ->exists();

            if ($netTotal >= $halfGoal && !$alreadyHalfNotified) {
                $user->notify(new GoalProgressNotification($goal, '50%'));
            }

            // 100% Notification
            $alreadyFullNotified = $user->notifications()
                ->where('type', GoalProgressNotification::class)
                ->where('data->goal_id', $goal->id)
                ->where('data->progress', '100%')
                ->exists();

            if ($netTotal >= $fullGoal && !$alreadyFullNotified) {
                $user->notify(new GoalProgressNotification($goal, '100%'));
            }

            return $this->ok('Add Amount created successfully', $addAmount);

        }catch (\Exception $exception){
            return $this->error($exception->getMessage(),404);
        }
    }
}

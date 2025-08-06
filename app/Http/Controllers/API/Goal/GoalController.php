<?php

namespace App\Http\Controllers\API\Goal;

use App\Http\Controllers\Controller;
use App\Models\AddAmount;
use App\Models\Goal;
use App\Models\Withdraw;
use App\Traits\ApiResponse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GoalController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $user = auth()->user();
        $goals = Goal::published()->latest()->where('user_id', $user->id)->get();

        // Add percentages to each goal
        $goals = $goals->map(function ($goal) {
            $addedAmount = AddAmount::published()
                ->where('user_id', $goal->user_id)
                ->where('goal_id', $goal->id)
                ->sum('amount');
            $withdraw = Withdraw::published()
                ->where('user_id', $goal->user_id)
                ->where('goal_id', $goal->id)
                ->sum('amount');

            $total = ($goal->initial_balance ?? 0) + $addedAmount;
            $total_amount = $total - $withdraw;
            $completed = $goal->goal_amount > 0 ? round(min(($total / $goal->goal_amount) * 100, 100), 2) : 0;
            $left = round(100 - $completed, 2);

            $goal->total_amount = $total_amount;
            $goal->completed_percentage = $completed;
            $goal->left_percentage = $left;

            return $goal;
        });

        $goals->load('icon');

        return $this->ok('Goals retrieved successfully', $goals);
    }

    public function show($id)
    {
        $user = auth()->user();
        $goal = Goal::published()->where('id', $id)->where('user_id', $user->id)->with('icon')->first();

        if (!$goal) {
            return $this->error("Goal not found", 404);
        }

        $target = $goal->goal_amount;
        $initialBalance = $goal->initial_balance;

        $addedAmount = AddAmount::published()->where('user_id', $goal->user_id)->where('goal_id', $goal->id)->sum('amount');
        $withdraw = Withdraw::published()->where('user_id', $goal->user_id)->where('goal_id', $goal->id)->sum('amount');

        $total = (($initialBalance ?? 0) + $addedAmount) - $withdraw;
        $completed = $goal->goal_amount > 0 ? round(min(($total / $goal->goal_amount) * 100, 100), 2) : 0;
        $left = round(100 - $completed, 2);

        // Total amount contributed (initial + added)
        $totalContributed = $initialBalance + $addedAmount;

        $withdraw = (int) $withdraw;

        if ($totalContributed <= $withdraw)
        {
            return $this->error('withdraw limit exceeded');
        }

        // total
        $total = $totalContributed - $withdraw;
        $left_amount = $target - $total;

        if ((int) $left_amount >= $target)
        {
            $left_amount = 0;
        }

        $goal->left_amount = (int) $left_amount;
        $goal->current_balance = (int) $total;
        $goal->completed_percentage = $completed;
        $goal->left_percentage = $left;

        return $this->ok('Goal retrieved successfully', $goal);
    }


    public function store(Request $request)
    {
        $validator = $request->validate([
            'goal_type' => 'required|in:Investment,Saving,Spending',
            'icon_id' => 'nullable|exists:icons,id',
            'name' => 'required|string',
            'goal_amount' => 'required|numeric|min:1',
            'initial_balance' => 'required|numeric|min:1',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg',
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

            // Handle image upload
            $imagePath = null;
            if ($request->hasFile('image')) {
                $image = $request->file('image');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $imagePath = $image->storeAs('uploads/image', $imageName, 'public');
            }

            $goal = new Goal();
            $goal->user_id = $user->id;
            $goal->goal_type = $request->goal_type;
            $goal->name = $request->name;
            $goal->goal_amount = $request->goal_amount;
            $goal->initial_balance = $request->initial_balance;
            $goal->icon_id = $request->icon_id ?? null;
            $goal->image = $imagePath;
            $goal->save();

            return $this->ok('Goal created successfully', $goal);

        }catch (\Exception $exception){
            return $this->error($exception->getMessage(),404);
        }
    }

    public function update(Request $request, $id)
    {
        $validator = $request->validate([
            'icon_id' => 'nullable|exists:icons,id',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg',
            'name' => 'required|string',
            'goal_amount' => 'required|numeric|min:1',
        ]);

        if (!$validator) {
            return response()->json([
                'status' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $goal = Goal::find($id);

            if (!$goal) {
                return $this->error("Goal not found", 404);
            }

            // Handle image upload
            $imagePath = null;
            if ($request->hasFile('image')) {

                // Delete old avatar if it exists
                if ($goal->image && Storage::disk('public')->exists($goal->image)) {
                    Storage::disk('public')->delete($goal->image);
                }

                $image = $request->file('image');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $imagePath = $image->storeAs('uploads/image', $imageName, 'public');
                $goal->image = $imagePath;

                $goal->icon_id = null;
            }

            $icon = null;
            if ($request->icon_id)
            {
                $icon = $request->icon_id ?? $goal->icon_id;
                $goal->icon_id = $icon;

                // Delete old avatar if it exists
                if ($goal->image && Storage::disk('public')->exists($goal->image)) {
                    Storage::disk('public')->delete($goal->image);
                }
                $goal->image = null;
            }

            $goal->name = $request->name ?? $goal->name;
            $goal->goal_amount = $request->goal_amount ?? $goal->goal_amount;
            $goal->save();

            return $this->ok('Goal created successfully', $goal);

        }catch (\Exception $exception){
            return $this->error($exception->getMessage(),404);
        }
    }

    public function destroy($id)
    {
        $data = Goal::find($id);

        if (!$data)
        {
            return $this->error("Goal not found", 404);
        }

        $data->delete();

        return $this->ok('Goal delete successfully');

    }

    public function transaction($id)
    {
        $user = auth()->user();

        $goal = Goal::published()
            ->where('id', $id)
            ->where('user_id', $user->id)
            ->with('icon')
            ->first();

        if (!$goal) {
            return $this->error("Goal not found", 404);
        }

        $addedAmounts = AddAmount::published()
            ->where('user_id', $goal->user_id)
            ->where('goal_id', $goal->id)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'added_amount',
                    'id' => $item->id,
                    'user_id' => $item->user_id,
                    'goal_id' => $item->goal_id,
                    'amount' => $item->amount,
                    'created_at' => Carbon::parse($item->created_at)->format('F d, Y h:i A'),
                ];
            });

        $withdraws = Withdraw::published()
            ->where('user_id', $goal->user_id)
            ->where('goal_id', $goal->id)
            ->get()
            ->map(function ($item) {
                return [
                    'type' => 'withdraw',
                    'id' => $item->id,
                    'user_id' => $item->user_id,
                    'goal_id' => $item->goal_id,
                    'amount' => $item->amount,
                    'created_at' => Carbon::parse($item->created_at)->format('F d, Y h:i A'),
                ];
            });

        // Merge and sort by created_at
        $transactions = $addedAmounts->merge($withdraws)->sortByDesc('created_at')->values();

        return $this->ok('Transactions retrieved successfully', $transactions);
    }

    public function totalGoalAmount()
    {
        $user = auth()->user();
        $goals = Goal::published()->where('user_id', $user->id)->get();

        $initialBalance = $goals->sum('initial_balance');

        $addedAmount = AddAmount::published()->where('user_id', $user->id)->sum('amount');
        $withdraw = Withdraw::published()->where('user_id', $user->id)->sum('amount');

        // Total amount contributed (initial + added)
        $totalContributed = $initialBalance + $addedAmount;

        $withdraw = (int) $withdraw;

        if ($totalContributed <= $withdraw)
        {
            return $this->error('withdraw limit exceeded');
        }

        // total
        $total = $totalContributed - $withdraw;

        return $this->ok('Total goal amount collected', [
            'total_goal_amount' => $total,
        ]);
    }

    public function completedPercentage($id)
    {
        $user = auth()->user();

        $goal = Goal::find($id);

        if (!$goal) {
            return $this->error("Goal not found", 404);
        }

        $withdrawAmount = Withdraw::published()->where('goal_id', $goal->id)->where('user_id', $user->id)->sum('amount');

        $goalAmount = $goal->goal_amount;
        $initialBalance = $goal->initial_balance;

        if ($goalAmount <= 0) {
            return $this->error("Goal amount must be greater than 0", 400);
        }

        $addedAmount = AddAmount::published()
            ->where('goal_id', $goal->id)
            ->sum('amount');

        // Total amount contributed (initial + added) - withdrawAmount
        $totalContributed = ($initialBalance + $addedAmount) - $withdrawAmount;

        // Calculate completed %
        $completed = ($totalContributed / $goalAmount) * 100;
        $completed = round(min($completed, 100), 2);

        return $this->ok('Completed percentage calculated successfully', [
            'goal_id' => $goal->id,
            'completed_percentage' => $completed,
        ]);
    }

    public function leftPercentage($id)
    {
        $user = auth()->user();

        $goal = Goal::find($id);

        if (!$goal) {
            return $this->error("Goal not found", 404);
        }

        $withdrawAmount = Withdraw::published()->where('goal_id', $goal->id)->where('user_id', $user->id)->sum('amount');

        $goalAmount = $goal->goal_amount;
        $initialBalance = $goal->initial_balance;

        if ($goalAmount <= 0) {
            return $this->error("Goal amount must be greater than 0", 400);
        }

        $addedAmount = AddAmount::published()
            ->where('goal_id', $goal->id)
            ->sum('amount');

        // Total amount contributed (initial + added) - withdraw amount
        $totalContributed = ($initialBalance + $addedAmount) - $withdrawAmount;

        // Calculate completed %
        $completed = ($totalContributed / $goalAmount) * 100;
        $completed = min($completed, 100);
        $left = round(100 - $completed, 2);

        return $this->ok('Left percentage calculated successfully', [
            'goal_id' => $goal->id,
            'left_percentage' => $left,
        ]);
    }

}

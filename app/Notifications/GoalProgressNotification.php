<?php

namespace App\Notifications;

use App\Models\Goal;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class GoalProgressNotification extends Notification
{
    use Queueable;

    public $goal;
    public $type; // '50%' or '100%'

    public function __construct(Goal $goal, $type)
    {
        $this->goal = $goal;
        $this->type = $type;
    }

    public function via($notifiable)
    {
        return ['database'];
    }

    public function toDatabase($notifiable)
    {
        $progressText = $this->type === '100%' ? '🎉 Goal Completed!' : '🎯 Goal 50% Reached!';
        $message = $this->type === '100%'
            ? "Congratulations! You've fully saved for your goal '{$this->goal->name}'."
            : "You've reached more than 50% of your goal '{$this->goal->name}'. Keep going!";

        return [
            'title' => $progressText,
            'message' => $message,
            'goal_id' => $this->goal->id,
            'progress' => $this->type
        ];
    }
}

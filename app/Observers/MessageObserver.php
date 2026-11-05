<?php

namespace App\Observers;

use App\Models\Message;
use App\Repository\Facades\FCMFacade;
use Illuminate\Support\Facades\DB;

class MessageObserver
{
    /**
     * Handle the Message "created" event.
     *
     * @param  \App\Models\Message  $message
     * @return void
     */
    public function created(Message $message)
    {
        $user = DB::table('users')->where('id', $message->user_id)->first();
        if ($user && $user->fcm_token) {
            $data=[
                'token' => $user->fcm_token,
                'notification' => [
                    'title' => "New Message",
                    'body' => "You have a new message",
                ],
                'data'=>[
                    "message_id"=>$message->id,
                ],
            ];
            FCMFacade::sendNotification($data);
        }
    }

    /**
     * Handle the Message "updated" event.
     *
     * @param  \App\Models\Message  $message
     * @return void
     */
    public function updated(Message $message)
    {
        //
    }

    /**
     * Handle the Message "deleted" event.
     *
     * @param  \App\Models\Message  $message
     * @return void
     */
    public function deleted(Message $message)
    {
        //
    }

    /**
     * Handle the Message "restored" event.
     *
     * @param  \App\Models\Message  $message
     * @return void
     */
    public function restored(Message $message)
    {
        //
    }

    /**
     * Handle the Message "force deleted" event.
     *
     * @param  \App\Models\Message  $message
     * @return void
     */
    public function forceDeleted(Message $message)
    {
        //
    }
}

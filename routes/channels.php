<?php

use App\Broadcasting\PrivateChannel;
use Illuminate\Broadcasting\Channel;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|   
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel( 'App.User.{id}', PrivateChannel::class );
Broadcast::channel('private-user.{id}', \App\Broadcasting\PrivateChannel::class);
Broadcast::channel('default-channel', function ($user) {
    return true;
});
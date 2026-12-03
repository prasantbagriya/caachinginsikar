<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('community.{communityId}', function ($user, $communityId) {
    if (!$user) {
        return false;
    }

    $community = \App\Models\Community::find($communityId);
    if (!$community) {
        return false;
    }

    if ($community->is_private && $community->owner_id !== $user->id && !$community->members()->where('user_id', $user->id)->exists()) {
        return false;
    }

    return ['id' => $user->id, 'username' => $user->username, 'name' => $user->name];
});

Broadcast::channel('post.{postId}', function ($user, $postId) {
    if (!$user) {
        return false;
    }

    $post = \App\Models\Post::with('community')->find($postId);
    if (!$post) {
        return false;
    }

    if ($post->community && $post->community->is_private && $post->community->owner_id !== $user->id && !$post->community->members()->where('user_id', $user->id)->exists()) {
        return false;
    }

    return ['id' => $user->id, 'username' => $user->username, 'name' => $user->name];
});

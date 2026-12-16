<?php

namespace App\Publishing;

use App\Models\Post;

interface Publisher
{
    /**
     * Moves the post forward until it is published, the deadline passes, or it must wait
     * for the platform. Progress is kept in upload_state, so the next cron run continues
     * where this one stopped.
     *
     * @throws PublishException
     */
    public function advance(Post $post, float $deadline): void;
}

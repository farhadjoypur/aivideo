<?php

namespace App\Services;

use App\Models\Channel;
use Illuminate\Validation\ValidationException;

/** Turns one text into what each channel needs: its footer, its usual comment, its link rules. */
class PostComposer
{
    private const URL = '~\bhttps?://[^\s<>"\']+[^\s<>"\'.,;:!?)\]}।]~iu';

    /** @return array{description: string, first_comment: string} */
    public function compose(Channel $channel, ?string $description, ?string $comment, bool $moveLinks): array
    {
        $description = trim(trim((string) $description)."\n\n".trim((string) $channel->footer));
        $comment = trim((string) $comment) ?: trim((string) $channel->default_comment);

        return $this->finish($channel, $description, $comment, $moveLinks);
    }

    /** Facebook shows posts with outside links to fewer people, so links go to the first comment. */
    public function finish(Channel $channel, string $description, string $comment, bool $moveLinks): array
    {
        if ($moveLinks && $channel->platform === Channel::FACEBOOK && preg_match_all(self::URL, $description, $found)) {
            $marker = preg_match('/\p{Bengali}/u', $description) ? '[লিংক প্রথম কমেন্টে]' : '[link in the first comment]';
            $description = preg_replace(self::URL, $marker, $description);
            foreach (array_unique($found[0]) as $url) {
                if (! str_contains($comment, $url)) {
                    $comment = trim($comment."\n".$url);
                }
            }
        }
        if ($channel->platform === Channel::YOUTUBE && strlen($description) > 5000) {
            throw ValidationException::withMessages(['description' => "\"{$channel->name}\": বর্ণনা ও চ্যানেলের স্থায়ী লেখা মিলে YouTube-এর ৫০০০ বাইটের সীমা পার হয়েছে।"]);
        }

        return ['description' => $description, 'first_comment' => $comment];
    }
}

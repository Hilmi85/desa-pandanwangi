<?php

namespace App;

trait TracksSessionViews
{
    public function recordSessionView(): bool
    {
        if (! $this->exists || ! request()->hasSession()) {
            return false;
        }

        $session = request()->session();
        $key = 'content_views.'.$this->getMorphClass().'.'.$this->getKey();

        if ($session->has($key)) {
            return false;
        }

        $session->put($key, true);
        $this->increment('views_count');

        return true;
    }
}

<?php

namespace App;

enum CategoryType: string
{
    case Post = 'post';
    case Announcement = 'announcement';
    case Gallery = 'gallery';
    case Potential = 'potential';
    case Document = 'document';
    case Service = 'service';
}

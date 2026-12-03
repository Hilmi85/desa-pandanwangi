<?php

namespace App;

enum SettingGroup: string
{
    case Identity = 'identity';
    case Contact = 'contact';
    case Social = 'social';
    case Seo = 'seo';
    case Appearance = 'appearance';
}

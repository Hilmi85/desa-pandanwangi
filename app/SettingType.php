<?php

namespace App;

enum SettingType: string
{
    case Text = 'text';
    case Image = 'image';
    case Json = 'json';
    case Bool = 'bool';
}

<?php

namespace App;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case AdminKonten = 'admin_konten';
}

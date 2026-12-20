<?php
  /*  Poster - Simple and light weight blog engine
   *  Copyright (C) 2004-2009  Andrea Bolognani <eof@kiyuko.org>
   *
   *  This program is free software; you can redistribute it and/or modify
   *  it under the terms of the GNU General Public License as published by
   *  the Free Software Foundation; either version 2 of the License, or
   *  (at your option) any later version.
   *
   *  This program is distributed in the hope that it will be useful,
   *  but WITHOUT ANY WARRANTY; without even the implied warranty of
   *  MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
   *  GNU General Public License for more details.
   *
   *  You should have received a copy of the GNU General Public License along
   *  with this program; if not, write to the Free Software Foundation, Inc.,
   *  51 Franklin Street, Fifth Floor, Boston, MA 02110-1301 USA.
   *
   *  Homepage: http://kiyuko.org/software/poster
   */

  function UserInfo ()
  {
    global $BlogUrl, $Users;

    $Default = array (NULL, '', 'http://', '0000000');

    if (session_status () !== PHP_SESSION_ACTIVE ||
        !isset ($_SESSION[$BlogUrl]) ||
        !is_array ($_SESSION[$BlogUrl])) {
      return $Default;
    }

    $Token = $_SESSION[$BlogUrl];
    $Login = isset ($Token['login']) && is_string ($Token['login']) ? $Token['login'] : '';
    if ($Login === '' || !isset ($Users[$Login])) {
      return $Default;
    }

    $User = $Users[$Login];
    if ($User['password'] === '' || $User['password'] === '*') {
      return $Default;
    }

    if (isset ($Token['pw_fingerprint']) && is_string ($Token['pw_fingerprint'])) {
      $Expected = hash ('sha256', $User['password']);
      if (!hash_equals ($Expected, $Token['pw_fingerprint'])) {
        return $Default;
      }
    }
    else if (isset ($Token['password']) && is_string ($Token['password'])) {
      if (!hash_equals ($User['password'], $Token['password'])) {
        return $Default;
      }
    }
    else {
      return $Default;
    }

    return array (
      $User['login'],
      $User['name'],
      $User['link'],
      $User['perms'],
    );
  }
?>

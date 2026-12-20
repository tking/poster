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

  function UserCan ($Action)
  {
    global $BlogUrl;

    if (session_status () !== PHP_SESSION_ACTIVE ||
        !isset ($_SESSION[$BlogUrl]['perms']) ||
        !is_string ($_SESSION[$BlogUrl]['perms'])) {
      return FALSE;
    }

    $PermsStr = $_SESSION[$BlogUrl]['perms'];
    if (strlen ($PermsStr) < 7) {
      return FALSE;
    }

    $Result = FALSE;
    if (!strcmp ($Action, 'create_post')) {
      $Result = (((int) $PermsStr[0] & 4) !== 0);
    }
    else if (!strcmp ($Action, 'edit_post')) {
      $Result = (((int) $PermsStr[0] & 2) !== 0);
    }
    else if (!strcmp ($Action, 'delete_post')) {
      $Result = (((int) $PermsStr[0] & 1) !== 0);
    }
    else if (!strcmp ($Action, 'delete_comment')) {
      $Result = (((int) $PermsStr[1] & 1) !== 0);
    }
    else if (!strcmp ($Action, 'delete_trackback')) {
      $Result = (((int) $PermsStr[2] & 1) !== 0);
    }
    else if (!strcmp ($Action, 'create_category')) {
      $Result = (((int) $PermsStr[3] & 4) !== 0);
    }
    else if (!strcmp ($Action, 'edit_category')) {
      $Result = (((int) $PermsStr[3] & 2) !== 0);
    }
    else if (!strcmp ($Action, 'delete_category')) {
      $Result = (((int) $PermsStr[3] & 1) !== 0);
    }
    else if (!strcmp ($Action, 'create_user')) {
      $Result = (((int) $PermsStr[4] & 4) !== 0);
    }
    else if (!strcmp ($Action, 'edit_user')) {
      $Result = (((int) $PermsStr[4] & 2) !== 0);
    }
    else if (!strcmp ($Action, 'delete_user')) {
      $Result = (((int) $PermsStr[4] & 1) !== 0);
    }
    else if (!strcmp ($Action, 'edit_configuration')) {
      $Result = (((int) $PermsStr[6] & 2) !== 0);
    }

    return $Result;
  }
?>

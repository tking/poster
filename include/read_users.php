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

  function ReadUsers ()
  {
    global $BlogRoot;

    $Users = array ();

    /* Open the users file */
    $Handle = @fopen ($BlogRoot . 'users', 'r');

    if ($Handle !== FALSE) {
      if (flock ($Handle, LOCK_SH)) {
        while (($Line = fgets ($Handle)) !== FALSE) {
          $Line = rtrim ($Line, "\r\n");
          if ($Line === '') {
            continue;
          }

          $Fields = preg_split ('/(?<!\\\\)(?:\\\\\\\\)*\K:/', $Line);
          if (!is_array ($Fields) || count ($Fields) < 5) {
            continue;
          }

          $Unescape = array ('\\:' => ':', '\\\\' => '\\');
          $Login    = strtr ($Fields[0], $Unescape);
          $Password = strtr ($Fields[1], $Unescape);
          $Name     = strtr ($Fields[2], $Unescape);
          $Link     = strtr ($Fields[3], $Unescape);
          $Perms    = strtr ($Fields[4], $Unescape);

          if ($Login === '') {
            continue;
          }

          $Users[$Login] = array (
            'name'     => $Name,
            'link'     => $Link,
            'login'    => $Login,
            'password' => $Password,
            'perms'    => $Perms,
          );
        }
        flock ($Handle, LOCK_UN);
      }

      fclose ($Handle);
    }

    /* Add the default user 'anonymous' if not present */
    if (!isset ($Users['anonymous'])) {
      $Users['anonymous'] = array (
        'name'     => 'anonymous',
        'link'     => '',
        'login'    => 'anonymous',
        'password' => '*',
        'perms'    => '0000000',
      );
    }

    return $Users;
  }
?>

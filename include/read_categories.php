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

  function ReadCategories ()
  {
    global $BlogRoot;

    $Categories = array ();

    /* Open the categories file */
    $Handle = @fopen ($BlogRoot . 'categories', 'r');

    if ($Handle !== FALSE) {
      if (flock ($Handle, LOCK_SH)) {
        while (($Line = fgets ($Handle)) !== FALSE) {
          $Line = rtrim ($Line, "\r\n");
          if ($Line === '') {
            continue;
          }

          $Fields = preg_split ('/(?<!\\\\)(?:\\\\\\\\)*\K:/', $Line);
          if (!is_array ($Fields) || count ($Fields) < 3) {
            continue;
          }

          $Unescape = array ('\\:' => ':', '\\\\' => '\\');
          $Short = strtr ($Fields[0], $Unescape);
          $Long  = strtr ($Fields[1], $Unescape);
          $Users = strtr ($Fields[2], $Unescape);

          if ($Short === '') {
            continue;
          }

          $Categories[$Short] = array (
            'long'  => $Long,
            'short' => $Short,
            'users' => $Users,
          );
        }
        flock ($Handle, LOCK_UN);
      }

      fclose ($Handle);
    }

    /* Add the default category 'General' if not present */
    if (!isset ($Categories['general'])) {
      $Categories['general'] = array (
        'long'  => 'General',
        'short' => 'general',
        'users' => '*',
      );
    }

    return $Categories;
  }
?>

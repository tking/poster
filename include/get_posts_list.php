<?php
  /*  Poster - Simple and light blog engine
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

  function GetPostsList ($Context, $Query)
  {
    global $Posts, $Categories, $Users, $PostsNumber;

    $PostsList = array ();
    $Query = (string) $Query;
    $PerPage = max (1, (int) $PostsNumber);

    if (!strcmp ($Context, 'archive')) {
      if ($Query !== '' && ctype_digit ($Query)) {
        $Len = strlen ($Query);
        foreach ($Posts as $PostId) {
          if (strncmp ($PostId, $Query, $Len) === 0) {
            $PostsList[] = $PostId;
          }
        }
      }
    }
    else if (!strcmp ($Context, 'category')) {
      if (isset ($Categories[$Query])) {
        $Index = PosterLoadIndex ();
        foreach ($Posts as $PostId) {
          if (isset ($Index['posts'][$PostId]) &&
              !strcmp ($Index['posts'][$PostId]['category'], $Query)) {
            $PostsList[] = $PostId;
          }
        }
      }
    }
    else if (!strcmp ($Context, 'author')) {
      if (isset ($Users[$Query])) {
        $Index = PosterLoadIndex ();
        foreach ($Posts as $PostId) {
          if (isset ($Index['posts'][$PostId]) &&
              !strcmp ($Index['posts'][$PostId]['author'], $Query)) {
            $PostsList[] = $PostId;
          }
        }
      }
    }
    else if (!strcmp ($Context, 'page')) {
      $Page = (int) $Query;
      if ($Page < 1) {
        $Page = 1;
      }
      $Start = ($Page - 1) * $PerPage;
      $End = $Page * $PerPage;

      for ($i = $Start; $i < $End; $i++) {
        if (isset ($Posts[$i])) {
          $PostsList[] = $Posts[$i];
        }
      }
    }
    else if (!strcmp ($Context, 'index')) {
      for ($i = 0; $i < $PerPage; $i++) {
        if (isset ($Posts[$i])) {
          $PostsList[] = $Posts[$i];
        }
      }
    }
    else if (!strcmp ($Context, 'trackback') ||
             !strcmp ($Context, 'comment') ||
             !strcmp ($Context, 'post')) {
      if (IsPost ($Query)) {
        $PostsList[] = $Query;
      }
    }

    return $PostsList;
  }
?>

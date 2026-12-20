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

  function ParsePost ($PostId)
  {
    global $BlogRoot, $DataDir;

    if (!PosterValidateId ((string) $PostId)) {
      return NULL;
    }

    $Post = NULL;

    $Handle = @fopen ($BlogRoot . $DataDir . $PostId . '/post', 'r');

    if ($Handle !== FALSE) {
      if (flock ($Handle, LOCK_SH)) {
        $Post = array (
          'author'   => '',
          'category' => '',
          'title'    => '',
          'body'     => '',
        );

        $InBody = FALSE;
        while (($Line = fgets ($Handle)) !== FALSE) {
          if (!$InBody) {
            $Trimmed = rtrim ($Line, "\r\n");
            if (strncmp ($Trimmed, 'AUTHOR: ', 8) === 0) {
              $Post['author'] = substr ($Trimmed, 8);
              continue;
            }
            if (strncmp ($Trimmed, 'CATEGORY: ', 10) === 0) {
              $Post['category'] = substr ($Trimmed, 10);
              continue;
            }
            if (strncmp ($Trimmed, 'TITLE: ', 7) === 0) {
              $Post['title'] = substr ($Trimmed, 7);
              $InBody = TRUE;
              continue;
            }
            $InBody = TRUE;
          }

          $Post['body'] .= str_replace ("\r\n", "\n", $Line);
        }

        $Post['body'] = PurgeNewline ($Post['body']);
        flock ($Handle, LOCK_UN);
      }

      fclose ($Handle);
    }

    return $Post;
  }
?>

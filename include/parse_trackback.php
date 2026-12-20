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

  function ParseTrackback ($PostId, $TrackbackId)
  {
    global $BlogRoot, $DataDir;

    if (!PosterValidateId ((string) $PostId) || !PosterValidateId ((string) $TrackbackId)) {
      return NULL;
    }

    $Trackback = NULL;

    $Handle = @fopen ($BlogRoot . $DataDir . $PostId . '/trackbacks/' . $TrackbackId, 'r');

    if ($Handle !== FALSE) {
      if (flock ($Handle, LOCK_SH)) {
        $Trackback = array (
          'url'       => '',
          'title'     => '',
          'blog_name' => '',
          'excerpt'   => '',
        );

        $InBody = FALSE;
        while (($Line = fgets ($Handle)) !== FALSE) {
          if (!$InBody) {
            $Trimmed = rtrim ($Line, "\r\n");
            if (strncmp ($Trimmed, 'URL: ', 5) === 0) {
              $Trackback['url'] = substr ($Trimmed, 5);
              continue;
            }
            if (strncmp ($Trimmed, 'TITLE: ', 7) === 0) {
              $Trackback['title'] = substr ($Trimmed, 7);
              continue;
            }
            if (strncmp ($Trimmed, 'BLOG_NAME: ', 11) === 0) {
              $Trackback['blog_name'] = substr ($Trimmed, 11);
              $InBody = TRUE;
              continue;
            }
            $InBody = TRUE;
          }

          $Trackback['excerpt'] .= str_replace ("\r\n", "\n", $Line);
        }

        $Trackback['excerpt'] = PurgeNewline ($Trackback['excerpt']);
        flock ($Handle, LOCK_UN);
      }

      fclose ($Handle);
    }

    return $Trackback;
  }
?>

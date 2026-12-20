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

  function SaveTrackback ($PostId)
  {
    global $BlogRoot, $DataDir, $BlacklistFilter;

    if (!PosterValidateId ((string) $PostId) || !IsPost ($PostId)) {
      return FALSE;
    }

    $Check = TRUE;

    $SuccessResponse = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<response>\n<error>0</error>\n</response>\n";
    $ErrorResponse = "<?xml version=\"1.0\" encoding=\"utf-8\"?>\n<response>\n<error>1</error>\n</response>\n";

    $Referer = isset ($_SERVER['HTTP_REFERER']) && is_string ($_SERVER['HTTP_REFERER'])
      ? $_SERVER['HTTP_REFERER']
      : '';
    $FormReferer = str_replace ('&amp;', '&', CreateBlogLink ('trackback=' . $PostId));
    $IsFromForm = ($Referer !== '' && $Referer === $FormReferer);

    $Url = PosterStripControlChars (PosterPostString ('url', ''));
    $Title = PosterStripControlChars (strip_tags (PosterPostString ('title', '')));
    $BlogName = PosterStripControlChars (strip_tags (PosterPostString ('blog_name', '')));
    $Excerpt = strip_tags (PosterPostString ('excerpt', ''));

    if (!TrackbacksEnabled ($PostId)) {
      if ($IsFromForm) {
        return FALSE;
      }
      header ('Content-Type: text/xml; charset=utf-8');
      echo $ErrorResponse;
      exit (1);
    }

    $SafeUrl = PosterSanitizeUrl ($Url, false);
    if ($SafeUrl === '') {
      if ($IsFromForm) {
        return FALSE;
      }
      header ('Content-Type: text/xml; charset=utf-8');
      echo $ErrorResponse;
      exit (1);
    }

    if (isset ($BlacklistFilter) && !strcmp ($BlacklistFilter, 'Enabled')) {
      $Blacklist = ReadBlacklist ();
      $Combined = $Title . "\n" . $BlogName . "\n" . $Excerpt . "\n" . $SafeUrl;
      foreach ($Blacklist as $Pattern) {
        $Pattern = trim ((string) $Pattern);
        if ($Pattern === '') {
          continue;
        }
        $Delimited = '/' . str_replace ('/', '\\/', $Pattern) . '/i';
        if (@preg_match ($Delimited, $Combined) === 1) {
          $Check = FALSE;
          break;
        }
      }
    }

    if ($Check) {
      $Now = PosterCurrentTimestamp ();
      $TrackbackId = date ('YmdHis', $Now);
      $TrackbacksDir = $BlogRoot . $DataDir . $PostId . '/trackbacks/';

      while (file_exists ($TrackbacksDir . $TrackbackId)) {
        $Now++;
        $TrackbackId = date ('YmdHis', $Now);
      }

      $Excerpt = str_replace (array ("\r\n", "\r"), "\n", $Excerpt);
      $Excerpt = PurgeNewline ($Excerpt);
      $Excerpt = preg_replace ('/^(URL: |TITLE: |BLOG_NAME: )/m', ' $1', $Excerpt);

      $File = 'URL: ' . $SafeUrl . "\n" .
              'TITLE: ' . $Title . "\n" .
              'BLOG_NAME: ' . $BlogName . "\n" .
              $Excerpt . "\n";

      $Check = LockedFileWrite ($TrackbacksDir . $TrackbackId, $File);
      if ($Check) {
        PosterInvalidateIndex ();
      }

      if (!$IsFromForm) {
        header ('Content-Type: text/xml; charset=utf-8');
        if ($Check) {
          echo $SuccessResponse;
          exit (0);
        }
        echo $ErrorResponse;
        exit (1);
      }
    }
    else if (!$IsFromForm) {
      header ('Content-Type: text/xml; charset=utf-8');
      echo $ErrorResponse;
      exit (1);
    }

    return $Check;
  }
?>

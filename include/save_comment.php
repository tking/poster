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

  function SaveComment ($PostId)
  {
    global $BlogRoot, $DataDir, $AllowedTags, $UserLogin;
    global $CaptchaFilter, $BlacklistFilter;

    if (!PosterValidateId ((string) $PostId) || !IsPost ($PostId)) {
      return FALSE;
    }

    $Body = PosterPostString ('body', '');
    $AuthorName = PosterStripControlChars (PosterPostString ('name', ''));
    $AuthorLink = PosterStripControlChars (PosterPostString ('link', ''));
    $Security = PosterPostString ('security', '');
    $Secret = PosterPostString ('secret', '');
    $Check = TRUE;

    /* Do nothing if comments are disabled for this post */
    if (!CommentsEnabled ($PostId)) {
      $Check = FALSE;
    }

    /* If there is no comment body, or it is empty, just exit */
    if ($Check && trim ($Body) === '') {
      $Check = FALSE;
    }

    if ($Check) {
      if (isset ($_POST['preserve_linebreaks'])) {
        $Body = str_replace ("\r\n", "<br />\n", $Body);
        $Body = str_replace ("\r", "<br />\n", $Body);
      }
      else {
        $Body = str_replace ("\r\n", "\n", $Body);
        $Body = str_replace ("\r", "\n", $Body);
      }

      $Body = PurgeNewline ($Body);
    }

    /* Check if the captcha filter is enabled */
    if ($Check && isset ($CaptchaFilter) && !strcmp ($CaptchaFilter, 'Enabled')) {
      if ($Security === '' || $Secret === '') {
        $Check = FALSE;
      }
      else {
        $Word = CaptchaDecrypt ($Secret);
        if ($Word === '' || !hash_equals ($Word, $Security)) {
          $Check = FALSE;
        }
      }
    }

    /* Check if the blacklist filter is enabled */
    if ($Check && isset ($BlacklistFilter) && !strcmp ($BlacklistFilter, 'Enabled')) {
      $Blacklist = ReadBlacklist ();
      foreach ($Blacklist as $Pattern) {
        $Pattern = trim ((string) $Pattern);
        if ($Pattern === '') {
          continue;
        }
        $Delimited = '/' . str_replace ('/', '\\/', $Pattern) . '/i';
        if (@preg_match ($Delimited, $Body) === 1) {
          $Check = FALSE;
          break;
        }
      }
    }

    /* Everything is fine, go ahead and save the comment */
    if ($Check) {
      $Now = PosterCurrentTimestamp ();
      $CommentId = date ('YmdHis', $Now);
      $CommentsDir = $BlogRoot . $DataDir . $PostId . '/comments/';

      while (file_exists ($CommentsDir . $CommentId)) {
        $Now++;
        $CommentId = date ('YmdHis', $Now);
      }

      /* If the user is logged in, we just use their login */
      if (!empty ($UserLogin)) {
        $AuthorField = PosterStripControlChars ($UserLogin);
      }
      else {
        if ($AuthorName === '') {
          $AuthorField = 'anonymous';
        }
        else {
          if ($AuthorLink === '' || $AuthorLink === 'http://') {
            $AuthorLink = str_replace ('&amp;', '&', CreateBlogLink ('comment=' . $PostId . '#_' . $CommentId));
          }
          else {
            $AuthorLink = PosterSanitizeUrl ($AuthorLink, false);
            if ($AuthorLink === '') {
              $AuthorLink = str_replace ('&amp;', '&', CreateBlogLink ('comment=' . $PostId . '#_' . $CommentId));
            }
          }

          $EscapedName = str_replace (array ('\\', ':'), array ('\\\\', '\\:'), $AuthorName);
          $EscapedLink = str_replace (array ('\\', ':'), array ('\\\\', '\\:'), $AuthorLink);
          $AuthorField = $EscapedName . ':' . $EscapedLink;
        }
      }

      /* Prevent fake metadata lines in body (including first line) */
      $Body = preg_replace ('/^(AUTHOR: )/m', ' $1', $Body);

      /* Sanitize allowed HTML tags and strip dangerous attributes/URLs */
      $Body = PosterSanitizeHtml ($Body, $AllowedTags ?? '');

      $File = 'AUTHOR: ' . $AuthorField . "\n" . $Body . "\n";

      $Check = LockedFileWrite ($CommentsDir . $CommentId, $File);
      if ($Check) {
        PosterInvalidateIndex ();
      }
    }

    return $Check;
  }
?>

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

  $ModuleName = 'Delete';
  require ('../include/admin_bootstrap.php');

  /**
   * Remove a post directory and all of its comments, trackbacks, and files.
   */
  function PosterDeletePostDirectory ($PostDir, $PostId)
  {
    $PostComments = ReadPostComments ($PostId);
    foreach ($PostComments as $CommentId) {
      @unlink ($PostDir . '/comments/' . $CommentId);
    }
    if (is_file ($PostDir . '/comments/disabled')) {
      @unlink ($PostDir . '/comments/disabled');
    }
    @rmdir ($PostDir . '/comments');

    $PostTrackbacks = ReadPostTrackbacks ($PostId);
    foreach ($PostTrackbacks as $TrackbackId) {
      @unlink ($PostDir . '/trackbacks/' . $TrackbackId);
    }
    if (is_file ($PostDir . '/trackbacks/disabled')) {
      @unlink ($PostDir . '/trackbacks/disabled');
    }
    @rmdir ($PostDir . '/trackbacks');

    @unlink ($PostDir . '/post');
    @rmdir ($PostDir);
  }

  $Context = GetContext ();
  $Query = GetQuery ($Context);

  if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
      PosterVerifyCsrfToken () &&
      PosterPostString ('confirm', '') === 'yes') {

    if (!strcmp ($Context, 'post')) {
      $PostId = $Query;
      $Post = ParsePost ($PostId);

      if ($Post != NULL && ((UserCan ('delete_post')) || (!strcmp ($Post['author'], $UserLogin)))) {
        PosterDeletePostDirectory ($BlogRoot . $DataDir . $PostId, $PostId);
        PosterInvalidateIndex ();
      }

      ob_end_clean ();
      header ('Location: show.php');
      exit;
    }
    else if (!strcmp ($Context, 'comment')) {
      $PostId = '';
      $CommentId = '';
      if (strpos ($Query, '-') !== false) {
        list ($PostId, $CommentId) = explode ('-', $Query, 2);
        $Comment = ParseComment ($PostId, $CommentId);
        if ($Comment != NULL && ((UserCan ('delete_comment')) || (!strcmp ($Comment['author'], $UserLogin)))) {
          @unlink ($BlogRoot . $DataDir . $PostId . '/comments/' . $CommentId);
          PosterInvalidateIndex ();
        }
      }

      ob_end_clean ();
      header ('Location: show.php' . (PosterValidateId ($PostId) ? '?comment=' . rawurlencode ($PostId) : ''));
      exit;
    }
    else if (!strcmp ($Context, 'trackback')) {
      $PostId = '';
      $TrackbackId = '';
      if (strpos ($Query, '-') !== false) {
        list ($PostId, $TrackbackId) = explode ('-', $Query, 2);
        if (IsTrackback ($PostId, $TrackbackId) && UserCan ('delete_trackback')) {
          @unlink ($BlogRoot . $DataDir . $PostId . '/trackbacks/' . $TrackbackId);
          PosterInvalidateIndex ();
        }
      }

      ob_end_clean ();
      header ('Location: show.php' . (PosterValidateId ($PostId) ? '?trackback=' . rawurlencode ($PostId) : ''));
      exit;
    }
    else if (!strcmp ($Context, 'category')) {
      if (isset ($Categories[$Query]) && UserCan ('delete_category') && strcmp ($Query, 'general') !== 0) {
        $PostsList = GetPostsList ('category', $Query);
        foreach ($PostsList as $PostId) {
          $Post = ParsePost ($PostId);
          if ($Post != NULL) {
            $File = 'AUTHOR: ' . $Post['author'] . "\n" .
                    'CATEGORY: general' . "\n" .
                    'TITLE: ' . $Post['title'] . "\n" .
                    $Post['body'] . "\n";
            LockedFileWrite ($BlogRoot . $DataDir . $PostId . '/post', $File);
          }
        }

        unset ($Categories[$Query]);
        WriteCategories ();
        PosterInvalidateIndex ();
      }

      ob_end_clean ();
      header ('Location: categories.php');
      exit;
    }
    else if (!strcmp ($Context, 'user')) {
      if (isset ($Users[$Query]) && UserCan ('delete_user') && strcmp ($Query, 'anonymous') !== 0) {
        $PostsList = GetPostsList ('author', $Query);
        foreach ($PostsList as $PostId) {
          PosterDeletePostDirectory ($BlogRoot . $DataDir . $PostId, $PostId);
        }

        PosterInvalidateIndex ();
        $Posts = ReadPosts ();
        foreach ($Posts as $PostId) {
          $PostComments = ReadPostComments ($PostId);
          foreach ($PostComments as $CommentId) {
            $Comment = ParseComment ($PostId, $CommentId);
            if ($Comment != NULL && !strcmp ($Comment['author'], $Query)) {
              @unlink ($BlogRoot . $DataDir . $PostId . '/comments/' . $CommentId);
            }
          }
        }

        unset ($Users[$Query]);
        WriteUsers ();
        PosterInvalidateIndex ();
      }

      ob_end_clean ();
      header ('Location: users.php');
      exit;
    }
  }

  /* Show header and message on invalid/unconfirmed request */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'header.php');
  $Header = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Header, NULL);

  echo '<p>Invalid or unconfirmed deletion request.</p>' . "\n";

  ob_start ();
  include ($BlogRoot . $TemplateDir . 'footer.php');
  $Footer = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Footer, NULL);

  ob_end_flush ();
?>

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

  $PosterVersion = '1.1.0';
  
  /* Set root dir, then include config file and functions */
  $BlogRoot = './';
  $TemplateDir = 'template/';
  require ($BlogRoot . 'config.php');
  require ($BlogRoot . 'include/poster.php');

  /* Restart the session (if it exists) with hardened cookie parameters */
  PosterInitSession (false);
  PosterSendSecurityHeaders (false);
 
  /* Disable error messages if debug is turned off in the config file;
   * otherwise, show all error and warning messages */
  error_reporting (0);
  if (isset ($Debug) && $Debug == 1) {
    error_reporting (E_ALL);
  }

  /* Set umask to avoid strange permissions on files */
  umask (022);
  
  /* Read users and categories */
  $Users = ReadUsers ();
  $Categories = ReadCategories ();

  /* Get some info about the user */
  list ($UserLogin, $UserName, $UserLink, $UserPerms) = UserInfo ();

  /* Set default values if the user is not logged in */
  if (!isset ($UserLogin)) {
    $UserName = '';
    $UserLink = 'http://';
  }

  /* Someone is posting a comment or a trackback: save it */
  if (isset ($_POST['body']) && isset ($_GET['comment'])) {
    $CommentTarget = PosterGetString ('comment', '');
    if (IsPost ($CommentTarget)) {
      SaveComment ($CommentTarget);
    }
  }
  if (isset ($_POST['url']) && isset ($_GET['trackback'])) {
    $TrackbackTarget = PosterGetString ('trackback', '');
    if (IsPost ($TrackbackTarget)) {
      SaveTrackback ($TrackbackTarget);
    }
  }

  /* Read posts (comments/trackbacks are counted via index and loaded lazily) */
  $Posts = ReadPosts ();
  RemoveFuturePosts ();

  /* Get the number of posts */
  $PostsCount = count ($Posts);

  /* Set some values related to pages */
  $PageNumber = (int) PosterGetString ('page', '1');
  if ($PageNumber < 1) {
    $PageNumber = 1;
  }

  $PerPage = max (1, (int) ($PostsNumber ?? 5));
  $PagesCount = max (1, (int) ceil ($PostsCount / $PerPage));

  /* Previous and next page */
  $PreviousPage = '';
  $NextPage = '';
  if (($PageNumber > 1) && ($PageNumber <= $PagesCount)) {
    $PreviousPage = CreateBlogLink ('page=' . ($PageNumber - 1));
  }
  if (($PageNumber >= 1) && ($PageNumber < $PagesCount)) {
    $NextPage = CreateBlogLink ('page=' . ($PageNumber + 1));
  }

  /* First and last page */
  $FirstPage = CreateBlogLink ('page=1');
  $LastPage = CreateBlogLink ('page=' . $PagesCount);

  /* Get the post list */
  $Context = GetContext ();
  $Query = GetQuery ($Context);

  /* Serve 304 Not Modified for anonymous cacheable GET requests */
  $IsCaptchaView = ($Context === 'comment' && isset ($CaptchaFilter) && $CaptchaFilter === 'Enabled');
  if (isset ($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET' &&
      !isset ($UserLogin) && !$IsCaptchaView && !headers_sent ()) {
    $ETag = PosterComputeETag ($Context, $Query, $PageNumber);
    header ('ETag: ' . $ETag);
    header ('Cache-Control: public, max-age=60');
    if (isset ($_SERVER['HTTP_IF_NONE_MATCH']) && trim ($_SERVER['HTTP_IF_NONE_MATCH']) === $ETag) {
      header ('HTTP/1.1 304 Not Modified');
      exit;
    }
  }

  $PostsList = GetPostsList ($Context, $Query);
  
  /* Show header */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'header.php');
  $Header = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Header, NULL);

  /* Show posts */
  $i = 0;
  while ((isset ($PostsList[$i])) && ($PostsList[$i])) {
    $PostId = $PostsList[$i];
    ShowPost ($PostId);

    /* If there are other posts after this one, show a separator */
    if (isset ($PostsList[$i + 1])) {
      ob_start ();
      include ($BlogRoot . $TemplateDir . 'post-post_spacer.php');
      $Spacer = ob_get_contents ();
      ob_end_clean ();
      echo TagsReplace ($Spacer, NULL);
    }

    /* We are showing a post along with its comments */
    if (!strcmp ($Context, 'comment')) {

      /* Check there is at least one comment for this post */
      if (GetCommentsNumber ($PostId) > 0) {

        /* Show a spacer and all the comments */
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'post-comments_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);

        ShowComments ($PostId);
      }

      /* Check wether comments are enabled for this post */
      if (CommentsEnabled ($PostId)) {

        /* Show a spacer and the comment submitting form */
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'comments-form_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);

        ShowCommentForm ($PostId);
      }
    }

    /* We are showing a post along with its trackbacks */
    if (!strcmp ($Context, 'trackback')) {

      /* Check there is at least one trackback */
      if (GetTrackbacksNumber ($PostId) > 0) {

        /* Show a spacer and all the trackbacks */
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'post-trackbacks_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);

        ShowTrackbacks ($PostId);
      }

      /* Check wether trackbacks are enabled for this post */
      if (TrackbacksEnabled ($PostId)) {

        /* Show a spacer and the trackback submitting form */
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'trackbacks-form_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);

        ShowTrackbackForm ($PostId);
      }
    }

    $i++;
  }

  /* Check wether we should show the spacer */
  if ((!strcmp ($Context, 'index')) || (!strcmp ($Context, 'page'))) {
    if ($PagesCount > 1) {

      /* Show a spacer and the pager */
      ob_start ();
      include ($BlogRoot . $TemplateDir . 'posts-pager_spacer.php');
      $Spacer = ob_get_contents ();
      ob_end_clean ();
      echo TagsReplace ($Spacer, NULL);

      ob_start ();
      include ($BlogRoot . $TemplateDir . 'pager.php');
      $Pager = ob_get_contents ();
      ob_end_clean ();
      echo TagsReplace ($Pager, NULL);
    }
  }

  /* Show footer */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'footer.php');
  $Footer = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Footer, NULL);
?>

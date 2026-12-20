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

  $ModuleName = 'Show';
  require ('../include/admin_bootstrap.php');

  /* Get the number of posts */
  $PostsCount = count ($Posts);

  /* Set some values related to pages */
  $PageNumber = (int) PosterGetString ('page', '1');
  if ($PageNumber < 1) {
    $PageNumber = 1;
  }

  $PerPage = max (1, (int) ($PostsNumber ?? 5));
  $PagesCount = max (1, (int) ceil ($PostsCount / $PerPage));

  /* Set this script as BlogUrl before creating links, so the links point
   * the admin page and not to the blog */
  $OldUrl = $BlogUrl;
  $BlogUrl = 'show.php';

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

  /* Back to the true $BlogUrl */
  $BlogUrl = $OldUrl;

  /* Get the post list */
  $Context = GetContext ();
  $Query = GetQuery ($Context);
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

    if (isset ($PostsList[$i + 1])) {
      ob_start ();
      include ($BlogRoot . $TemplateDir . 'post-post_spacer.php');
      $Spacer = ob_get_contents ();
      ob_end_clean ();
      echo TagsReplace ($Spacer, NULL);
    }

    if (!strcmp ($Context, 'comment')) {
      if (GetCommentsNumber ($PostId) > 0) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'post-comments_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);

        ShowComments ($PostId);
      }

      if (CommentsEnabled ($PostId)) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'comments-form_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);

        ShowCommentForm ($PostId);
      }
    }

    if (!strcmp ($Context, 'trackback')) {
      if (GetTrackbacksNumber ($PostId) > 0) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'post-trackbacks_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);

        ShowTrackbacks ($PostId);
      }

      if (TrackbacksEnabled ($PostId)) {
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

  /* Check whether we should show the pager */
  if ((!strcmp ($Context, 'index')) || (!strcmp ($Context, 'page'))) {
    if ($PagesCount > 1) {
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

  ob_end_flush ();
?>

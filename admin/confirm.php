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

  $ModuleName = 'Confirm';
  require ('../include/admin_bootstrap.php');

  /* Show header */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'header.php');
  $Header = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Header, NULL);

  /* Get context and query */
  $Context = GetContext ();
  $Query = GetQuery ($Context);

  /* Ask confirmation for a post deletion */
  if (!strcmp ($Context, 'post')) {
    $PostId = $Query;
    $Post = ParsePost ($PostId);

    if ($Post != NULL) {
      if ((UserCan ('delete_post')) || (!strcmp ($Post['author'], $UserLogin))) {
        echo '<p>Are you sure you want to delete this post?</p>
<p>Deleting the post will cause also all the comments and trackbacks related
to this post to be deleted.</p>
<form method="post" action="delete.php?post=' . rawurlencode ($PostId) . '"><div>
' . PosterCsrfField () . '
<input type="hidden" name="confirm" value="yes" />
<input type="submit" value="Confirm" />
</div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to delete this post.</p>' . "\n";
      }
    }
    else {
      echo '<p>The post doesn\'t exist.</p>' . "\n";
    }
  }

  /* Comment deletion */
  else if (!strcmp ($Context, 'comment')) {
    $Comment = NULL;
    $PostId = '';
    $CommentId = '';
    if (strpos ($Query, '-') !== false) {
      list ($PostId, $CommentId) = explode ('-', $Query, 2);
      $Comment = ParseComment ($PostId, $CommentId);
    }

    if ($Comment != NULL) {
      if ((UserCan ('delete_comment')) || (!strcmp ($Comment['author'], $UserLogin))) {
        echo '<p>Are you sure you want to delete this comment?</p>
<form method="post" action="delete.php?comment=' . rawurlencode ($PostId . '-' . $CommentId) . '"><div>
' . PosterCsrfField () . '
<input type="hidden" name="confirm" value="yes" />
<input type="submit" value="Confirm" />
</div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to delete this comment.</p>' . "\n";
      }
    }
    else {
      echo '<p>The comment doesn\'t exist.</p>' . "\n";
    }
  }

  /* Trackback deletion */
  else if (!strcmp ($Context, 'trackback')) {
    $Exists = false;
    $PostId = '';
    $TrackbackId = '';
    if (strpos ($Query, '-') !== false) {
      list ($PostId, $TrackbackId) = explode ('-', $Query, 2);
      $Exists = IsTrackback ($PostId, $TrackbackId);
    }

    if ($Exists) {
      if (UserCan ('delete_trackback')) {
        echo '<p>Are you sure you want to delete this trackback?</p>
<form method="post" action="delete.php?trackback=' . rawurlencode ($PostId . '-' . $TrackbackId) . '"><div>
' . PosterCsrfField () . '
<input type="hidden" name="confirm" value="yes" />
<input type="submit" value="Confirm" />
</div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to delete this trackback.</p>' . "\n";
      }
    }
    else {
      echo '<p>The trackback doesn\'t exist.</p>' . "\n";
    }
  }

  /* Category deletion */
  else if (!strcmp ($Context, 'category')) {
    if (isset ($Categories[$Query])) {
      if (!strcmp ($Query, 'general')) {
        echo '<p>You cannot delete the default category.</p>' . "\n";
      }
      else if (UserCan ('delete_category')) {
        echo '<p>Are you sure you want to delete this category?</p>
<p>All posts in this category will fall to the default category "general".</p>
<form method="post" action="delete.php?category=' . rawurlencode ($Query) . '"><div>
' . PosterCsrfField () . '
<input type="hidden" name="confirm" value="yes" />
<input type="submit" value="Confirm" />
</div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to delete this category.</p>' . "\n";
      }
    }
    else {
      echo '<p>The category doesn\'t exist.</p>' . "\n";
    }
  }

  /* User deletion */
  else if (!strcmp ($Context, 'user')) {
    if (isset ($Users[$Query])) {
      if (!strcmp ($Query, 'anonymous')) {
        echo '<p>You cannot delete the anonymous user.</p>' . "\n";
      }
      else if (UserCan ('delete_user')) {
        echo '<p>Are you sure you want to delete this user?</p>
<p>This will delete also all of his posts and comments.</p>
<form method="post" action="delete.php?user=' . rawurlencode ($Query) . '"><div>
' . PosterCsrfField () . '
<input type="hidden" name="confirm" value="yes" />
<input type="submit" value="Confirm" />
</div></form>' . "\n";
      }
      else {
        echo '<p>You are not allowed to delete this user.</p>' . "\n";
      }
    }
    else {
      echo '<p>The user doesn\'t exist.</p>' . "\n";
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

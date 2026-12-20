<?php
  global $UserLogin;

  echo '<p class="postheader">
<strong><$PostTitle$></strong>
(<a href="show.php?category=' . rawurlencode ($PostCategoryShort) . '"><$PostCategory$></a>)' . "\n";
  
  echo '[';

  /* Disable the edit link if the user is not allowed to edit posts, and if
   * he is not the author of the post */
  if ((UserCan ('edit_post')) || (!strcmp ($PostAuthorLogin, $UserLogin))) {
    echo '<a href="edit.php?post=' . rawurlencode ($PostId) . '">';
  }
  echo 'Edit';
  if ((UserCan ('edit_post')) || (!strcmp ($PostAuthorLogin, $UserLogin))) {
    echo '</a>';
  }

  echo ' | ';

  /* Create the link only if the user is not allowed to delete posts, or if
   * he is the author of the post */
  if ((UserCan ('delete_post')) || (!strcmp ($PostAuthorLogin, $UserLogin))) {
    echo '<a href="confirm.php?post=' . rawurlencode ($PostId) . '">';
  }
  echo 'Delete';
  if ((UserCan ('delete_post')) || (!strcmp ($PostAuthorLogin, $UserLogin))) {
    echo '</a>';
  }
  
  echo ']
</p>
<p class="postbody">
<$PostBody$>
</p>
<p class="postfooter">
Post by <a href="show.php?author=' . rawurlencode ($PostAuthorLogin) . '"><$PostAuthorName$></a>
at <a href="show.php?post=' . rawurlencode ($PostId) . '"><$PostHour$>:<$PostMinute$></a>
<$PostYear$>-<$PostMonth$>-<$PostDay$>
| <a href="show.php?trackback=' . rawurlencode ($PostId) . '">Trackbacks (<$PostTrackbacksNumber$>)</a>
| <a href="show.php?comment=' . rawurlencode ($PostId) . '">Comments (<$PostCommentsNumber$>)</a></p>' . "\n";
?>

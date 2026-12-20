<?php
  global $UserLogin;

  echo '<p class="commentheader"><a name="_<$CommentId$>"></a>
[';

  /* Create the link only if the user can delete comments, or is the author
   * of the comment */
  if ((UserCan ('delete_comment')) || (!strcmp ($CommentAuthorLogin, $UserLogin))) {
    echo '<a href="confirm.php?comment=' . rawurlencode ($PostId . '-' . $CommentId) . '">';
  }
  echo 'Delete';
  if ((UserCan ('delete_comment')) || (!strcmp ($CommentAuthorLogin, $UserLogin))) {
    echo '</a>';
  }

  echo ']</p>
<p class="commentbody"><$CommentBody$></p>
<p class="commentfooter">Comment by <a href="<$CommentAuthorLink$>"><$CommentAuthorName$></a>
at <a href="show.php?comment=' . $PostId . '#_' . $CommentId .'"><$CommentHour$>:<$CommentMinute$></a>
<$CommentYear$>-<$CommentMonth$>-<$CommentDay$></p>' . "\n";

?>

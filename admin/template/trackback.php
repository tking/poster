<?php
  global $UserLogin;

  echo '<p class="trackbackheader"><a name="_<$TrackbackId$>"></a>
[';

  /* Create the link only if the user can delete trackbacks */
  if (UserCan ('delete_trackback')) {
    echo '<a href="confirm.php?trackback=' . rawurlencode ($PostId . '-' . $TrackbackId) . '">';
  }
  echo 'Delete';
  if (UserCan ('delete_trackback')) {
    echo '</a>';
  }

  echo ']</p>
<p class="trackbackexcerpt"><$TrackbackExcerpt$></p>
<p class="trackbackfooter">Trackback from <a href="<$TrackbackUrl$>"><$TrackbackTitle$></a>
at <a href="show.php?trackback=' . $PostId . '#_' . $TrackbackId . '"><$TrackbackHour$>:<$TrackbackMinute$></a>
<$TrackbackYear$>-<$TrackbackMonth$>-<$TrackbackDay$></p>' . "\n";

?>

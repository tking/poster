<?php

  echo '                <a href="show.php?archive=' .
       $ArchiveYear . $ArchiveMonth . '">';

  /* Show the name of the month instead of the number */
  if      (!strcmp ($ArchiveMonth, '01')) { echo 'January';   }
  else if (!strcmp ($ArchiveMonth, '02')) { echo 'February';  }
  else if (!strcmp ($ArchiveMonth, '03')) { echo 'March';     }
  else if (!strcmp ($ArchiveMonth, '04')) { echo 'April';     }
  else if (!strcmp ($ArchiveMonth, '05')) { echo 'May';       }
  else if (!strcmp ($ArchiveMonth, '06')) { echo 'June';      }
  else if (!strcmp ($ArchiveMonth, '07')) { echo 'July';      }
  else if (!strcmp ($ArchiveMonth, '08')) { echo 'August';    }
  else if (!strcmp ($ArchiveMonth, '09')) { echo 'September'; }
  else if (!strcmp ($ArchiveMonth, '10')) { echo 'October';   }
  else if (!strcmp ($ArchiveMonth, '11')) { echo 'November';  }
  else if (!strcmp ($ArchiveMonth, '12')) { echo 'December';  }

  echo ' <$ArchiveYear$> (<$ArchivePostsNumber$>)</a><br />' . "\n";

?>

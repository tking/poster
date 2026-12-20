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

  $ModuleName = 'Users';
  require ('../include/admin_bootstrap.php');

  /* Show header */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'header.php');
  $Header = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Header, NULL);

  echo '<fieldset>
<legend><strong>Users</strong></legend>
<table style="width: 100%; border: 0px">' . "\n";

  foreach ($Users as $User) {
    $LoginEnc = rawurlencode ($User['login']);

    echo '<tr><td style="width: 30%">
' . PosterEscapeHtml ($User['name']) . '
</td><td style="width: 70%">' . "\n";

    if ((UserCan ('edit_user')) || (!strcmp ($User['login'], $UserLogin))) {
      echo '<a href="edit.php?user=' . $LoginEnc . '">';
    }
    echo 'Edit';
    if ((UserCan ('edit_user')) || (!strcmp ($User['login'], $UserLogin))) {
      echo '</a>';
    }

    echo ' | ';

    if ((UserCan ('delete_user')) && (strcmp ($User['login'], 'anonymous'))) {
      echo '<a href="confirm.php?user=' . $LoginEnc . '">';
    }
    echo 'Delete';
    if ((UserCan ('delete_user')) && (strcmp ($User['login'], 'anonymous'))) {
      echo '</a>';
    }

    echo '
</td></tr>' . "\n";
  }

  echo '</table>
</fieldset>' . "\n";

  if (UserCan ('create_user')) {
    echo '<p><a href="create.php?user">Create a new user</a></p>' . "\n";
  }

  /* Show footer */
  ob_start ();
  include ($BlogRoot . $TemplateDir . 'footer.php');
  $Footer = ob_get_contents ();
  ob_end_clean ();
  echo TagsReplace ($Footer, NULL);

  ob_end_flush ();
?>

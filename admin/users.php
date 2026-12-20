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
  $BlogRoot = '../';
  $TemplateDir = 'admin/template/';
  $PosterVersion = '1.0.12';
  
  /* The user is not logged in: redirect to login page */
  if ((!isset ($_COOKIE['Poster'])) || (!$_COOKIE['Poster'])) {
    header ('Location: index.php');
  }
  else {

    /* Start session */
    session_name ('Poster');
    session_start ();

    /* Include config and functions */
    ob_start ();
    require ($BlogRoot . 'config.php');
    require ($BlogRoot . 'include/poster.php');

    /* Disable error messages if debug is turned off in the config file;
     * otherwise, show all error and warning messages */
    error_reporting (NULL);
    if ($Debug == 1) {
      error_reporting (E_ALL);
    }

    /* Read users and categories */
    $Categories = ReadCategories ();
    $Users = ReadUsers ();

    /* Get some info about the user */
    list ($UserLogin, $UserName, $UserLink, $UserPerms) = UserInfo ();

    /* Read posts, comments and trackbacks */
    $Posts = ReadPosts ();
    $Comments = ReadComments ();
    $Trackbacks = ReadTrackbacks ();

    /* The user is not logged in, or the authentication token is not valid */
    if (!isset ($UserLogin)) {
      header ('Location: logout.php');
    }

    /* Show header */
    ob_start ();
    include ($BlogRoot . $TemplateDir . 'header.php');
    $Header = ob_get_contents ();
    ob_end_clean ();
    echo TagsReplace ($Header, NULL);

    /* Get context and query */
    $Context = GetContext ();
    $Query = GetQuery ($Context);

    echo '<fieldset>
<legend><strong>Users</strong></legend>
<table style="width: 100%; border: 0px">' . "\n";

    foreach ($Users as $User) {

      echo '<tr><td width="30%">
' . $User['name'] .'
</td><td width="70%">' . "\n";

      /* Show the edit link only if the user is allowed to edit users, or
       * if the user is trying to edit its own info */
      if ((UserCan ('edit_user')) || (!strcmp ($User['login'], $UserLogin))) {
        echo '<a href="edit.php?user=' . $User['login'] . '">';
      }
      echo 'Edit';
      if ((UserCan ('edit_user')) || (!strcmp ($User['login'], $UserLogin))) {
        echo '</a>';
      }

      echo ' | ';

      /* Show the delete link only if the user can delete other users, but
       * don't show it for the anonymous user */
      if ((UserCan ('delete_user')) && (strcmp ($User['login'], 'anonymous'))) {
        echo '<a href="confirm.php?user=' . $User['login'] . '">';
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

    /* Show the user creation button only if the user is allowed */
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
  }
?>

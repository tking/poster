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

  $ModuleName = 'Login';
  $BlogRoot = '../';
  $TemplateDir = 'admin/template/';
  $PosterVersion = '1.1.0';
  
  ob_start ();

  /* Include config file and functions */
  require ($BlogRoot . 'config.php');
  require ($BlogRoot . 'include/poster.php');

  PosterSendSecurityHeaders (true);

  /* Disable error messages if debug is turned off in the config file;
   * otherwise, show all error and warning messages */
  error_reporting (0);
  if (isset ($Debug) && $Debug == 1) {
    error_reporting (E_ALL);
  }

  /* Read users */
  $Users = ReadUsers ();

  /* Restart session if cookie is present */
  PosterInitSession (false);

  /* Get some info about the user */
  list ($UserLogin, $UserName, $UserLink, $UserPerms) = UserInfo ();

  $LoginError = '';

  /* The user is not logged in, or the authentication token is invalid */
  if (!isset ($UserLogin)) {

    /* The user is submitting the login form */
    if ($_SERVER['REQUEST_METHOD'] === 'POST' &&
        isset ($_POST['login']) && isset ($_POST['password'])) {

      $Login = PosterStripControlChars (PosterPostString ('login', ''));
      $RawPassword = PosterPostString ('password', '');

      if ($Login !== '' &&
          $RawPassword !== '' &&
          isset ($Users[$Login]) &&
          PosterVerifyPassword ($RawPassword, $Users[$Login]['password'])) {

        /* Transparently upgrade legacy MD5 hashes to password_hash() */
        if (PosterNeedsPasswordRehash ($Users[$Login]['password'])) {
          $Users[$Login]['password'] = PosterHashPassword ($RawPassword);
          WriteUsers ();
        }

        PosterInitSession (true);
        if (session_status () === PHP_SESSION_ACTIVE) {
          session_regenerate_id (true);
        }

        $_SESSION[$BlogUrl] = array (
          'login'          => $Login,
          'pw_fingerprint' => hash ('sha256', $Users[$Login]['password']),
          'perms'          => $Users[$Login]['perms'],
        );
        PosterCsrfToken ();
        session_write_close ();

        ob_end_clean ();
        header ('Location: show.php');
        exit;
      }
      else {
        usleep (200000);
        $LoginError = 'Invalid login or password.';
      }
    }

    /* Show the login form */
    ob_start ();
    include ($BlogRoot . $TemplateDir . 'header.php');
    $Header = ob_get_contents ();
    ob_end_clean ();
    echo TagsReplace ($Header, NULL);

    if ($LoginError !== '') {
      echo '<p style="text-align: center; color: #b00020"><strong>' .
           PosterEscapeHtml ($LoginError) . '</strong></p>' . "\n";
    }

    echo '<form method="post" action="index.php">
    <div style="text-align: center">
        <table style="display: inline; text-align: left; border: 0px">
            <tr>
                <td style="width: 30%">
                    <label for="login">Login</label>
                </td>
                <td style="width: 70%">
                    <input type="text" id="login" name="login" autocomplete="username" />
                </td>
            </tr>
            <tr>
                <td style="width: 30%">
                    <label for="password">Password</label>
                </td>
                <td style="width: 70%">
                    <input type="password" id="password" name="password" autocomplete="current-password" />
                </td>
            </tr>
            <tr>
                <td style="width: 30%">
                    <input type="submit" value="Login" />
                </td>
                <td style="width: 70%">
                    &nbsp;
                </td>
            </tr>
        </table>
    </div>
</form>' . "\n";

    /* Show footer */
    ob_start ();
    include ($BlogRoot . $TemplateDir . 'footer.php');
    $Footer = ob_get_contents ();
    ob_end_clean ();
    echo TagsReplace ($Footer, NULL);
  }

  /* If the user is logged in, redirect him */
  else {
    ob_end_clean ();
    header ('Location: show.php');
    exit;
  }

  ob_end_flush ();
?>

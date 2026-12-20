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

  $ModuleName = 'Logout';
  $BlogRoot = '../';
  $TemplateDir = 'admin/template/';
  $PosterVersion = '1.1.0';

  ob_start ();
  require ($BlogRoot . 'config.php');
  require ($BlogRoot . 'include/poster.php');

  PosterSendSecurityHeaders (true);

  if (PosterInitSession (false)) {
    if (isset ($_SESSION[$BlogUrl])) {
      unset ($_SESSION[$BlogUrl]);
    }

    if (count ($_SESSION) === 0 || (count ($_SESSION) === 1 && isset ($_SESSION['_csrf_token']))) {
      $_SESSION = array ();
      session_destroy ();
      setcookie ('Poster', '', array (
        'expires'  => time () - 3600,
        'path'     => '/',
        'secure'   => PosterIsHttps (),
        'httponly' => true,
        'samesite' => 'Lax',
      ));
    }
    else {
      session_write_close ();
    }
  }

  ob_end_clean ();
  header ('Location: index.php');
  exit;
?>

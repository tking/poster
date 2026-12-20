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

  $BlogRoot = '../';
  $TemplateDir = 'admin/template/';
  $PosterVersion = '1.1.0';

  if (!isset ($_COOKIE['Poster']) || !is_string ($_COOKIE['Poster']) || $_COOKIE['Poster'] === '') {
    header ('Location: index.php');
    exit;
  }

  ob_start ();
  require ($BlogRoot . 'config.php');
  require ($BlogRoot . 'include/poster.php');

  PosterSendSecurityHeaders (true);
  PosterInitSession (false);

  error_reporting (0);
  if (isset ($Debug) && $Debug == 1) {
    error_reporting (E_ALL);
  }

  umask (022);

  $Users = ReadUsers ();
  $Categories = ReadCategories ();

  list ($UserLogin, $UserName, $UserLink, $UserPerms) = UserInfo ();

  if (!isset ($UserLogin)) {
    ob_end_clean ();
    header ('Location: logout.php');
    exit;
  }

  $Posts = ReadPosts ();
?>

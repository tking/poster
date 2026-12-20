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

  function BlogAuthors ()
  {
    global $BlogRoot, $TemplateDir, $Users, $Posts;

    $BlogAuthors = '';

    $Counts = array ();
    $Index = PosterLoadIndex ();
    if (is_array ($Posts)) {
      foreach ($Posts as $PostId) {
        if (isset ($Index['posts'][$PostId]['author'])) {
          $AuthorLogin = $Index['posts'][$PostId]['author'];
          if (!isset ($Counts[$AuthorLogin])) {
            $Counts[$AuthorLogin] = 0;
          }
          $Counts[$AuthorLogin]++;
        }
      }
    }

    $ActiveAuthors = array ();
    foreach ($Users as $User) {
      $Login = $User['login'];
      $Num = isset ($Counts[$Login]) ? $Counts[$Login] : 0;
      if ($Num > 0) {
        $User['_count'] = $Num;
        $ActiveAuthors[] = $User;
      }
    }

    usort ($ActiveAuthors, function ($A, $B) {
      return strnatcasecmp ($A['name'], $B['name']);
    });

    $Total = count ($ActiveAuthors);
    for ($i = 0; $i < $Total; $i++) {
      $User = $ActiveAuthors[$i];
      $AuthorName = PosterEscapeHtml ($User['name']);
      $AuthorLink = PosterEscapeHtml (PosterSanitizeUrl ($User['link'], true));
      $AuthorPermalink = CreateBlogLink ('author=' . rawurlencode ($User['login']));
      $AuthorPostsNumber = $User['_count'];

      $V = array (
        'a.name'  => $AuthorName,
        'a.link'  => $AuthorLink,
        'a.plink' => $AuthorPermalink,
        'a.p_num' => $AuthorPostsNumber,
      );

      ob_start ();
      include ($BlogRoot . $TemplateDir . 'author.php');
      $Author = ob_get_contents ();
      ob_end_clean ();
      $BlogAuthors .= TagsReplace ($Author, $V);

      if ($i < ($Total - 1)) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'author-author_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        $BlogAuthors .= TagsReplace ($Spacer, NULL);
      }
    }

    return $BlogAuthors;
  }
?>

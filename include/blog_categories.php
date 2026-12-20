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

  function BlogCategories ()
  {
    global $BlogRoot, $TemplateDir, $Categories, $Posts;

    $BlogCategories = '';

    $Counts = array ();
    $Index = PosterLoadIndex ();
    if (is_array ($Posts)) {
      foreach ($Posts as $PostId) {
        if (isset ($Index['posts'][$PostId]['category'])) {
          $CatShort = $Index['posts'][$PostId]['category'];
          if (!isset ($Counts[$CatShort])) {
            $Counts[$CatShort] = 0;
          }
          $Counts[$CatShort]++;
        }
      }
    }

    $ActiveCategories = array ();
    foreach ($Categories as $Category) {
      $Short = $Category['short'];
      $Num = isset ($Counts[$Short]) ? $Counts[$Short] : 0;
      if ($Num > 0) {
        $Category['_count'] = $Num;
        $ActiveCategories[] = $Category;
      }
    }

    usort ($ActiveCategories, function ($A, $B) {
      return strnatcasecmp ($A['long'], $B['long']);
    });

    $Total = count ($ActiveCategories);
    for ($i = 0; $i < $Total; $i++) {
      $Cat = $ActiveCategories[$i];
      $CategoryName = PosterEscapeHtml ($Cat['long']);
      $CategoryPermalink = CreateBlogLink ('category=' . rawurlencode ($Cat['short']));
      $CategoryPostsNumber = $Cat['_count'];

      $V = array (
        'c.name'  => $CategoryName,
        'c.plink' => $CategoryPermalink,
        'c.p_num' => $CategoryPostsNumber,
      );

      ob_start ();
      include ($BlogRoot . $TemplateDir . 'category.php');
      $Rendered = ob_get_contents ();
      ob_end_clean ();
      $BlogCategories .= TagsReplace ($Rendered, $V);

      if ($i < ($Total - 1)) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'category-category_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        $BlogCategories .= TagsReplace ($Spacer, $V);
      }
    }

    return $BlogCategories;
  }
?>

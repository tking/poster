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

  function BlogArchive ()
  {
    global $BlogRoot, $TemplateDir, $Posts;

    $BlogArchive = '';

    if (!is_array ($Posts) || count ($Posts) === 0) {
      return $BlogArchive;
    }

    $Buckets = array ();
    foreach ($Posts as $PostId) {
      $Ym = substr ((string) $PostId, 0, 6);
      if (!isset ($Buckets[$Ym])) {
        $Buckets[$Ym] = 0;
      }
      $Buckets[$Ym]++;
    }

    $Keys = array_keys ($Buckets);
    $Total = count ($Keys);

    for ($Idx = 0; $Idx < $Total; $Idx++) {
      $Ym = $Keys[$Idx];
      $ArchiveYear = substr ($Ym, 0, 4);
      $ArchiveMonth = substr ($Ym, 4, 2);
      $ArchivePermalink = CreateBlogLink ('archive=' . $Ym);
      $ArchivePostsNumber = $Buckets[$Ym];

      $V = array (
        'a.year'  => $ArchiveYear,
        'a.month' => $ArchiveMonth,
        'a.plink' => $ArchivePermalink,
        'a.p_num' => $ArchivePostsNumber,
      );

      ob_start ();
      include ($BlogRoot . $TemplateDir . 'archive.php');
      $Archive = ob_get_contents ();
      ob_end_clean ();
      $BlogArchive .= TagsReplace ($Archive, $V);

      if ($Idx < ($Total - 1)) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'archive-archive_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        $BlogArchive .= TagsReplace ($Spacer, NULL);
      }
    }

    return $BlogArchive;
  }
?>

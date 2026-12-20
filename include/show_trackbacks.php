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

  function ShowTrackbacks ($PostId)
  {
    global $BlogRoot, $TemplateDir, $Trackbacks;

    if (isset ($Trackbacks[$PostId]) && is_array ($Trackbacks[$PostId])) {
      $PostTrackbacks = $Trackbacks[$PostId];
      unset ($PostTrackbacks['post_id']);
      $PostTrackbacks = array_values ($PostTrackbacks);
    }
    else {
      $PostTrackbacks = ReadPostTrackbacks ($PostId);
    }

    $PostPermalink = CreateBlogLink ('trackback=' . $PostId);
    $Total = count ($PostTrackbacks);

    for ($i = 0; $i < $Total; $i++) {
      $TrackbackId = $PostTrackbacks[$i];

      $TrackbackYear = substr ($TrackbackId, 0, 4);
      $TrackbackMonth = substr ($TrackbackId, 4, 2);
      $TrackbackDay = substr ($TrackbackId, 6, 2);
      $TrackbackHour = substr ($TrackbackId, 8, 2);
      $TrackbackMinute = substr ($TrackbackId, 10, 2);
      $TrackbackSecond = substr ($TrackbackId, 12, 2);
      $TrackbackPermalink = $PostPermalink . '#_' . $TrackbackId;

      $Trackback = ParseTrackback ($PostId, $TrackbackId);
      if ($Trackback === NULL) {
        continue;
      }

      $SafeUrl = PosterSanitizeUrl ($Trackback['url'], false);
      if ($SafeUrl === '') {
        $SafeUrl = $TrackbackPermalink;
      }

      $V = array (
        'p.id'      => $PostId,
        'p.plink'   => $PostPermalink,
        't.id'      => $TrackbackId,
        't.year'    => $TrackbackYear,
        't.month'   => $TrackbackMonth,
        't.day'     => $TrackbackDay,
        't.hour'    => $TrackbackHour,
        't.min'     => $TrackbackMinute,
        't.sec'     => $TrackbackSecond,
        't.plink'   => $TrackbackPermalink,
        't.url'     => PosterEscapeHtml ($SafeUrl),
        't.b_name'  => PosterEscapeHtml ($Trackback['blog_name']),
        't.title'   => PosterEscapeHtml ($Trackback['title']),
        't.excerpt' => PosterEscapeHtml ($Trackback['excerpt']),
      );

      ob_start ();
      include ($BlogRoot . $TemplateDir . 'trackback.php');
      $Rendered = ob_get_contents ();
      ob_end_clean ();
      echo TagsReplace ($Rendered, $V);

      if ($i < ($Total - 1)) {
        ob_start ();
        include ($BlogRoot . $TemplateDir . 'trackback-trackback_spacer.php');
        $Spacer = ob_get_contents ();
        ob_end_clean ();
        echo TagsReplace ($Spacer, NULL);
      }
    }
  }
?>

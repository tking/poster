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

  /**
   * Parse only the header fields (AUTHOR, CATEGORY, TITLE) of a post file
   * without reading or regex-scanning the entire body.
   */
  function ParsePostHeader ($PostId)
  {
    global $BlogRoot, $DataDir;

    if (!PosterValidateId ($PostId)) {
      return null;
    }

    $Path = $BlogRoot . $DataDir . $PostId . '/post';
    $Handle = @fopen ($Path, 'r');
    if ($Handle === false) {
      return null;
    }

    $Post = array (
      'author'   => '',
      'category' => '',
      'title'    => '',
    );

    if (flock ($Handle, LOCK_SH)) {
      for ($LineNum = 0; $LineNum < 5; $LineNum++) {
        $Line = fgets ($Handle);
        if ($Line === false) {
          break;
        }
        $Line = rtrim ($Line, "\r\n");

        if (strncmp ($Line, 'AUTHOR: ', 8) === 0) {
          $Post['author'] = substr ($Line, 8);
        }
        else if (strncmp ($Line, 'CATEGORY: ', 10) === 0) {
          $Post['category'] = substr ($Line, 10);
        }
        else if (strncmp ($Line, 'TITLE: ', 7) === 0) {
          $Post['title'] = substr ($Line, 7);
          break;
        }
        else {
          break;
        }
      }
      flock ($Handle, LOCK_UN);
    }

    fclose ($Handle);
    return $Post;
  }

  /**
   * Count valid 14-digit item files inside a post's comments or trackbacks directory.
   */
  function PosterCountDirItems ($DirPath)
  {
    if (!is_dir ($DirPath)) {
      return 0;
    }

    $Handle = @opendir ($DirPath);
    if ($Handle === false) {
      return 0;
    }

    $Count = 0;
    while (($Item = readdir ($Handle)) !== false) {
      if (strlen ($Item) === 14 && ctype_digit ($Item) && is_file ($DirPath . '/' . $Item)) {
        $Count++;
      }
    }
    closedir ($Handle);

    return $Count;
  }

  /**
   * Return path to the metadata index cache file.
   */
  function PosterGetIndexPath ()
  {
    global $BlogRoot, $DataDir;

    return $BlogRoot . $DataDir . '.poster_index.json';
  }

  /**
   * Invalidate both in-memory and on-disk post metadata index caches.
   */
  function PosterInvalidateIndex ()
  {
    $GLOBALS['PosterIndexCache'] = null;
    $IndexPath = PosterGetIndexPath ();
    if (is_file ($IndexPath)) {
      @unlink ($IndexPath);
    }
  }

  /**
   * Load the post metadata index from memory or disk, rebuilding if stale or missing.
   */
  function PosterLoadIndex ()
  {
    global $BlogRoot, $DataDir;

    if (isset ($GLOBALS['PosterIndexCache']) && is_array ($GLOBALS['PosterIndexCache'])) {
      return $GLOBALS['PosterIndexCache'];
    }

    $DataPath = $BlogRoot . $DataDir;
    $DataMtime = @filemtime ($DataPath);
    $IndexPath = PosterGetIndexPath ();

    if (is_file ($IndexPath)) {
      $Raw = @file_get_contents ($IndexPath);
      if ($Raw !== false) {
        $Decoded = json_decode ($Raw, true);
        if (is_array ($Decoded) &&
            isset ($Decoded['version'], $Decoded['data_mtime'], $Decoded['generated_at'], $Decoded['posts']) &&
            $Decoded['version'] === 1 &&
            $Decoded['data_mtime'] === $DataMtime &&
            is_array ($Decoded['posts']) &&
            (time () - (int) $Decoded['generated_at']) <= 300) {
          $GLOBALS['PosterIndexCache'] = $Decoded;
          return $Decoded;
        }
      }
    }

    $Posts = array ();
    $Handle = @opendir ($DataPath);
    if ($Handle !== false) {
      while (($Item = readdir ($Handle)) !== false) {
        if (strlen ($Item) !== 14 || !ctype_digit ($Item)) {
          continue;
        }
        $PostDir = $DataPath . $Item;
        if (!is_dir ($PostDir) || !is_file ($PostDir . '/post')) {
          continue;
        }
        $Header = ParsePostHeader ($Item);
        if ($Header === null) {
          continue;
        }
        $Posts[$Item] = array (
          'author'     => $Header['author'],
          'category'   => $Header['category'],
          'comments'   => PosterCountDirItems ($PostDir . '/comments'),
          'trackbacks' => PosterCountDirItems ($PostDir . '/trackbacks'),
        );
      }
      closedir ($Handle);
    }

    krsort ($Posts, SORT_STRING);

    $Index = array (
      'version'      => 1,
      'data_mtime'   => $DataMtime === false ? 0 : $DataMtime,
      'generated_at' => time (),
      'posts'        => $Posts,
    );

    $Encoded = json_encode ($Index);
    if ($Encoded !== false) {
      @LockedFileWrite ($IndexPath, $Encoded);
    }

    $GLOBALS['PosterIndexCache'] = $Index;
    return $Index;
  }

  /**
   * Read and sort comment IDs for a single post on demand.
   */
  function ReadPostComments ($PostId)
  {
    global $BlogRoot, $DataDir, $CommentsOrder;

    if (!PosterValidateId ($PostId)) {
      return array ();
    }

    $Dir = $BlogRoot . $DataDir . $PostId . '/comments';
    $PostComments = array ();

    if (is_dir ($Dir)) {
      $Content = @opendir ($Dir);
      if ($Content !== false) {
        while (($Item = readdir ($Content)) !== false) {
          if (IsComment ($PostId, $Item)) {
            $PostComments[] = $Item;
          }
        }
        closedir ($Content);
      }
    }

    if (count ($PostComments) > 0) {
      if (isset ($CommentsOrder) && $CommentsOrder === 'Reverse') {
        rsort ($PostComments, SORT_STRING);
      }
      else {
        sort ($PostComments, SORT_STRING);
      }
    }

    return $PostComments;
  }

  /**
   * Read and sort trackback IDs for a single post on demand.
   */
  function ReadPostTrackbacks ($PostId)
  {
    global $BlogRoot, $DataDir, $TrackbacksOrder;

    if (!PosterValidateId ($PostId)) {
      return array ();
    }

    $Dir = $BlogRoot . $DataDir . $PostId . '/trackbacks';
    $PostTrackbacks = array ();

    if (is_dir ($Dir)) {
      $Content = @opendir ($Dir);
      if ($Content !== false) {
        while (($Item = readdir ($Content)) !== false) {
          if (IsTrackback ($PostId, $Item)) {
            $PostTrackbacks[] = $Item;
          }
        }
        closedir ($Content);
      }
    }

    if (count ($PostTrackbacks) > 0) {
      if (isset ($TrackbacksOrder) && $TrackbacksOrder === 'Reverse') {
        rsort ($PostTrackbacks, SORT_STRING);
      }
      else {
        sort ($PostTrackbacks, SORT_STRING);
      }
    }

    return $PostTrackbacks;
  }

  /**
   * Compute a stable HTTP ETag fingerprint for public cacheable blog views.
   */
  function PosterComputeETag ($Context, $Query, $PageNumber)
  {
    global $BlogRoot, $PosterVersion;

    $Index = PosterLoadIndex ();
    $LatestPost = '';
    $TotalComments = 0;
    $TotalTrackbacks = 0;

    foreach ($Index['posts'] as $PostId => $Meta) {
      if ($LatestPost === '' || $PostId > $LatestPost) {
        $LatestPost = $PostId;
      }
      $TotalComments += (int) $Meta['comments'];
      $TotalTrackbacks += (int) $Meta['trackbacks'];
    }

    $ConfigMtime = @filemtime ($BlogRoot . 'config.php');
    $CategoriesMtime = @filemtime ($BlogRoot . 'categories');
    $UsersMtime = @filemtime ($BlogRoot . 'users');

    $Payload = implode ('|', array (
      (string) $PosterVersion,
      (string) $Context,
      (string) $Query,
      (string) $PageNumber,
      (string) count ($Index['posts']),
      $LatestPost,
      (string) $TotalComments,
      (string) $TotalTrackbacks,
      (string) $Index['data_mtime'],
      (string) ($ConfigMtime === false ? 0 : $ConfigMtime),
      (string) ($CategoriesMtime === false ? 0 : $CategoriesMtime),
      (string) ($UsersMtime === false ? 0 : $UsersMtime),
    ));

    return '"' . sha1 ($Payload) . '"';
  }
?>

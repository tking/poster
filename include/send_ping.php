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

  function SendPing ($Url, $PostId, $Title, $Excerpt)
  {
    global $BlogTitle, $PosterVersion;

    $Url = trim ((string) $Url);
    if ($Url === '') {
      return FALSE;
    }

    $Parsed = @parse_url ($Url);
    if ($Parsed === FALSE || empty ($Parsed['scheme']) || empty ($Parsed['host'])) {
      return FALSE;
    }

    $Scheme = strtolower ($Parsed['scheme']);
    if ($Scheme !== 'http' && $Scheme !== 'https') {
      return FALSE;
    }

    $Host = PosterStripControlChars ($Parsed['host']);
    $Port = isset ($Parsed['port']) ? (int) $Parsed['port'] : ($Scheme === 'https' ? 443 : 80);
    if ($Port < 1 || $Port > 65535) {
      return FALSE;
    }

    /* SSRF protection: resolve host and block loopback/private/reserved IPs */
    $Ips = @gethostbynamel ($Host);
    if ($Ips === FALSE || count ($Ips) === 0) {
      return FALSE;
    }
    foreach ($Ips as $Ip) {
      if (filter_var ($Ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === FALSE) {
        return FALSE;
      }
    }

    $Path = isset ($Parsed['path']) && $Parsed['path'] !== '' ? $Parsed['path'] : '/';
    $Path = PosterStripControlChars ($Path);
    if (isset ($Parsed['query']) && $Parsed['query'] !== '') {
      $Path .= '?' . PosterStripControlChars ($Parsed['query']);
    }

    $PostLink = str_replace ('&amp;', '&', CreateBlogLink ('post=' . $PostId));
    $Query = http_build_query (array (
      'url'       => $PostLink,
      'blog_name' => (string) $BlogTitle,
      'title'     => (string) $Title,
      'excerpt'   => (string) $Excerpt,
    ));

    $Request = 'POST ' . $Path . ' HTTP/1.1' . "\r\n" .
               'Host: ' . $Host . "\r\n" .
               'Content-Type: application/x-www-form-urlencoded' . "\r\n" .
               'Content-Length: ' . strlen ($Query) . "\r\n" .
               'User-Agent: Poster/' . PosterStripControlChars ((string) $PosterVersion) . "\r\n" .
               'Connection: close' . "\r\n\r\n" .
               $Query;

    $Target = ($Scheme === 'https' ? 'tls://' : 'tcp://') . $Host . ':' . $Port;
    $ErrNo = 0;
    $ErrStr = '';
    $Handle = @stream_socket_client ($Target, $ErrNo, $ErrStr, 5);
    if ($Handle === FALSE) {
      return FALSE;
    }

    stream_set_timeout ($Handle, 5);
    $Written = @fwrite ($Handle, $Request);
    fclose ($Handle);

    return $Written !== FALSE;
  }
?>

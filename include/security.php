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
   * Determine whether the current request arrived over HTTPS.
   */
  function PosterIsHttps ()
  {
    if (!empty ($_SERVER['HTTPS']) && strtolower ((string) $_SERVER['HTTPS']) !== 'off') {
      return true;
    }
    if (isset ($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) {
      return true;
    }
    if (!empty ($_SERVER['HTTP_X_FORWARDED_PROTO']) &&
        strtolower ((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
      return true;
    }

    return false;
  }

  /**
   * Send baseline security response headers if headers have not yet been sent.
   */
  function PosterSendSecurityHeaders ($NoStore = false)
  {
    if (headers_sent ()) {
      return;
    }

    header ('X-Content-Type-Options: nosniff');
    header ('X-Frame-Options: SAMEORIGIN');
    header ('Referrer-Policy: strict-origin-when-cross-origin');

    if ($NoStore) {
      header ('Cache-Control: no-store, no-cache, must-revalidate');
      header ('Pragma: no-cache');
    }
  }

  /**
   * Initialize the Poster PHP session with hardened cookie parameters.
   */
  function PosterInitSession ($CreateIfMissing = false)
  {
    if (session_status () === PHP_SESSION_ACTIVE) {
      return true;
    }

    $HasCookie = isset ($_COOKIE['Poster']) && is_string ($_COOKIE['Poster']) && $_COOKIE['Poster'] !== '';
    if (!$CreateIfMissing && !$HasCookie) {
      return false;
    }

    if (!headers_sent ()) {
      ini_set ('session.use_strict_mode', '1');
      ini_set ('session.use_only_cookies', '1');
      session_name ('Poster');
      session_set_cookie_params (array (
        'lifetime' => 60 * 60 * 24 * 7,
        'path'     => '/',
        'secure'   => PosterIsHttps (),
        'httponly' => true,
        'samesite' => 'Lax',
      ));
    }
    else {
      session_name ('Poster');
    }

    return @session_start ();
  }

  /**
   * Return the current session's CSRF token, generating one if needed.
   */
  function PosterCsrfToken ()
  {
    if (session_status () !== PHP_SESSION_ACTIVE) {
      PosterInitSession (true);
    }

    if (empty ($_SESSION['_csrf_token']) || !is_string ($_SESSION['_csrf_token'])) {
      $_SESSION['_csrf_token'] = bin2hex (random_bytes (32));
    }

    return $_SESSION['_csrf_token'];
  }

  /**
   * Emit a hidden HTML input carrying the session CSRF token.
   */
  function PosterCsrfField ()
  {
    return '<input type="hidden" name="csrf_token" value="' .
           PosterEscapeHtml (PosterCsrfToken ()) . '" />';
  }

  /**
   * Verify the submitted CSRF token against the active session token.
   */
  function PosterVerifyCsrfToken ()
  {
    if (session_status () !== PHP_SESSION_ACTIVE) {
      return false;
    }

    $SessionToken = isset ($_SESSION['_csrf_token']) && is_string ($_SESSION['_csrf_token'])
      ? $_SESSION['_csrf_token']
      : '';
    $SubmittedToken = PosterPostString ('csrf_token', '');

    if ($SessionToken === '' || $SubmittedToken === '') {
      return false;
    }

    return hash_equals ($SessionToken, $SubmittedToken);
  }

  /**
   * Escape text safely for UTF-8 HTML/XML output.
   */
  function PosterEscapeHtml ($Value)
  {
    return htmlspecialchars ((string) $Value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }

  /**
   * Escape text safely for inclusion inside XML CDATA sections.
   */
  function PosterEscapeCdata ($Value)
  {
    return str_replace (']]>', ']]]]><![CDATA[>', (string) $Value);
  }

  /**
   * Safely read a string from $_POST without legacy stripslashes corruption.
   */
  function PosterPostString ($Key, $Default = '')
  {
    if (!isset ($_POST[$Key]) || !is_string ($_POST[$Key])) {
      return $Default;
    }

    return $_POST[$Key];
  }

  /**
   * Safely read a string from $_GET without legacy stripslashes corruption.
   */
  function PosterGetString ($Key, $Default = '')
  {
    if (!isset ($_GET[$Key]) || !is_string ($_GET[$Key])) {
      return $Default;
    }

    return $_GET[$Key];
  }

  /**
   * Strip CR, LF, and NUL bytes from single-line metadata fields.
   */
  function PosterStripControlChars ($Value)
  {
    return str_replace (array ("\r", "\n", "\0"), '', (string) $Value);
  }

  /**
   * Validate a 14-digit YYYYMMDDHHMMSS post/comment/trackback identifier.
   */
  function PosterValidateId ($Id)
  {
    return is_string ($Id) && preg_match ('/^\d{14}$/', $Id) === 1;
  }

  /**
   * Validate a user login or category short slug.
   */
  function PosterValidateSlug ($Slug)
  {
    return is_string ($Slug) && preg_match ('/^[a-z0-9][a-z0-9_.-]{0,63}$/i', $Slug) === 1;
  }

  /**
   * Validate a URL for safe use in href/src attributes (blocks javascript:/data: etc.).
   */
  function PosterSanitizeUrl ($Url, $AllowRelativeHash = true)
  {
    $Url = trim (PosterStripControlChars ((string) $Url));
    if ($Url === '') {
      return '';
    }

    if ($AllowRelativeHash) {
      if ($Url[0] === '#' || $Url[0] === '?') {
        return $Url;
      }
      if ($Url[0] === '/' && (!isset ($Url[1]) || $Url[1] !== '/')) {
        return $Url;
      }
    }

    $Parts = @parse_url ($Url);
    if ($Parts === false) {
      return '';
    }

    if (isset ($Parts['scheme'])) {
      $Scheme = strtolower ($Parts['scheme']);
      if (!in_array ($Scheme, array ('http', 'https', 'mailto'), true)) {
        return '';
      }
      if (($Scheme === 'http' || $Scheme === 'https') && empty ($Parts['host'])) {
        return '';
      }
      return $Url;
    }

    /* Allow simple relative paths like index.php?post=... without a scheme */
    if ($AllowRelativeHash && strpos ($Url, ':') === false) {
      return $Url;
    }

    return '';
  }

  /**
   * Sanitize comment HTML against an allowed-tag list and strip dangerous attributes/URLs.
   */
  function PosterSanitizeHtml ($Html, $AllowedTags)
  {
    $Html = (string) $Html;
    $AllowedList = array ();

    if (is_string ($AllowedTags) && trim ($AllowedTags) !== '') {
      if (preg_match_all ('/<\s*([a-z0-9]+)\s*\/?>/i', $AllowedTags, $Matches)) {
        foreach ($Matches[1] as $Tag) {
          $AllowedList[] = strtolower ($Tag);
        }
      }
      else {
        foreach (explode (',', $AllowedTags) as $Tag) {
          $Tag = strtolower (trim ($Tag, " \t\n\r\0\x0B<>"));
          if ($Tag !== '') {
            $AllowedList[] = $Tag;
          }
        }
      }
    }
    $AllowedList = array_values (array_unique ($AllowedList));

    if (count ($AllowedList) === 0) {
      return strip_tags ($Html);
    }

    /* Strip disallowed tags first */
    $Clean = strip_tags ($Html, '<' . implode ('><', $AllowedList) . '>');

    if (class_exists ('DOMDocument')) {
      $PrevErrors = libxml_use_internal_errors (true);
      $Dom = new DOMDocument ('1.0', 'UTF-8');
      $Wrapped = '<?xml encoding="utf-8" ?><div id="__poster_root__">' . $Clean . '</div>';
      $Loaded = $Dom->loadHTML ($Wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR);
      libxml_clear_errors ();
      libxml_use_internal_errors ($PrevErrors);

      if ($Loaded) {
        $AllowedAttributes = array (
          'a'   => array ('href', 'title', 'rel'),
          'img' => array ('src', 'alt', 'title', 'width', 'height'),
        );

        $Root = $Dom->getElementById ('__poster_root__');
        if ($Root !== null) {
          $Queue = array ();
          foreach ($Root->childNodes as $Child) {
            $Queue[] = $Child;
          }

          while (count ($Queue) > 0) {
            $Node = array_shift ($Queue);
            if ($Node->nodeType !== XML_ELEMENT_NODE) {
              continue;
            }

            $TagName = strtolower ($Node->nodeName);
            if (!in_array ($TagName, $AllowedList, true)) {
              if ($Node->parentNode !== null) {
                $Node->parentNode->removeChild ($Node);
              }
              continue;
            }

            $KeepAttrs = isset ($AllowedAttributes[$TagName]) ? $AllowedAttributes[$TagName] : array ();
            $ToRemove = array ();
            if ($Node->hasAttributes ()) {
              foreach ($Node->attributes as $Attr) {
                $AttrName = strtolower ($Attr->nodeName);
                if (!in_array ($AttrName, $KeepAttrs, true)) {
                  $ToRemove[] = $Attr->nodeName;
                  continue;
                }
                if ($AttrName === 'href' || $AttrName === 'src') {
                  $SafeUrl = PosterSanitizeUrl ($Attr->nodeValue, false);
                  if ($SafeUrl === '') {
                    $ToRemove[] = $Attr->nodeName;
                  }
                  else {
                    $Attr->nodeValue = $SafeUrl;
                  }
                }
              }
            }
            foreach ($ToRemove as $AttrName) {
              $Node->removeAttribute ($AttrName);
            }

            if ($TagName === 'a' && $Node->hasAttribute ('href')) {
              $Node->setAttribute ('rel', 'nofollow noopener noreferrer');
            }

            foreach ($Node->childNodes as $Child) {
              $Queue[] = $Child;
            }
          }

          $Result = '';
          foreach ($Root->childNodes as $Child) {
            $Result .= $Dom->saveHTML ($Child);
          }
          return $Result;
        }
      }
    }

    /* Fallback if ext-dom is unavailable: strip event handlers and dangerous schemes */
    $Clean = preg_replace ('/\s+on[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $Clean);
    $Clean = preg_replace ('/\s+style\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $Clean);
    $Clean = preg_replace ('/\b(?:javascript|vbscript|data)\s*:/i', '', $Clean);
    return $Clean;
  }

  /**
   * Hash a password using PHP's modern password_hash().
   */
  function PosterHashPassword ($Password)
  {
    return password_hash ((string) $Password, PASSWORD_DEFAULT);
  }

  /**
   * Verify a plaintext password against either a modern password_hash() or legacy MD5 hash.
   */
  function PosterVerifyPassword ($Password, $StoredHash)
  {
    $Password = (string) $Password;
    $StoredHash = (string) $StoredHash;

    if ($StoredHash === '' || $StoredHash === '*') {
      return false;
    }

    if (preg_match ('/^[a-f0-9]{32}$/i', $StoredHash) === 1) {
      return hash_equals (strtolower ($StoredHash), md5 ($Password));
    }

    return password_verify ($Password, $StoredHash);
  }

  /**
   * Check whether a stored password hash should be upgraded to modern password_hash().
   */
  function PosterNeedsPasswordRehash ($StoredHash)
  {
    $StoredHash = (string) $StoredHash;
    if (preg_match ('/^[a-f0-9]{32}$/i', $StoredHash) === 1) {
      return true;
    }

    return password_needs_rehash ($StoredHash, PASSWORD_DEFAULT);
  }

  /**
   * Return current adjusted timestamp in seconds according to $TimeOffset.
   */
  function PosterCurrentTimestamp ()
  {
    global $TimeOffset;

    $Offset = 0;
    if (isset ($TimeOffset) && is_numeric ($TimeOffset)) {
      $Offset = (int) $TimeOffset;
    }

    return time () + ($Offset * 3600);
  }
?>

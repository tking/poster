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

  function CaptchaDecrypt ($Token)
  {
    global $CaptchaSecretKey;

    if (!is_string ($Token) || $Token === '') {
      return '';
    }

    $Raw = base64_decode (strtr ($Token, '-_', '+/'), true);
    if ($Raw === FALSE || strlen ($Raw) < 2) {
      return '';
    }

    $Mode = $Raw[0];
    $Body = substr ($Raw, 1);
    $Key = hash ('sha256', (string) $CaptchaSecretKey, true);
    $Payload = '';

    if ($Mode === 'G' && function_exists ('openssl_decrypt') && strlen ($Body) > 28) {
      $Iv = substr ($Body, 0, 12);
      $Tag = substr ($Body, 12, 16);
      $Ciphertext = substr ($Body, 28);
      $Decrypted = openssl_decrypt ($Ciphertext, 'aes-256-gcm', $Key, OPENSSL_RAW_DATA, $Iv, $Tag);
      if ($Decrypted !== FALSE) {
        $Payload = $Decrypted;
      }
    }
    else if ($Mode === 'C' && function_exists ('openssl_decrypt') && strlen ($Body) > 48) {
      $Iv = substr ($Body, 0, 16);
      $Mac = substr ($Body, 16, 32);
      $Ciphertext = substr ($Body, 48);
      $ExpectedMac = hash_hmac ('sha256', $Iv . $Ciphertext, $Key, true);
      if (hash_equals ($ExpectedMac, $Mac)) {
        $Decrypted = openssl_decrypt ($Ciphertext, 'aes-256-cbc', $Key, OPENSSL_RAW_DATA, $Iv);
        if ($Decrypted !== FALSE) {
          $Payload = $Decrypted;
        }
      }
    }
    else if ($Mode === 'H' && strlen ($Body) > 40) {
      $Nonce = substr ($Body, 0, 8);
      $Mac = substr ($Body, 8, 32);
      $Candidate = substr ($Body, 40);
      $ExpectedMac = hash_hmac ('sha256', $Nonce . '|' . $Candidate, $Key, true);
      if (hash_equals ($ExpectedMac, $Mac)) {
        $Payload = $Candidate;
      }
    }

    if ($Payload === '' || strpos ($Payload, ':') === false) {
      return '';
    }

    list ($TsStr, $Word) = explode (':', $Payload, 2);
    if (!ctype_digit ($TsStr)) {
      return '';
    }

    /* Expire CAPTCHA challenges after 30 minutes to limit replay */
    if (abs (time () - (int) $TsStr) > 1800) {
      return '';
    }

    return $Word;
  }
?>

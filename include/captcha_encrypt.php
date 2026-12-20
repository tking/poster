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

  function CaptchaEncrypt ($Word)
  {
    global $CaptchaSecretKey;

    $Word = (string) $Word;
    $Key = hash ('sha256', (string) $CaptchaSecretKey, true);
    $Payload = time () . ':' . $Word;

    if (function_exists ('openssl_encrypt')) {
      $Ciphers = openssl_get_cipher_methods (true);
      if (in_array ('aes-256-gcm', $Ciphers, true)) {
        $Iv = random_bytes (12);
        $Tag = '';
        $Ciphertext = openssl_encrypt ($Payload, 'aes-256-gcm', $Key, OPENSSL_RAW_DATA, $Iv, $Tag, '', 16);
        if ($Ciphertext !== FALSE) {
          return rtrim (strtr (base64_encode ('G' . $Iv . $Tag . $Ciphertext), '+/', '-_'), '=');
        }
      }

      if (in_array ('aes-256-cbc', $Ciphers, true)) {
        $Iv = random_bytes (16);
        $Ciphertext = openssl_encrypt ($Payload, 'aes-256-cbc', $Key, OPENSSL_RAW_DATA, $Iv);
        if ($Ciphertext !== FALSE) {
          $Mac = hash_hmac ('sha256', $Iv . $Ciphertext, $Key, true);
          return rtrim (strtr (base64_encode ('C' . $Iv . $Mac . $Ciphertext), '+/', '-_'), '=');
        }
      }
    }

    /* Pure-PHP HMAC fallback if OpenSSL extension is unavailable */
    $Nonce = random_bytes (8);
    $Hmac = hash_hmac ('sha256', $Nonce . '|' . $Payload, $Key, true);
    return rtrim (strtr (base64_encode ('H' . $Nonce . $Hmac . $Payload), '+/', '-_'), '=');
  }
?>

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

  function CaptchaDecrypt ($Word)
  {
    global $CaptchaSecretKey;

    /* Get some values needed for decryption */
    $Size = mcrypt_get_iv_size (MCRYPT_RIJNDAEL_128, MCRYPT_MODE_ECB);
    $Iv = mcrypt_create_iv ($Size, MCRYPT_RAND);

    /* Decrypt the word using the secret key */
    $Word = base64_decode ($Word);
    $Word = mcrypt_decrypt (MCRYPT_RIJNDAEL_128, $CaptchaSecretKey,
                            $Word, MCRYPT_MODE_ECB, $Iv);
    $Word = trim ($Word);

    return $Word;
  }
?>

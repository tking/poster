<?php

  /* Tell the user agent to treat the output as a JPEG image */
  header ("Content-type: image/jpeg");

  /* Disable error reporting, we don't want it enabled since the output of
   * the script is an image */
  error_reporting (0);

  /* Include configuration and functions */
  $BlogRoot = '../';
  require ($BlogRoot . 'config.php');
  require ($BlogRoot . 'include/poster.php');

  PosterSendSecurityHeaders (true);

  /* The default text is "<error>": it should never be displayed, anyway */
  $Secret = '<error>';

  /* Check the secret word is present in the request */
  $EncodedSecret = PosterGetString ('secret', '');
  if ($EncodedSecret !== '') {
    $Decoded = CaptchaDecrypt ($EncodedSecret);
    if ($Decoded !== '') {
      $Secret = $Decoded;
    }
  }

  /* Generate the captcha image */
  CaptchaImage ($Secret);
?>


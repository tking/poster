<div class="form-row captcha-row">
    <img class="captcha-image" src="<$CaptchaImage$>" width="280" height="115" alt="Captcha security image" />
</div>
<div class="form-row">
    <label for="security">Security code</label>
    <input type="text" id="security" name="security" autocomplete="off" required="required" />
    <input type="hidden" id="secret" name="secret" value="<$CaptchaSecret$>" />
</div>

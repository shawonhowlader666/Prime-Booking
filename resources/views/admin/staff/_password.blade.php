<label class="st-label" for="f-pass">Password <span style="color:#d4380d">*</span></label>
<div class="input-group">
    <input id="f-pass" type="text" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="off" minlength="8" required>
    <button type="button" class="btn btn-light border" style="font-size:12px;" onclick="(function(){const c='abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ23456789',r=crypto.getRandomValues(new Uint32Array(12));document.getElementById('f-pass').value=Array.from(r,n=>c[n%c.length]).join('')+'k7'})()">Generate</button>
    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="st-muted mt-1">8 or more characters with letters and numbers. The person must change it at the first sign-in.</div>

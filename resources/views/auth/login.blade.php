@extends('layouts.app', ['title' => 'Welcome back'])
@section('body')
<main class="loginwrap"><section class="login">
    <div class="brand"><div class="brandmark">↗</div>sportmaat</div>
    <h1>Make time to move.</h1><p>Your shared space for finding a time that works for both of you.</p>
    @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif
    <form method="post" action="{{ route('login') }}">@csrf
        <div class="field"><label for="username">Username</label><input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required autofocus></div>
        <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="primary">Log in</button>
    </form>
    <div class="divider">OR USE A PASSKEY</div><button class="secondary" id="passkey-login" type="button">⌁ &nbsp; Continue with passkey</button>
    <p class="passkey-note">A private little plan, shared between the two of you.</p>
</section></main>
<script>
document.querySelector('#passkey-login').addEventListener('click',async()=>{if(!window.PublicKeyCredential){alert('Passkeys are not supported in this browser.');return;}const decode=s=>Uint8Array.from(atob(s.replace(/-/g,'+').replace(/_/g,'/')),c=>c.charCodeAt(0)),encode=b=>btoa(String.fromCharCode(...new Uint8Array(b))).replace(/\+/g,'-').replace(/\//g,'_').replace(/=+$/,'');try{const csrf=document.querySelector('meta[name=csrf-token]').content,options=await fetch('{{ route('passkey.login-options') }}',{method:'POST',headers:{'X-CSRF-TOKEN':csrf,'Accept':'application/json'}}).then(r=>r.json());options.challenge=decode(options.challenge);const credential=await navigator.credentials.get({publicKey:options});const response=await fetch('{{ route('passkey.login') }}',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},body:JSON.stringify({id:credential.id,response:{clientDataJSON:encode(credential.response.clientDataJSON),authenticatorData:encode(credential.response.authenticatorData),signature:encode(credential.response.signature),userHandle:credential.response.userHandle?encode(credential.response.userHandle):null}})});if(!response.ok)throw new Error('Passkey sign-in failed.');location.href=(await response.json()).redirect;}catch(e){alert(e.message||'Passkey sign-in was cancelled.');}});
</script>
@endsection

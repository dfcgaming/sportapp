<?php

namespace App\Http\Controllers;

use App\Models\Passkey;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PasskeyController extends Controller
{
    public function options(Request $request): JsonResponse
    {
        $challenge = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $request->session()->put('passkey_challenge', $challenge);
        if ($request->user()) {
            return response()->json(['challenge' => $challenge, 'rp' => ['name' => config('app.name'), 'id' => $request->getHost()], 'user' => ['id' => $this->base64url((string) $request->user()->id), 'name' => $request->user()->username, 'displayName' => $request->user()->username], 'pubKeyCredParams' => [['type' => 'public-key', 'alg' => -7]], 'authenticatorSelection' => ['residentKey' => 'required', 'userVerification' => 'preferred'], 'attestation' => 'none']);
        }
        return response()->json(['challenge' => $challenge, 'rpId' => $request->getHost(), 'timeout' => 60000, 'userVerification' => 'preferred']);
    }

    public function loginOptions(Request $request): JsonResponse
    {
        $challenge = $this->base64url(random_bytes(32));
        $request->session()->put('passkey_challenge', $challenge);
        return response()->json(['challenge' => $challenge, 'rpId' => $request->getHost(), 'timeout' => 60000, 'userVerification' => 'preferred']);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'string', 'max:2048'], 'response.clientDataJSON' => ['required', 'string'], 'response.attestationObject' => ['required', 'string'], 'name' => ['nullable', 'string', 'max:80']]);
        $decode = fn (string $value): string|false => $this->decode($value);
        $client = $decode($data['response']['clientDataJSON']);
        $attestation = $decode($data['response']['attestationObject']);
        abort_if($client === false || $attestation === false, 422);
        $clientData = json_decode($client, true);
        abort_unless(is_array($clientData) && ($clientData['type'] ?? null) === 'webauthn.create'
            && hash_equals((string) $request->session()->pull('passkey_challenge', ''), (string) ($clientData['challenge'] ?? ''))
            && hash_equals($request->getSchemeAndHttpHost(), (string) ($clientData['origin'] ?? '')), 422);
        // The small CBOR decoder extracts the credential key from standard none-attestation responses.
        $parsed = $this->attestation($attestation);
        abort_unless($parsed !== null && $parsed['rpIdHash'] === hash('sha256', $request->getHost(), true)
            && (ord($parsed['flags']) & 0x41) === 0x41, 422);
        $id = $decode($data['id']);
        abort_unless($id !== false && hash_equals($parsed['credentialId'], $id), 422);
        Passkey::create(['user_id' => $request->user()->id, 'credential_id' => $data['id'], 'public_key' => base64_encode($parsed['coseKey']), 'name' => $data['name'] ?: 'Passkey']);
        return response()->json(['ok' => true]);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['id' => ['required', 'string', 'max:2048'], 'response.clientDataJSON' => ['required', 'string'], 'response.authenticatorData' => ['required', 'string'], 'response.signature' => ['required', 'string'], 'response.userHandle' => ['nullable', 'string']]);
        $passkey = Passkey::with('user')->where('credential_id', $data['id'])->first();
        abort_unless($passkey && $passkey->user, 422);
        $decode = fn (string $value): string|false => $this->decode($value);
        $client = $decode($data['response']['clientDataJSON']);
        $authenticatorData = $decode($data['response']['authenticatorData']);
        $signature = $decode($data['response']['signature']);
        abort_if($client === false || $authenticatorData === false || $signature === false || strlen($authenticatorData) < 37, 422);
        $clientData = json_decode($client, true);
        abort_unless(is_array($clientData) && ($clientData['type'] ?? null) === 'webauthn.get'
            && hash_equals((string) $request->session()->pull('passkey_challenge', ''), (string) ($clientData['challenge'] ?? ''))
            && hash_equals($request->getSchemeAndHttpHost(), (string) ($clientData['origin'] ?? ''))
            && hash_equals(hash('sha256', $request->getHost(), true), substr($authenticatorData, 0, 32))
            && (ord($authenticatorData[32]) & 0x01) === 0x01, 422);
        if ($data['response']['userHandle'] ?? null) {
            abort_unless(hash_equals($this->base64url((string) $passkey->user_id), $data['response']['userHandle']), 422);
        }
        $publicKey = $this->cosePublicKey(base64_decode($passkey->public_key, true) ?: '');
        abort_unless($publicKey && openssl_verify($authenticatorData.hash('sha256', $client, true), $signature, $publicKey, OPENSSL_ALGO_SHA256) === 1, 422);
        $count = unpack('N', substr($authenticatorData, 33, 4))[1];
        if ($count > 0) {
            abort_unless($count > $passkey->sign_count, 422);
            $passkey->update(['sign_count' => $count]);
        }
        Auth::login($passkey->user);
        $request->session()->regenerate();
        return response()->json(['ok' => true, 'redirect' => route('dashboard')]);
    }

    private function decode(string $value): string|false
    {
        $padded = strtr($value, '-_', '+/');
        return base64_decode($padded.str_repeat('=', (4 - strlen($padded) % 4) % 4), true);
    }

    private function base64url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function cosePublicKey(string $cose): string|false
    {
        $offset = 0;
        $key = $this->cbor($cose, $offset);
        if (! is_array($key) || ($key[1] ?? null) !== 2 || ($key[3] ?? null) !== -7 || ($key[-1] ?? null) !== 1 || ! isset($key[-2], $key[-3])) return false;
        $point = "\x04".$key[-2].$key[-3];
        $algorithm = hex2bin('301306072a8648ce3d020106082a8648ce3d030107');
        $bitString = "\x03".chr(strlen($point) + 1)."\x00".$point;
        $sequence = $this->der(0x30, $algorithm.$bitString);
        return "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($sequence), 64, "\n")."-----END PUBLIC KEY-----\n";
    }

    private function der(int $tag, string $value): string
    {
        $length = strlen($value);
        $lengthBytes = $length < 128 ? chr($length) : chr(0x80 | strlen(ltrim(pack('N', $length), "\0"))).ltrim(pack('N', $length), "\0");
        return chr($tag).$lengthBytes.$value;
    }

    /** @return array{rpIdHash:string,flags:string,credentialId:string,coseKey:string}|null */
    private function attestation(string $bytes): ?array
    {
        $offset = 0;
        $value = $this->cbor($bytes, $offset);
        if (! is_array($value) || ! isset($value['authData'])) return null;
        $auth = $value['authData'];
        if (! is_string($auth) || strlen($auth) < 55 || (ord($auth[32]) & 0x40) === 0) return null;
        $length = unpack('n', substr($auth, 53, 2))[1];
        if ($length < 1 || strlen($auth) < 55 + $length + 1) return null;
        $credentialId = substr($auth, 55, $length);
        $keyOffset = 55 + $length;
        $this->cbor($auth, $keyOffset);
        return ['rpIdHash' => substr($auth, 0, 32), 'flags' => $auth[32], 'credentialId' => $credentialId, 'coseKey' => substr($auth, 55 + $length, $keyOffset - 55 - $length)];
    }

    private function cbor(string $bytes, int &$offset): mixed
    {
        if (! isset($bytes[$offset])) return null;
        $initial = ord($bytes[$offset++]); $major = $initial >> 5; $additional = $initial & 31;
        if ($additional < 24) $length = $additional;
        elseif ($additional === 24) $length = ord($bytes[$offset++]);
        elseif ($additional === 25) { $length = unpack('n', substr($bytes, $offset, 2))[1]; $offset += 2; }
        elseif ($additional === 26) { $length = unpack('N', substr($bytes, $offset, 4))[1]; $offset += 4; }
        else return null;
        if ($major === 0) return $length;
        if ($major === 1) return -1 - $length;
        if ($major === 2 || $major === 3) { $result = substr($bytes, $offset, $length); $offset += $length; return $major === 3 ? $result : $result; }
        if ($major === 4) { $items = []; for ($i = 0; $i < $length; $i++) $items[] = $this->cbor($bytes, $offset); return $items; }
        if ($major === 5) { $items = []; for ($i = 0; $i < $length; $i++) { $key = $this->cbor($bytes, $offset); $items[$key] = $this->cbor($bytes, $offset); } return $items; }
        if ($major === 7) return $length === 20 ? false : ($length === 21 ? true : null);
        return null;
    }
}

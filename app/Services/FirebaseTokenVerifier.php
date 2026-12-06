<?php

namespace App\Services;

use App\Exceptions\FirebaseConfigurationException;
use App\Exceptions\InvalidFirebaseIdentity;
use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Factory;

class FirebaseTokenVerifier
{
    /**
     * @return array{uid: non-empty-string, email: non-empty-string, name: non-empty-string, photo_url: ?string, provider: 'google.com'}
     *
     * @throws FailedToVerifyToken
     * @throws InvalidFirebaseIdentity
     */
    public function verify(string $idToken): array
    {
        $credentials = config('services.firebase.credentials');

        if (! is_string($credentials) || $credentials === '' || ! is_file($credentials)) {
            throw new FirebaseConfigurationException('Firebase service account credentials are not configured.');
        }

        if (! is_readable($credentials)) {
            throw new FirebaseConfigurationException('Firebase service account credentials are not readable by the application.');
        }

        $serviceAccount = json_decode((string) file_get_contents($credentials), true);
        if (
            ! is_array($serviceAccount)
            || ! is_string($serviceAccount['project_id'] ?? null)
            || ! is_string($serviceAccount['client_email'] ?? null)
            || ! is_string($serviceAccount['private_key'] ?? null)
        ) {
            throw new FirebaseConfigurationException('The configured Firebase service account file is invalid.');
        }

        $auth = (new Factory)
            ->withServiceAccount($credentials)
            ->createAuth();

        $claims = $auth->verifyIdToken($idToken, true)->claims();
        $firebase = $claims->get('firebase');
        $uid = $claims->get('sub');
        $email = $claims->get('email');
        $name = $claims->get('name');
        $photo = $claims->get('picture');

        if (
            ! is_array($firebase)
            || ($firebase['sign_in_provider'] ?? null) !== 'google.com'
            || $claims->get('email_verified') !== true
            || ! is_string($uid)
            || $uid === ''
            || ! is_string($email)
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new InvalidFirebaseIdentity('The verified Firebase token does not contain an eligible Google identity.');
        }

        $name = is_string($name) ? trim($name) : '';
        $photoUrl = is_string($photo)
            && filter_var($photo, FILTER_VALIDATE_URL) !== false
            && parse_url($photo, PHP_URL_SCHEME) === 'https'
                ? $photo
                : null;

        return [
            'uid' => $uid,
            'email' => $email,
            'name' => $name !== '' ? $name : strstr($email, '@', true),
            'photo_url' => $photoUrl,
            'provider' => 'google.com',
        ];
    }
}

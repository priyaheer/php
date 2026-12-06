import './bootstrap';
import { initializeApp } from 'firebase/app';
import { getAuth, GoogleAuthProvider, signInWithPopup, signOut } from 'firebase/auth';

const firebaseConfig = {
    apiKey: import.meta.env.VITE_FIREBASE_API_KEY,
    authDomain: import.meta.env.VITE_FIREBASE_AUTH_DOMAIN,
    projectId: import.meta.env.VITE_FIREBASE_PROJECT_ID,
    storageBucket: import.meta.env.VITE_FIREBASE_STORAGE_BUCKET,
    messagingSenderId: import.meta.env.VITE_FIREBASE_MESSAGING_SENDER_ID,
    appId: import.meta.env.VITE_FIREBASE_APP_ID,
    measurementId: import.meta.env.VITE_FIREBASE_MEASUREMENT_ID,
};

const firebaseConfigComplete = Object.values(firebaseConfig).every(
    (value) => typeof value === 'string' && value.length > 0,
);
const firebaseAppIdValid = /^1:\d+:web:[a-f\d]+$/i.test(firebaseConfig.appId ?? '');
let firebaseAuth = null;
let firebaseConfigError = null;

if (firebaseConfigComplete && firebaseAppIdValid) {
    try {
        firebaseAuth = getAuth(initializeApp(firebaseConfig));
    } catch (error) {
        console.error('Firebase web configuration could not be initialized.', error);
        firebaseConfigError = 'Firebase configuration could not be initialized. Check the web app settings.';
    }
} else if (firebaseConfigComplete) {
    firebaseConfigError = 'The Firebase App ID is incomplete. Copy the full App ID from Firebase Console.';
} else {
    firebaseConfigError = 'Google sign-in is not configured yet. Please contact the administrator.';
}

const loginButton = document.querySelector('#google-sign-in');
const loginMessage = document.querySelector('#google-sign-in-message');

loginButton?.addEventListener('click', async () => {
    if (!firebaseAuth) {
        loginMessage.textContent = firebaseConfigError;
        return;
    }

    loginButton.disabled = true;
    loginButton.classList.add('button-loading');
    loginMessage.textContent = '';
    let signedInUser = null;

    try {
        const result = await signInWithPopup(firebaseAuth, new GoogleAuthProvider());
        signedInUser = result.user;
        const idToken = await result.user.getIdToken();
        const response = await fetch(loginButton.dataset.sessionUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ idToken }),
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            if (response.status === 401) {
                await signOut(firebaseAuth);
                signedInUser = null;
            }

            loginMessage.textContent = payload.message
                ?? 'Google sign-in could not be verified. Please try again.';
            return;
        }

        if (typeof payload.redirect !== 'string') {
            throw new Error('The server response did not include a redirect destination.');
        }

        window.location.assign(payload.redirect);
    } catch (error) {
        if (error?.code === 'auth/popup-closed-by-user' || error?.code === 'auth/cancelled-popup-request') {
            loginMessage.textContent = 'Sign-in was cancelled. You can try again when you are ready.';
        } else if (error?.code === 'auth/popup-blocked') {
            loginMessage.textContent = 'Your browser blocked the sign-in popup. Allow popups and try again.';
        } else if (error?.code === 'auth/unauthorized-domain') {
            loginMessage.textContent = 'This site is not authorized in Firebase. Add its domain in Firebase Authentication settings.';
        } else if (error instanceof TypeError && signedInUser) {
            loginMessage.textContent = 'Could not reach the server. Check your connection and try again.';
        } else {
            loginMessage.textContent = 'Sign-in could not be completed. Please try again.';
            console.error('Google sign-in failed.', error);
        }
    } finally {
        loginButton.disabled = false;
        loginButton.classList.remove('button-loading');
    }
});

document.querySelectorAll('[data-password-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.passwordToggle);
        const shouldShow = input.type === 'password';

        input.type = shouldShow ? 'text' : 'password';
        button.textContent = shouldShow ? 'Hide' : 'Show';
        button.setAttribute('aria-pressed', String(shouldShow));
    });
});

document.querySelectorAll('[data-logout-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        try {
            if (firebaseAuth) {
                await signOut(firebaseAuth);
            }
        } catch (error) {
            console.error('Firebase sign-out did not complete.', error);
        } finally {
            form.submit();
        }
    });
});

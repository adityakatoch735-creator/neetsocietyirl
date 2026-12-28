import { initializeApp } from 'https://www.gstatic.com/firebasejs/13.5.1/firebase-app.js';
import {
  getAuth,
  createUserWithEmailAndPassword,
  signInWithEmailAndPassword,
  updateProfile,
  sendEmailVerification,
  reload,
  getIdToken,
  onAuthStateChanged,
  GoogleAuthProvider,
  signInWithPopup
} from 'https://www.gstatic.com/firebasejs/13.5.1/firebase-auth.js';

const config = window.NEET_FIREBASE_CONFIG;
const form = document.getElementById('authForm');
if (config && config.apiKey && form) {
  const app = initializeApp(config);
  const auth = getAuth(app);
  const mode = form.dataset.authMode || 'signin';
  const statusBox = document.getElementById('firebaseStatus');
  const verifyPanel = document.getElementById('firebaseVerifyPanel');
  const verifyText = document.getElementById('firebaseVerifyText');
  const finishButton = document.getElementById('firebaseFinishSignup');
  const resendButton = document.getElementById('firebaseResend');
  const submitButton = form.querySelector('button[type="submit"]');
  const PROFILE_KEY = 'neetSocietyFirebaseSignupProfile';

  function showStatus(message, kind = 'info') {
    if (!statusBox) return;
    statusBox.hidden = false;
    statusBox.className = kind === 'error' ? 'alert err' : 'alert tip';
    statusBox.textContent = message;
  }

  function setBusy(busy, label) {
    if (submitButton) {
      submitButton.disabled = busy;
      if (!submitButton.dataset.originalText) submitButton.dataset.originalText = submitButton.textContent.trim();
      submitButton.textContent = busy ? label : submitButton.dataset.originalText;
    }
  }

  function formProfile() {
    const get = name => String(form.querySelector('[name="' + name + '"]')?.value || '').trim();
    return {
      name: get('name'),
      target_year: get('target_year'),
      class: get('class'),
      city: get('city')
    };
  }

  function saveProfile(profile) {
    try { sessionStorage.setItem(PROFILE_KEY, JSON.stringify(profile)); } catch (_) {}
  }

  function savedProfile() {
    try { return JSON.parse(sessionStorage.getItem(PROFILE_KEY) || '{}'); } catch (_) { return {}; }
  }

  function showVerifyPanel(user) {
    if (!verifyPanel) return;
    verifyPanel.hidden = false;
    if (user?.emailVerified) {
      verifyText.textContent = 'Your email is verified. Continue to connect your NEET Society account and open your roadmap.';
      if (finishButton) finishButton.disabled = false;
    } else {
      verifyText.textContent = 'We sent a verification link to ' + (user?.email || 'your email') + '. Verify it, return to this page, then press “I’ve verified my email”.';
      if (finishButton) finishButton.disabled = false;
    }
  }

  async function postFirebaseSession(user, intent, profile = {}) {
    const token = await getIdToken(user, true);
    const csrf = String(form.querySelector('[name="csrf"]')?.value || '');
    const body = new URLSearchParams({
      csrf,
      intent,
      id_token: token,
      name: String(profile.name || user.displayName || ''),
      target_year: String(profile.target_year || ''),
      class: String(profile.class || ''),
      city: String(profile.city || '')
    });
    const response = await fetch(new URL('firebase-session.php', window.location.href.includes('/portal/') ? window.location.href : '/portal/'), {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8', 'Accept': 'application/json' },
      body
    });
    const data = await response.json().catch(() => ({}));
    if (!response.ok || !data.ok) {
      throw new Error(data.message || 'Could not connect this Firebase login to NEET Society.');
    }
    try { sessionStorage.removeItem(PROFILE_KEY); } catch (_) {}
    window.location.assign(data.redirect || '/portal/roadmap.php');
  }

  // Existing accounts may still use the original PHP password hash. Let them
  // explicitly bypass Firebase and authenticate against the preserved local account.
  const legacyButton = document.getElementById('legacyLoginButton');
  if (legacyButton) {
    legacyButton.addEventListener('click', () => {
      showStatus('Signing in with your original NEET Society account…');
      HTMLFormElement.prototype.submit.call(form);
    });
  }

  const googleButton = document.getElementById('googleAuthButton');
  if (googleButton) {
    googleButton.addEventListener('click', async () => {
      const profile = mode === 'signup' ? formProfile() : {};
      if (mode === 'signup' && (!profile.name || profile.name.length < 2)) {
        // Google supplies a verified display name; the bridge validates it.
        profile.name = '';
      }
      if (mode === 'signup') saveProfile(profile);
      googleButton.disabled = true;
      const oldLabel = googleButton.textContent;
      googleButton.textContent = 'Connecting to Google…';
      try {
        const provider = new GoogleAuthProvider();
        provider.setCustomParameters({ prompt: 'select_account' });
        const credential = await signInWithPopup(auth, provider);
        const mergedProfile = mode === 'signup' ? {
          ...profile,
          name: profile.name || credential.user.displayName || ''
        } : {};
        showStatus('Google verified your identity. Connecting your NEET Society account…');
        await postFirebaseSession(credential.user, mode, mergedProfile);
      } catch (error) {
        const code = String(error?.code || '');
        const messages = {
          'auth/popup-closed-by-user': 'Google sign-in was cancelled. You can try again.',
          'auth/popup-blocked': 'Your browser blocked the Google sign-in popup. Allow popups for this site and retry.',
          'auth/unauthorized-domain': 'This website is not yet authorised in Firebase. Add neetsocietyirl.onrender.com under Firebase Authentication → Settings → Authorized domains.',
          'auth/operation-not-allowed': 'Google sign-in is not enabled in Firebase Authentication yet.',
          'auth/network-request-failed': 'Network connection failed. Check your connection and retry.',
          'auth/account-exists-with-different-credential': 'An account already exists with this email using another sign-in method. Sign in with that method first.'
        };
        showStatus(messages[code] || error.message || 'Google sign-in could not be completed.', 'error');
        googleButton.disabled = false;
        googleButton.textContent = oldLabel;
      }
    });
  }

  if (mode === 'signin') {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (!form.reportValidity()) return;
      const email = String(form.querySelector('[name="email"]')?.value || '').trim();
      const password = String(form.querySelector('[name="password"]')?.value || '');
      setBusy(true, 'Signing in…');
      try {
        const credential = await signInWithEmailAndPassword(auth, email, password);
        await reload(credential.user);
        if (!credential.user.emailVerified) {
          await sendEmailVerification(credential.user);
          showStatus('Please verify your email first. We sent a fresh verification link. Return here after verifying, then sign in again.', 'info');
          setBusy(false);
          return;
        }
        showStatus('Securely connecting your NEET Society account…');
        await postFirebaseSession(credential.user, 'signin');
      } catch (error) {
        const code = String(error?.code || '');
        if (code === 'auth/user-not-found' || code === 'auth/invalid-credential') {
          // Legacy PHP accounts are intentionally kept available during migration.
          HTMLFormElement.prototype.submit.call(form);
          return;
        }
        const messages = {
          'auth/operation-not-allowed': 'Email/password sign-in is not enabled in Firebase Authentication yet.',
          'auth/too-many-requests': 'Too many attempts. Please wait a little before trying again.',
          'auth/network-request-failed': 'Network connection failed. Check your connection and retry.',
          'auth/invalid-email': 'Enter a valid email address.'
        };
        showStatus(messages[code] || 'Sign in failed. Please check your details and try again.', 'error');
        setBusy(false);
      }
    });
  }

  if (mode === 'signup') {
    form.addEventListener('submit', async event => {
      event.preventDefault();
      if (!form.reportValidity()) return;
      const profile = formProfile();
      if (profile.name.length < 2) {
        showStatus('Please enter your full name.', 'error');
        return;
      }
      saveProfile(profile);
      const email = String(form.querySelector('[name="email"]')?.value || '').trim();
      const password = String(form.querySelector('[name="password"]')?.value || '');
      setBusy(true, 'Creating account…');
      try {
        const credential = await createUserWithEmailAndPassword(auth, email, password);
        await updateProfile(credential.user, { displayName: profile.name });
        await sendEmailVerification(credential.user);
        showVerifyPanel(credential.user);
        showStatus('Account created in Firebase. Verify your email to finish connecting your NEET Society profile.');
        setBusy(false);
      } catch (error) {
        const code = String(error?.code || '');
        const messages = {
          'auth/email-already-in-use': 'An account already exists with this email. Sign in instead, or use password recovery.',
          'auth/weak-password': 'Choose a stronger password (at least 8 characters).',
          'auth/operation-not-allowed': 'Email/password sign-up is not enabled in Firebase Authentication yet.',
          'auth/invalid-email': 'Enter a valid email address.',
          'auth/too-many-requests': 'Too many attempts. Please wait before trying again.',
          'auth/network-request-failed': 'Network connection failed. Check your connection and retry.'
        };
        showStatus(messages[code] || 'Account creation failed. Please try again.', 'error');
        setBusy(false);
      }
    });

    if (finishButton) {
      finishButton.addEventListener('click', async () => {
        const user = auth.currentUser;
        if (!user) {
          showStatus('Your Firebase sign-up session is no longer active. Please sign in with the email you registered.', 'error');
          return;
        }
        finishButton.disabled = true;
        try {
          await reload(user);
          if (!user.emailVerified) {
            showVerifyPanel(user);
            showStatus('Firebase still reports this email as unverified. Open the verification email, complete it, then press this button again.', 'error');
            finishButton.disabled = false;
            return;
          }
          await postFirebaseSession(user, 'signup', savedProfile());
        } catch (error) {
          showStatus(error.message || 'Could not finish account setup. Please retry.', 'error');
          finishButton.disabled = false;
        }
      });
    }

    if (resendButton) {
      resendButton.addEventListener('click', async () => {
        try {
          if (!auth.currentUser) throw new Error('Your sign-up session expired. Please sign up again.');
          await sendEmailVerification(auth.currentUser);
          showStatus('A new verification email has been sent.');
        } catch (error) {
          showStatus(error.message || 'Could not resend the email.', 'error');
        }
      });
    }

    onAuthStateChanged(auth, user => {
      if (user && savedProfile().name) showVerifyPanel(user);
    });
  }
}

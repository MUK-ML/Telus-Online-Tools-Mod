import {
  DEMO_CAPTCHA_FAIL_MESSAGE,
  DEMO_CAPTCHA_FAIL_USERNAME,
  DEMO_CREDENTIAL_FAIL_MESSAGE,
  DEMO_MFA_EXPIRED_CODE,
  DEMO_MFA_SUCCESS_CODE,
  DEMO_PASSWORD,
  DEMO_SSO_FAIL_MESSAGE,
  DEMO_SSO_INVALID_OVERRIDE_MESSAGE,
  DEMO_SUCCESS_USERNAME,
  MFA_CODE_TTL_MS,
  MFA_MAX_ATTEMPTS,
  MFA_MAX_RESENDS,
  MFA_PRE_AUTH_TTL_MS,
  MFA_RESEND_COOLDOWN_MS,
  createDemoIdentity
} from "./demo-fixtures";

export type DemoCaptchaStatus = "passed" | "failed";
export type MockMfaStatus =
  | "pending"
  | "codeExpired"
  | "verified"
  | "exhausted"
  | "preAuthExpired";
export type DemoView =
  | "login"
  | "mfa"
  | "home"
  | "tool"
  | "systemTables"
  | "onlineTools"
  | "onlineToolForm"
  | "userGroups"
  | "userGroupForm"
  | "users"
  | "userForm"
  | "userSessions"
  | "profile";

export interface DemoLoginInput {
  username: string;
  password: string;
}

export interface DemoCaptchaOutcome {
  status: DemoCaptchaStatus;
  message: string;
}

export interface MockMfaChallenge {
  status: MockMfaStatus;
  createdAt: number;
  codeExpiresAt: number;
  preAuthExpiresAt: number;
  failedAttempts: number;
  resendCount: number;
  nextResendAt: number;
}

export interface MockToolEntry {
  name: string;
  route: string;
  hasAccess: boolean;
}

export interface MockIdentity {
  displayName: string;
  toolEntries: MockToolEntry[];
  signInMethod: "local" | "sso";
}

export interface DemoFlowState {
  view: DemoView;
  notice?: string;
  pending: boolean;
}

export type DemoLoginResult =
  | { kind: "mfa"; challenge: MockMfaChallenge }
  | { kind: "captchaFailed"; captcha: DemoCaptchaOutcome }
  | { kind: "credentialsFailed"; message: string };

export type DemoMfaResult =
  | { kind: "verified"; identity: MockIdentity }
  | { kind: "invalid"; challenge: MockMfaChallenge; message: string }
  | { kind: "codeExpired"; challenge: MockMfaChallenge; message: string }
  | { kind: "exhausted"; message: string }
  | { kind: "preAuthExpired"; message: string };

export type DemoResendResult =
  | { kind: "resent"; challenge: MockMfaChallenge; message: string }
  | { kind: "cooldown"; challenge: MockMfaChallenge; message: string }
  | { kind: "limitReached"; challenge: MockMfaChallenge; message: string }
  | { kind: "preAuthExpired"; message: string }
  | { kind: "noChallenge"; message: string };

export type DemoSsoResult =
  | { kind: "success"; identity: MockIdentity }
  | { kind: "failure"; message: string }
  | { kind: "invalidOverride"; message: string };

/**
 * Replaceable auth boundary for the Single Login demo.
 * Swap `createDemoAuthProvider` for an approved API adapter later without
 * changing the approved screen interactions.
 */
export interface DemoAuthProvider {
  login(input: DemoLoginInput): Promise<DemoLoginResult>;
  verifyMfa(code: string): Promise<DemoMfaResult>;
  resendMfa(): Promise<DemoResendResult>;
  loginWithSso(mockSsoOverride?: string | null): Promise<DemoSsoResult>;
  getChallenge(): MockMfaChallenge | null;
  getIdentity(): MockIdentity | null;
  clearChallenge(): void;
  clearIdentity(): void;
  reset(): void;
}

export interface DemoAuthProviderOptions {
  /** Injectable clock for deterministic expiry/cooldown tests. */
  now?: () => number;
  /** Gate for the local `?mockSso=` override (development only). */
  isDevelopment?: boolean;
  /** Artificial delay so the UI can represent pending state. */
  delayMs?: number;
}

const DEFAULT_DELAY_MS = 40;

function sleep(ms: number): Promise<void> {
  return new Promise((resolve) => {
    setTimeout(resolve, ms);
  });
}

function createChallenge(now: number): MockMfaChallenge {
  return {
    status: "pending",
    createdAt: now,
    codeExpiresAt: now + MFA_CODE_TTL_MS,
    preAuthExpiresAt: now + MFA_PRE_AUTH_TTL_MS,
    failedAttempts: 0,
    resendCount: 0,
    nextResendAt: now
  };
}

/**
 * In-memory mock implementation. Makes no network, storage, or email calls.
 */
export function createDemoAuthProvider(
  options: DemoAuthProviderOptions = {}
): DemoAuthProvider {
  const now = options.now ?? (() => Date.now());
  const isDevelopment = options.isDevelopment ?? import.meta.env.DEV;
  const delayMs = options.delayMs ?? DEFAULT_DELAY_MS;

  let challenge: MockMfaChallenge | null = null;
  let identity: MockIdentity | null = null;

  const wait = async () => {
    if (delayMs > 0) {
      await sleep(delayMs);
    }
  };

  const syncChallengeTimers = (current: MockMfaChallenge, at: number): MockMfaChallenge => {
    if (at >= current.preAuthExpiresAt) {
      return { ...current, status: "preAuthExpired" };
    }

    if (at >= current.codeExpiresAt && current.status === "pending") {
      return { ...current, status: "codeExpired" };
    }

    return current;
  };

  return {
    async login(input) {
      await wait();
      identity = null;

      const username = input.username.trim();
      const password = input.password;

      if (username === DEMO_CAPTCHA_FAIL_USERNAME && password === DEMO_PASSWORD) {
        challenge = null;
        return {
          kind: "captchaFailed",
          captcha: {
            status: "failed",
            message: DEMO_CAPTCHA_FAIL_MESSAGE
          }
        };
      }

      if (username === DEMO_SUCCESS_USERNAME && password === DEMO_PASSWORD) {
        challenge = createChallenge(now());
        return { kind: "mfa", challenge };
      }

      challenge = null;
      return {
        kind: "credentialsFailed",
        message: DEMO_CREDENTIAL_FAIL_MESSAGE
      };
    },

    async verifyMfa(code) {
      await wait();
      const at = now();

      if (!challenge) {
        return {
          kind: "preAuthExpired",
          message: "Your sign-in session has expired. Please sign in again."
        };
      }

      challenge = syncChallengeTimers(challenge, at);

      if (challenge.status === "preAuthExpired") {
        challenge = null;
        return {
          kind: "preAuthExpired",
          message: "Your sign-in session has expired. Please sign in again."
        };
      }

      if (code === DEMO_MFA_EXPIRED_CODE || challenge.status === "codeExpired") {
        challenge = { ...challenge, status: "codeExpired" };
        return {
          kind: "codeExpired",
          challenge,
          message:
            "The 2FA code has expired. Please generate a new one and try again."
        };
      }

      if (code === DEMO_MFA_SUCCESS_CODE) {
        identity = createDemoIdentity();
        challenge = { ...challenge, status: "verified" };
        const verifiedIdentity = identity;
        challenge = null;
        return { kind: "verified", identity: verifiedIdentity };
      }

      const failedAttempts = challenge.failedAttempts + 1;

      if (failedAttempts >= MFA_MAX_ATTEMPTS) {
        challenge = null;
        return {
          kind: "exhausted",
          message:
            "Too many invalid attempts. Please sign in again."
        };
      }

      challenge = {
        ...challenge,
        failedAttempts,
        status: "pending"
      };

      return {
        kind: "invalid",
        challenge,
        message:
          "The 2FA code you entered is invalid. Please generate a new one and try again."
      };
    },

    async resendMfa() {
      await wait();
      const at = now();

      if (!challenge) {
        return {
          kind: "noChallenge",
          message: "No authentication challenge is active. Please sign in again."
        };
      }

      challenge = syncChallengeTimers(challenge, at);

      if (challenge.status === "preAuthExpired") {
        challenge = null;
        return {
          kind: "preAuthExpired",
          message: "Your sign-in session has expired. Please sign in again."
        };
      }

      if (challenge.resendCount >= MFA_MAX_RESENDS) {
        return {
          kind: "limitReached",
          challenge,
          message: "Resend limit reached. Please sign in again to receive a new code."
        };
      }

      if (at < challenge.nextResendAt) {
        const remainingSeconds = Math.ceil((challenge.nextResendAt - at) / 1000);
        return {
          kind: "cooldown",
          challenge,
          message: `You can request another code in ${formatCooldown(remainingSeconds)}.`
        };
      }

      challenge = {
        ...challenge,
        status: "pending",
        resendCount: challenge.resendCount + 1,
        codeExpiresAt: at + MFA_CODE_TTL_MS,
        nextResendAt: at + MFA_RESEND_COOLDOWN_MS
      };

      return {
        kind: "resent",
        challenge,
        message: "Your new 2FA code has been sent to your email address"
      };
    },

    async loginWithSso(mockSsoOverride) {
      await wait();
      challenge = null;

      const override =
        mockSsoOverride === undefined
          ? new URLSearchParams(window.location.search).get("mockSso")
          : mockSsoOverride;

      if (isDevelopment && override != null && override !== "") {
        if (override === "failure") {
          identity = null;
          return { kind: "failure", message: DEMO_SSO_FAIL_MESSAGE };
        }

        identity = null;
        return {
          kind: "invalidOverride",
          message: DEMO_SSO_INVALID_OVERRIDE_MESSAGE
        };
      }

      identity = { ...createDemoIdentity(), signInMethod: "sso" };
      return { kind: "success", identity };
    },

    getChallenge() {
      if (!challenge) {
        return null;
      }

      challenge = syncChallengeTimers(challenge, now());
      return challenge;
    },

    getIdentity() {
      return identity;
    },

    clearChallenge() {
      challenge = null;
    },

    clearIdentity() {
      identity = null;
    },

    reset() {
      challenge = null;
      identity = null;
    }
  };
}

function formatCooldown(seconds: number): string {
  const minutes = Math.floor(seconds / 60);
  const remainingSeconds = seconds % 60;
  return `${String(minutes).padStart(2, "0")}:${String(remainingSeconds).padStart(2, "0")}`;
}

/** Default provider instance used by the microfrontend. */
export const demoAuthProvider = createDemoAuthProvider();

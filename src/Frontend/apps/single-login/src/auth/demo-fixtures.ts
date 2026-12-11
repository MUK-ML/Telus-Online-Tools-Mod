import type { MockIdentity, MockToolEntry } from "./demo-auth-provider";

/** Public synthetic credentials for the local demo only. Never send to a service. */
export const DEMO_SUCCESS_USERNAME = "demo.user";
export const DEMO_CAPTCHA_FAIL_USERNAME = "captcha.fail";
export const DEMO_PASSWORD = "DemoOnly123";

export const DEMO_MFA_SUCCESS_CODE = "123456";
export const DEMO_MFA_EXPIRED_CODE = "000000";

export const MFA_CODE_TTL_MS = 10 * 60 * 1000;
export const MFA_PRE_AUTH_TTL_MS = 10 * 60 * 1000;
export const MFA_MAX_ATTEMPTS = 5;
export const MFA_MAX_RESENDS = 3;
export const MFA_RESEND_COOLDOWN_MS = 30 * 1000;

export const DEMO_CAPTCHA_FAIL_MESSAGE =
  "Unable to verify security check. Please refresh and try again.";
export const DEMO_CREDENTIAL_FAIL_MESSAGE =
  "Invalid username or password. Please try again.";
export const DEMO_SSO_FAIL_MESSAGE =
  "TELUS SSO sign-in could not be completed. Please try again.";
export const DEMO_SSO_INVALID_OVERRIDE_MESSAGE =
  "Unable to complete TELUS SSO sign-in. Please try again.";

/** Sidebar project order for Online Portal. */
export const DEMO_TOOL_ENTRIES: MockToolEntry[] = [
  { name: "Project Charter", route: "/project-charter/", hasAccess: true },
  { name: "RMS", route: "/rms/", hasAccess: true },
  { name: "Issue Tracker", route: "/issue-tracker/", hasAccess: true },
  { name: "TRP", route: "/trp/", hasAccess: true },
  { name: "Chamber", route: "/chamber/", hasAccess: true },
  { name: "Testline Inventory", route: "/testline-inventory/", hasAccess: true },
  { name: "Inventory", route: "/inventory/", hasAccess: true },
  { name: "Post Launch", route: "/postlaunch/", hasAccess: true },
  { name: "TRPMS", route: "/trpms/", hasAccess: true }
];

export function createDemoIdentity(displayName = "Local Admin"): MockIdentity {
  return {
    displayName,
    toolEntries: DEMO_TOOL_ENTRIES.map((entry) => ({ ...entry })),
    signInMethod: "local"
  };
}

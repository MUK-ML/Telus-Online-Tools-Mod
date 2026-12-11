import { FormEvent, useEffect, useState } from "react";
import {
  evaluatePasswordPolicy,
  generateProfilePassword,
  profileProvider,
  type AccountProfile,
  type PasswordPolicyResult,
  type ProfileProvider
} from "../auth/profile-fixtures";
import { AuthenticatedChrome } from "./AuthenticatedChrome";
import styles from "./ProfilePage.module.css";

export interface ProfilePageProps {
  displayName: string;
  notice?: string;
  hideProfile?: boolean;
  provider?: ProfileProvider;
  onHome: () => void;
  onProfile: () => void;
  onSystemTables: () => void;
  onUsers: () => void;
  onUserSessions: () => void;
  onSignOut: () => void;
  onNotice?: (message: string | undefined) => void;
}

const EMPTY_POLICY: PasswordPolicyResult = {
  policy_min_length: true,
  policy_character_type: true,
  policy_personal_data: true,
  policy_consecutive_characters: true,
  policy_recent_5_password: true,
  policy_dictionary_word: true,
  policy_all_valid: true
};

export function ProfilePage({
  displayName,
  notice,
  hideProfile = false,
  provider,
  onHome,
  onProfile,
  onSystemTables,
  onUsers,
  onUserSessions,
  onSignOut,
  onNotice
}: ProfilePageProps) {
  const [profileApi] = useState(() => provider ?? profileProvider);
  const [profile, setProfile] = useState<AccountProfile | null>(null);
  const [currentPassword, setCurrentPassword] = useState("");
  const [newPassword, setNewPassword] = useState("");
  const [retypePassword, setRetypePassword] = useState("");
  const [showCurrent, setShowCurrent] = useState(false);
  const [showNew, setShowNew] = useState(false);
  const [showRetype, setShowRetype] = useState(false);
  const [retypeEnabled, setRetypeEnabled] = useState(false);
  const [policy, setPolicy] = useState<PasswordPolicyResult>(EMPTY_POLICY);
  const [fieldErrors, setFieldErrors] = useState<
    Partial<Record<"oldpass" | "newpass" | "retypepass", string>>
  >({});
  const [generalError, setGeneralError] = useState<string | undefined>();
  const [pending, setPending] = useState(false);

  useEffect(() => {
    let cancelled = false;
    void profileApi.getProfile().then((next) => {
      if (!cancelled) {
        setProfile(next);
      }
    });
    return () => {
      cancelled = true;
    };
  }, [profileApi]);

  const runPolicyCheck = (password: string, account = profile) => {
    if (!account) {
      return;
    }
    setPolicy(evaluatePasswordPolicy(password, account));
  };

  const handleSubmit = async (event: FormEvent) => {
    event.preventDefault();
    if (pending) {
      return;
    }

    setPending(true);
    setGeneralError(undefined);
    onNotice?.(undefined);

    try {
      const result = await profileApi.updatePassword({
        currentPassword,
        newPassword,
        retypePassword
      });

      if (result.kind === "success") {
        setCurrentPassword("");
        setNewPassword("");
        setRetypePassword("");
        setRetypeEnabled(false);
        setFieldErrors({});
        setPolicy(EMPTY_POLICY);
        onNotice?.(result.message);
        return;
      }

      setFieldErrors(result.fieldErrors);
      setGeneralError(result.message);
      if (result.policy) {
        setPolicy(result.policy);
      }
    } finally {
      setPending(false);
    }
  };

  const policyClass = (valid: boolean) =>
    valid ? styles.policyValid : styles.policyInvalid;

  return (
    <AuthenticatedChrome
      activeNav="home"
      displayName={displayName}
      hideProfile={hideProfile}
      notice={notice}
      onHome={onHome}
      onProfile={onProfile}
      onSignOut={onSignOut}
      onSystemTables={onSystemTables}
      onUserSessions={onUserSessions}
      onUsers={onUsers}
    >
      <h1 className={styles.title}>Update your account information</h1>

      <div className={styles.well}>
        <form autoComplete="off" onSubmit={handleSubmit}>
          <fieldset>
            <legend className={styles.legend}>Account</legend>

            <div className={styles.field}>
              <label htmlFor="employee">Full Name</label>
              <div className={styles.inputGroup}>
                <span aria-hidden="true" className={styles.addon}>
                  👤
                </span>
                <input
                  disabled
                  id="employee"
                  name="employee"
                  value={profile?.fullName ?? displayName}
                />
              </div>
            </div>

            <div className={styles.field}>
              <label htmlFor="oldpass">Current Password</label>
              <div className={styles.inputGroup}>
                <span aria-hidden="true" className={styles.addon}>
                  *
                </span>
                <input
                  id="oldpass"
                  name="oldpass"
                  onChange={(event) => setCurrentPassword(event.target.value)}
                  onFocus={(event) => event.currentTarget.removeAttribute("readOnly")}
                  readOnly
                  type={showCurrent ? "text" : "password"}
                  value={currentPassword}
                />
                <button
                  aria-label={showCurrent ? "Hide current password" : "Show current password"}
                  className={styles.togglePassword}
                  onClick={() => setShowCurrent((value) => !value)}
                  type="button"
                >
                  {showCurrent ? "👁" : "👁‍🗨"}
                </button>
              </div>
              {fieldErrors.oldpass ? (
                <p className={styles.fieldError}>{fieldErrors.oldpass}</p>
              ) : null}
            </div>

            <div className={styles.policy}>
              <strong className={styles.policyTitle}>The password must:</strong>
              <ul className={styles.policyList}>
                <li className={policyClass(policy.policy_min_length)}>
                  have at least 8 characters
                </li>
                <li className={policyClass(policy.policy_character_type)}>
                  contain elements from three of the four following types of characters:
                  Upper case letters, Lower case letters, Digits, Punctuation marks or other
                  symbols
                </li>
                <li className={policyClass(policy.policy_personal_data)}>
                  not contain your username, any part of your full name, or the name portion
                  of your email address
                </li>
                <li className={policyClass(policy.policy_consecutive_characters)}>
                  not contain more than 2 consecutive identical characters (e.g. 000, 111,
                  ddd, !!!)
                </li>
                <li className={policyClass(policy.policy_recent_5_password)}>
                  not be one of last 5 passwords
                </li>
                <li className={policyClass(policy.policy_dictionary_word)}>
                  not contain an exact dictionary word match (e.g. xyzword123)
                </li>
              </ul>
            </div>

            <div className={styles.field}>
              <label htmlFor="newpass">New Password</label>
              <div className={styles.inputGroup}>
                <span aria-hidden="true" className={styles.addon}>
                  *
                </span>
                <input
                  id="newpass"
                  name="newpass"
                  onBlur={() => {
                    setRetypeEnabled(true);
                    runPolicyCheck(newPassword);
                  }}
                  onChange={(event) => {
                    setNewPassword(event.target.value);
                    setRetypeEnabled(true);
                  }}
                  type={showNew ? "text" : "password"}
                  value={newPassword}
                />
                <button
                  aria-label={showNew ? "Hide new password" : "Show new password"}
                  className={styles.togglePassword}
                  onClick={() => setShowNew((value) => !value)}
                  type="button"
                >
                  {showNew ? "👁" : "👁‍🗨"}
                </button>
              </div>
              <button
                className={styles.generateButton}
                onClick={() => {
                  const generated = generateProfilePassword(12);
                  setNewPassword(generated);
                  setRetypePassword(generated);
                  setRetypeEnabled(true);
                  setShowNew(true);
                  setShowRetype(true);
                  runPolicyCheck(generated);
                }}
                type="button"
              >
                🔑 Generate password
              </button>
              {fieldErrors.newpass ? (
                <p className={styles.fieldError}>{fieldErrors.newpass}</p>
              ) : null}
            </div>

            <div className={styles.field}>
              <label htmlFor="retypepass">Retype New Password</label>
              <div className={styles.inputGroup}>
                <span aria-hidden="true" className={styles.addon}>
                  *
                </span>
                <input
                  disabled={!retypeEnabled}
                  id="retypepass"
                  name="retypepass"
                  onBlur={() => {
                    if (retypePassword && newPassword !== retypePassword) {
                      setFieldErrors((current) => ({
                        ...current,
                        retypepass: "password doesn't match"
                      }));
                    } else {
                      setFieldErrors((current) => {
                        const next = { ...current };
                        delete next.retypepass;
                        return next;
                      });
                    }
                  }}
                  onChange={(event) => setRetypePassword(event.target.value)}
                  type={showRetype ? "text" : "password"}
                  value={retypePassword}
                />
                <button
                  aria-label={
                    showRetype ? "Hide retyped password" : "Show retyped password"
                  }
                  className={styles.togglePassword}
                  onClick={() => setShowRetype((value) => !value)}
                  type="button"
                >
                  {showRetype ? "👁" : "👁‍🗨"}
                </button>
              </div>
              {fieldErrors.retypepass ? (
                <p className={styles.fieldError}>{fieldErrors.retypepass}</p>
              ) : null}
            </div>

            <button className={styles.saveButton} disabled={pending} type="submit">
              {pending ? "Saving…" : "Save Profile"}
            </button>
          </fieldset>
        </form>

        {generalError ? (
          <p className={styles.generalError} role="alert">
            {generalError}
          </p>
        ) : null}
      </div>
    </AuthenticatedChrome>
  );
}

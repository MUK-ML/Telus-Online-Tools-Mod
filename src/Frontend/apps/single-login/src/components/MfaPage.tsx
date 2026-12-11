import {
  ClipboardEvent,
  FormEvent,
  KeyboardEvent,
  useEffect,
  useId,
  useRef,
  useState
} from "react";
import type { MockMfaChallenge } from "../auth/demo-auth-provider";
import styles from "./MfaPage.module.css";

export interface MfaPageProps {
  challenge: MockMfaChallenge;
  notice?: string;
  successMessage?: string;
  pending?: boolean;
  onVerify: (code: string) => void | Promise<void>;
  onResend: () => void | Promise<void>;
  /** Injectable clock for cooldown UI; defaults to Date.now. */
  now?: () => number;
}

function formatCooldown(seconds: number): string {
  const minutes = Math.floor(seconds / 60);
  const remainingSeconds = seconds % 60;
  return `${String(minutes).padStart(2, "0")}:${String(remainingSeconds).padStart(2, "0")}`;
}

export function MfaPage({
  challenge,
  notice,
  successMessage,
  pending = false,
  onVerify,
  onResend,
  now = () => Date.now()
}: MfaPageProps) {
  const formId = useId();
  const [digits, setDigits] = useState<string[]>(["", "", "", "", "", ""]);
  const [cooldownSeconds, setCooldownSeconds] = useState(0);
  const inputsRef = useRef<Array<HTMLInputElement | null>>([]);

  const code = digits.join("");
  const canVerify = code.length === 6 && !pending;
  const resendLimitReached = challenge.resendCount >= 3;

  useEffect(() => {
    inputsRef.current[0]?.focus();
  }, []);

  useEffect(() => {
    const tick = () => {
      const remaining = Math.max(0, Math.ceil((challenge.nextResendAt - now()) / 1000));
      setCooldownSeconds(remaining);
    };

    tick();
    const timer = window.setInterval(tick, 1000);
    return () => window.clearInterval(timer);
  }, [challenge.nextResendAt, now]);

  const updateDigit = (index: number, value: string) => {
    const nextChar = value.replace(/\D/g, "").slice(-1);
    setDigits((current) => {
      const next = [...current];
      next[index] = nextChar;
      return next;
    });

    if (nextChar && index < 5) {
      inputsRef.current[index + 1]?.focus();
    }
  };

  const handleKeyDown = (index: number, event: KeyboardEvent<HTMLInputElement>) => {
    if (event.key === "Backspace" && !digits[index] && index > 0) {
      inputsRef.current[index - 1]?.focus();
    }
  };

  const handlePaste = (event: ClipboardEvent<HTMLInputElement>) => {
    const pasted = event.clipboardData.getData("text").replace(/\D/g, "").slice(0, 6);
    if (pasted.length === 0) {
      return;
    }

    event.preventDefault();
    const next = Array.from({ length: 6 }, (_, index) => pasted[index] ?? "");
    setDigits(next);
    const focusIndex = Math.min(pasted.length, 5);
    inputsRef.current[focusIndex]?.focus();
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (!canVerify) {
      return;
    }

    await onVerify(code);
  };

  const resendDisabled = pending || resendLimitReached || cooldownSeconds > 0;
  const resendLabel = resendLimitReached
    ? "Resend limit reached"
    : cooldownSeconds > 0
      ? `Resend code (${formatCooldown(cooldownSeconds)})`
      : "Resend code";

  return (
    <div className={styles.page}>
      <div className={styles.panel}>
        <h1 className={styles.title}>Two-factor Authentication</h1>

        <form
          aria-busy={pending}
          autoComplete="off"
          className={styles.form}
          onSubmit={handleSubmit}
        >
          <h2 className={styles.subtitle}>Authentication Code</h2>
          <p className={styles.hint}>
            Enter the 6-digit code that you received in your email
          </p>

          <div className={styles.codeRow} role="group" aria-label="Authentication code">
            {digits.map((digit, index) => {
              const inputId = `${formId}-mfa-${index + 1}`;
              return (
                <input
                  aria-label={`Digit ${index + 1} of 6`}
                  className={styles.codeInput}
                  disabled={pending}
                  id={inputId}
                  inputMode="numeric"
                  key={inputId}
                  maxLength={1}
                  onChange={(event) => updateDigit(index, event.target.value)}
                  onKeyDown={(event) => handleKeyDown(index, event)}
                  onPaste={handlePaste}
                  pattern="[0-9]"
                  ref={(element) => {
                    inputsRef.current[index] = element;
                  }}
                  type="text"
                  value={digit}
                />
              );
            })}
          </div>

          <button
            className={styles.verifyButton}
            disabled={!canVerify}
            id="mfa_verify"
            type="submit"
          >
            {pending ? "Verifying…" : "Verify"}
          </button>

          {notice ? (
            <div className={styles.error} role="alert">
              {notice}
            </div>
          ) : null}
        </form>

        <p className={styles.resendRow}>
          Didn&apos;t receive the email?{" "}
          <button
            aria-describedby={`${formId}-resend-countdown`}
            className={styles.resendButton}
            disabled={resendDisabled}
            id="resend-mfa"
            onClick={() => {
              if (!resendDisabled) {
                void onResend();
              }
            }}
            type="button"
          >
            {resendLabel}
          </button>
        </p>
        <p
          aria-live="polite"
          className={styles.countdown}
          id={`${formId}-resend-countdown`}
          role="status"
        >
          {resendLimitReached
            ? "Please sign in again to receive a new code."
            : cooldownSeconds > 0
              ? `You can request another code in ${formatCooldown(cooldownSeconds)}.`
              : ""}
        </p>

        {successMessage ? (
          <div className={styles.success} data-testid="mfa-resend-success" role="status">
            {successMessage}
          </div>
        ) : null}
      </div>
    </div>
  );
}

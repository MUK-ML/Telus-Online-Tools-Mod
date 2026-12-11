import { DEMO_PASSWORD } from "./demo-fixtures";

export interface AccountProfile {
  fullName: string;
  username: string;
  email: string;
}

export interface PasswordPolicyResult {
  policy_min_length: boolean;
  policy_character_type: boolean;
  policy_personal_data: boolean;
  policy_consecutive_characters: boolean;
  policy_recent_5_password: boolean;
  policy_dictionary_word: boolean;
  policy_all_valid: boolean;
}

export interface UpdateProfileInput {
  currentPassword: string;
  newPassword: string;
  retypePassword: string;
}

export type ProfileFieldErrors = Partial<
  Record<"oldpass" | "newpass" | "retypepass", string>
>;

export type UpdateProfileResult =
  | { kind: "success"; message: string }
  | {
      kind: "invalid";
      message: string;
      fieldErrors: ProfileFieldErrors;
      policy?: PasswordPolicyResult;
    };

const DICTIONARY_WORDS = [
  "password",
  "welcome",
  "admin",
  "login",
  "single",
  "telus",
  "qwerty",
  "letmein"
];

const RECENT_PASSWORDS = [DEMO_PASSWORD, "OldPass1!", "PriorPass2@", "Legacy3#", "Archive4$"];

export const DEMO_ACCOUNT_PROFILE: AccountProfile = {
  fullName: "Local Admin",
  username: "admin",
  email: "admin@localhost.local"
};

function hasThreeCharacterClasses(password: string): boolean {
  let classes = 0;
  if (/[A-Z]/.test(password)) {
    classes += 1;
  }
  if (/[a-z]/.test(password)) {
    classes += 1;
  }
  if (/\d/.test(password)) {
    classes += 1;
  }
  if (/[^A-Za-z0-9]/.test(password)) {
    classes += 1;
  }
  return classes >= 3;
}

function containsPersonalData(password: string, profile: AccountProfile): boolean {
  const lower = password.toLowerCase();
  const parts = [
    profile.username,
    ...profile.fullName.split(/\s+/),
    profile.email.split("@")[0] ?? ""
  ]
    .map((part) => part.trim().toLowerCase())
    .filter((part) => part.length >= 3);

  return parts.some((part) => lower.includes(part));
}

function hasThreeConsecutiveIdentical(password: string): boolean {
  return /(.)\1\1/.test(password);
}

function containsDictionaryWord(password: string): boolean {
  const lower = password.toLowerCase();
  return DICTIONARY_WORDS.some((word) => lower.includes(word));
}

export function evaluatePasswordPolicy(
  password: string,
  profile: AccountProfile = DEMO_ACCOUNT_PROFILE
): PasswordPolicyResult {
  if (!password) {
    return {
      policy_min_length: true,
      policy_character_type: true,
      policy_personal_data: true,
      policy_consecutive_characters: true,
      policy_recent_5_password: true,
      policy_dictionary_word: true,
      policy_all_valid: true
    };
  }

  const result: PasswordPolicyResult = {
    policy_min_length: password.length >= 8,
    policy_character_type: hasThreeCharacterClasses(password),
    policy_personal_data: !containsPersonalData(password, profile),
    policy_consecutive_characters: !hasThreeConsecutiveIdentical(password),
    policy_recent_5_password: !RECENT_PASSWORDS.includes(password),
    policy_dictionary_word: !containsDictionaryWord(password),
    policy_all_valid: false
  };

  result.policy_all_valid = Object.entries(result)
    .filter(([key]) => key !== "policy_all_valid")
    .every(([, value]) => value);

  return result;
}

export function generateProfilePassword(length = 12): string {
  const upper = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
  const lower = "abcdefghijklmnopqrstuvwxyz";
  const numbers = "0123456789";
  const special = "!@#$%^&*()-=+[]{}|<>?";
  const allChars = upper + lower + numbers + special;
  const pick = (chars: string) => chars.charAt(Math.floor(Math.random() * chars.length));

  const chars = [pick(upper), pick(lower), pick(numbers), pick(special)];
  for (let index = 4; index < length; index += 1) {
    chars.push(pick(allChars));
  }

  for (let index = chars.length - 1; index > 0; index -= 1) {
    const swap = Math.floor(Math.random() * (index + 1));
    [chars[index], chars[swap]] = [chars[swap], chars[index]];
  }

  return chars.join("");
}

export interface ProfileProvider {
  getProfile(): Promise<AccountProfile>;
  updatePassword(input: UpdateProfileInput): Promise<UpdateProfileResult>;
}

export function createProfileProvider(
  profile: AccountProfile = DEMO_ACCOUNT_PROFILE,
  currentPassword = DEMO_PASSWORD
): ProfileProvider {
  let activePassword = currentPassword;

  return {
    async getProfile() {
      return { ...profile };
    },

    async updatePassword(input) {
      const fieldErrors: ProfileFieldErrors = {};
      const oldpass = input.currentPassword.trim();
      const newpass = input.newPassword.trim();
      const retypepass = input.retypePassword.trim();

      if (!oldpass) {
        fieldErrors.oldpass = "required";
      } else if (oldpass !== activePassword) {
        fieldErrors.oldpass = "Current password is incorrect.";
      }
      if (!newpass) {
        fieldErrors.newpass = "required";
      }
      if (!retypepass) {
        fieldErrors.retypepass = "required";
      } else if (newpass && newpass !== retypepass) {
        fieldErrors.retypepass = "password doesn't match";
      }

      if (Object.keys(fieldErrors).length > 0) {
        return {
          kind: "invalid",
          message: "Please correct the highlighted fields.",
          fieldErrors
        };
      }

      const policy = evaluatePasswordPolicy(newpass, profile);
      if (!policy.policy_all_valid) {
        return {
          kind: "invalid",
          message: "Please ensure your password meets the required rules.",
          fieldErrors: {},
          policy
        };
      }

      activePassword = newpass;
      return {
        kind: "success",
        message: "Your account password has been updated."
      };
    }
  };
}

export let profileProvider = createProfileProvider();

export function resetProfileProvider(): void {
  profileProvider = createProfileProvider();
}

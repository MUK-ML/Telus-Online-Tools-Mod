export function requiredFieldError(
  value: string,
  fieldName: string
): string | null {
  return value.trim().length === 0 ? `${fieldName} is required.` : null;
}

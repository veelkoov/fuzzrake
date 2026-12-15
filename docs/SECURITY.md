# Authentication

## Limitations, known issues

- Usernames are not supported; only email addresses. `grep-code-username-is-email`
- To address the issue of:
    1. some users registering/logging in with different-case letters in their emails, and
    2. some email servers treating the different-cased email addresses as different ones,

    Fuzzrake:
    1. records emails case-sensitively,
    2. send emails to the original case address in the DB,
    3. selects users by their email case-insensitively.

    There are obviously cases possible where users will be seriously confused. However, in these we can simply explain stuff to them, hand them a pitchfork over, and point them in the direction of the email server administrator and/or software developer.

- User can log in before confirming email address (but should not be able to do anything except re-requesting the verification email). `grep-code-user-can-login-before-email-verification`
- Current out-of-the-box login rate-limiting allows DoS-ing particular users login if email is known
- Password/email change is simplified, less secure. There is no requirement to first confirm the email change using the old email address.

## References

1. https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html
2. https://stackoverflow.com/questions/9807909/are-email-addresses-case-sensitive 🐺⚱️

# Personal Seed Table

Student number: 2023-0032
D1 (second-to-last digit) = 3
D2 (last digit) = 2

| Parameter | Formula | Value | Where in code |
|---|---|---|---|
| Min username length | 6 + (D1 mod 3) | 6 | `USERNAME_MIN` |
| Max username length | 16 + (D2 mod 5) | 18 | `USERNAME_MAX` |
| Min password length | 8 + (D2 mod 4) | 10 | `PASSWORD_MIN` |
| Max length of each name field | 20 + D2 | 22 | `NAME_MAX` |
| Failed log-ins before "Forgot Password?" | 2 + (D1 mod 2) | 3 | `FORGOT_LINK_AFTER` |
| Lockout tier 1 (s) | 15 + D1 | 18 | `LOCK_TIERS[1]` |
| Lockout tier 2 (s) | 30 + (2 × D1) | 36 | `LOCK_TIERS[2]` |
| Lockout tier 3 (s) | 60 + (4 × D1) | 72 | `LOCK_TIERS[3]` |
| OTP expiry (min) | 3 + (D2 mod 3) | 5 | `OTP_TTL` (300 s) |
| Idle session timeout (min) | 5 + (D1 mod 5) | 8 | `IDLE_TIMEOUT` (480 s) |
| IP block threshold (10 min) | 8 + D2 | 10 | `IP_BLOCK_THRESHOLD` |
| Auth question A | Q[(D2 mod 8) + 1] | Q3 | `AUTH_QUESTION_IDS[0]` |
| Auth question B | Q[((D2 + 3) mod 8) + 1] | Q6 | `AUTH_QUESTION_IDS[1]` |
| Auth question C | Q[((D2 + 5) mod 8) + 1] | Q8 | `AUTH_QUESTION_IDS[2]` |

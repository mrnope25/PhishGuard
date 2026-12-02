# System Proposal (Appendix A)

**System name:** PhishGuard

**Who uses it:** Internet users (students, staff, and members of the public) who check suspicious links and screenshots. Admins who monitor security logs.

**What it stores:** Full name, birthdate, address, email, username, hashed password, mobile number (encrypted), scan preferences, purpose statement, scan history, and activity logs.

**Why accounts need protecting:** The system holds personal data protected under RA 10173. If an account is taken over, the attacker can see scan history and contact details.

**Sensitive field to encrypt (protection 13):** Mobile Number, using AES-256-GCM with a random IV.

**System fields (four fields, three kinds)**

| Field | Kind | Required? | Rule | Error message (proposed) |
|---|---|---|---|---|
| Mobile Number | formatted number | Required | 09xx-xxx-xxxx, 11 digits | Mobile Number must follow the format 09xx-xxx-xxxx. |
| Preferred Scan Type | dropdown | Required | Links, Images, or Both; server checks the list | Please select a valid scan type. |
| Where do scams reach you most? | dropdown | Required | One of 5 channels; server checks the list | Please select a valid scam channel. |
| How will you use PhishGuard? | free text | Required | 10 to 200 characters | Purpose must be 10 to 200 characters. |

**Instructor's decision:** ☐ Approved ☐ Revise and resubmit

**Signature and date:** ______________________

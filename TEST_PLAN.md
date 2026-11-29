# Manual Test Plan – BoxReward

Record the date, tester, actual result, and pass/fail for every test. Do not mark a test as passed until it has been run.

| ID | Test | Expected Result | Actual Result | Status |
|---|---|---|---|---|
| T01 | Register with valid details | Account created and user can log in | | Not tested |
| T02 | Register with duplicate email/mobile | Duplicate rejected with a clear message | | Not tested |
| T03 | Log in with correct password | Login succeeds | | Not tested |
| T04 | Log in with incorrect password | Login rejected | | Not tested |
| T05 | Log out | Session ends and protected pages require login | | Not tested |
| T06 | Generate one code | Code is displayed and a hash row is saved | | Not tested |
| T07 | Verify generated code with SQL SHA2 | Matching database row is returned | | Not tested |
| T08 | Redeem unused valid code | Points awarded once and code marked redeemed | | Not tested |
| T09 | Redeem same code again | Reuse rejected; no extra points | | Not tested |
| T10 | Redeem random invalid code | Rejected and attempt logged | | Not tested |
| T11 | Submit malformed code | Rejected by validation | | Not tested |
| T12 | Redeem while logged out | Redirected to login or access denied | | Not tested |
| T13 | Customer opens admin page | Access denied/redirected | | Not tested |
| T14 | Claim reward with enough points | Claim recorded; points/stock updated | | Not tested |
| T15 | Claim reward with insufficient points | Claim rejected; balance unchanged | | Not tested |
| T16 | Claim out-of-stock/inactive reward | Claim rejected | | Not tested |
| T17 | Inspect point transaction history | Relevant earning/deduction entries exist | | Not tested |
| T18 | Admin manages a redemption | Status change follows allowed workflow | | Not tested |
| T19 | Verify points never go below zero | Invalid claim cannot create negative balance | | Not tested |
| T20 | Refresh after successful redemption | No repeated credit from page refresh | | Not tested |

## Test Notes
- Use test accounts and test codes only.
- Take screenshots of important outcomes for the assignment report.
- Record bugs and the corrective change before retesting.

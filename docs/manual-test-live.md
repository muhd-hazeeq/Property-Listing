# Manual test: the live site

Checks what can only go wrong on the real site: hosting, real emails, stored photos, deployment.
Features are covered by the [local checklist](manual-test-local.md), so they aren't repeated here.

- **Quick check** (5 minutes): after every deploy
- **Full check** (30 minutes): after changing settings, hosting or email, and before job applications

Site: <https://properly-vlmh.onrender.com>. Tick a box when you see what it says after the arrow (→).

> This is the public site. Use made-up details, never a real address or phone number, and delete
> test listings afterwards. Never put keys or passwords in a screenshot.

## Quick check, after every deploy

- [ ] Q1 GitHub **Actions** → the newest **CI** run is green
- [ ] Q2 Render → the newest deploy says **Live** and has the same commit
- [ ] Q3 Open the site → listings with photos. After a quiet spell the first page can take a minute or more
- [ ] Q4 Open one listing → photos and map load
- [ ] Q5 Log in, open **My listings**, log out → all work
- [ ] Q6 The change you just made is there (press **Ctrl+F5** if it isn't)

## Full check

### 1. Address and security

- [ ] 1.1 Open `http://properly-vlmh.onrender.com` (no "s") → it changes to `https`
- [ ] 1.2 Open `/.env` → "not found"
- [ ] 1.3 Open `/listing/999999` → the site's own "not found" page, with no code or file names
- [ ] 1.4 Try the demo logins from the README → they're refused here
- [ ] 1.5 Open `/admin/users` in a private window → the login page

### 2. Real emails

Without your own domain, Resend only delivers to **your Resend account's address**. That's expected.

- [ ] 2.1 Log out, then **Forgot your password?** with your address → an email within a few minutes.
      Check spam too
- [ ] 2.2 Its button opens `properly-vlmh.onrender.com`, not `localhost` → a new password works.
      Update your password manager
- [ ] 2.3 Send a message from **Contact us** → it arrives at the address you set as `MAIL_CONTACT_ADDRESS`

### 3. Real use from your phone

Do this on mobile data, not your home Wi-Fi.

- [ ] 3.1 Log in and create a listing, with "TEST" in the title → the form is easy to use
- [ ] 3.2 Upload two photos taken with the phone, one of them upright → both upload. Over 5 MB, you get a
      clear message
- [ ] 3.3 Wait two minutes, refresh → sharp and the right way up
- [ ] 3.4 Publish it, then send its link to yourself in WhatsApp → a preview with the photo and title
- [ ] 3.5 In Render, choose **Manual Deploy > Restart service**. When it's back → your photos are still there.
      This proves they're in Cloudflare and not on Render's temporary disk

### 4. A second person

- [ ] 4.1 In a private window, register `buyer@example.com` with a made-up password → you're in, with the
      "Confirm your email" banner. No error page, even though this address can't get email
- [ ] 4.2 Confirm it by hand in Neon's **SQL Editor** → one row updated:

  ```sql
  update users set email_verified_at = now() where email = 'buyer@example.com';
  ```

- [ ] 4.3 As the buyer, send an enquiry on your TEST listing → you get a real "New enquiry" email
- [ ] 4.4 As yourself (admin), suspend the buyer → their next click logs them out. Then lift the suspension

### 5. Daily alerts

- [ ] 5.1 GitHub **Actions > Daily search alerts** → a green run for today
- [ ] 5.2 As yourself, save a search that a listing from **someone else** will match. As the buyer, publish
      a matching listing. Then **Run workflow** → a "New listings for your saved searches" email

### 6. Sleeping and limits

- [ ] 6.1 Leave the site alone for 20 minutes, then time the first page → write it down: ______ seconds
- [ ] 6.2 Look at Neon's, Cloudflare's and Resend's usage pages → well under the free limits

### 7. Clean up

- [ ] 7.1 As the buyer: name > **Delete Account**
- [ ] 7.2 As yourself: delete the TEST listing, then **Delete permanently** under **Deleted**. Delete the saved search
- [ ] 7.3 Open Buy in a private window → no test listings left

## If something fails

| What you see | Look here first |
| --- | --- |
| The site doesn't open after two minutes | Render > **Logs** |
| "Something went wrong" page | Render > **Logs**, at the time it happened |
| An email doesn't arrive | Spam, then Resend > **Logs** |
| Photos missing or not uploading | Render > **Logs**, then the `AWS_` settings on Render |
| Daily alerts fail with 404 | `DAILY_TASK_TOKEN` must match on GitHub and Render |
| An old version after a deploy | **Ctrl+F5**, then check the commit on Render |

Write down the step number, the time and what you saw. More help is in the [hosting guide](free-hosting.md).

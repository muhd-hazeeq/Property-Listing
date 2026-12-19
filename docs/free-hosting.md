# Free hosting, step by step

ProperLy in a Docker container on free plans:

| Part | Service | Free limit (December 2026) |
|---|---|---|
| Website and queue worker | [Render](https://render.com/docs/free) | 512 MB memory, 750 hours a month |
| Database | [Neon](https://neon.com/pricing) | 1 GB, about 400 awake hours a month |
| Photos | [Cloudflare R2](https://developers.cloudflare.com/r2/pricing/) | 10 GB |
| Email | [Resend](https://resend.com/pricing) | 100 a day |
| Daily search alerts | GitHub Actions | Free for public repositories |

**What to expect:** the site sleeps after 15 minutes without visitors. The next visitor waits a
minute or more. Emails and photo resizing that were waiting continue once it is awake. Don't
keep it awake all day with a ping service: that uses up Neon's hours.

Keep every key below in a password manager. None of them belongs in Git.

## 1. Database: Neon

1. Create a project: region **Singapore**, PostgreSQL **17** (the version the tests use).
2. Press **Connect**, turn **Connection pooling** off, and copy the connection string
   (`postgresql://...`). This is `DB_URL`.

## 2. Photos: Cloudflare R2

1. In the Cloudflare dashboard open **R2** and finish its checkout. It may ask for a card.
2. Create a bucket, for example `properly-photos`. Its name is `AWS_BUCKET`.
3. In the bucket's **Settings**, turn on the **Public development URL** (`https://pub-....r2.dev`).
   This is `AWS_URL`. Cloudflare limits how much traffic it takes, so for a busy site connect
   your own domain there instead.
4. Back on the R2 page, create an **API token** with **Object Read & Write** for this bucket only.
   It gives you `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY` and `AWS_ENDPOINT`
   (`https://<account id>.r2.cloudflarestorage.com`, without the bucket name).

## 3. Email: Resend

1. Create an API key with permission to send. This is `RESEND_API_KEY`.
2. Add your domain and the DNS records Resend shows. `MAIL_FROM_ADDRESS` can then be any address
   on it, for example `hello@your-domain`.

No domain yet? Use `onboarding@resend.dev` as `MAIL_FROM_ADDRESS`. It only delivers to the address
of your own Resend account, so you can test, but other people can't confirm their email.

## 4. Website: Render

1. On your computer, make a new key for the live site. This is `APP_KEY`, including `base64:`.

   ```bash
   php artisan key:generate --show
   ```

2. In Render choose **New > Blueprint** and pick this repository. It reads
   [`render.yaml`](../render.yaml) and asks for the values from the steps above, plus:
   - `APP_URL`: `https://properly.onrender.com`, or your own domain
   - `MAIL_CONTACT_ADDRESS`: where messages from the contact page go
3. Start it. Building takes several minutes. When the service is live, compare its address with
   `APP_URL`. If Render chose another, correct `APP_URL` under **Environment**.

The container creates the tables and, because `DEMO_DATA` is `true`, adds the sample listings.
Resizing their photos can take an hour on the free plan. Until then the originals are shown.

## 5. Daily search alerts: GitHub

In the GitHub repository open **Settings > Secrets and variables > Actions** and add:

- under **Variables**: `SITE_URL`, the same as `APP_URL`
- under **Secrets**: `DAILY_TASK_TOKEN`, copied from Render's **Environment** page

Then test it: **Actions > Daily search alerts > Run workflow**. GitHub turns the schedule off after
60 days without activity in the repository. You can turn it on again on the same page.

## 6. Make yourself the admin

Register on the live site and confirm your email. The free plan has no command line, so open Neon's
**SQL Editor** and run this with your own address:

```sql
update users set is_admin = true where email = 'you@example.com';
```

## 7. Check it

Confirm your email, publish a listing with a photo from your phone, send an enquiry from a second
account, save a search, and share a listing in a chat app.

## When something goes wrong

- **Render's Logs page** shows the reason. `APP_KEY is missing` means exactly that.
- **Photos don't show:** open the photo's address directly. It should start with `AWS_URL`.
- **Emails don't arrive:** look at the Logs page in Resend first, then in the spam folder.

## Moving to another host later

The code stays the same. Enter the same settings there, with that host's `APP_URL` (and
`DEMO_DATA` empty). You can keep using the same Neon database and R2 bucket, or copy them. Run the
scheduler on the new host and delete the `SITE_URL` variable on GitHub.

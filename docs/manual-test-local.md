# Manual test: on your computer

Checks that the features work. Takes about 45 minutes. Do it before merging a big change.
The [live checklist](manual-test-live.md) covers what can only go wrong on the real site.

Tick a box when you see what it says after the arrow (→). If you see something else, write down
the step number, what you saw, and take a screenshot.

## Before you start

1. Start the app and leave it running. It also starts the queue worker, which sends emails and
   resizes photos:

   ```powershell
   composer run dev
   ```

   It must say `http://localhost:8000`. If it shows another number, another program is using port 8000:
   close that program and start again, or the links in emails will open the wrong site.

2. Use two browser windows, so you can be two people at once:
   - **Window A** (normal): the owner
   - **Window B** (private/incognito): the buyer, and later the admin
3. The demo logins are in the [README](../README.md#demo-accounts).
4. Have ready: three photos (JPG, PNG or WebP, under 5 MB each) and one PDF.

**Reading emails:** nothing is really sent. Each email is written to the end of
`storage/logs/laravel.log`. Open it in your editor and search **from the bottom** for the subject.
Copy the whole link, from `http` to the end. Allow a few seconds for the email to appear.
If nothing comes, check that the `queue` part of `composer run dev` is still running.

## 1. Visitor, not logged in (window B)

- [ ] 1.1 Open <http://localhost:8000/buy> → only homes for sale
- [ ] 1.2 Click **Rent** → only rentals, with prices per month
- [ ] 1.3 Search a word from a title you can see → matching listings. Search `%` → no listings, not all of them
- [ ] 1.4 Choose a state and a maximum price, then **Apply filters** → every result fits both
- [ ] 1.5 Change **Sort by** to a price order → the order changes and your filters stay
- [ ] 1.6 Click **Map**, then a pin → a pop-up with the price and title; clicking it opens the listing
- [ ] 1.7 On a listing, click the heart → you're asked to log in
- [ ] 1.8 Open `/dashboard` → you're sent to the login page
- [ ] 1.9 Open `/listing/999999` → a "not found" page in the site's own style
- [ ] 1.10 Open **Contact us**, **Privacy** and **Terms** from the bottom of the page → all open

## 2. Account (window A)

- [ ] 2.1 **Register** with a made-up address such as `test1@example.com` → you're logged in, with a
      "Confirm your email" banner
- [ ] 2.2 Create a listing and choose **Publish listing** → it's saved as a draft instead, because
      your email isn't confirmed
- [ ] 2.3 Find "Verify your email address" in the log and open its link in window A → the banner disappears
- [ ] 2.4 Log out, then log in with a wrong password → an error that doesn't say which part was wrong
- [ ] 2.5 **Forgot your password?** → open the link from the log, set a new password → you can log in with it

## 3. Create a listing (window A, as `test1`)

- [ ] 3.1 **+ New Listing**, then submit it empty → a message at each required field
- [ ] 3.2 Postcode `123` → "The postcode must be 5 digits"
- [ ] 3.3 Sale price `500` → it must be at least RM 10,000
- [ ] 3.4 Fill it in correctly, choose a state → the map moves there. Click the map → a pin you can drag
- [ ] 3.5 **Save as draft** → "Draft saved". It's under **My listings > Drafts**
- [ ] 3.6 Copy the draft's address into window B → "not found"
- [ ] 3.7 Click **Publish** → it appears on Buy in window B

## 4. Photos (window A)

- [ ] 4.1 Upload the three photos → all three appear, the first marked **Cover**
- [ ] 4.2 Try the PDF (choose "All files" in the file picker) → refused, with a reason
- [ ] 4.3 Move a photo with the arrows, then **Make cover** on another → the order is still there after a refresh
- [ ] 4.4 Look at the Buy page → the card shows the new cover
- [ ] 4.5 Delete one photo → it's gone and the others stay

## 5. Enquiries and saving (window B, log in as `other@example.com`)

- [ ] 5.1 Click the heart on `test1`'s listing → it's under **Saved**, also after a refresh
- [ ] 5.2 Send the owner an enquiry → "Your enquiry was sent!"
- [ ] 5.3 In window A, refresh → a number next to **Enquiries**, and a "New enquiry" email in the log
- [ ] 5.4 Open **Enquiries**, then **Mark as read** → the number goes away
- [ ] 5.5 Copy the address of `test1`'s edit page into window B → you're not allowed in

## 6. Saved search alerts

- [ ] 6.1 In window B, on Buy, filter by the state `test1` used, then **Save this search and email me new matches**
      → it's under **Saved > Searches**
- [ ] 6.2 In window A, publish a new listing for sale in that state
- [ ] 6.3 Run the daily check yourself → a "New listings for your saved searches" email in the log,
      with the new listing:

  ```powershell
  php artisan searches:notify
  ```

- [ ] 6.4 Run it again → no second email

## 7. Sold, deleted, restored (window A)

- [ ] 7.1 **Mark as sold** → gone from Buy, but its own page still opens and says it's sold
- [ ] 7.2 **Back on the market** → on Buy again
- [ ] 7.3 **Delete** → gone from Buy. Open **My listings > Deleted**, then **Restore** → it's back

## 8. Admin (window B, log in as `admin@example.com`)

- [ ] 8.1 **Admin** is in the menu. In window A (`test1`) it isn't, and `/admin/users` is refused
- [ ] 8.2 **Take down** one of `test1`'s listings with a reason → gone from Buy. `test1` sees the reason
      and gets an email
- [ ] 8.3 **Put back on the site** → on Buy again
- [ ] 8.4 **Suspend** `test1` → their next click in window A logs them out, and their listings disappear
- [ ] 8.5 **Lift suspension** → they can log in, and their listings are back

## 9. Phone size, dark mode, keyboard

- [ ] 9.1 Press **F12**, then **Ctrl+Shift+M**, and choose a phone. Open Buy, a listing, the listing form
      and My listings → nothing runs off the side, and the menu button works
- [ ] 9.2 Set Windows to dark (**Settings > Personalisation > Colours**) → all text is easy to read
- [ ] 9.3 On the login page use only **Tab** and **Enter** → you can always see where you are, and you can log in

## 10. Clean up

- [ ] 10.1 As `test1`: name > **Delete Account** → logged out, and its listings are gone
- [ ] 10.2 As `other@example.com`: delete the saved search

Run the automatic tests too. They cover far more cases than you can by hand:

```powershell
composer test
```
